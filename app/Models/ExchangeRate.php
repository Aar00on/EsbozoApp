<?php

namespace App\Models;

use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Historial del tipo de cambio USD→COP (brief: "que se actualice diariamente
 * con el valor estimado del dólar"). Un registro nuevo por sync — ver
 * `App\Console\Commands\SyncExchangeRate`. El toggle de divisa en Finanzas
 * siempre usa {@see latestRate()} (el más reciente).
 */
#[Fillable(['usd_to_cop', 'usd_to_eur', 'usd_to_mxn'])]
class ExchangeRate extends Model
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'usd_to_cop' => 'decimal:4',
            'usd_to_eur' => 'decimal:4',
            'usd_to_mxn' => 'decimal:4',
        ];
    }

    /**
     * Tasa USD→COP más reciente, o null si nunca se ha sincronizado (p. ej.
     * recién desplegado, antes del primer cron diario).
     */
    public static function latestRate(): ?self
    {
        return static::latest()->first();
    }

    /**
     * Cuántas unidades de `$currency` equivalen a 1 USD, según esta fila.
     * `USD` siempre es 1.0 (no necesita tasa). Si la tasa de esa divisa
     * todavía no se ha sincronizado (columna nueva, filas históricas antes
     * de agregar EUR/MXN), devuelve null en vez de un 0 que rompería la
     * división en {@see convertFromUsd()}.
     */
    public function rateFor(string $currency): ?float
    {
        $valor = match ($currency) {
            'COP' => $this->usd_to_cop,
            'EUR' => $this->usd_to_eur,
            'MXN' => $this->usd_to_mxn,
            default => 1.0,
        };

        return $valor !== null ? (float) $valor : null;
    }

    /**
     * Convierte un monto en USD a `$currency` usando la tasa más reciente
     * disponible. Sin tasa sincronizada (o divisa aún sin sincronizar), cae
     * de vuelta al monto original sin romper la vista — mismo criterio que
     * `App\Livewire\Facturas\Index::formatearMonto()`.
     */
    public static function convertFromUsd(float $montoUsd, string $currency): float
    {
        if ($currency === 'USD') {
            return $montoUsd;
        }

        $tasa = static::latestRate()?->rateFor($currency);

        return $tasa ? round($montoUsd * $tasa, 2) : $montoUsd;
    }

    /**
     * Convierte un monto expresado en `$currency` a su equivalente en USD
     * (la divisa en la que se guardan `Invoice::total`/`InvoiceItem::unit_price`
     * — ver el comentario de esa columna). Misma regla de fallback que
     * {@see convertFromUsd()}.
     */
    public static function convertToUsd(float $monto, string $currency): float
    {
        if ($currency === 'USD') {
            return $monto;
        }

        $tasa = static::latestRate()?->rateFor($currency);

        return $tasa ? round($monto / $tasa, 2) : $monto;
    }
}
