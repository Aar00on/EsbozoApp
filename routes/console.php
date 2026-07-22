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

// Fase 6a — genera alerts pago_pendiente/proyecto_retrasado/entrega_proxima
// (con dedupe de no-leídas, ver App\Console\Commands\ScanNotifications).
// Registrado DESPUÉS de invoices:mark-overdue a propósito: el scheduler de
// Laravel ejecuta los comandos en el orden en que se registran (por defecto
// no corren en background), así que las facturas quedan marcadas `vencida`
// antes de que este scan lea ese estado — sin reimplementar esa regla aquí.
Schedule::command('notifications:scan')->daily();

// Toggle de divisa USD/COP en Finanzas — ver App\Console\Commands\SyncExchangeRate.
Schedule::command('exchange-rate:sync')->daily();
