<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlujoAprobacionMultinivelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-47 (QA-COO-12): Flujo completo de aprobación multinivel (D-001, T-001, C-001).
     * Secuencia: Docente Tutor (T-001) -> Coordinador de Carrera (C-001) -> Unidad de Proyección Social (UPS).
     * Verifica que no existan saltos ni pérdida de estado y trazabilidad completa.
     */
    public function test_flujo_completo_multinivel_tutor_coordinador_ups_sin_perdida_de_estado(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();

        $this->assertNotNull($tutor);
        $this->assertNotNull($coordinador);
        $this->assertNotNull($coordUps);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento D-001 en estado inicial
        $doc = Documento::create([
            'nombre_documento' => 'D-001 Anteproyecto Integral Fase 1',
            'url_documento' => 'storage/documentos/d001_anteproyecto.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // =========================================================================
        // NIVEL 1: DOCENTE TUTOR T-001 (COO-HU-06, COO-HU-07)
        // =========================================================================
        $this->actingAs($tutor)->get(route('dashboard'));

        $obsTutor = 'Dictamen técnico favorable emitido por Docente Tutor T-001. Cumple objetivos.';
        $respTutor = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => $obsTutor,
        ]);
        $respTutor->assertRedirect();
        $respTutor->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
        $this->assertEquals($obsTutor, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // =========================================================================
        // NIVEL 2: COORDINADOR DE CARRERA C-001 (COO-HU-08, COO-HU-09)
        // =========================================================================
        $respCoordDash = $this->actingAs($coordinador)->get(route('dashboard'));
        $respCoordDash->assertOk();
        $respCoordDash->assertViewHas('documentosListosParaAval', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });

        $obsCoord = 'Aval Académico institucional otorgado por C-001. Remitido formalmente a la UPS.';
        $respCoord = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsCoord,
        ]);
        $respCoord->assertRedirect();
        $respCoord->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
        $this->assertEquals($obsCoord, $doc->observaciones);

        // =========================================================================
        // NIVEL 3: UNIDAD DE PROYECCIÓN SOCIAL UPS (COO-HU-10, RF-UPS-07)
        // =========================================================================
        $respUpsDash = $this->actingAs($coordUps)->get(route('dashboard'));
        $respUpsDash->assertOk();
        $respUpsDash->assertViewHas('documentosListosUPS', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });

        $obsUps = 'Auditoría visual completada con éxito por la UPS. Sellos y firmas verificadas.';
        $respUps = $this->actingAs($coordUps)->post(route('ups.auditar', $doc->id_documento), [
            '_token' => session('_token'),
            'observaciones' => $obsUps,
        ]);
        $respUps->assertRedirect();
        $respUps->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('auditado_ups', $doc->estado_revision);
        $this->assertEquals($obsUps, $doc->observaciones);

        // =========================================================================
        // INTEGRIDAD Y TRAZABILIDAD MULTINIVEL
        // =========================================================================
        $eventos = Auditoria::where('id_entidad', $doc->id_documento)
            ->whereIn('modulo', ['documentos', 'certificados'])
            ->orderBy('id_auditoria', 'asc')
            ->get();

        $this->assertCount(3, $eventos, 'Deben existir exactamente los 3 hitos de aprobación multinivel.');

        // 1. Evento Tutor
        $this->assertEquals('aprobacion_tutor', $eventos[0]->accion);
        $this->assertEquals($tutor->id_usuario, $eventos[0]->id_usuario);
        $this->assertEquals('pendiente_tutor', $eventos[0]->estado_anterior);
        $this->assertEquals('aprobado_tutor', $eventos[0]->estado_nuevo);

        // 2. Evento Coordinador
        $this->assertEquals('aval_coordinador', $eventos[1]->accion);
        $this->assertEquals($coordinador->id_usuario, $eventos[1]->id_usuario);
        $this->assertEquals('aprobado_tutor', $eventos[1]->estado_anterior);
        $this->assertEquals('aval_carrera', $eventos[1]->estado_nuevo);

        // 3. Evento UPS
        $this->assertEquals('auditoria_ups', $eventos[2]->accion);
        $this->assertEquals($coordUps->id_usuario, $eventos[2]->id_usuario);
        $this->assertEquals('aval_carrera', $eventos[2]->estado_anterior);
        $this->assertEquals('auditado_ups', $eventos[2]->estado_nuevo);

        // Comprobar conservación de proyecto y metadatos
        $this->assertTrue($doc->proyectos->contains('id_proyecto', $proyecto->id_proyecto));
        $this->assertEquals('d001_anteproyecto.pdf', basename($doc->url_documento));
    }

    /**
     * QA-47 (QA-COO-12): Anti-salto de flujo: No se puede saltar niveles del flujo multinivel.
     * Intento directo de Aval del Coordinador sin dictamen de Tutor es denegado.
     */
    public function test_multinivel_workflow_prevents_skipping_tutor_approval_step(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Intento Salto Nivel 1',
            'url_documento' => 'storage/documentos/salto_nivel1.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('debe contar previamente con la aprobación del Docente Tutor', session('error'));

        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }

    /**
     * QA-47 (QA-COO-12): Control de acceso: Estudiante no puede ejecutar transiciones multinivel.
     */
    public function test_student_cannot_execute_multinivel_transitions(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Documento Protegido Multinivel',
            'url_documento' => 'storage/documentos/protegido.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        // Intento de dictamen tutor
        $respTutor = $this->actingAs($estudiante)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);
        $respTutor->assertForbidden();

        // Intento de aval coordinador
        $respCoord = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);
        $respCoord->assertForbidden();

        // Intento de auditoria UPS
        $respUps = $this->actingAs($estudiante)->post(route('ups.auditar', $doc->id_documento), [
            '_token' => session('_token'),
        ]);
        $respUps->assertForbidden();

        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }

    /**
     * QA-47 (QA-COO-12): Usuario invitado es redirigido a login al intentar ejecutar transiciones multinivel.
     */
    public function test_guest_cannot_execute_multinivel_transitions(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Documento Protegido Invitado',
            'url_documento' => 'storage/documentos/invitado_multinivel.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->get('/');
        $respTutor = $this->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);
        $respTutor->assertRedirect('/');

        $respCoord = $this->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);
        $respCoord->assertRedirect('/');

        $respUps = $this->post(route('ups.auditar', $doc->id_documento), [
            '_token' => session('_token'),
        ]);
        $respUps->assertRedirect('/');

        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
    }
}
