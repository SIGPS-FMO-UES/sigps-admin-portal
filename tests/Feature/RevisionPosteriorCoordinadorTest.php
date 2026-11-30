<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisionPosteriorCoordinadorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-43 (QA-COO-08): El coordinador no puede emitir Aval a un documento sin aprobación previa del tutor.
     * Prerrequisito no cumplido: documento en estado 'pendiente_tutor'.
     */
    public function test_coordinador_cannot_issue_aval_without_tutor_approval(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento en estado pendiente de tutor (sin dictamen favorable del tutor)
        $doc = Documento::create([
            'nombre_documento' => 'Informe Preliminar Sin Dictamen Tutor',
            'url_documento' => 'storage/documentos/informe_sin_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Inicializar sesión y CSRF token
        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento de emitir aval académico por el coordinador
        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Intento de aval sin aprobacion previa',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString(
            'debe contar previamente con la aprobación del Docente Tutor',
            session('error')
        );

        // El estado del documento no debe alterarse
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
        $this->assertNull($doc->fecha_dictamen);

        // No debe generarse evento de aval en auditoría
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'aval_coordinador')
            ->first();
        $this->assertNull($auditoria);
    }

    /**
     * QA-43 (QA-COO-08): El coordinador emite exitosamente el Aval Académico cuando el documento cuenta con aprobación previa del tutor.
     * Prerrequisito cumplido: documento en estado 'aprobado_tutor'.
     */
    public function test_coordinador_can_issue_aval_when_tutor_approval_prerequisite_is_met(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento previamente dictaminado y aprobado por el tutor
        $doc = Documento::create([
            'nombre_documento' => 'Informe Final Avalado por Tutor',
            'url_documento' => 'storage/documentos/informe_aprobado_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
            'observaciones' => 'Dictamen favorable del tutor.',
            'fecha_dictamen' => now()->subDay(),
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $obsAval = 'Aval institucional otorgado por la Coordinación de Carrera. Expediente cumple con todos los criterios y dictamen técnico.';

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsAval,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verificar cambio de estado a aval_carrera
        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
        $this->assertEquals($obsAval, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // Verificar registro de auditoría del aval del coordinador
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'aval_coordinador')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('documentos', $auditoria->modulo);
        $this->assertEquals($coordinador->id_usuario, $auditoria->id_usuario);
        $this->assertEquals('aprobado_tutor', $auditoria->estado_anterior);
        $this->assertEquals('aval_carrera', $auditoria->estado_nuevo);
    }

    /**
     * QA-43 (QA-COO-08): El dashboard del coordinador clasifica y habilita la acción de aval solo para documentos aprobados por tutor.
     */
    public function test_coordinador_dashboard_differentiates_ready_documents_from_pending_tutor_documents(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento con prerrequisito cumplido
        $docAprobado = Documento::create([
            'nombre_documento' => 'Doc Aprobado por Tutor Listo para Aval',
            'url_documento' => 'storage/documentos/listo_aval.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($docAprobado->id_documento);

        // Documento sin prerrequisito (aún en espera de tutor)
        $docPendiente = Documento::create([
            'nombre_documento' => 'Doc En Espera de Dictamen Tutor',
            'url_documento' => 'storage/documentos/espera_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($docPendiente->id_documento);

        $response = $this->actingAs($coordinador)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('documentosListosParaAval', function ($docs) use ($docAprobado, $docPendiente) {
            return $docs->contains('id_documento', $docAprobado->id_documento)
                && ! $docs->contains('id_documento', $docPendiente->id_documento);
        });

        $response->assertViewHas('documentosEnSeguimiento', function ($docs) use ($docPendiente, $docAprobado) {
            return $docs->contains('id_documento', $docPendiente->id_documento)
                && ! $docs->contains('id_documento', $docAprobado->id_documento);
        });

        // El HTML debe mostrar el botón para emitir aval hacia UPS en el documento listo
        $response->assertSee('Emitir Aval');
        $response->assertSee($docAprobado->nombre_documento);
        $response->assertSee($docPendiente->nombre_documento);
    }

    /**
     * QA-43 (QA-COO-08): Un estudiante no tiene permisos para emitir el aval del coordinador.
     */
    public function test_estudiante_cannot_issue_coordinador_aval(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $this->assertNotNull($estudiante);

        $doc = Documento::create([
            'nombre_documento' => 'Documento Prueba Estudiante',
            'url_documento' => 'storage/documentos/prueba_estudiante.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        $response = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertForbidden();
    }

    /**
     * QA-43 (QA-COO-08): Un usuario invitado no autenticado es redirigido al login al intentar avalar.
     */
    public function test_guest_cannot_issue_coordinador_aval(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Documento Prueba Invitado',
            'url_documento' => 'storage/documentos/prueba_invitado.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $this->get('/');
        $response = $this->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertRedirect('/');
    }
}
