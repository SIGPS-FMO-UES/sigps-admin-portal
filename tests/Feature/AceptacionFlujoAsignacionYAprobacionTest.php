<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AceptacionFlujoAsignacionYAprobacionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-84 (QA-ACC-04): Aceptación - El Coordinador de Carrera valida la asignación formal
     * de un docente tutor al proyecto con retroalimentación visual inmediata y persistencia.
     */
    public function test_aceptacion_coordinador_valida_asignacion_de_tutor_con_feedback_y_persistencia(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();

        // Limpiar tutor previo si existiera para validar asignación limpia
        $proyecto->update(['tutor_id' => null]);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $proyecto->refresh();
        $this->assertEquals($tutor->id_usuario, $proyecto->tutor_id);

        // Validar que en el dashboard del coordinador se confirma la asignación del docente
        $respDashboard = $this->actingAs($coordinador)->get(route('dashboard'));
        $respDashboard->assertOk();
        $respDashboard->assertSee($tutor->nombre_completo);

        // Validar auditoría de la decisión
        $this->assertDatabaseHas('auditorias', [
            'modulo' => 'proyectos',
            'id_entidad' => $proyecto->id_proyecto,
            'accion' => 'asignacion_tutor',
        ]);
    }

    /**
     * QA-84 (QA-ACC-04): Aceptación - El Docente Tutor valida y emite dictamen técnico favorable
     * documentando su justificación técnica en el sistema.
     */
    public function test_aceptacion_tutor_valida_dictamen_tecnico_favorable_con_justificacion_documentada(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();
        $proyecto->update(['tutor_id' => $tutor->id_usuario]);

        $documento = Documento::create([
            'nombre_documento' => 'Plan de Trabajo y Cronograma de Actividades',
            'url_documento' => 'storage/documentos/plan_trabajo_aceptacion.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($documento->id_documento);

        // Tutor consulta su panel y visualiza el entregable pendiente
        $respBandeja = $this->actingAs($tutor)->get(route('dashboard'));
        $respBandeja->assertOk();
        $respBandeja->assertSee('Plan de Trabajo y Cronograma de Actividades');

        // Emisión de dictamen favorable documentado
        $justificacionTecnica = 'Se acepta la propuesta técnica y el cronograma tras validar la factibilidad metodológica.';
        $respDictamen = $this->actingAs($tutor)->post(route('tutor.dictamen', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => $justificacionTecnica,
        ]);

        $respDictamen->assertRedirect();
        $respDictamen->assertSessionHas('success');

        $documento->refresh();
        $this->assertEquals('aprobado_tutor', $documento->estado_revision);
        $this->assertEquals($justificacionTecnica, $documento->observaciones);
        $this->assertNotNull($documento->fecha_dictamen);

        // Registro de auditoría permanente
        $this->assertDatabaseHas('auditorias', [
            'modulo' => 'documentos',
            'id_entidad' => $documento->id_documento,
            'accion' => 'aprobacion_tutor',
        ]);
    }

    /**
     * QA-84 (QA-ACC-04): Aceptación - El Coordinador de Carrera emite el aval institucional
     * basándose en el dictamen previo del tutor y confirmando la aceptación del flujo.
     */
    public function test_aceptacion_coordinador_valida_aval_institucional_tras_dictamen_favorable_de_tutor(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();
        $proyecto->update(['tutor_id' => $tutor->id_usuario]);

        $documento = Documento::create([
            'nombre_documento' => 'Informe de Diagnóstico Comunitario',
            'url_documento' => 'storage/documentos/diagnostico_aceptacion.pdf',
            'tipo' => 'mitad_proyecto',
            'estado_revision' => 'aprobado_tutor',
            'observaciones' => 'Aprobado favorablemente por el tutor asignado.',
        ]);
        $proyecto->documentos()->attach($documento->id_documento);

        // Coordinador consulta su dashboard y visualiza el documento listo para aval
        $respDashboard = $this->actingAs($coordinador)->get(route('dashboard'));
        $respDashboard->assertOk();
        $respDashboard->assertSee('Informe de Diagnóstico Comunitario');

        // Emisión de Aval Académico
        $resolucionCoordinador = 'Aval Académico institucional otorgado de conformidad con la normativa docente.';
        $respAval = $this->actingAs($coordinador)->post(route('coordinador.aval', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => $resolucionCoordinador,
        ]);

        $respAval->assertRedirect();
        $respAval->assertSessionHas('success');

        $documento->refresh();
        $this->assertEquals('aval_carrera', $documento->estado_revision);
        $this->assertEquals($resolucionCoordinador, $documento->observaciones);

        // Validar trazabilidad en auditoría
        $this->assertDatabaseHas('auditorias', [
            'modulo' => 'documentos',
            'id_entidad' => $documento->id_documento,
            'accion' => 'aval_coordinador',
        ]);
    }

    /**
     * QA-84 (QA-ACC-04): Aceptación - Validación de regla de negocio: el tutor no puede devolver
     * un expediente sin ingresar observaciones técnicas obligatorias.
     */
    public function test_aceptacion_regla_negocio_devolucion_con_observaciones_obligatorias_por_tutor(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();
        $proyecto->update(['tutor_id' => $tutor->id_usuario]);

        $documento = Documento::create([
            'nombre_documento' => 'Propuesta de Intervención Social',
            'url_documento' => 'storage/documentos/propuesta_aceptacion.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($documento->id_documento);

        $this->actingAs($tutor)->get(route('dashboard'));

        // Intento 1: Rechazar sin observaciones (debe fallar la validación)
        $respSinObs = $this->actingAs($tutor)->post(route('tutor.dictamen', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => '',
        ]);
        $respSinObs->assertSessionHasErrors(['observaciones']);

        $documento->refresh();
        $this->assertEquals('pendiente_tutor', $documento->estado_revision);

        // Intento 2: Devolución justificada con observaciones formales
        $motivoSubsanacion = 'Se requiere replantear la matriz de beneficiarios y adjuntar firmas de la contraparte.';
        $respConObs = $this->actingAs($tutor)->post(route('tutor.dictamen', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'observar',
            'observaciones' => $motivoSubsanacion,
        ]);

        $respConObs->assertRedirect();
        $respConObs->assertSessionHas('warning');

        $documento->refresh();
        $this->assertEquals('observado_tutor', $documento->estado_revision);
        $this->assertEquals($motivoSubsanacion, $documento->motivo_rechazo);

        $this->assertDatabaseHas('auditorias', [
            'modulo' => 'documentos',
            'id_entidad' => $documento->id_documento,
            'accion' => 'observacion_tutor',
        ]);
    }

    /**
     * QA-84 (QA-ACC-04): Aceptación - Regla anti-bypass: el Coordinador no puede emitir Aval Académico
     * si el expediente no cuenta con aprobación previa del Docente Tutor.
     */
    public function test_aceptacion_regla_anti_bypass_coordinador_no_puede_avalar_sin_aprobacion_previa_de_tutor(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();
        $proyecto->update(['tutor_id' => $tutor->id_usuario]);

        $documentoPendiente = Documento::create([
            'nombre_documento' => 'Entregable en Evaluación Inicial',
            'url_documento' => 'storage/documentos/eval_inicial.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($documentoPendiente->id_documento);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento de forzar aval académico sin visto bueno del tutor
        $respBypass = $this->actingAs($coordinador)->post(route('coordinador.aval', $documentoPendiente->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Intento de aval sin dictamen de tutor',
        ]);

        $respBypass->assertRedirect();
        $respBypass->assertSessionHas('error');

        $documentoPendiente->refresh();
        $this->assertEquals('pendiente_tutor', $documentoPendiente->estado_revision);
    }

    /**
     * QA-84 (QA-ACC-04): Aceptación - Control de acceso y no repudio: roles de estudiante o anónimos
     * no pueden ejecutar decisiones de asignación de tutores ni dictámenes de coordinación o tutoría.
     */
    public function test_aceptacion_control_de_acceso_roles_no_autorizados_no_pueden_alterar_flujo(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->firstOrFail();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();

        $documento = Documento::create([
            'nombre_documento' => 'Expediente Confidencial de Prueba',
            'url_documento' => 'storage/documentos/prueba_seg.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($documento->id_documento);

        // Estudiante intenta asignar tutor
        $this->actingAs($estudiante)->get('/');
        $respAsignar = $this->actingAs($estudiante)->post(route('coordinador.asignarTutor', $proyecto->id_proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);
        $this->assertTrue(in_array($respAsignar->status(), [403, 302]));

        // Estudiante intenta dictaminar
        $respDictamen = $this->actingAs($estudiante)->post(route('tutor.dictamen', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
            'observaciones' => 'Aprobación no autorizada',
        ]);
        $this->assertTrue(in_array($respDictamen->status(), [403, 302]));

        // Estudiante intenta avalar
        $respAval = $this->actingAs($estudiante)->post(route('coordinador.aval', $documento->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
            'observaciones' => 'Aval no autorizado',
        ]);
        $this->assertTrue(in_array($respAval->status(), [403, 302]));
    }
}
