<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReasignacionTutorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-39 (QA-COO-04): Reasignación de tutor T-001 a T-002 conservando el historial.
     * Valida que el proyecto quede asignado al nuevo tutor y se registre la trazabilidad completa.
     */
    public function test_coordinador_carrera_can_reassign_tutor_preserving_history(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        // Proyecto 102 tiene asignado inicialmente a tutor_lopez (T-001)
        $tutorPrevio = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutorPrevio);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);
        $this->assertEquals($tutorPrevio->id_usuario, $proyecto->tutor_id);

        // Nuevo tutor T-002: tutor_rodriguez (Dra. María Rodríguez)
        $tutorNuevo = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $this->assertNotNull($tutorNuevo);
        $this->assertNotEquals($tutorPrevio->id_usuario, $tutorNuevo->id_usuario);

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Realizar reasignación
        $response = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutorNuevo->id_usuario,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 1. Verificar que el proyecto ahora pertenezca al nuevo tutor
        $proyecto->refresh();
        $this->assertEquals($tutorNuevo->id_usuario, $proyecto->tutor_id);
        $this->assertEquals('Dra. María Rodríguez', $proyecto->tutor->nombre_completo);

        // 2. Verificar registro de auditoría con la acción 'reasignacion_tutor' y conservación del tutor anterior
        $auditoria = Auditoria::where('id_entidad', $proyecto->id_proyecto)
            ->where('tipo_entidad', 'Proyecto')
            ->where('accion', 'reasignacion_tutor')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('proyectos', $auditoria->modulo);
        $this->assertEquals($coordinador->id_usuario, $auditoria->id_usuario);

        // Validar que los detalles incluyan tanto al tutor anterior como al nuevo
        $this->assertStringContainsString('Tutor anterior: Ing. Roberto López', $auditoria->detalles);
        $this->assertStringContainsString('Nuevo tutor: Dra. María Rodríguez', $auditoria->detalles);

        // Validar metadatos estructurados
        $this->assertEquals($tutorPrevio->id_usuario, $auditoria->metadatos['tutor_anterior_id']);
        $this->assertEquals('Ing. Roberto López', $auditoria->metadatos['tutor_anterior_nombre']);
        $this->assertEquals($tutorNuevo->id_usuario, $auditoria->metadatos['nuevo_tutor_id']);
        $this->assertEquals('Dra. María Rodríguez', $auditoria->metadatos['nuevo_tutor_nombre']);
        $this->assertEquals(102, $auditoria->metadatos['codigo_proyecto']);
    }

    /**
     * QA-39 (QA-COO-04): El proyecto reasignado se traslada a la bandeja del nuevo tutor
     * y el tutor previo deja de tenerlo en su tutela activa.
     */
    public function test_reassigned_project_visibility_updates_between_tutors(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $tutorPrevio = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutorNuevo = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Reasignar proyecto 102 a tutor_rodriguez
        $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutorNuevo->id_usuario,
        ]);

        // Consulta de dashboard del nuevo tutor (tutor_rodriguez): debe figurar el proyecto
        $respNuevoTutor = $this->actingAs($tutorNuevo)->get(route('dashboard'));
        $respNuevoTutor->assertOk();
        $respNuevoTutor->assertSee('#102');

        // Consulta de dashboard del tutor anterior (tutor_lopez): ya no debe tener el proyecto 102
        $respPrevioTutor = $this->actingAs($tutorPrevio)->get(route('dashboard'));
        $respPrevioTutor->assertOk();
        $respPrevioTutor->assertDontSee('#102');
    }

    /**
     * QA-39 (QA-COO-04): La interfaz de supervisión del coordinador refleja al nuevo tutor responsable.
     */
    public function test_coordinador_dashboard_shows_updated_responsible_tutor(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $tutorNuevo = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $this->actingAs($coordinador)->get(route('dashboard'));

        $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutorNuevo->id_usuario,
        ]);

        $dashResp = $this->actingAs($coordinador)->get(route('dashboard'));
        $dashResp->assertOk();
        $dashResp->assertSee('Dra. María Rodríguez');
    }

    /**
     * QA-39 (QA-COO-04): Estudiante sin permiso no puede reasignar tutores.
     */
    public function test_estudiante_cannot_reassign_tutors(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $tutorNuevo = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $this->actingAs($estudiante)->get('/');

        // Estudiante recibe 403 Forbidden
        $respEstudiante = $this->actingAs($estudiante)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutorNuevo->id_usuario,
        ]);
        $respEstudiante->assertStatus(403);
    }

    /**
     * QA-39 (QA-COO-04): Usuario no autenticado es redirigido a login al intentar reasignar.
     */
    public function test_guest_cannot_reassign_tutors(): void
    {
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $tutorNuevo = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $this->get('/');
        $respGuest = $this->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutorNuevo->id_usuario,
        ]);
        $respGuest->assertRedirect('/');
    }
}
