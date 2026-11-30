<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsignacionTutorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-38 (QA-COO-03): Asignación de tutor a proyecto por el Coordinador de Carrera.
     * Valida que se registre la asignación, el tutor responsable y el evento de auditoría.
     */
    public function test_coordinador_carrera_can_assign_tutor_to_project(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        // Proyecto 101 inicia sin tutor asignado (tutor_id null)
        $proyecto = Proyecto::where('codigo_proyecto', 101)->first();
        $this->assertNotNull($proyecto);
        $this->assertNull($proyecto->tutor_id);

        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $this->actingAs($coordinador)->get(route('dashboard'));

        $response = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verificar en base de datos la asignación del tutor
        $proyecto->refresh();
        $this->assertEquals($tutor->id_usuario, $proyecto->tutor_id);
        $this->assertEquals('Ing. Roberto López', $proyecto->tutor->nombre_completo);

        // Verificar registro de auditoría con responsable y metadatos
        $auditoria = Auditoria::where('id_entidad', $proyecto->id_proyecto)
            ->where('tipo_entidad', 'Proyecto')
            ->where('accion', 'asignacion_tutor')
            ->latest('id_auditoria')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('proyectos', $auditoria->modulo);
        $this->assertStringContainsString('Ing. Roberto López', $auditoria->detalles);
        $this->assertEquals($coordinador->id_usuario, $auditoria->id_usuario);

        // Verificar que en el dashboard del coordinador se muestre el tutor responsable
        $dashResponse = $this->actingAs($coordinador)->get(route('dashboard'));
        $dashResponse->assertOk();
        $dashResponse->assertSee('Ing. Roberto López');
    }

    /**
     * QA-38 (QA-COO-03): El proyecto asignado es visible en el dashboard del Docente Tutor.
     */
    public function test_assigned_project_appears_in_tutor_dashboard(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 101)->first();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Asignación previa por el coordinador
        $responseAsignar = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);
        $responseAsignar->assertRedirect();

        // Consulta de proyectos desde la sesión del tutor
        $responseTutor = $this->actingAs($tutor)->get(route('dashboard'));
        $responseTutor->assertOk();
        $responseTutor->assertSee('#101');
        $responseTutor->assertSee('Digitalización de Archivo Histórico Municipal');
    }

    /**
     * QA-38 (QA-COO-03): Validación de campos obligatorios al intentar asignar tutor.
     */
    public function test_assignment_fails_if_tutor_id_is_missing_or_invalid(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 101)->first();

        $this->actingAs($coordinador)->get(route('dashboard'));

        // Intento 1: Sin tutor_id
        $respVacio = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => '',
        ]);
        $respVacio->assertSessionHasErrors('tutor_id');

        // Intento 2: Con tutor_id inexistente
        $respInvalido = $this->actingAs($coordinador)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => 999999,
        ]);
        $respInvalido->assertSessionHasErrors('tutor_id');
    }

    /**
     * QA-38 (QA-COO-03): Estudiante sin permiso no puede asignar tutores.
     */
    public function test_estudiante_cannot_assign_tutors(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $this->assertNotNull($estudiante);
        $proyecto = Proyecto::where('codigo_proyecto', 101)->first();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();

        $this->actingAs($estudiante)->get('/');

        // Intento por estudiante (sin permiso) -> HTTP 403
        $respEstudiante = $this->actingAs($estudiante)->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);
        $respEstudiante->assertStatus(403);
    }

    /**
     * QA-38 (QA-COO-03): Invitado no autenticado es redirigido a login al intentar asignar tutores.
     */
    public function test_guest_is_redirected_to_login_when_assigning_tutors(): void
    {
        $proyecto = Proyecto::where('codigo_proyecto', 101)->first();
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();

        $this->get('/');
        $respGuest = $this->post(route('coordinador.asignarTutor', $proyecto), [
            '_token' => session('_token'),
            'tutor_id' => $tutor->id_usuario,
        ]);
        $respGuest->assertRedirect('/');
    }
}
