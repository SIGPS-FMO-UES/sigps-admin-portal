<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlujoIntegradoTutorCoordinadorUpsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-83 (QA-INTG-05): Flujo integrado Tutor -> Coordinador -> Proyección Social.
     * Valida la secuencia completa: Asignación de tutor (COO-HU-03), consulta y dictamen de tutor (COO-HU-06/07),
     * revisión y aval de carrera (COO-HU-08/09), y remisión a UPS con auditoría documental (COO-HU-10).
     */
    public function test_flujo_integrado_completo_asignacion_y_revisiones_entre_tutor_coordinador_y_ups(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();

        $this->assertNotNull($coordinador);
        $this->assertNotNull($tutor);
        $this->assertNotNull($coordUps);
        $this->assertNotNull($estudiante);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Asegurar vinculación del estudiante al proyecto
        if (! $proyecto->alumnos->contains('id_usuario', $estudiante->id_usuario)) {
            $proyecto->alumnos()->attach($estudiante->id_usuario);
        }

        // =========================================================================
        // PASO 1: ASIGNACIÓN FORMAL DE DOCENTE TUTOR POR COORDINADOR (COO-HU-03)
        // =========================================================================
        $this->actingAs($coordinador)->get(route('dashboard'));

        $respAsignacion = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);
        $respAsignacion->assertRedirect();
        $respAsignacion->assertSessionHas('success');

        $proyecto->refresh();
        $this->assertEquals($tutor->id_usuario, $proyecto->tutor_id);

        // =========================================================================
        // PASO 2: CONSULTA Y DICTAMEN TÉCNICO FAVORABLE POR TUTOR (COO-HU-06, COO-HU-07)
        // =========================================================================
        $doc = Documento::create([
            'nombre_documento' => 'Documento Integrado F1 - Sistema Hospitalario',
            'url_documento' => 'storage/documentos/integrado_f1.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Tutor consulta su dashboard y bandeja
        $respTutorDash = $this->actingAs($tutor)->get(route('dashboard'));
        $respTutorDash->assertOk();
        $respTutorDash->assertSee('Documento Integrado F1 - Sistema Hospitalario');

        // Emisión de dictamen aprobatorio
        $obsTutor = 'Dictamen técnico favorable emitido tras validación de alcances e indicadores.';
        $respDictamen = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => $obsTutor,
        ]);
        $respDictamen->assertRedirect();
        $respDictamen->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);
        $this->assertEquals($obsTutor, $doc->observaciones);
        $this->assertNotNull($doc->fecha_dictamen);

        // =========================================================================
        // PASO 3: REVISIÓN Y AVAL ACADÉMICO POR COORDINADOR DE CARRERA (COO-HU-08, COO-HU-09)
        // =========================================================================
        $respCoordDash = $this->actingAs($coordinador)->get(route('dashboard'));
        $respCoordDash->assertOk();
        $respCoordDash->assertViewHas('documentosListosParaAval', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });

        $obsCoord = 'Aval Académico institucional otorgado. Expediente cumple normativa de carrera y se traslada a UPS.';
        $respAval = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsCoord,
        ]);
        $respAval->assertRedirect();
        $respAval->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);
        $this->assertEquals($obsCoord, $doc->observaciones);

        // =========================================================================
        // PASO 4: TRASLADO Y AUDITORÍA DE SELLOS POR PROYECCIÓN SOCIAL (COO-HU-10, RF-UPS-07)
        // =========================================================================
        $respUpsDash = $this->actingAs($coordUps)->get(route('dashboard'));
        $respUpsDash->assertOk();
        $respUpsDash->assertViewHas('documentosListosUPS', function ($docs) use ($doc) {
            return $docs->contains('id_documento', $doc->id_documento);
        });

        $obsUps = 'Sellos institucionales y firmas en tinta azul verificadas satisfactoriamente por la UPS.';
        $respAuditoriaUps = $this->actingAs($coordUps)->post(route('ups.auditar', $doc->id_documento), [
            '_token' => session('_token'),
            'observaciones' => $obsUps,
        ]);
        $respAuditoriaUps->assertRedirect();
        $respAuditoriaUps->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('auditado_ups', $doc->estado_revision);
        $this->assertEquals($obsUps, $doc->observaciones);

        // =========================================================================
        // PASO 5: TRAZABILIDAD INTEGRADA DE PUNTA A PUNTA EN AUDITORÍA
        // =========================================================================
        // Evento 1: Asignación de tutor en el proyecto
        $eventoAsignacion = Auditoria::where('id_entidad', $proyecto->id_proyecto)
            ->where('modulo', 'proyectos')
            ->whereIn('accion', ['asignacion_tutor', 'reasignacion_tutor'])
            ->latest('id_auditoria')
            ->first();
        $this->assertNotNull($eventoAsignacion);
        $this->assertEquals($coordinador->id_usuario, $eventoAsignacion->id_usuario);

        // Eventos en el documento: Aprobación Tutor -> Aval Coordinador -> Auditoría UPS
        $eventosDoc = Auditoria::where('id_entidad', $doc->id_documento)
            ->whereIn('modulo', ['documentos', 'certificados'])
            ->orderBy('id_auditoria', 'asc')
            ->get();

        $this->assertCount(3, $eventosDoc);

        // Hito Tutor
        $this->assertEquals('aprobacion_tutor', $eventosDoc[0]->accion);
        $this->assertEquals($tutor->id_usuario, $eventosDoc[0]->id_usuario);
        $this->assertEquals('tutor_lopez', $eventosDoc[0]->nombre_usuario);
        $this->assertEquals('pendiente_tutor', $eventosDoc[0]->estado_anterior);
        $this->assertEquals('aprobado_tutor', $eventosDoc[0]->estado_nuevo);

        // Hito Coordinador
        $this->assertEquals('aval_coordinador', $eventosDoc[1]->accion);
        $this->assertEquals($coordinador->id_usuario, $eventosDoc[1]->id_usuario);
        $this->assertEquals('coord_ing', $eventosDoc[1]->nombre_usuario);
        $this->assertEquals('aprobado_tutor', $eventosDoc[1]->estado_anterior);
        $this->assertEquals('aval_carrera', $eventosDoc[1]->estado_nuevo);

        // Hito UPS
        $this->assertEquals('auditoria_ups', $eventosDoc[2]->accion);
        $this->assertEquals($coordUps->id_usuario, $eventosDoc[2]->id_usuario);
        $this->assertEquals('coord_ups', $eventosDoc[2]->nombre_usuario);
        $this->assertEquals('aval_carrera', $eventosDoc[2]->estado_anterior);
        $this->assertEquals('auditado_ups', $eventosDoc[2]->estado_nuevo);

        // Trazabilidad de entidades
        $this->assertTrue($proyecto->alumnos->contains('id_usuario', $estudiante->id_usuario));
        $this->assertTrue($proyecto->documentos->contains('id_documento', $doc->id_documento));
    }

    /**
     * QA-83 (QA-INTG-05): Defensa de integridad: El flujo integrado no permite saltarse la aprobación del tutor.
     */
    public function test_flujo_integrado_rechaza_ejecucion_desordenada_sin_dictamen_de_tutor(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Doc Intento Salto Integracion',
            'url_documento' => 'storage/documentos/salto_intg.pdf',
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
     * QA-83 (QA-INTG-05): El perfil de estudiante no puede intervenir en ninguna de las acciones del flujo integrado (HTTP 403).
     */
    public function test_estudiante_cannot_intervene_in_integrated_governance_flow(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Protegido Flujo Integrado',
            'url_documento' => 'storage/documentos/protegido_intg.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        // 1. Intento asignacion de tutor
        $respAsignar = $this->actingAs($estudiante)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => 1,
        ]);
        $respAsignar->assertForbidden();

        // 2. Intento dictamen tutor
        $respTutor = $this->actingAs($estudiante)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);
        $respTutor->assertForbidden();

        // 3. Intento aval coordinador
        $respCoord = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);
        $respCoord->assertForbidden();

        // 4. Intento auditoria UPS
        $respUps = $this->actingAs($estudiante)->post(route('ups.auditar', $doc->id_documento), [
            '_token' => session('_token'),
        ]);
        $respUps->assertForbidden();
    }

    /**
     * QA-83 (QA-INTG-05): Usuario no autenticado es redirigido a login en todas las etapas del flujo integrado.
     */
    public function test_guest_cannot_intervene_in_integrated_governance_flow(): void
    {
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Invitado Flujo Integrado',
            'url_documento' => 'storage/documentos/invitado_intg.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->get('/');

        $respAsignar = $this->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => 1,
        ]);
        $respAsignar->assertRedirect('/');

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
    }
}
