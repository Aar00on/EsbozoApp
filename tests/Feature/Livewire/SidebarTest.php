<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Sidebar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_sees_usuarios_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertSee('Usuarios')
            ->assertSee('Tablero')
            ->assertSee('Clientes');
    }

    public function test_non_admin_user_does_not_see_usuarios_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Usuarios')
            ->assertSee('Tablero');
    }

    public function test_admin_user_sees_nomina_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertSee('Nómina');
    }

    public function test_non_admin_user_does_not_see_nomina_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Nómina');
    }
}
