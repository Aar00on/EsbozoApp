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

];
