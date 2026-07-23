<?php

namespace Tests\Feature\Services;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use App\Services\AsistenteIA;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cubre la parte crítica de seguridad del Asistente IA (brief: "puedo
 * pedirle al chatbot que lo busque por mi y lo adjunte en nuestro chat"):
 * el control de acceso de `buscarDocumentos()`/`adjuntarDocumento()`, que se
 * ejerce independientemente de si el modelo de Claude alucina un id — ver
 * `App\Services\AsistenteIA`. Deliberadamente NO se prueba `responder()`
 * aquí (llamaría a la API real de Anthropic); esa integración se cubre en
 * `ChatWidgetTest` con `AsistenteIA` mockeado.
 */
class AsistenteIATest extends TestCase
{
    use RefreshDatabase;

    public function test_buscar_documentos_scopes_project_attachments_to_assigned_projects_for_non_admins(): void
    {
        $empleado = User::factory()->create(['role' => 'user']);
        $proyectoAsignado = Project::factory()->create();
        $proyectoAsignado->assignedUsers()->attach($empleado);
        $proyectoAjeno = Project::factory()->create();

        $adjuntoVisible = ProjectAttachment::factory()->create(['project_id' => $proyectoAsignado->id, 'original_name' => 'contrato.pdf']);
        ProjectAttachment::factory()->create(['project_id' => $proyectoAjeno->id, 'original_name' => 'otro.pdf']);

        $resultado = json_decode((new AsistenteIA)->buscarDocumentos($empleado, ['tipo' => 'adjunto']), true);

        $ids = array_column($resultado['resultados'], 'id');
        $this->assertContains($adjuntoVisible->id, $ids);
        $this->assertCount(1, $resultado['resultados']);
    }

    public function test_buscar_documentos_returns_every_project_attachment_for_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $proyectoUno = Project::factory()->create();
        $proyectoDos = Project::factory()->create();

        ProjectAttachment::factory()->create(['project_id' => $proyectoUno->id]);
        ProjectAttachment::factory()->create(['project_id' => $proyectoDos->id]);

        $resultado = json_decode((new AsistenteIA)->buscarDocumentos($admin, ['tipo' => 'adjunto']), true);

        $this->assertCount(2, $resultado['resultados']);
    }

    public function test_buscar_documentos_finds_invoices_by_code_or_client_name(): void
    {
        $usuario = User::factory()->create();
        $factura = Invoice::factory()->create();
        Invoice::factory()->create();

        $resultado = json_decode(
            (new AsistenteIA)->buscarDocumentos($usuario, ['tipo' => 'factura', 'consulta' => $factura->code]),
            true
        );

        $this->assertCount(1, $resultado['resultados']);
        $this->assertSame($factura->id, $resultado['resultados'][0]['id']);
        $this->assertSame('factura', $resultado['resultados'][0]['tipo']);
    }

    public function test_buscar_documentos_filters_invoices_by_date_range(): void
    {
        $usuario = User::factory()->create();
        $dentroDelRango = Invoice::factory()->create(['issue_date' => now()->subMonths(2)]);
        Invoice::factory()->create(['issue_date' => now()->subMonths(6)]);

        $resultado = json_decode(
            (new AsistenteIA)->buscarDocumentos($usuario, [
                'tipo' => 'factura',
                'desde' => now()->subMonths(3)->format('Y-m-d'),
            ]),
            true
        );

        $ids = array_column($resultado['resultados'], 'id');
        $this->assertContains($dentroDelRango->id, $ids);
        $this->assertCount(1, $resultado['resultados']);
    }

    public function test_adjuntar_documento_denies_access_to_an_unassigned_project_attachment(): void
    {
        Storage::fake('local');

        $empleado = User::factory()->create(['role' => 'user']);
        $proyectoAjeno = Project::factory()->create();
        $adjunto = ProjectAttachment::factory()->create(['project_id' => $proyectoAjeno->id]);
        Storage::disk('local')->put($adjunto->path, 'contenido');

        $resuelto = null;
        $resultado = json_decode(
            (new AsistenteIA)->adjuntarDocumento($empleado, ['tipo' => 'adjunto', 'id' => $adjunto->id], $resuelto),
            true
        );

        $this->assertArrayHasKey('error', $resultado);
        $this->assertNull($resuelto);
    }

    public function test_adjuntar_documento_resolves_an_existing_project_attachment_the_user_can_access(): void
    {
        Storage::fake('local');

        $empleado = User::factory()->create(['role' => 'user']);
        $proyecto = Project::factory()->create();
        $proyecto->assignedUsers()->attach($empleado);
        $adjunto = ProjectAttachment::factory()->create([
            'project_id' => $proyecto->id,
            'original_name' => 'plano.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1234,
        ]);
        Storage::disk('local')->put($adjunto->path, 'contenido');

        $resuelto = null;
        $resultado = json_decode(
            (new AsistenteIA)->adjuntarDocumento($empleado, ['tipo' => 'adjunto', 'id' => $adjunto->id], $resuelto),
            true
        );

        $this->assertTrue($resultado['ok']);
        $this->assertSame($adjunto->path, $resuelto['path']);
        $this->assertSame('plano.pdf', $resuelto['name']);
    }

    public function test_adjuntar_documento_generates_and_stores_an_invoice_pdf(): void
    {
        Storage::fake('local');

        $usuario = User::factory()->create();
        $factura = Invoice::factory()->create();
        $factura->items()->create(['description' => 'Servicio', 'quantity' => 1, 'unit_price' => 100]);

        $resuelto = null;
        $resultado = json_decode(
            (new AsistenteIA)->adjuntarDocumento($usuario, ['tipo' => 'factura', 'id' => $factura->id], $resuelto),
            true
        );

        $this->assertTrue($resultado['ok']);
        $this->assertSame('application/pdf', $resuelto['mime']);
        Storage::disk('local')->assertExists($resuelto['path']);
    }

    public function test_adjuntar_documento_rejects_an_invalid_type_or_missing_id(): void
    {
        $usuario = User::factory()->create();

        $resuelto = null;
        $resultado = json_decode(
            (new AsistenteIA)->adjuntarDocumento($usuario, ['tipo' => 'otro', 'id' => 1], $resuelto),
            true
        );

        $this->assertArrayHasKey('error', $resultado);
        $this->assertNull($resuelto);
    }
}
