<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Número de WhatsApp de contacto
    |--------------------------------------------------------------------------
    |
    | Usado por el botón "Contactar en WhatsApp" de la landing pública.
    | Formato esperado: solo dígitos con código de país (sin "+", sin espacios),
    | p. ej. 5215512345678. El valor por defecto es un PLACEHOLDER — Will aún
    | no ha proporcionado el número real de la agencia. Actualizar
    | ESBOZO_WHATSAPP_NUMBER en .env cuando se tenga el número definitivo.
    |
    */

    'whatsapp_number' => env('ESBOZO_WHATSAPP_NUMBER', '5215500000000'),

    /*
    |--------------------------------------------------------------------------
    | Meta semanal de ingresos
    |--------------------------------------------------------------------------
    |
    | Usada por el widget "Meta Semanal" del dashboard: compara los ingresos
    | (facturas pagadas) de la semana actual contra esta meta configurable.
    | Sin spec de datos para este valor (ver Fase 3 — Decisión #6): es un
    | PLACEHOLDER razonable, no una cifra provista por Will. Ajustar
    | ESBOZO_WEEKLY_GOAL en .env cuando exista una meta real de negocio.
    |
    */

    'weekly_goal' => (float) env('ESBOZO_WEEKLY_GOAL', 8000),

];
