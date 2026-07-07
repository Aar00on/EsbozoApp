<?php

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Console\Scheduling\Schedule;

/**
 * `invoices:mark-overdue`: marca `vencida` las facturas `pendiente` cuyo
 * `due_date` ya pasó. Registrado a diario en el scheduler (routes/console.php).
 */
test('marca vencida una factura pendiente con due_date en el pasado', function () {
    $client = Client::factory()->create();
    $invoice = Invoice::factory()->pendiente()->create([
        'client_id' => $client->id,
        'due_date' => now()->subDays(3),
    ]);

    $this->artisan('invoices:mark-overdue')->assertExitCode(0);

    expect($invoice->fresh()->status)->toBe('vencida');
});

test('no toca una factura pendiente con due_date futura', function () {
    $client = Client::factory()->create();
    $invoice = Invoice::factory()->pendiente()->create([
        'client_id' => $client->id,
        'due_date' => now()->addDays(5),
    ]);

    $this->artisan('invoices:mark-overdue');

    expect($invoice->fresh()->status)->toBe('pendiente');
});

test('no toca una factura pendiente sin due_date', function () {
    $client = Client::factory()->create();
    $invoice = Invoice::factory()->pendiente()->create([
        'client_id' => $client->id,
        'due_date' => null,
    ]);

    $this->artisan('invoices:mark-overdue');

    expect($invoice->fresh()->status)->toBe('pendiente');
});

test('no toca facturas que no estén pendiente (pagada, vencida, en_progreso, anulada)', function () {
    $client = Client::factory()->create();

    $pagada = Invoice::factory()->pagada()->create(['client_id' => $client->id, 'due_date' => now()->subDays(3)]);
    $anulada = Invoice::factory()->anulada()->create(['client_id' => $client->id, 'due_date' => now()->subDays(3)]);
    $enProgreso = Invoice::factory()->enProgreso()->create(['client_id' => $client->id, 'due_date' => now()->subDays(3)]);

    $this->artisan('invoices:mark-overdue');

    expect($pagada->fresh()->status)->toBe('pagada');
    expect($anulada->fresh()->status)->toBe('anulada');
    expect($enProgreso->fresh()->status)->toBe('en_progreso');
});

test('marcar vencida recalcula el estado de deuda del cliente (sigue con deuda, ahora por vencida)', function () {
    $client = Client::factory()->create(['manual_status' => 'activo']);
    Invoice::factory()->pendiente()->create(['client_id' => $client->id, 'due_date' => now()->subDay()]);

    expect($client->fresh()->status)->toBe('con_deuda');

    $this->artisan('invoices:mark-overdue');

    expect($client->fresh()->status)->toBe('con_deuda');
});

test('el comando invoices:mark-overdue está registrado en el scheduler diario', function () {
    $schedule = app(Schedule::class);

    $events = collect($schedule->events())->filter(
        fn ($event) => str_contains($event->command ?? '', 'invoices:mark-overdue')
    );

    expect($events)->not->toBeEmpty();
    expect($events->first()->expression)->toBe('0 0 * * *');
});
