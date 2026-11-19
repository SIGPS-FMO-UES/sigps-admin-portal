<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RechazosYObservacionesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-48 (QA-COO-13): Validación de obligatoriedad en rechazo/observación por Docente Tutor (COO-HU-07).
     * Rechazar sin comentario debe fallar con error de validación y conservar el estado previo.
     */
    public function test_tutor_cannot_reject_or_observe_document_without_comment(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        $doc = Documento::create([
            'nombre_documento' => 'Documento Prueba Observacion Tutor Vacia',
            'url_documento' => 'storage/documentos/prueba_vacia_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        // Intento 1: Rechazo con comentario vacío
        $responseVacio = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => '',
        ]);
        $responseVacio->assertSessionHasErrors(['observaciones']);

        // Intento 2: Rechazo con comentario menor al mínimo de 5 caracteres
        $responseCorto = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'No',
        ]);
        $responseCorto->assertSessionHasErrors(['observaciones']);

        // El estado debe conservarse inalterado
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
        $this->assertNull($doc->fecha_dictamen);

        // Sin evento de observación en auditoría
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('accion', 'observacion_tutor')
            ->first();
        $this->assertNull($auditoria);
    }

    /**
     * QA-48 (QA-COO-13): Rechazo con comentario válido por Tutor y posterior decisión tras subsanación (COO-HU-07).
     */
    public function test_tutor_can_reject_with_valid_comment_and_approve_subsequently(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Subsanacion Tutor',
            'url_documento' => 'storage/documentos/subsanacion_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        // 1. Observación válida con comentario requerido
        $motivoObs = 'Se requiere reformular objetivos específicos y corregir el cronograma de trabajo.';
        $respObservar = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $motivoObs,
        ]);

        $respObservar->assertRedirect();
        $respObservar->assertSessionHas('warning');

        $doc->refresh();
        $this->assertEquals('observado_tutor', $doc->estado_revision);
        $this->assertEquals($motivoObs, $doc->observaciones);
        $this->assertEquals($motivoObs, $doc->motivo_rechazo);
        $this->assertNotNull($doc->fecha_dictamen);

        // 2. Decisión posterior: Una vez subsanado, el tutor emite aprobación técnica
        $respAprobar = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => 'Subsanación correcta y objetivos validados técnicamente.',
        ]);

        $respAprobar->assertRedirect();
        $respAprobar->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);

        // Verificar que coexisten ambos eventos en auditoría
        $eventos = Auditoria::where('id_entidad', $doc->id_documento)->orderBy('id_auditoria', 'asc')->get();
        $this->assertCount(2, $eventos);
        $this->assertEquals('observacion_tutor', $eventos[0]->accion);
        $this->assertEquals('aprobacion_tutor', $eventos[1]->accion);
    }

    /**
     * QA-48 (QA-COO-13): Validación de obligatoriedad en rechazo/observación por Coordinador de Carrera (COO-HU-09).
     */
    public function test_coordinador_cannot_reject_or_observe_document_without_comment(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Prueba Observacion Coord Vacia',
            'url_documento' => 'storage/documentos/prueba_vacia_coord.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento con campo de observaciones vacío
        $responseVacio = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => '',
        ]);
        $responseVacio->assertSessionHasErrors(['observaciones']);

        // El estado debe conservarse inalterado
        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
    }

    /**
     * QA-48 (QA-COO-13): Devolución con comentario válido por Coordinador y posterior aval institucional (COO-HU-09).
     */
    public function test_coordinador_can_reject_with_valid_comment_and_aval_subsequently(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Subsanacion Coordinador',
            'url_documento' => 'storage/documentos/subsanacion_coord.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // 1. Devolución con observación requerida
        $motivoCoord = 'Falta anexar convenio con la institución beneficiaria y aval del departamento.';
        $respObservar = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $motivoCoord,
        ]);

        $respObservar->assertRedirect();
        $respObservar->assertSessionHas('warning');

        $doc->refresh();
        $this->assertEquals('observado_carrera', $doc->estado_revision);
        $this->assertEquals($motivoCoord, $doc->observaciones);

        // 2. Decisión posterior: Una vez solventado y retornado a aprobado_tutor, se otorga el aval
        $doc->update(['estado_revision' => 'aprobado_tutor']);

        $respAval = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Convenio anexado y revisado. Aval institucional otorgado.',
        ]);

        $respAval->assertRedirect();
        $respAval->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
    }

    /**
     * QA-48 (QA-COO-13): Control de acceso: Estudiante no puede ejecutar rechazos u observaciones (HTTP 403).
     */
    public function test_student_cannot_execute_rejections_or_observations(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Protegido Rechazos',
            'url_documento' => 'storage/documentos/protegido_rechazo.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        // Intento rechazo tutor
        $respTutor = $this->actingAs($estudiante)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Intento ilegal de observar',
        ]);
        $respTutor->assertForbidden();

        // Intento rechazo coordinador
        $respCoord = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Intento ilegal de observar coordinador',
        ]);
        $respCoord->assertForbidden();

        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }

    /**
     * QA-48 (QA-COO-13): Usuario invitado es redirigido a login al intentar observar documentos.
     */
    public function test_guest_cannot_execute_rejections_or_observations(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Doc Protegido Invitado Rechazo',
            'url_documento' => 'storage/documentos/protegido_invitado.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->get('/');
        $respTutor = $this->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Observacion invitado',
        ]);
        $respTutor->assertRedirect('/');

        $respCoord = $this->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Observacion invitado coord',
        ]);
        $respCoord->assertRedirect('/');

        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }
}
