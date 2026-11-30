<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguridadUrlDirectaDocumentoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * QA-50 (QA-COO-15): Seguridad por URL directa (pegar URL de documento ajeno).
     * Un estudiante que intenta acceder directamente a la URL de un documento administrativo
     * recibe HTTP 403 Forbidden y la respuesta no filtra datos sensibles ni metadatos.
     */
    public function test_estudiante_direct_url_access_to_document_is_forbidden_without_data_leakage(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $this->assertNotNull($estudiante);

        $proyecto = Proyecto::where('codigo_proyecto', 102)->first();
        $this->assertNotNull($proyecto);

        $nombreConfidencial = 'Expediente Confidencial de Grado Proyecto #102';
        $archivoPdf = 'storage/documentos/expediente_privado_p102.pdf';
        $observacionesPrivadas = 'Dictamen reservado con evaluacion de calificaciones y estado de auditoria interna.';

        $doc = Documento::create([
            'nombre_documento' => $nombreConfidencial,
            'url_documento' => $archivoPdf,
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
            'observaciones' => $observacionesPrivadas,
        ]);
        $proyecto->documentos()->attach($doc->id_documento);

        // Intento de acceso directo por URL a la vista de detalle
        $response = $this->actingAs($estudiante)->get(route('certificados.show', $doc->id_documento));

        $response->assertStatus(403);

        // Verificación estricta de no filtración de datos sensibles en el payload de error
        $response->assertDontSee($nombreConfidencial);
        $response->assertDontSee('expediente_privado_p102.pdf');
        $response->assertDontSee($observacionesPrivadas);
        $response->assertDontSee('Ing. Roberto López');
    }

    /**
     * QA-50 (QA-COO-15): Intento de acceso directo por URL a la edición de un documento ajeno.
     * Deniega el acceso con 403 Forbidden sin exponer campos de formulario ni datos.
     */
    public function test_estudiante_direct_url_edit_to_document_is_forbidden_without_leakage(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Documento Administrativo Restringido Edicion',
            'url_documento' => 'storage/documentos/doc_admin_edit.pdf',
            'tipo' => 'memoria',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $response = $this->actingAs($estudiante)->get(route('certificados.edit', $doc->id_documento));

        $response->assertStatus(403);
        $response->assertDontSee('Documento Administrativo Restringido Edicion');
        $response->assertDontSee('doc_admin_edit.pdf');
    }

    /**
     * QA-50 (QA-COO-15): Intento de acceso directo por URL de usuario no autenticado (invitado).
     * Redirige al formulario de inicio de sesión sin exponer información del recurso solicitado.
     */
    public function test_guest_direct_url_access_to_document_is_redirected_to_login_without_leakage(): void
    {
        $doc = Documento::create([
            'nombre_documento' => 'Expediente Protegido Invitados',
            'url_documento' => 'storage/documentos/protegido_guest.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'aprobado_tutor',
        ]);

        $response = $this->get(route('certificados.show', $doc->id_documento));

        $response->assertRedirect(route('login'));

        // Al seguir la redirección al login, no debe existir fuga de datos del documento
        $loginPage = $this->get(route('login'));
        $loginPage->assertDontSee('Expediente Protegido Invitados');
        $loginPage->assertDontSee('protegido_guest.pdf');
    }

    /**
     * QA-50 (QA-COO-15): Intento directo de enviar peticiones POST/PUT sobre endpoints de documento ajeno.
     * Las acciones de dictamen y aval son rechazadas con HTTP 403 y el documento permanece intacto.
     */
    public function test_estudiante_direct_post_action_on_document_is_forbidden(): void
    {
        $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->first();
        $doc = Documento::create([
            'nombre_documento' => 'Documento Blanco de Peticion Directa',
            'url_documento' => 'storage/documentos/blanco_directo.pdf',
            'tipo' => 'anteproyecto',
            'estado_revision' => 'pendiente_tutor',
        ]);

        $this->actingAs($estudiante)->get('/');

        // 1. Intento directo a dictamen de tutor
        $respTutor = $this->actingAs($estudiante)->post(route('tutor.dictamen', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aprobar',
        ]);
        $respTutor->assertForbidden();

        // 2. Intento directo a aval de coordinador
        $respCoord = $this->actingAs($estudiante)->post(route('coordinador.aval', $doc->id_documento), [
            '_token' => session('_token'),
            'accion' => 'aval',
        ]);
        $respCoord->assertForbidden();

        // El documento debe permanecer intacto
        $doc->refresh();
        $this->assertEquals('pendiente_tutor', $doc->estado_revision);
        $this->assertNull($doc->fecha_dictamen);
    }

    /**
     * QA-50 (QA-COO-15): Acceso a identificador de documento inexistente por URL directa devuelve 404 Not Found.
     * Garantiza que no se produzcan excepciones internas no controladas ni filtración de trazas.
     */
    public function test_direct_url_to_nonexistent_document_returns_404_without_internal_leakage(): void
    {
        $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->first();
        $this->assertNotNull($coordinador);

        $response = $this->actingAs($coordinador)->get('/certificados/999999');

        $response->assertNotFound();
        $response->assertDontSee('SQLSTATE');
        $response->assertDontSee('QueryException');
    }
}
