<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Nomina\MisPagos;
use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MisPagosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('nomina.mis-pagos'))->assertRedirect(route('login'));
    }

    public function test_a_non_admin_can_access_their_own_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('nomina.mis-pagos'))->assertOk();
    }

    public function test_it_only_lists_the_authenticated_users_own_payments(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $mine = PayrollPayment::factory()->create(['user_id' => $user->id, 'concept' => 'Nómina propia']);
        PayrollPayment::factory()->create(['user_id' => $otherUser->id, 'concept' => 'Nómina ajena']);

        Livewire::actingAs($user)
            ->test(MisPagos::class)
            ->assertSee('Nómina propia')
            ->assertDontSee('Nómina ajena')
            ->assertViewHas('pagos', fn ($pagos) => $pagos->pluck('id')->all() === [$mine->id]);
    }
}
