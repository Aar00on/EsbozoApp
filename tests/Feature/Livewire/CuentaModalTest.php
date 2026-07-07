<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Cuentas\CuentaModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CuentaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_user_with_hashed_password(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CuentaModal::class)
            ->set('name', 'Nuevo Usuario')
            ->set('email', 'nuevo@esbozo.app')
            ->set('password', 'ClaveSegura123')
            ->set('role', 'user')
            ->set('estado', 'activo')
            ->call('guardar')
            ->assertDispatched('cuenta-guardada', wasCreated: true);

        $user = User::where('email', 'nuevo@esbozo.app')->firstOrFail();

        $this->assertSame('Nuevo Usuario', $user->name);
        $this->assertSame('user', $user->role);
        $this->assertSame('activo', $user->status);
        $this->assertTrue(Hash::check('ClaveSegura123', $user->password));
    }

    public function test_it_requires_the_mandatory_fields_on_create(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CuentaModal::class)
            ->set('name', '')
            ->set('email', '')
            ->set('password', '')
            ->call('guardar')
            ->assertHasErrors(['name', 'email', 'password']);
    }

    public function test_it_rejects_a_duplicate_email_on_create(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'duplicado@esbozo.app']);

        Livewire::actingAs($admin)
            ->test(CuentaModal::class)
            ->set('name', 'Otro')
            ->set('email', 'duplicado@esbozo.app')
            ->set('password', 'ClaveSegura123')
            ->set('role', 'user')
            ->set('estado', 'activo')
            ->call('guardar')
            ->assertHasErrors(['email']);
    }

    public function test_editing_prefills_the_form_without_the_password(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['name' => 'María López', 'role' => 'user', 'status' => 'activo']);

        Livewire::actingAs($admin)
            ->test(CuentaModal::class, ['userId' => $target->id])
            ->assertSet('name', 'María López')
            ->assertSet('email', $target->email)
            ->assertSet('role', 'user')
            ->assertSet('estado', 'activo')
            ->assertSet('password', '');
    }

    public function test_editing_without_providing_a_password_keeps_the_old_hash(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();
        $originalHash = $target->password;

        Livewire::actingAs($admin)
            ->test(CuentaModal::class, ['userId' => $target->id])
            ->set('name', 'Nombre Actualizado')
            ->set('password', '')
            ->call('guardar')
            ->assertDispatched('cuenta-guardada', wasCreated: false);

        $fresh = $target->fresh();
        $this->assertSame('Nombre Actualizado', $fresh->name);
        $this->assertSame($originalHash, $fresh->password);
    }

    public function test_editing_with_a_new_password_updates_the_hash(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(CuentaModal::class, ['userId' => $target->id])
            ->set('password', 'NuevaClave456')
            ->call('guardar')
            ->assertDispatched('cuenta-guardada', wasCreated: false);

        $this->assertTrue(Hash::check('NuevaClave456', $target->fresh()->password));
    }

    public function test_email_unique_validation_ignores_the_user_being_edited(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['email' => 'propio@esbozo.app']);

        Livewire::actingAs($admin)
            ->test(CuentaModal::class, ['userId' => $target->id])
            ->set('email', 'propio@esbozo.app')
            ->call('guardar')
            ->assertHasNoErrors(['email']);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CuentaModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-cuenta');
    }
}
