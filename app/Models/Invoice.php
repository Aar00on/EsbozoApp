<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'client_id', 'client_name', 'client_tax_id', 'client_address', 'client_city',
    'client_phone', 'client_email', 'client_country', 'issue_date', 'due_date',
    'payment_method', 'currency', 'status', 'total',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Siguiente código secuencial para el año de `$issueDate`, con formato
     * FAC-{YYYY}-{NNN}. Se apoya en `withTrashed()` para no reutilizar el
     * número de una factura eliminada lógicamente.
     */
    public static function nextCodeFor(Carbon $issueDate): string
    {
        $year = $issueDate->format('Y');

        $lastNumber = static::withTrashed()
            ->where('code', 'like', "FAC-{$year}-%")
            ->pluck('code')
            ->map(fn (string $code): int => (int) Str::afterLast($code, '-'))
            ->max() ?? 0;

        return sprintf('FAC-%s-%03d', $year, $lastNumber + 1);
    }

    /**
     * Recalcula `total` como la suma de `line_total` de sus items actuales.
     */
    public function recalculateTotal(): void
    {
        $total = (float) $this->items()->sum('line_total');

        if ((float) $this->total !== $total) {
            $this->total = $total;
            $this->saveQuietly();
        }
    }
}
