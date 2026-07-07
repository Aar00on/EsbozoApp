<?php

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Footgun heredado de Fase 0/3: `Invoice::nextCodeFor()` (SELECT MAX sin
 * lock) puede colisionar bajo concurrencia real. `Invoice::crearFacturaConItems()`
 * es el punto único que debe usar el formulario de creación (Fase 5) para
 * cerrar esa ventana. Estos tests verifican que el MECANISMO de lock es real
 * (bloquea de verdad a un segundo llamador) en vez de solo confiar en que
 * "debería funcionar" — ver brief Fase 5, sección de autorrevisión.
 */
function facturaAttributes(Client $client): array
{
    return [
        'client_id' => $client->id,
        'client_name' => $client->name,
        'client_tax_id' => 'TAX-1',
        'client_address' => 'Calle 1',
        'client_city' => 'Ciudad',
        'client_phone' => $client->phone,
        'client_email' => $client->email,
        'client_country' => $client->country,
        'issue_date' => '2026-05-01',
        'due_date' => null,
        'payment_method' => 'transferencia',
        'currency' => 'MXN',
        'status' => 'pendiente',
    ];
}

test('crearFacturaConItems genera code + items dentro de una sola transacción', function () {
    $client = Client::factory()->create();

    $invoice = Invoice::crearFacturaConItems(facturaAttributes($client), [
        ['description' => 'Diseño de marca', 'quantity' => 3, 'unit_price' => 100],
    ]);

    expect($invoice->code)->toMatch('/^FAC-2026-\d{3}$/');
    expect($invoice->items)->toHaveCount(1);
    expect((float) $invoice->fresh()->total)->toEqual(300.0);
});

test('llamadas secuenciales a crearFacturaConItems generan codes distintos y consecutivos', function () {
    $client = Client::factory()->create();

    $first = Invoice::crearFacturaConItems(facturaAttributes($client), [
        ['description' => 'A', 'quantity' => 1, 'unit_price' => 10],
    ]);
    $second = Invoice::crearFacturaConItems(facturaAttributes($client), [
        ['description' => 'B', 'quantity' => 1, 'unit_price' => 10],
    ]);

    expect($first->code)->not->toBe($second->code);

    $firstN = (int) Str::afterLast($first->code, '-');
    $secondN = (int) Str::afterLast($second->code, '-');
    expect($secondN)->toBe($firstN + 1);
});

test('el lock de generación de code es real: un segundo llamador que lo encuentra tomado revienta por timeout en vez de colisionar en silencio', function () {
    $client = Client::factory()->create();

    // Simula un request concurrente que ya sostiene el lock (p. ej. una
    // transacción de creación de factura en curso en otro proceso/worker).
    $lock = Cache::lock('invoice-code-generation-lock', 10);
    expect($lock->get())->toBeTrue();

    try {
        expect(fn () => Invoice::crearFacturaConItems(facturaAttributes($client), [
            ['description' => 'A', 'quantity' => 1, 'unit_price' => 10],
        ], blockSeconds: 1))->toThrow(LockTimeoutException::class);
    } finally {
        $lock->release();
    }

    // Confirma que el bloqueo era real y no dejó nada a medio escribir.
    expect(Invoice::count())->toBe(0);
});
