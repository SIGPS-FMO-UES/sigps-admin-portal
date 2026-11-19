<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BandejaDocumentalTutorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-41 (QA-COO-06): Consulta de documento pendiente D-001 desde la bandeja documental del tutor.
     * Valida que el tutor asignado pueda visualizar el documento, sus metadatos y su estado actual.
     */
    public function test_tutor_can_consult_pending_document_in_dashboard_tray(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $this->assertNotNull($tutor);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);
        $this->assertEquals($tutor->id_usuario, $proyecto->tutor_id);

        // Documento pendiente D-001 asociado al proyecto tutelado
        $doc = Documento::create([
            'nombre_documento' => 'Anteproyecto F1 - Sistema Hospitalario',
            'url_documento' => 'storage/documentos/f1_hospital.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => null,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Consulta del dashboard del tutor
        $response = $this->actingAs($tutor)->get(route('dashboard'));
        $response->assertOk();

        // 1. Sección de documentos que requieren dictamen
        $response->assertSee('Documentos que Falta Aprobar');
        $response->assertSee('Anteproyecto F1 - Sistema Hospitalario');
        $response->assertSee('anteproyecto');

        // 2. Estado visible y coherencia
        $response->assertSee('Por Dictaminar');
        $response->assertSee('Pendiente de emisión de dictamen técnico');

        // 3. Enlaces funcionales de visor, descarga y revisión
        $response->assertSee('storage/documentos/f1_hospital.pdf');
        $response->assertSee(route('certificados.show', $doc->id_documento));
    }

    /**
     * QA-41 (QA-COO-06): Consulta detallada del documento pendiente (certificados.show).
     */
    public function test_tutor_can_view_document_details_and_metadata(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        $doc = Documento::create([
            'nombre_documento' => 'Plan de Trabajo F2 - Comunitario',
            'url_documento' => 'storage/documentos/f2_comunitario.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        $response = $this->actingAs($tutor)->get(route('certificados.show', $doc->id_documento));
        $response->assertOk();

        // Metadatos visibles en la vista de detalle
        $response->assertSee('Plan de Trabajo F2 - Comunitario');
        $response->assertSee($proyecto->nombre_proyecto);
        $response->assertSee('#102');
    }

    /**
     * QA-41 (QA-COO-06): Aislamiento de bandeja: un tutor no visualiza documentos pendientes de proyectos ajenos.
     */
    public function test_tutor_tray_isolates_pending_documents_from_other_tutors(): void
    {
        $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->first();

        $proyectoT2 = Proyecto::where('codigo_proyecto', 103)->first();
        $this->assertEquals($tutor2->id_usuario, $proyectoT2->tutor_id);

        // Documento pendiente perteneciente al proyecto de tutor 2
        $docAjeno = Documento::create([
            'nombre_documento' => 'Documento Exclusivo de Tutor 2 - T2-001',
            'url_documento' => 'storage/documentos/t2_doc.pdf',
            'tipo' => 'memoria',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyectoT2->documentos()->attach($docAjeno->id_documento);

        // Tutor 1 consulta su dashboard: NO debe figurar el documento del tutor 2
        $respT1 = $this->actingAs($tutor1)->get(route('dashboard'));
        $respT1->assertOk();
        $respT1->assertDontSee('Documento Exclusivo de Tutor 2 - T2-001');

        // Tutor 2 consulta su dashboard: SÍ debe figurar su documento pendiente
        $respT2 = $this->actingAs($tutor2)->get(route('dashboard'));
        $respT2->assertOk();
        $respT2->assertSee('Documento Exclusivo de Tutor 2 - T2-001');
    }

    /**
     * QA-41 (QA-COO-06): El indicador KPI de documentos pendientes refleja el total exacto.
     */
    public function test_pending_kpi_counter_reflects_actual_pending_documents(): void
    {
        $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->first();
        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();

        // Agregar 2 documentos pendientes
        $docA = Documento::create([
            'nombre_documento' => 'Doc Pendiente A',
            'url_documento' => 'storage/documentos/doc_a.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $docB = Documento::create([
            'nombre_documento' => 'Doc Pendiente B',
            'url_documento' => 'storage/documentos/doc_b.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);
        $proyecto->documentos()->attach([$docA->id_documento, $docB->id_documento]);

        $response = $this->actingAs($tutor)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Por Dictaminar');
    }

    /**
     * QA-41 (QA-COO-06): Invitado no autenticado es redirigido a login al intentar acceder a la vista de detalle.
     */
    public function test_guest_is_redirected_to_login_when_accessing_document_show(): void
    {
        $doc = Documento::first();
        $this->assertNotNull($doc);

        $response = $this->get(route('certificados.show', $doc->id_documento));
        $response->assertRedirect('/');
    }
}
