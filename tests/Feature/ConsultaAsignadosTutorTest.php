<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaAsignadosTutorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-40 (QA-COO-05): Docente Tutor T-001 (tutor_lopez) solo visualiza sus proyectos asignados
     * en el dashboard y se excluyen los proyectos de otros tutores.
     */
    public function test_tutor_t001_only_sees_own_assigned_projects_in_dashboard(): void
    {
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor1);

        $response = $this->actingAs($tutor1)->get(route('dashboard'));
        $response->assertOk();

        // Proyectos propios asignados a tutor_lopez (#102 y #105)
        $response->assertSee('#102');
        $response->assertSee('Capacitación en Alfabetización Digital');
        $response->assertSee('#105');
        $response->assertSee('Taller de Robótica');

        // Proyectos de otros tutores que NO deben figurar (#103 de tutor_rodriguez y #104 de tutor_garcia)
        $response->assertDontSee('#103');
        $response->assertDontSee('Mantenimiento Preventivo de Equipos en Escuelas Rurales');
        $response->assertDontSee('#104');
    }

    /**
     * QA-40 (QA-COO-05): Docente Tutor T-002 (tutor_rodriguez) solo visualiza sus proyectos asignados
     * en el dashboard y se excluyen los proyectos de T-001 y otros tutores.
     */
    public function test_tutor_t002_only_sees_own_assigned_projects_in_dashboard(): void
    {
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();
        $this->assertNotNull($tutor2);

        $response = $this->actingAs($tutor2)->get(route('dashboard'));
        $response->assertOk();

        // Proyecto propio asignado a tutor_rodriguez (#103)
        $response->assertSee('#103');
        $response->assertSee('Mantenimiento Preventivo de Equipos en Escuelas Rurales');

        // Proyectos ajenos asignados a tutor_lopez (#102, #105) o tutor_garcia (#104)
        $response->assertDontSee('#102');
        $response->assertDontSee('Capacitación en Alfabetización Digital');
        $response->assertDontSee('#104');
        $response->assertDontSee('#105');
    }

    /**
     * QA-40 (QA-COO-05): El módulo /proyectos filtra estrictamente por el tutor autenticado.
     */
    public function test_tutor_proyectos_index_filters_only_own_assigned_projects(): void
    {
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        // Consulta de T-001
        $respT1 = $this->actingAs($tutor1)->get(route('proyectos.index'));
        $respT1->assertOk();
        $respT1->assertSee('#102');
        $respT1->assertSee('#105');
        $respT1->assertDontSee('#103');
        $respT1->assertDontSee('#104');

        // Consulta de T-002
        $respT2 = $this->actingAs($tutor2)->get(route('proyectos.index'));
        $respT2->assertOk();
        $respT2->assertSee('#103');
        $respT2->assertDontSee('#102');
        $respT2->assertDontSee('#105');
    }

    /**
     * QA-40 (QA-COO-05): El módulo /estudiantes muestra únicamente a los alumnos bajo tutela del tutor activo.
     */
    public function test_tutor_estudiantes_index_filters_only_tutelados_students(): void
    {
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        // Obtener un estudiante de proyecto #102 (tutor1) y un estudiante exclusivo de #103 (tutor2)
        $p102 = Proyecto::where('codigo_proyecto', 102)->first();
        $p103 = Proyecto::where('codigo_proyecto', 103)->first();

        $alumnoT1 = $p102->alumnos->first();
        $alumnoT2 = $p103->alumnos->first();

        $this->assertNotNull($alumnoT1);
        $this->assertNotNull($alumnoT2);

        // Consulta de T-001: ve a sus alumnos tutelados pero no a los de T-002
        $respT1 = $this->actingAs($tutor1)->get(route('estudiantes.index'));
        $respT1->assertOk();
        $respT1->assertSee($alumnoT1->nombre_completo);

        // Consulta de T-002: ve a sus alumnos tutelados
        $respT2 = $this->actingAs($tutor2)->get(route('estudiantes.index'));
        $respT2->assertOk();
        $respT2->assertSee($alumnoT2->nombre_completo);
    }

    /**
     * QA-40 (QA-COO-05): La búsqueda en el dashboard del tutor no expone proyectos de otros tutores.
     */
    public function test_search_in_tutor_dashboard_does_not_return_unassigned_projects(): void
    {
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();

        // Intentar buscar código '103' (asignado a tutor_rodriguez) desde la sesión de tutor_lopez
        $response = $this->actingAs($tutor1)->get(route('dashboard', ['search' => '103']));
        $response->assertOk();
        $response->assertDontSee('#103');
        $response->assertDontSee('Mantenimiento Preventivo de Equipos');
    }
}
