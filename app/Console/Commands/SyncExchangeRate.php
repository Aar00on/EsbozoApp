<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sincroniza el tipo de cambio USD→COP/EUR/MXN desde una API pública
 * gratuita (sin API key, open.er-api.com — se actualiza ~diario del lado
 * del proveedor). Las 3 tasas salen de la MISMA respuesta (no hace falta una
 * llamada HTTP por divisa) — se usan para la conversión real de montos al
 * crear/editar una factura en otra divisa (ver `App\Models\ExchangeRate`).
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

    protected $description = 'Sincroniza el tipo de cambio USD→COP/EUR/MXN desde una API pública gratuita.';

    public function handle(): int
    {
        try {
            $response = Http::timeout(10)->get('https://open.er-api.com/v6/latest/USD');

            if (! $response->successful()) {
                throw new \RuntimeException("Respuesta HTTP {$response->status()}");
            }

            $cop = $response->json('rates.COP');
            $eur = $response->json('rates.EUR');
            $mxn = $response->json('rates.MXN');

            if (! is_numeric($cop)) {
                throw new \RuntimeException('La respuesta no incluyó una tasa COP numérica.');
            }

            ExchangeRate::create([
                'usd_to_cop' => $cop,
                'usd_to_eur' => is_numeric($eur) ? $eur : null,
                'usd_to_mxn' => is_numeric($mxn) ? $mxn : null,
            ]);

            $this->info("Tipo de cambio actualizado: 1 USD = {$cop} COP, {$eur} EUR, {$mxn} MXN.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::warning('No se pudo sincronizar el tipo de cambio USD→COP/EUR/MXN.', ['error' => $e->getMessage()]);
            $this->error('No se pudo sincronizar el tipo de cambio: '.$e->getMessage());

            return self::SUCCESS;
        }
    }
}
