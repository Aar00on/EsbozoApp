<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Evento inmediato del brief Fase 6a: cliente creado ⇒ alert `cliente_nuevo`
 * (para todos los usuarios, `user_id = null`), generada por
 * `App\Observers\ClientObserver::created()`.
 */
class ClientObserverTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_client_generates_a_global_cliente_nuevo_alert(): void
    {
        $client = Client::factory()->create(['name' => 'Estudio Nova']);

        $this->assertDatabaseHas('alerts', [
            'type' => 'cliente_nuevo',
            'user_id' => null,
            'related_type' => Client::class,
            'related_id' => $client->id,
        ]);

        $alert = Alert::where('related_id', $client->id)->where('type', 'cliente_nuevo')->firstOrFail();
        $this->assertStringContainsString('Estudio Nova', $alert->body);
    }

    public function test_updating_a_client_does_not_generate_another_alert(): void
    {
        $client = Client::factory()->create();
        $this->assertSame(1, Alert::where('related_id', $client->id)->where('type', 'cliente_nuevo')->count());

        $client->update(['name' => 'Nombre Cambiado']);

        $this->assertSame(1, Alert::where('related_id', $client->id)->where('type', 'cliente_nuevo')->count());
    }
}
