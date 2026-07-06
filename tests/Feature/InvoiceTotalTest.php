<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;

/**
 * InvoiceItem::line_total = quantity * unit_price (calculado).
 * Invoice::total = suma cacheada de sus items (recalculado al cambiar items).
 */
test('el line_total de un item se calcula como quantity * unit_price', function () {
    $invoice = Invoice::factory()->create();

    $item = InvoiceItem::factory()->create([
        'invoice_id' => $invoice->id,
        'quantity' => 3,
        'unit_price' => 150.50,
    ]);

    expect((float) $item->fresh()->line_total)->toEqual(451.50);
});

test('una factura sin items tiene total 0', function () {
    $invoice = Invoice::factory()->create();

    expect((float) $invoice->fresh()->total)->toEqual(0.0);
});

test('crear items recalcula el total de la factura como la suma de sus line_total', function () {
    $invoice = Invoice::factory()->create();

    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 2, 'unit_price' => 100]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 1, 'unit_price' => 50]);

    expect((float) $invoice->fresh()->total)->toEqual(250.0);
});

test('actualizar la cantidad de un item recalcula line_total y el total de la factura', function () {
    $invoice = Invoice::factory()->create();

    $item = InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 2, 'unit_price' => 100]);

    expect((float) $invoice->fresh()->total)->toEqual(200.0);

    $item->update(['quantity' => 5]);

    expect((float) $item->fresh()->line_total)->toEqual(500.0);
    expect((float) $invoice->fresh()->total)->toEqual(500.0);
});

test('eliminar un item recalcula el total de la factura sobre los items restantes', function () {
    $invoice = Invoice::factory()->create();

    $itemA = InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 2, 'unit_price' => 100]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 1, 'unit_price' => 50]);

    expect((float) $invoice->fresh()->total)->toEqual(250.0);

    $itemA->delete();

    expect((float) $invoice->fresh()->total)->toEqual(50.0);
});

/**
 * Invoice::code se autogenera FAC-{YYYY}-{NNN}, secuencial por año.
 */
test('al crear una factura sin code, se autogenera con el formato FAC-YYYY-NNN', function () {
    $client = Client::factory()->create();

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'client_name' => $client->name,
        'client_tax_id' => 'TAX-1',
        'client_address' => 'Calle 1',
        'client_city' => 'Ciudad',
        'client_phone' => '555-0000',
        'client_email' => $client->email,
        'client_country' => $client->country,
        'issue_date' => '2026-03-15',
        'payment_method' => 'transferencia',
        'currency' => 'MXN',
        'status' => 'pendiente',
    ]);

    expect($invoice->code)->toMatch('/^FAC-2026-\d{3}$/');
});

test('el code autogenerado es secuencial dentro del mismo año', function () {
    $client = Client::factory()->create();

    $base = [
        'client_id' => $client->id,
        'client_name' => $client->name,
        'client_tax_id' => 'TAX-1',
        'client_address' => 'Calle 1',
        'client_city' => 'Ciudad',
        'client_phone' => '555-0000',
        'client_email' => $client->email,
        'client_country' => $client->country,
        'issue_date' => '2027-01-10',
        'payment_method' => 'transferencia',
        'currency' => 'MXN',
        'status' => 'pendiente',
    ];

    $first = Invoice::create($base);
    $second = Invoice::create($base);

    expect($first->code)->toBe('FAC-2027-001');
    expect($second->code)->toBe('FAC-2027-002');
});

test('no se sobreescribe el code si ya viene indicado explícitamente', function () {
    $client = Client::factory()->create();

    $invoice = Invoice::create([
        'code' => 'FAC-CUSTOM-999',
        'client_id' => $client->id,
        'client_name' => $client->name,
        'client_tax_id' => 'TAX-1',
        'client_address' => 'Calle 1',
        'client_city' => 'Ciudad',
        'client_phone' => '555-0000',
        'client_email' => $client->email,
        'client_country' => $client->country,
        'issue_date' => '2027-01-10',
        'payment_method' => 'transferencia',
        'currency' => 'MXN',
        'status' => 'pendiente',
    ]);

    expect($invoice->code)->toBe('FAC-CUSTOM-999');
});
