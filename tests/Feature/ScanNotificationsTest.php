<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanNotificationsTest extends TestCase
{
    use RefreshDatabase;

    // --- pago_pendiente (facturas ya vencida, ver invoices:mark-overdue) ---

    public function test_it_creates_a_pago_pendiente_alert_for_an_overdue_invoice(): void
    {
        $invoice = Invoice::factory()->vencida()->create();

        $this->artisan('notifications:scan');

        $this->assertDatabaseHas('alerts', [
            'type' => 'pago_pendiente',
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
        ]);
    }

    public function test_it_does_not_duplicate_pago_pendiente_while_the_previous_alert_is_unread(): void
    {
        $invoice = Invoice::factory()->vencida()->create();

        $this->artisan('notifications:scan');
        $this->artisan('notifications:scan');

        $this->assertSame(1, Alert::where('related_id', $invoice->id)->where('type', 'pago_pendiente')->count());
    }

    public function test_it_creates_a_new_pago_pendiente_alert_once_the_previous_one_was_read(): void
    {
        $invoice = Invoice::factory()->vencida()->create();

        $this->artisan('notifications:scan');
        Alert::where('related_id', $invoice->id)->where('type', 'pago_pendiente')->update(['read_at' => now()]);
        $this->artisan('notifications:scan');

        $this->assertSame(2, Alert::where('related_id', $invoice->id)->where('type', 'pago_pendiente')->count());
    }

    public function test_it_does_not_create_pago_pendiente_for_a_pendiente_invoice_not_yet_overdue(): void
    {
        $invoice = Invoice::factory()->pendiente()->create(['due_date' => now()->addWeek()]);

        $this->artisan('notifications:scan');

        // OJO: crear la factura también crea un Client vía factory, que
        // dispara su propio evento inmediato `cliente_nuevo` (ver
        // App\Observers\ClientObserver) — no confundir con lo que este test
        // verifica (que notifications:scan NO genera pago_pendiente para una
        // factura pendiente aún no vencida).
        $this->assertDatabaseMissing('alerts', ['related_id' => $invoice->id, 'type' => 'pago_pendiente']);
    }

    // --- proyecto_retrasado ---

    public function test_it_creates_a_proyecto_retrasado_alert_for_an_overdue_project(): void
    {
        $project = Project::factory()->atrasado()->create();
        Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

        $this->artisan('notifications:scan');

        $this->assertDatabaseHas('alerts', [
            'type' => 'proyecto_retrasado',
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
    }

    public function test_it_does_not_duplicate_proyecto_retrasado_while_unread(): void
    {
        $project = Project::factory()->atrasado()->create();
        Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

        $this->artisan('notifications:scan');
        $this->artisan('notifications:scan');

        $this->assertSame(1, Alert::where('related_id', $project->id)->where('type', 'proyecto_retrasado')->count());
    }

    public function test_it_creates_a_new_proyecto_retrasado_alert_once_the_previous_one_was_read(): void
    {
        $project = Project::factory()->atrasado()->create();
        Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

        $this->artisan('notifications:scan');
        Alert::where('related_id', $project->id)->where('type', 'proyecto_retrasado')->update(['read_at' => now()]);
        $this->artisan('notifications:scan');

        $this->assertSame(2, Alert::where('related_id', $project->id)->where('type', 'proyecto_retrasado')->count());
    }

    public function test_it_does_not_create_proyecto_retrasado_for_a_project_on_time(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addMonth()]);
        Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

        $this->artisan('notifications:scan');

        $this->assertDatabaseMissing('alerts', ['related_id' => $project->id, 'type' => 'proyecto_retrasado']);
    }

    // --- entrega_proxima ---

    public function test_it_creates_an_entrega_proxima_alert_for_a_project_due_within_7_days(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addDays(3), 'progress' => 50]);

        $this->artisan('notifications:scan');

        $this->assertDatabaseHas('alerts', [
            'type' => 'entrega_proxima',
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
    }

    public function test_it_does_not_create_entrega_proxima_for_a_project_due_date_beyond_7_days(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addDays(20), 'progress' => 50]);

        $this->artisan('notifications:scan');

        $this->assertDatabaseMissing('alerts', ['related_id' => $project->id, 'type' => 'entrega_proxima']);
    }

    public function test_it_does_not_create_entrega_proxima_for_a_project_already_completed(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addDays(2), 'progress' => 100]);

        $this->artisan('notifications:scan');

        $this->assertDatabaseMissing('alerts', ['related_id' => $project->id, 'type' => 'entrega_proxima']);
    }

    public function test_it_does_not_duplicate_entrega_proxima_while_unread(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addDays(3), 'progress' => 50]);

        $this->artisan('notifications:scan');
        $this->artisan('notifications:scan');

        $this->assertSame(1, Alert::where('related_id', $project->id)->where('type', 'entrega_proxima')->count());
    }

    public function test_it_creates_a_new_entrega_proxima_alert_once_the_previous_one_was_read(): void
    {
        $project = Project::factory()->create(['due_date' => now()->addDays(3), 'progress' => 50]);

        $this->artisan('notifications:scan');
        Alert::where('related_id', $project->id)->where('type', 'entrega_proxima')->update(['read_at' => now()]);
        $this->artisan('notifications:scan');

        $this->assertSame(2, Alert::where('related_id', $project->id)->where('type', 'entrega_proxima')->count());
    }
}
