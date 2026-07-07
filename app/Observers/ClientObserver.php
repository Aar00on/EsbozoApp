<?php

namespace App\Observers;

use App\Models\Alert;
use App\Models\Client;

/**
 * Evento inmediato (brief Fase 6a, sección "Generadores de notificaciones"):
 * cliente creado ⇒ alert `cliente_nuevo` para todo el equipo (`user_id =
 * null`), disparada al ocurrir, no en el scheduler de `notifications:scan`.
 */
class ClientObserver
{
    public function created(Client $client): void
    {
        Alert::create([
            'user_id' => null,
            'title' => 'Nuevo cliente registrado',
            'body' => "Se registró un nuevo cliente: {$client->name}.",
            'type' => 'cliente_nuevo',
            'related_type' => Client::class,
            'related_id' => $client->id,
        ]);
    }
}
