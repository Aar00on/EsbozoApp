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
            ->assertSee('Escritorio')
            ->assertSee('Clientes');
    }

    public function test_non_admin_user_does_not_see_usuarios_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Usuarios')
            ->assertSee('Escritorio');
    }

    public function test_everyone_sees_finanzas_link_instead_of_facturas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertSee('Finanzas')->assertDontSee('Facturas');
        Livewire::actingAs($user)->test(Sidebar::class)->assertSee('Finanzas')->assertDontSee('Facturas');
    }

    public function test_reportes_is_no_longer_a_standalone_sidebar_item(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Reportes');
    }

    public function test_servicios_is_not_a_sidebar_item_for_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertDontSee('Servicios');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Servicios');
    }

    public function test_non_admin_user_sees_mis_pagos_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertSee('Mis pagos');
    }

    public function test_admin_user_does_not_see_mis_pagos_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertDontSee('Mis pagos');
    }

    public function test_chat_is_not_a_sidebar_item_for_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        // El chat ahora es una burbuja flotante (App\Livewire\Chat\Widget),
        // no un ítem de sidebar — ver ChatWidgetTest.
        Livewire::actingAs($admin)->test(Sidebar::class)->assertDontSee('Chat');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Chat');
    }
}
