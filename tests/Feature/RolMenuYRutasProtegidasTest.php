<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolMenuYRutasProtegidasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-37 (QA-COO-02): Menús de frontend visibles y ocultos para Docente Tutor.
     */
    public function test_docente_tutor_sidebar_shows_authorized_menus_and_hides_unauthorized_menus(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $response = $this->actingAs($tutor)->get('/dashboard');
        $response->assertStatus(200);

        // Menús autorizados visibles para Docente Tutor
        $response->assertSee('Tutoría');
        $response->assertSee('Mis Estudiantes');
        $response->assertSee('Revisión Documental');
        $response->assertSee('Mis Proyectos');

        // Menús restringidos que deben permanecer ocultos
        $response->assertDontSee('Docentes Tutores');
        $response->assertDontSee('Usuarios y Roles');
        $response->assertDontSee('Auditoría');
        $response->assertDontSee('Mi Avance');
        $response->assertDontSee('Subir Documento');
    }

    /**
     * QA-37 (QA-COO-02): Menús de frontend visibles y ocultos para Coordinador de Carrera.
     */
    public function test_coordinador_carrera_sidebar_shows_authorized_menus_and_hides_unauthorized_menus(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $response = $this->actingAs($coordinador)->get('/dashboard');
        $response->assertStatus(200);

        // Menús autorizados para Coordinador de Carrera
        $response->assertSee('Supervisión');
        $response->assertSee('Estudiantes');
        $response->assertSee('Certificados y Documentos');
        $response->assertSee('Proyectos');
        $response->assertSee('Docentes Tutores');

        // Menús restringidos ocultos
        $response->assertDontSee('Usuarios y Roles');
        $response->assertDontSee('Auditoría');
        $response->assertDontSee('Mi Avance');
        $response->assertDontSee('Subir Documento');
    }

    /**
     * QA-37 (QA-COO-02): Menús de frontend visibles para el Administrador General.
     */
    public function test_administrador_sidebar_shows_all_administrative_menus(): void
    {
        $admin = Usuario::where('nombre_usuario', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Dashboard');
        $response->assertSee('Estudiantes');
        $response->assertSee('Certificados y Documentos');
        $response->assertSee('Proyectos');
        $response->assertSee('Docentes Tutores');
        $response->assertSee('Usuarios y Roles');
        $response->assertSee('Auditoría');
    }

    /**
     * QA-37 (QA-COO-02): Backend bloquea con HTTP 403 URIs ajenas intentadas por Docente Tutor.
     */
    public function test_docente_tutor_backend_blocks_unauthorized_protected_routes(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        // Intento directo a gestión de usuarios (restringido a gestión de usuarios)
        $respUsuarios = $this->actingAs($tutor)->get('/usuarios');
        $respUsuarios->assertStatus(403);
        $respUsuarios->assertDontSee('Listado General de Usuarios');

        // Intento directo a módulo de auditoría (exclusivo Administrador)
        $respAuditoria = $this->actingAs($tutor)->get('/auditoria');
        $respAuditoria->assertStatus(403);
        $respAuditoria->assertDontSee('Auditoría del Sistema');

        // Intento directo a administración de tutores (requiere asignar_tutor)
        $respTutores = $this->actingAs($tutor)->get('/tutores');
        $respTutores->assertStatus(403);
        $respTutores->assertDontSee('Docentes Tutores');
    }

    /**
     * QA-37 (QA-COO-02): Backend bloquea con HTTP 403 URIs ajenas intentadas por Coordinador de Carrera.
     */
    public function test_coordinador_carrera_backend_blocks_unauthorized_protected_routes(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        // Intento directo a gestión de usuarios (restringido a Administrador)
        $respUsuarios = $this->actingAs($coordinador)->get('/usuarios');
        $respUsuarios->assertStatus(403);
        $respUsuarios->assertDontSee('Listado General de Usuarios');

        // Intento directo a auditoría del sistema (exclusivo Administrador)
        $respAuditoria = $this->actingAs($coordinador)->get('/auditoria');
        $respAuditoria->assertStatus(403);
        $respAuditoria->assertDontSee('Auditoría del Sistema');
    }

    /**
     * QA-37 (QA-COO-02): Invitado no autenticado es redirigido a login al intentar cualquier URI protegida.
     */
    public function test_unauthenticated_guest_is_redirected_to_login_for_all_role_protected_routes(): void
    {
        $protectedRoutes = [
            '/dashboard',
            '/usuarios',
            '/auditoria',
            '/tutores',
            '/proyectos',
            '/certificados',
            '/estudiantes',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/');
        }
    }
}
