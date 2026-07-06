<?php

namespace App\Observers;

use App\Models\Invoice;
use Carbon\Carbon;

class InvoiceObserver
{
    /**
     * Autogenera `code` (FAC-{YYYY}-{NNN}, secuencial por año) si no viene
     * indicado explícitamente.
     */
    public function creating(Invoice $invoice): void
    {
        if (blank($invoice->code)) {
            $invoice->code = Invoice::nextCodeFor(Carbon::parse($invoice->issue_date ?? now()));
        }
    }

    /**
     * Tras guardar (crear o actualizar), recalcula el estado de deuda del
     * cliente. `total` no se toca aquí: lo mantiene al día
     * InvoiceItemObserver cada vez que cambian los items de la factura.
     */
    public function saved(Invoice $invoice): void
    {
        $invoice->client?->recalculateStatus();
    }

    /**
     * Al eliminar (soft delete) una factura, el cliente puede dejar de tener
     * deuda si esa era su única factura pendiente/vencida.
     */
    public function deleted(Invoice $invoice): void
    {
        $invoice->client?->recalculateStatus();
    }

    /**
     * Al restaurar una factura eliminada, recalcular de nuevo.
     */
    public function restored(Invoice $invoice): void
    {
        $invoice->client?->recalculateStatus();
    }
}
