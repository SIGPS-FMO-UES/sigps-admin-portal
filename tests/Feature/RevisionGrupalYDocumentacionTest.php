<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisionGrupalYDocumentacionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Interfaz del Docente Tutor.
     * Verifica renderizado del dashboard, proyectos tutelados, bandeja de dictamen y controles visuales.
     */
    public function test_demo_checklist_tutor_interface_rendering_and_elements(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        $doc = Documento::create([
            'nombre_documento' => 'Documento Demo Tutor F1',
            'url_documento' => 'storage/documentos/demo_tutor.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $response = $this->actingAs($tutor)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Panel de Seguimiento y Dictamen Técnico');
        $response->assertSee('Docente Tutor UES');
        $response->assertSee('Ing. Roberto López');
        $response->assertSee('#102');
        $response->assertSee('Documento Demo Tutor F1');
        $response->assertSee('Por Dictaminar');
        $response->assertSee('Dictamen');
    }

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Interfaz del Coordinador de Carrera.
     * Verifica supervisión académica, asignación/reasignación de tutores y bandeja de aval a UPS.
     */
    public function test_demo_checklist_coordinador_interface_rendering_and_elements(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $doc = Documento::create([
            'nombre_documento' => 'Doc Demo Listo Para Aval',
            'url_documento' => 'storage/documentos/demo_coord.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $response = $this->actingAs($coordinador)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Supervisión');
        $response->assertSee('Doc Demo Listo Para Aval');
        $response->assertSee('Emitir Aval');
        $response->assertSee('Docentes Tutores');
    }

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Interfaz de la Unidad de Proyección Social (UPS).
     * Verifica bandeja de expedientes para auditoría de sellos y alertas normativas reglamentarias.
     */
    public function test_demo_checklist_ups_interface_rendering_and_elements(): void
    {
        $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->first();
        $this->assertNotNull($coordUps);

        $doc = Documento::create([
            'nombre_documento' => 'Doc Demo Auditoria UPS',
            'url_documento' => 'storage/documentos/demo_ups.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aval_carrera',
        ]);

        $response = $this->actingAs($coordUps)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Operativo UPS');
        $response->assertSee('Doc Demo Auditoria UPS');
        $response->assertSee('RN-03');
        $response->assertSee('RN-04');
    }

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Interfaz de Auditoría y Trazabilidad del Sistema.
     * Verifica bitácora cronológica inmutable, selector de vista (timeline vs tabla) y filtros.
     */
    public function test_demo_checklist_admin_auditoria_interface_rendering(): void
    {
        $admin = Usuario::where('nombre_usuario', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get(route('auditoria.index'));

        $response->assertOk();
        $response->assertSee('Auditoría y Trazabilidad del Sistema');
        $response->assertSee('COO-E04 / COO-HU-11');
        $response->assertSee('btn-vista-timeline');
    }

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Interfaz del Portal Estudiantil.
     * Verifica consulta de proyecto asignado y módulo de historial de observaciones.
     */
    public function test_demo_checklist_estudiante_portal_interface_rendering(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $this->assertNotNull($estudiante);

        // Vista de mi proyecto
        $respProyecto = $this->actingAs($estudiante)->get(route('estudiante.proyecto'));
        $respProyecto->assertOk();
        $respProyecto->assertSee('Mi Trámite de Proyección Social');

        // Vista de observaciones
        $respObs = $this->actingAs($estudiante)->get(route('estudiante.observaciones'));
        $respObs->assertOk();
        $respObs->assertSee('Observaciones');
    }

    /**
     * QA-51 (QA-COO-16): Checklist de Demo - Pantalla pública de Inicio de Sesión.
     * Verifica formulario de acceso, campos de usuario/correo y contraseña, y token CSRF.
     */
    public function test_demo_checklist_login_interface_rendering(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Sistema de Proyección Social');
        $response->assertSee('Iniciar Sesión');
        $response->assertSee('name="login"', false);
        $response->assertSee('name="password"', false);
    }
}
