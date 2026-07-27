<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Contratos\Index;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContratosIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('contratos.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('contratos.index'))->assertForbidden();
    }

    public function test_admin_can_access_contratos(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('contratos.index'))->assertOk();
    }

    public function test_lists_a_folder_per_client_with_its_contract_count(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => 'Acme Corp']);
        ClientContract::factory()->count(2)->create(['client_id' => $client->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Acme Corp')
            ->assertSee('2 contratos');
    }

    public function test_search_filters_folders_by_client_name(): void
    {
        $admin = User::factory()->admin()->create();
        Client::factory()->create(['name' => 'Acme Corp']);
        Client::factory()->create(['name' => 'Otra Empresa']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'acme')
            ->assertSee('Acme Corp')
            ->assertDontSee('Otra Empresa');
    }

    public function test_abrir_carpeta_shows_that_clients_contracts(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $contract = ClientContract::factory()->create(['client_id' => $client->id, 'original_name' => 'contrato-firmado.pdf']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $client->id)
            ->assertSee('contrato-firmado.pdf');
    }

    public function test_subir_contrato_stores_it_and_creates_a_record(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $file = UploadedFile::fake()->create('contrato.pdf', 500);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $client->id)
            ->set('nuevoContrato', $file)
            ->call('subirContrato');

        $contract = ClientContract::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('contrato.pdf', $contract->original_name);
        $this->assertSame($admin->id, $contract->user_id);
        Storage::disk('local')->assertExists($contract->path);
    }

    public function test_eliminar_contrato_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $path = UploadedFile::fake()->create('contrato.pdf', 100)->store('client-contracts/'.$client->id, 'local');
        $contract = ClientContract::factory()->create(['client_id' => $client->id, 'path' => $path]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $client->id)
            ->call('eliminarContrato', $contract->id);

        $this->assertDatabaseMissing('client_contracts', ['id' => $contract->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_eliminar_contrato_ignores_a_contract_from_a_different_client(): void
    {
        $admin = User::factory()->admin()->create();
        $clienteA = Client::factory()->create();
        $clienteB = Client::factory()->create();
        $contract = ClientContract::factory()->create(['client_id' => $clienteB->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $clienteA->id)
            ->call('eliminarContrato', $contract->id);

        $this->assertDatabaseHas('client_contracts', ['id' => $contract->id]);
    }

    public function test_descargar_contrato_is_admin_only(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $contract = ClientContract::factory()->create();

        $this->actingAs($user)->get(route('contratos.descargar', $contract))->assertForbidden();
    }

    public function test_descargar_contrato_works_for_admin(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $path = UploadedFile::fake()->create('contrato.pdf', 100)->store('client-contracts', 'local');
        $contract = ClientContract::factory()->create(['path' => $path]);

        $this->actingAs($admin)->get(route('contratos.descargar', $contract))->assertOk();
    }
}
