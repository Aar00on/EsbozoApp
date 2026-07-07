<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Notificaciones\Index;
use App\Models\Alert;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificacionesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('notificaciones.index'))->assertRedirect(route('login'));
    }

    public function test_lists_the_authenticated_users_alerts_and_global_alerts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $mine = Alert::factory()->for($user)->create();
        $global = Alert::factory()->global()->create();
        $ajena = Alert::factory()->for($otherUser)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('alerts', function ($alerts) use ($mine, $global, $ajena) {
                $ids = $alerts->pluck('id')->all();

                return in_array($mine->id, $ids, true)
                    && in_array($global->id, $ids, true)
                    && ! in_array($ajena->id, $ids, true);
            });
    }

    public function test_abrir_marks_the_alert_as_read_and_redirects_to_the_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $alert = Alert::factory()->for($user)->create([
            'related_type' => Project::class,
            'related_id' => $project->id,
            'read_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('proyectos.show', $project->id));

        $this->assertNotNull($alert->fresh()->read_at);
    }

    public function test_abrir_redirects_to_clientes_index_for_a_client_related_alert(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $alert = Alert::factory()->for($user)->create([
            'related_type' => Client::class,
            'related_id' => $client->id,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('clientes.index'));
    }

    public function test_abrir_redirects_to_facturas_index_for_an_invoice_related_alert(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create();
        $alert = Alert::factory()->for($user)->create([
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('facturas.index'));
    }

    public function test_abrir_does_not_mark_as_read_again_but_still_returns_the_same_url(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $alert = Alert::factory()->for($user)->leida()->create([
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);
        $originalReadAt = $alert->read_at;

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('proyectos.show', $project->id));

        $this->assertTrue($originalReadAt->equalTo($alert->fresh()->read_at));
    }

    public function test_a_user_cannot_open_another_users_private_alert(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->create();
        $alert = Alert::factory()->for($otherUser)->create([
            'related_type' => Project::class,
            'related_id' => $project->id,
            'read_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id);

        $this->assertNull($alert->fresh()->read_at);
    }
}
