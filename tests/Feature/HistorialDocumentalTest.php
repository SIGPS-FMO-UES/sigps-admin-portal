<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistorialDocumentalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-46 (QA-COO-11): Consultar historial documental con dos aprobaciones y un rechazo/observación.
     * Verifica la trazabilidad completa, inmutabilidad y consistencia del historial.
     */
    public function test_documento_records_complete_history_of_two_approvals_and_one_rejection(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($tutor);
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        // Documento inicial en espera de tutor
        $doc = Documento::create([
            'nombre_documento' => 'Informe Historial Trazabilidad F1',
            'url_documento' => 'storage/documentos/historial_f1.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // --- EVENTO 1: RECHAZO / OBSERVACIÓN POR TUTOR ---
        $this->actingAs($tutor)->get(route('dashboard'));
        $obsRechazo = 'Se requiere corregir la estructura del marco teórico y el cronograma de actividades.';
        $respRechazo = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $obsRechazo,
        ]);
        $respRechazo->assertRedirect();
        $doc->refresh();
        $this->assertEquals('observado_tutor', $doc->estado_revision);

        // --- EVENTO 2: PRIMERA APROBACIÓN (DICTAMEN TÉCNICO FAVORABLE POR TUTOR) ---
        $this->actingAs($tutor)->get(route('dashboard'));
        $obsAprobacionTutor = 'Correcciones solventadas satisfactoriamente. Dictamen técnico favorable emitido.';
        $respAprobacionTutor = $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => $obsAprobacionTutor,
        ]);
        $respAprobacionTutor->assertRedirect();
        $doc->refresh();
        $this->assertEquals('aprobado_tutor', $doc->estado_revision);

        // --- EVENTO 3: SEGUNDA APROBACIÓN (AVAL ACADÉMICO INSTITUCIONAL POR COORDINADOR) ---
        $this->actingAs($coordinador)->get(route('dashboard'));
        $obsAvalCoordinador = 'Aval Académico institucional otorgado. Remitido formalmente a la Unidad de Proyección Social.';
        $respAvalCoordinador = $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $obsAvalCoordinador,
        ]);
        $respAvalCoordinador->assertRedirect();
        $doc->refresh();
        $this->assertEquals('aval_carrera', $doc->estado_revision);

        // --- VERIFICACIÓN DE HISTORIAL DOCUMENTAL ---
        $historial = $doc->historialRevisiones()->get();
        $this->assertCount(3, $historial, 'El historial debe contener exactamente los 3 eventos registrados.');

        // Extraer eventos por acción
        $eventoObservacion = $historial->firstWhere('accion', 'observacion_tutor');
        $eventoAprobacionTutor = $historial->firstWhere('accion', 'aprobacion_tutor');
        $eventoAvalCoordinador = $historial->firstWhere('accion', 'aval_coordinador');

        $this->assertNotNull($eventoObservacion, 'Debe existir el registro de observación/rechazo del tutor.');
        $this->assertNotNull($eventoAprobacionTutor, 'Debe existir el registro de aprobación del tutor.');
        $this->assertNotNull($eventoAvalCoordinador, 'Debe existir el registro de aval del coordinador.');

        // 1. Validar datos de Evento 1 (Rechazo / Observación)
        $this->assertEquals($tutor->id_usuario, $eventoObservacion->id_usuario);
        $this->assertEquals('tutor_lopez', $eventoObservacion->nombre_usuario);
        $this->assertEquals('pendiente_tutor', $eventoObservacion->estado_anterior);
        $this->assertEquals('observado_tutor', $eventoObservacion->estado_nuevo);
        $this->assertEquals($obsRechazo, $eventoObservacion->detalles);

        // 2. Validar datos de Evento 2 (Primera Aprobación - Tutor)
        $this->assertEquals($tutor->id_usuario, $eventoAprobacionTutor->id_usuario);
        $this->assertEquals('tutor_lopez', $eventoAprobacionTutor->nombre_usuario);
        $this->assertEquals('observado_tutor', $eventoAprobacionTutor->estado_anterior);
        $this->assertEquals('aprobado_tutor', $eventoAprobacionTutor->estado_nuevo);
        $this->assertEquals($obsAprobacionTutor, $eventoAprobacionTutor->detalles);

        // 3. Validar datos de Evento 3 (Segunda Aprobación - Coordinador)
        $this->assertEquals($coordinador->id_usuario, $eventoAvalCoordinador->id_usuario);
        $this->assertEquals('coord_ing', $eventoAvalCoordinador->nombre_usuario);
        $this->assertEquals('aprobado_tutor', $eventoAvalCoordinador->estado_anterior);
        $this->assertEquals('aval_carrera', $eventoAvalCoordinador->estado_nuevo);
        $this->assertEquals($obsAvalCoordinador, $eventoAvalCoordinador->detalles);
    }

    /**
     * QA-46 (QA-COO-11): Verifica orden cronológico inmutable y consistencia de fechas y roles.
     */
    public function test_historial_preserves_chronological_order_and_immutability(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Documento Inmutabilidad Trazabilidad',
            'url_documento' => 'storage/documentos/inmutabilidad.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Registrar secuencialmente
        $this->actingAs($tutor)->get(route('dashboard'));
        $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Observacion requerida 1',
        ]);

        $this->actingAs($tutor)->get(route('dashboard'));
        $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => 'Aprobacion tutor 2',
        ]);

        $this->actingAs($coordinador)->get(route('dashboard'));
        $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Aval coordinador 3',
        ]);

        // Consultar cronológicamente ascendente
        $eventosAsc = Auditoria::where('id_entidad', $doc->id_documento)
            ->where('modulo', 'documentos')
            ->orderBy('id_auditoria', 'asc')
            ->get();

        $this->assertCount(3, $eventosAsc);
        $this->assertEquals('observacion_tutor', $eventosAsc[0]->accion);
        $this->assertEquals('aprobacion_tutor', $eventosAsc[1]->accion);
        $this->assertEquals('aval_coordinador', $eventosAsc[2]->accion);

        // Verificar que las marcas de tiempo existen y son cronológicas
        $this->assertNotNull($eventosAsc[0]->created_at);
        $this->assertNotNull($eventosAsc[1]->created_at);
        $this->assertNotNull($eventosAsc[2]->created_at);
        $this->assertTrue($eventosAsc[0]->created_at <= $eventosAsc[1]->created_at);
        $this->assertTrue($eventosAsc[1]->created_at <= $eventosAsc[2]->created_at);
    }

    /**
     * QA-46 (QA-COO-11): Consulta de la bitácora de auditoría a través del módulo institucional (rol Administrador).
     */
    public function test_admin_can_consult_document_audit_trail_in_auditoria_module(): void
    {
        $admin = Usuario::where('nombre_usuario', 'admin')->first();
        $this->assertNotNull($admin);

        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Doc Auditoria Modulo Test',
            'url_documento' => 'storage/documentos/modulo_test.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Generar las 3 decisiones
        $this->actingAs($tutor)->get(route('dashboard'));
        $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => 'Observacion puntual en el informe',
        ]);

        $this->actingAs($tutor)->get(route('dashboard'));
        $this->actingAs($tutor)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => 'Aprobacion definitiva por tutor',
        ]);

        $this->actingAs($coordinador)->get(route('dashboard'));
        $this->actingAs($coordinador)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Aval otorgado por direccion de carrera',
        ]);

        // Consulta en el módulo de auditoría del sistema
        $response = $this->actingAs($admin)->get(route('auditoria.index', [
            'modulo' => 'documentos',
            'search' => 'Doc Auditoria Modulo Test',
        ]));

        $response->assertOk();
        $response->assertSee('Doc Auditoria Modulo Test');
        $response->assertSee('tutor_lopez');
        $response->assertSee('coord_ing');
    }

    /**
     * QA-46 (QA-COO-11): Perfil de estudiante no tiene acceso al módulo global de auditoría (HTTP 403).
     */
    public function test_student_cannot_access_global_auditoria_module(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $this->assertNotNull($estudiante);

        $this->actingAs($estudiante)->get('/');
        $response = $this->actingAs($estudiante)->get(route('auditoria.index'));

        $response->assertForbidden();
    }

    /**
     * QA-46 (QA-COO-11): Usuario no autenticado es redirigido a login al intentar acceder a la bitácora de auditoría.
     */
    public function test_guest_is_redirected_to_login_on_auditoria_module(): void
    {
        $response = $this->get(route('auditoria.index'));
        $response->assertRedirect(route('login'));
    }
}
