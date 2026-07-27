<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Archivo\Index;
use App\Models\Card;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArchivoIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('archivo.index'))->assertRedirect(route('login'));
    }

    public function test_lists_archived_projects_grouped_by_client(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => 'Acme Corp']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'completed_at' => now(),
            'archived_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('porCliente', function ($porCliente) use ($project) {
                return $porCliente->has('Acme Corp')
                    && $porCliente->get('Acme Corp')->pluck('id')->contains($project->id);
            });
    }

    public function test_does_not_list_projects_that_are_not_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['archived_at' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('totalArchivadas', 0);
    }

    public function test_lists_archived_standalone_cards_under_sin_cliente_when_no_client(): void
    {
        $admin = User::factory()->admin()->create();
        $card = Card::factory()->create(['client_id' => null, 'completed_at' => now(), 'archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('porCliente', function ($porCliente) use ($card) {
                return $porCliente->has('Sin cliente')
                    && $porCliente->get('Sin cliente')->pluck('id')->contains($card->id);
            });
    }

    public function test_a_non_admin_only_sees_their_own_archived_tasks(): void
    {
        $empleado = User::factory()->create(['role' => 'user']);
        $mio = Project::factory()->create(['archived_at' => now(), 'completed_at' => now()]);
        $mio->assignedUsers()->attach($empleado->id);
        $ajeno = Project::factory()->create(['archived_at' => now(), 'completed_at' => now()]);

        Livewire::actingAs($empleado)
            ->test(Index::class)
            ->assertViewHas('totalArchivadas', 1);
    }

    public function test_search_filters_by_title(): void
    {
        $admin = User::factory()->admin()->create();
        $match = Project::factory()->create(['name' => 'Rediseño Web', 'archived_at' => now(), 'completed_at' => now()]);
        $other = Project::factory()->create(['name' => 'Identidad de marca', 'archived_at' => now(), 'completed_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'rediseño')
            ->assertViewHas('totalArchivadas', 1);
    }

    public function test_cliente_filter_only_shows_that_clients_tasks(): void
    {
        $admin = User::factory()->admin()->create();
        $clienteA = Client::factory()->create();
        $clienteB = Client::factory()->create();
        $tareaA = Project::factory()->create(['client_id' => $clienteA->id, 'archived_at' => now(), 'completed_at' => now()]);
        Project::factory()->create(['client_id' => $clienteB->id, 'archived_at' => now(), 'completed_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('clienteId', (string) $clienteA->id)
            ->assertViewHas('porCliente', function ($porCliente) use ($tareaA) {
                return $porCliente->flatten(1)->pluck('id')->all() === [$tareaA->id];
            });
    }

    public function test_desarchivar_returns_a_project_to_the_active_board(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['completed_at' => now(), 'archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('desarchivar', 'proyecto', $project->id);

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_desarchivar_returns_a_standalone_card_to_the_active_board(): void
    {
        $admin = User::factory()->admin()->create();
        $card = Card::factory()->create(['completed_at' => now(), 'archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('desarchivar', 'card', $card->id);

        $this->assertNull($card->fresh()->archived_at);
    }

    public function test_a_non_admin_cannot_desarchivar_a_task_not_assigned_to_them(): void
    {
        $empleado = User::factory()->create(['role' => 'user']);
        $ajeno = Project::factory()->create(['completed_at' => now(), 'archived_at' => now()]);

        Livewire::actingAs($empleado)
            ->test(Index::class)
            ->call('desarchivar', 'proyecto', $ajeno->id);

        $this->assertNotNull($ajeno->fresh()->archived_at);
    }
}
