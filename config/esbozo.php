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
    | Meta semanal de tareas completadas
    |--------------------------------------------------------------------------
    |
    | Usada por el widget "Meta Semanal" del dashboard: compara el número de
    | tarjetas del tablero marcadas "Completado" de lunes a viernes de la
    | semana actual contra esta meta configurable (brief "Cambios Lunes 27 de
    | Julio": antes comparaba ingresos, ahora tareas realizadas). Sin spec de
    | datos exacta para este número: es un PLACEHOLDER razonable, no una
    | cifra provista por Will. Ajustar ESBOZO_WEEKLY_GOAL en .env cuando
    | exista una meta real de negocio.
    |
    */

    'weekly_goal' => (int) env('ESBOZO_WEEKLY_GOAL', 10),

];
