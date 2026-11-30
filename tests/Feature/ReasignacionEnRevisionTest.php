<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReasignacionEnRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-49 (QA-COO-14): Reasignación de tutor en medio de revisión documental (COO-HU-03, COO-HU-04, COO-HU-05).
     * El cambio de tutor (T-001 -> T-002) preserva el estado de la revisión documental en curso y actualiza la tutela.
     */
    public function test_reasignacion_de_tutor_en_medio_de_revision_conserva_estado_documental(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $this->assertNotNull($coordinador);
        $this->assertNotNull($tutor1);
        $this->assertNotNull($tutor2);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);
        $proyecto->update(['tutor_id' => $tutor1->id_usuario]);

        // Documento en curso de revisión (pendiente de dictamen técnico del tutor)
        $doc = Documento::create([
            'nombre_documento' => 'Documento en Revision Reasignacion F1',
            'url_documento' => 'storage/documentos/rev_reasignacion.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Coordinador ejecuta la reasignación hacia Tutor 2 en medio del proceso
        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 1. Proyecto ahora pertenece formalmente a Tutor 2
        $proyecto->refresh();
        $this->assertEquals($tutor2->id_usuario, $proyecto->tutor_id);

        // 2. El estado de la revisión documental no se resetea ni se pierde
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
        $this->assertEquals('rev_reasignacion.pdf', basename($doc->url_documento));
    }

    /**
     * QA-49 (QA-COO-14): Coherencia de visibilidad: El nuevo tutor adquiere la bandeja del documento y el anterior la pierde.
     */
    public function test_visibilidad_se_transfiere_a_nuevo_tutor_y_se_retira_de_tutor_anterior(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $proyecto->update(['tutor_id' => $tutor1->id_usuario]);

        $doc = Documento::create([
            'nombre_documento' => 'Documento Bandeja Reasignada',
            'url_documento' => 'storage/documentos/bandeja_reasignada.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Reasignar de tutor 1 a tutor 2
        $this->actingAs($coordinador)->get(route('dashboard'));
        $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        // Consulta de Tutor 2 (nuevo tutor asignado): debe visualizar el proyecto y el documento pendiente
        $respTutor2 = $this->actingAs($tutor2)->get(route('dashboard'));
        $respTutor2->assertOk();
        $respTutor2->assertSee('Documento Bandeja Reasignada');
        $respTutor2->assertSee('#102');

        // Consulta de Tutor 1 (tutor previo): NO debe visualizar el proyecto ni el documento en su bandeja activa
        $respTutor1 = $this->actingAs($tutor1)->get(route('dashboard'));
        $respTutor1->assertOk();
        $respTutor1->assertDontSee('Documento Bandeja Reasignada');
    }

    /**
     * QA-49 (QA-COO-14): El nuevo tutor completa exitosamente la revisión y emite dictamen técnico.
     */
    public function test_nuevo_tutor_puede_completar_la_revision_y_emitir_dictamen(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Doc Evaluado Por Nuevo Tutor',
            'url_documento' => 'storage/documentos/eval_nuevo_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Reasignar formalmente
        $this->actingAs($coordinador)->get(route('dashboard'));
        $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        // Tutor 2 evalúa y emite aprobación técnica
        $this->actingAs($tutor2)->get(route('dashboard'));

        $obsTutor2 = 'Dictamen técnico favorable emitido por el nuevo docente tutor asignado.';
        $respDictamen = $this->actingAs($tutor2)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => $obsTutor2,
        ]);

        $respDictamen->assertRedirect();
        $respDictamen->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
        $this->assertEquals($obsTutor2, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // Auditoría registra al nuevo tutor como emisor del dictamen
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('accion', 'aprobacion_tutor')
            ->first();
        $this->assertNotNull($auditoria);
        $this->assertEquals($tutor2->id_usuario, $auditoria->id_usuario);
        $this->assertEquals('tutor_rodriguez', $auditoria->nombre_usuario);
    }

    /**
     * QA-49 (QA-COO-14): Trazabilidad de asignación conserva el tutor anterior y el nuevo tutor en auditoría.
     */
    public function test_historial_de_asignacion_conserva_tutor_anterior_y_nuevo(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $proyecto->update(['tutor_id' => $tutor1->id_usuario]);

        $this->actingAs($coordinador)->get(route('dashboard'));
        $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        $eventoReasignacion = Auditoria::where('id_entidad', $proyecto->id_proyecto)
            ->where('modulo', 'proyectos')
            ->where('accion', 'reasignacion_tutor')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($eventoReasignacion);
        $this->assertEquals($coordinador->id_usuario, $eventoReasignacion->id_usuario);
        $this->assertEquals($tutor1->id_usuario, $eventoReasignacion->metadatos['tutor_anterior_id']);
        $this->assertEquals($tutor2->id_usuario, $eventoReasignacion->metadatos['nuevo_tutor_id']);
    }

    /**
     * QA-49 (QA-COO-14): Estudiante no tiene permiso para reasignar tutores (HTTP 403).
     */
    public function test_student_cannot_reassign_tutor(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $this->actingAs($estudiante)->get('/');

        $response = $this->actingAs($estudiante)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        $response->assertForbidden();
    }

    /**
     * QA-49 (QA-COO-14): Usuario invitado no autenticado es redirigido al login al intentar reasignar.
     */
    public function test_guest_cannot_reassign_tutor(): void
    {
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $this->get('/');

        $response = $this->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor2->id_usuario,
        ]);

        $response->assertRedirect('/');
    }
}
