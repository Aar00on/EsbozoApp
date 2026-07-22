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
#[Fillable(['usd_to_cop'])]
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
}
