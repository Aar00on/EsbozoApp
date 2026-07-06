<?php

namespace App\Observers;

use App\Models\InvoiceItem;

class InvoiceItemObserver
{
    /**
     * Calcula line_total = quantity * unit_price justo antes de persistir.
     */
    public function saving(InvoiceItem $item): void
    {
        $item->line_total = round(((float) $item->quantity) * ((float) $item->unit_price), 2);
    }

    /**
     * Al crear/actualizar un item, recalcular el total cacheado de la factura.
     */
    public function saved(InvoiceItem $item): void
    {
        $item->invoice?->recalculateTotal();
    }

    /**
     * Al eliminar (soft delete) un item, recalcular sobre los restantes.
     */
    public function deleted(InvoiceItem $item): void
    {
        $item->invoice?->recalculateTotal();
    }

    /**
     * Al restaurar un item eliminado, recalcular de nuevo.
     */
    public function restored(InvoiceItem $item): void
    {
        $item->invoice?->recalculateTotal();
    }
}
