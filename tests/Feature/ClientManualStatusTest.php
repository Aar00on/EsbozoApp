<?php

use App\Models\Client;
use App\Models\Invoice;

/**
 * `Client::setManualStatus()` cierra el footgun heredado de Fase 1: el modal
 * de Clientes (Fase 4) NUNCA debe escribir `status` directamente cuando el
 * usuario elige el estado manual (activo/inactivo) — debe pasar por este
 * setter, que sincroniza `manual_status` (la columna sombra que
 * `recalculateStatus()` usa para saber a qué valor volver) y decide el
 * `status` visible respetando la deuda actual del cliente.
 */
test('fijar el estado manual en un cliente sin deuda sincroniza status y manual_status', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

    $client->setManualStatus('inactivo');
    $client->save();

    $fresh = $client->fresh();
    expect($fresh->manual_status)->toBe('inactivo');
    expect($fresh->status)->toBe('inactivo');
});

test('fijar el estado manual a activo en un cliente sin deuda sincroniza ambas columnas', function () {
    $client = Client::factory()->create(['status' => 'inactivo', 'manual_status' => 'inactivo']);

    $client->setManualStatus('activo');
    $client->save();

    $fresh = $client->fresh();
    expect($fresh->manual_status)->toBe('activo');
    expect($fresh->status)->toBe('activo');
});

test('fijar el estado manual en un cliente con deuda actualiza manual_status pero no sobreescribe la deuda visible', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
    Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');

    // El admin elige "Inactivo" en el modal mientras el cliente sigue con
    // deuda: la deuda manda (status sigue con_deuda), pero manual_status debe
    // quedar guardado para cuando la deuda se resuelva.
    $client->refresh();
    $client->setManualStatus('inactivo');
    $client->save();

    $fresh = $client->fresh();
    expect($fresh->manual_status)->toBe('inactivo');
    expect($fresh->status)->toBe('con_deuda');
});

test('el manual_status guardado via setManualStatus se respeta cuando la deuda se resuelve despues', function () {
    $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
    $invoice = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

    expect($client->fresh()->status)->toBe('con_deuda');

    // El modal actualiza el estado manual a "inactivo" mientras hay deuda.
    $client->refresh();
    $client->setManualStatus('inactivo');
    $client->save();
    expect($client->fresh()->status)->toBe('con_deuda');

    // Este es el footgun exacto: si el modal solo hubiera escrito `status`
    // (sin `manual_status`), al pagar la factura el observer de Invoice
    // habria revertido al valor manual VIEJO ('activo') en vez del nuevo
    // ('inactivo') elegido en el modal.
    //
    // Se relee la factura fresca de la BD (en vez de reusar la misma
    // instancia $invoice) para simular fielmente una petición HTTP separada:
    // Eloquent cachea la relación `client` cargada en la petición de creación
    // de la factura, y reusar esa misma instancia de PHP en el mismo script
    // reutilizaría ese cliente stale — algo que no ocurre entre peticiones
    // HTTP reales (cada una parte de memoria limpia).
    Invoice::find($invoice->id)->update(['status' => 'pagada']);

    expect($client->fresh()->status)->toBe('inactivo');
});

test('setManualStatus no falla en un cliente nuevo aun no persistido (sin facturas posibles)', function () {
    $client = new Client([
        'name' => 'Cliente Nuevo',
        'email' => 'nuevo@example.com',
        'phone' => '123456789',
        'country' => 'México',
        'type' => 'otro',
    ]);

    $client->setManualStatus('activo');

    expect($client->manual_status)->toBe('activo');
    expect($client->status)->toBe('activo');
});
