<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

/**
 * Marca `vencida` toda factura `pendiente` cuyo `due_date` ya pasó. Se corre
 * a diario vía el scheduler (ver `Schedule::command(...)` en
 * routes/console.php) — Fase 7 conecta el cron real del sistema en
 * DreamHost, aquí solo hace falta que el comando exista y funcione.
 *
 * Itera fila por fila (en vez de un `update()` masivo) para que
 * `InvoiceObserver::saved()` dispare correctamente y recalcule el estado de
 * deuda del cliente en la misma pasada — a esta escala (agencia pequeña) el
 * costo extra de N saves es insignificante frente a la garantía de no saltarse
 * el observer.
 */
class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Marca como vencida toda factura pendiente cuyo due_date ya pasó.';

    public function handle(): int
    {
        $vencidas = Invoice::query()
            ->where('status', 'pendiente')
            ->whereNotNull('due_date')
            ->where('due_date', '<', today())
            ->get();

        foreach ($vencidas as $invoice) {
            $invoice->status = 'vencida';
            $invoice->save();
        }

        $this->info("Facturas marcadas como vencidas: {$vencidas->count()}.");

        return self::SUCCESS;
    }
}
