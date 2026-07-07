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
     * Fija el estado manual (activo/inactivo) del cliente, sincronizando
     * SIEMPRE `manual_status` (columna sombra) y `status` (columna visible)
     * en la misma operación.
     *
     * Footgun de Fase 4: el modal de crear/editar cliente NUNCA debe escribir
     * `status` directamente cuando el usuario elige el estado manual — debe
     * pasar por este setter. Escribir solo `status` deja `manual_status`
     * desactualizado, y la próxima vez que `recalculateStatus()` corra (p.
     * ej. al cambiar una factura), revertiría silenciosamente al valor
     * manual viejo.
     *
     * No llama a `save()`: el caller decide cuándo persistir (junto con el
     * resto de los campos del formulario).
     */
    public function setManualStatus(string $manualStatus): void
    {
        $this->manual_status = $manualStatus;

        // La deuda manda incluso al fijar el estado manual: si el cliente
        // tiene facturas pendiente/vencida en este momento, `status` debe
        // seguir reflejando `con_deuda` aunque el admin haya elegido
        // activo/inactivo en el modal — la misma regla que
        // `recalculateStatus()` aplica ante cambios de factura.
        $hasDebt = $this->exists && $this->invoices()->whereIn('status', ['pendiente', 'vencida'])->exists();

        $this->status = $hasDebt ? 'con_deuda' : $manualStatus;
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
