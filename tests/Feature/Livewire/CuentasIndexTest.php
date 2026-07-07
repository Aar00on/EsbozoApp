<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Cuentas\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CuentasIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_all_users_by_default(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('users', fn ($users) => $users->total() === 4);
    }

    public function test_buscador_filters_by_name_or_email(): void
    {
        $admin = User::factory()->admin()->create();
        $match = User::factory()->create(['name' => 'Wilnor Miranda', 'email' => 'wilnor@esbozo.app']);
        User::factory()->create(['name' => 'Otro Usuario', 'email' => 'otro@esbozo.app']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'wilnor')
            ->assertViewHas('users', function ($users) use ($match, $admin) {
                return $users->pluck('id')->all() === [$match->id]
                    && ! $users->pluck('id')->contains($admin->id);
            });
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create(); // Otro admin, para que no choque con la regla de "último admin".

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminar', $admin->id)
            ->assertSet('showDeleteModal', false)
            ->assertSet('errorMessage', 'No puedes eliminar tu propia cuenta.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_can_delete_an_admin_when_more_than_one_admin_remains(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminar', $otherAdmin->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('showDeleteModal', false);

        $this->assertSoftDeleted('users', ['id' => $otherAdmin->id]);
    }

    public function test_cannot_delete_the_last_remaining_admin(): void
    {
        // Único admin del sistema. La regla de "último admin" debe bloquear
        // el intento aunque no sea un caso de auto-eliminación (aquí de
        // hecho coincide con "sí mismo", que es el único escenario posible:
        // si solo queda 1 admin, nadie más con rol admin existe para
        // intentar eliminarlo desde esta pantalla protegida por middleware).
        $lastAdmin = User::factory()->admin()->create();

        Livewire::actingAs($lastAdmin)
            ->test(Index::class)
            ->call('confirmarEliminar', $lastAdmin->id)
            ->assertSet('showDeleteModal', false)
            ->assertSet('errorMessage', 'No puedes eliminar tu propia cuenta.');

        $this->assertDatabaseHas('users', ['id' => $lastAdmin->id, 'deleted_at' => null]);
    }

    public function test_eliminar_soft_deletes_a_regular_user(): void
    {
        $admin = User::factory()->admin()->create();
        $regular = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminar', $regular->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('showDeleteModal', false);

        $this->assertSoftDeleted('users', ['id' => $regular->id]);
    }

    public function test_eliminar_defense_in_depth_blocks_self_delete_even_if_modal_was_forced_open(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('deletingUserId', $admin->id)
            ->set('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('errorMessage', 'No puedes eliminar tu propia cuenta.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }
}
