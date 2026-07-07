<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fase 5 — marca vencida toda factura pendiente con due_date pasada. Corre a
// diario; Fase 7 conecta el cron real del sistema en DreamHost (aquí solo se
// registra en el scheduler de Laravel, ver App\Console\Commands\MarkOverdueInvoices).
Schedule::command('invoices:mark-overdue')->daily();
