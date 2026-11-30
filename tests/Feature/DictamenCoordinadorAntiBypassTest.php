<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DictamenCoordinadorAntiBypassTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-44 (QA-COO-09): El Coordinador de Carrera emite Aval Académico sobre documento aprobado por tutor.
     * Actualiza estado a 'aval_carrera', guarda observaciones y genera evento en auditoría.
     */
    public function test_coordinador_can_approve_document_with_aval(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        $doc = Documento::create([
            'nombre_documento' => 'Expediente Favorable Para Aval',
            'url_documento' => 'storage/documentos/aval_coordinador.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
            'observaciones' => 'Aprobado previamente por tutor.',
            'fecha_dictamen' => now()->subDay(),
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $obsAval = 'Aval Académico institucional otorgado. Remitido a UPS para auditoría de sellos.';

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsAval,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
        $this->assertEquals($obsAval, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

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
        $this->assertEquals($obsAval, $auditoria->detalles);
    }

    /**
     * QA-44 (QA-COO-09): El Coordinador de Carrera devuelve el expediente con observaciones obligatorias.
     * Actualiza estado a 'observado_carrera', guarda el motivo y genera auditoría.
     */
    public function test_coordinador_can_reject_or_observe_document_with_mandatory_observations(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Expediente Para Observaciones del Coordinador',
            'url_documento' => 'storage/documentos/observar_coordinador.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $motivoObs = 'Se requiere complementar la justificación del alcance institucional y anexar cartas de contraparte.';

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $motivoObs,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $doc->refresh();
        $this->assertEquals('observado_carrera', $doc->estado_revision);
        $this->assertEquals($motivoObs, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'observacion_carrera')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('documentos', $auditoria->modulo);
        $this->assertEquals($coordinador->id_usuario, $auditoria->id_usuario);
        $this->assertEquals('aprobado_tutor', $auditoria->estado_anterior);
        $this->assertEquals('observado_carrera', $auditoria->estado_nuevo);
        $this->assertEquals($motivoObs, $auditoria->detalles);
    }

    /**
     * QA-44 (QA-COO-09): Devolución con observaciones exige campo de observaciones obligatorio (mínimo 5 caracteres).
     */
    public function test_coordinador_cannot_reject_document_without_mandatory_observations(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Prueba Observacion Vacia',
            'url_documento' => 'storage/documentos/prueba_vacia.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento con observaciones vacías
        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => '',
        ]);

        $response->assertSessionHasErrors(['observaciones']);

        // El estado no debe cambiar
        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
    }

    /**
     * QA-44 (QA-COO-09): Anti-Bypass de flujo: Intento de otorgar Aval a documento sin aprobación previa del tutor es bloqueado.
     */
    public function test_anti_bypass_cannot_emit_aval_without_prior_tutor_approval(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Intento Bypass Sin Tutor',
            'url_documento' => 'storage/documentos/bypass_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Intento de forzar aval saltándose al tutor',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('debe contar previamente con la aprobación del Docente Tutor', session('error'));

        // Estado intacto
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);

        // Sin auditoría de aval
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'aval_coordinador')
            ->first();
        $this->assertNull($auditoria);
    }

    /**
     * QA-44 (QA-COO-09): Anti-Bypass de rol: Estudiante no tiene autorización para emitir aval o devolver expedientes (HTTP 403).
     */
    public function test_anti_bypass_student_cannot_invoke_coordinador_aval(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Bypass Rol Estudiante',
            'url_documento' => 'storage/documentos/bypass_rol.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        $response = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertForbidden();

        // Estado del documento inalterado
        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
    }

    /**
     * QA-44 (QA-COO-09): Anti-Bypass de autenticación: Usuario invitado es redirigido a login.
     */
    public function test_anti_bypass_guest_is_redirected_to_login(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Doc Bypass Invitado',
            'url_documento' => 'storage/documentos/bypass_guest.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $this->get('/');
        $response = $this->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertRedirect('/');

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
    }
}
