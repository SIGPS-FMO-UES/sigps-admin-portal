<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnvioProyeccionSocialTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-45 (QA-COO-10): No se puede enviar a Proyección Social (UPS) si falta la aprobación del Docente Tutor.
     */
    public function test_cannot_send_to_proyeccion_social_without_tutor_approval(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento sin aprobación del tutor (estado pendiente)
        $doc = Documento::create([
            'nombre_documento' => 'Informe F1 - En Espera de Tutor',
            'url_documento' => 'storage/documentos/f1_espera_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento de emitir aval y remitir a UPS
        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('debe contar previamente con la aprobación del Docente Tutor', session('error'));

        // El documento debe permanecer en pendiente_tutor y no haber sido enviado a UPS
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);

        // Verificar que en el dashboard de UPS NO aparezca como listo para auditoría
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();
        $this->assertNotNull($coordUps);

        $respUps = $this->actingAs($coordUps)->get(route('dashboard'));
        $respUps->assertOk();
        $respUps->assertViewHas('documentosListosUPS', function ($docs) use ($doc) {
            return ! $docs->contains('id_documento', $doc->id_documento);
        });
        $respUps->assertViewHas('documentosEnSeguimiento', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });

        // Sin auditoría de aval
        $auditoria = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('tipo_entidad', 'Documento')
            ->where('accion', 'aval_coordinador')
            ->first();
        $this->assertNull($auditoria);
    }

    /**
     * QA-45 (QA-COO-10): Envío exitoso a Proyección Social (UPS) tras contar con aprobación del tutor y aval del coordinador.
     * Verifica cambio de estado a aval_carrera, disponibilidad en UPS y evento histórico en auditoría.
     */
    public function test_successful_send_to_proyeccion_social_after_both_approvals(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        // 1. Documento con dictamen favorable previo del Docente Tutor
        $doc = Documento::create([
            'nombre_documento' => 'Expediente Completo Para Remision UPS',
            'url_documento' => 'storage/documentos/expediente_ups.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
            'observaciones' => 'Aprobado satisfactoriamente por docente tutor.',
            'fecha_dictamen' => now()->subDay(),
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $obsAval = 'Aval Académico institucional emitido por la Coordinación de Carrera. Remitido a la Unidad de Proyección Social (UPS) para auditoría final.';

        // 2. Coordinador emite Aval y remite a Proyección Social
        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsAval,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('remitido formalmente a la Unidad de Proyección Social', session('success'));

        // 3. Verificar estado final tras envío
        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
        $this->assertEquals($obsAval, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // 4. Verificar evento histórico permanente en auditoría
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

        // 5. Verificar que en la bandeja de la UPS aparece listo para auditoría de sellos
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();
        $respUps = $this->actingAs($coordUps)->get(route('dashboard'));
        $respUps->assertOk();
        $respUps->assertViewHas('documentosListosUPS', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });
    }

    /**
     * QA-45 (QA-COO-10): Documento observado por coordinador no avanza a Proyección Social.
     */
    public function test_document_observed_by_coordinador_is_not_sent_to_proyeccion_social(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento con Observaciones de Carrera',
            'url_documento' => 'storage/documentos/obs_carrera.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'No cumple con los formatos oficiales de la facultad.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $doc->refresh();
        $this->assertEquals('observado_carrera', $doc->estado_revision);

        // En el dashboard de UPS debe estar en seguimiento, NO listo para auditoría
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();
        $respUps = $this->actingAs($coordUps)->get(route('dashboard'));
        $respUps->assertViewHas('documentosListosUPS', function ($docs) use ($doc) {
            return ! $docs->contains('id_documento', $doc->id_documento);
        });
        $respUps->assertViewHas('documentosEnSeguimiento', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });
    }

    /**
     * QA-45 (QA-COO-10): Perfil de estudiante no puede remitir documentos a Proyección Social.
     */
    public function test_student_cannot_send_document_to_proyeccion_social(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Intento Alumno',
            'url_documento' => 'storage/documentos/alumno.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        $response = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertForbidden();

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
    }

    /**
     * QA-45 (QA-COO-10): Usuario invitado es redirigido al login al intentar enviar documento a Proyección Social.
     */
    public function test_guest_cannot_send_document_to_proyeccion_social(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Doc Intento Invitado',
            'url_documento' => 'storage/documentos/invitado.pdf',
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
