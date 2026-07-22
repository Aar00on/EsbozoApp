<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sincroniza el tipo de cambio USD→COP desde una API pública gratuita (sin
 * API key, open.er-api.com — se actualiza ~diario del lado del proveedor).
 * Corre a diario vía el scheduler (ver `routes/console.php`), igual que
 * `invoices:mark-overdue`/`notifications:scan`.
 *
 * Un fallo de red/parse NO debe tumbar el resto del `schedule:run`: se
 * registra en logs y el comando termina con éxito (`self::SUCCESS`) — el
 * toggle de divisa en Finanzas simplemente sigue mostrando la última tasa
 * conocida hasta el próximo sync exitoso.
 */
class SyncExchangeRate extends Command
{
    protected $signature = 'exchange-rate:sync';

    protected $description = 'Sincroniza el tipo de cambio USD→COP desde una API pública gratuita.';

    public function handle(): int
    {
        try {
            $response = Http::timeout(10)->get('https://open.er-api.com/v6/latest/USD');

            if (! $response->successful()) {
                throw new \RuntimeException("Respuesta HTTP {$response->status()}");
            }

            $rate = $response->json('rates.COP');

            if (! is_numeric($rate)) {
                throw new \RuntimeException('La respuesta no incluyó una tasa COP numérica.');
            }

            ExchangeRate::create(['usd_to_cop' => $rate]);

            $this->info("Tipo de cambio actualizado: 1 USD = {$rate} COP.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::warning('No se pudo sincronizar el tipo de cambio USD→COP.', ['error' => $e->getMessage()]);
            $this->error('No se pudo sincronizar el tipo de cambio: '.$e->getMessage());

            return self::SUCCESS;
        }
    }
}
