<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'email', 'phone', 'country', 'type', 'status', 'manual_status', 'is_vip', 'notes'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_vip' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Cantidad de proyectos del cliente (derivado, no es columna).
     */
    protected function projectsCount(): Attribute
    {
        return Attribute::make(
            get: fn (): int => $this->projects()->count(),
        );
    }

    /**
     * Suma de facturas no anuladas del cliente (derivado, no es columna).
     */
    protected function totalFacturado(): Attribute
    {
        return Attribute::make(
            get: fn (): float => (float) $this->invoices()->where('status', '!=', 'anulada')->sum('total'),
        );
    }

    /**
     * Recalcula `status` a partir de las facturas del cliente.
     *
     * Si tiene facturas `pendiente` o `vencida`, fuerza `con_deuda`. Si no,
     * conserva el último valor manual (activo/inactivo) guardado en
     * `manual_status` — la deuda manda, pero no se pierde la selección manual.
     */
    public function recalculateStatus(): void
    {
        $hasDebt = $this->invoices()->whereIn('status', ['pendiente', 'vencida'])->exists();

        $newStatus = $hasDebt ? 'con_deuda' : $this->manual_status;

        if ($newStatus !== $this->status) {
            $this->status = $newStatus;
            $this->saveQuietly();
        }
    }
}
