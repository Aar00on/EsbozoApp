<?php

use App\Models\Client;
use App\Models\Invoice;

/**
 * Client::status se recalcula (observer en Invoice) al cambiar las facturas
 * del cliente: si tiene alguna factura pendiente o vencida, se fuerza a
 * con_deuda; si no, conserva el último valor manual (activo/inactivo).
 */
test('un cliente sin facturas conserva su estado manual activo', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    expect($client->fresh()->status)->toBe('activo');
});

test('crear una factura pendiente fuerza al cliente a con_deuda', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');
});

test('crear una factura vencida también fuerza al cliente a con_deuda', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    Invoice::factory()->vencida()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');
});

test('una factura pagada no genera deuda', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    Invoice::factory()->pagada()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('activo');
});

test('al marcar como pagada la única factura pendiente, el cliente vuelve a su estado manual', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'inactivo']);

    $invoice = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');

    $invoice->update(['status' => 'pagada']);

    expect($client->fresh()->status)->toBe('inactivo');
});

test('la deuda manda incluso si el estado manual del cliente es inactivo', function () {
    $client = Client::factory()->create(['status' => 'inactivo', 'manual_status' => 'inactivo']);

    Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');
});

test('con varias facturas, basta una pendiente/vencida para forzar con_deuda', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    Invoice::factory()->pagada()->create(['client_id' => $client->id]);
    $pendiente = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');

    $pendiente->update(['status' => 'pagada']);

    expect($client->fresh()->status)->toBe('activo');
});

test('eliminar (soft delete) la única factura pendiente libera al cliente de la deuda', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    $invoice = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');

    $invoice->delete();

    expect($client->fresh()->status)->toBe('activo');
});
