<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DictamenTutorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-42 (QA-COO-07): Aprobación de documento por el Docente Tutor.
     * Valida actualización de estado, registro en auditoría y mensaje en sesión.
     */
    public function test_docente_tutor_can_approve_document_successfully(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento en estado pendiente de revisión por el tutor
        $doc = Documento::create([
            'nombre_documento' => 'Informe Técnico Etapa 1 - Aprobación',
            'url_documento' => 'storage/documentos/informe_etapa1.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        $response = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => 'Aprobado técnicamente. Cumple los objetivos planteados.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 1. Verificar actualización de estado
        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
        $this->assertNotNull($doc->fecha_dictamen);
        $this->assertNull($doc->motivo_rechazo);
        $this->assertEquals('Aprobado técnicamente. Cumple los objetivos planteados.', $doc->observaciones);

        // 2. Verificar evento en auditoría
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'aprobacion_tutor')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('documentos', $auditoria->modulo);
        $this->assertEquals($tutor->id_usuario, $auditoria->id_usuario);
        $this->assertEquals('pendiente_tutor', $auditoria->estado_anterior);
        $this->assertEquals('aprobado_tutor', $auditoria->estado_nuevo);
    }

    /**
     * QA-42 (QA-COO-07): Rechazo / Observación de documento por el Docente Tutor con motivo obligatorio.
     */
    public function test_docente_tutor_can_reject_document_with_mandatory_observations(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Plan de Trabajo F2 - Con Observación',
            'url_documento' => 'storage/documentos/f2_observado.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        $motivoRechazo = 'Se requiere corregir el marco metodológico y agregar cronograma de actividades.';

        $response = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $motivoRechazo,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        // 1. Verificar actualización de estado a observado
        $doc->refresh();
        $this->assertEquals('observado_tutor', $doc->estado_revision);
        $this->assertEquals($motivoRechazo, $doc->motivo_rechazo);
        $this->assertEquals($motivoRechazo, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // 2. Verificar registro en auditoría
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'observacion_tutor')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('documentos', $auditoria->modulo);
        $this->assertEquals($tutor->id_usuario, $auditoria->id_usuario);
        $this->assertEquals('pendiente_tutor', $auditoria->estado_anterior);
        $this->assertEquals('observado_tutor', $auditoria->estado_nuevo);
        $this->assertStringContainsString('marco metodológico', $auditoria->detalles);
    }

    /**
     * QA-42 (QA-COO-07): El rechazo/observación requiere obligatoriamente un motivo con longitud mínima.
     */
    public function test_rejecting_document_requires_mandatory_observation_text(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Validación Observaciones',
            'url_documento' => 'storage/documentos/doc_val.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        // Intento 1: Observar sin observaciones (campo vacío)
        $respVacio = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => '',
        ]);
        $respVacio->assertSessionHasErrors('observaciones');

        // Intento 2: Observar con texto menor a 5 caracteres
        $respCorto = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'mala',
        ]);
        $respCorto->assertSessionHasErrors('observaciones');

        // Confirmar que el estado del documento no cambió
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }

    /**
     * QA-42 (QA-COO-07): Estudiante no tiene permiso para emitir dictamen técnico sobre documentos.
     */
    public function test_estudiante_cannot_issue_dictamen(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::first();

        $this->actingAs($estudiante)->get('/');

        $response = $this->actingAs($estudiante)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);

        $response->assertStatus(403);
    }

    /**
     * QA-42 (QA-COO-07): Invitado no autenticado es redirigido a login al intentar emitir dictamen.
     */
    public function test_guest_cannot_issue_dictamen(): void
    {
        $doc = Documento::first();

        $this->get('/');
        $response = $this->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);

        $response->assertRedirect('/');
    }
}
