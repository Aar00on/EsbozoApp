<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Nomina\PagoModal;
use App\Models\Alert;
use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PagoModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_payment_with_all_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(PagoModal::class, ['preselectedUserId' => $empleado->id])
            ->assertSet('userId', $empleado->id)
            ->set('concept', 'Nómina julio 2026')
            ->set('amount', '1250.75')
            ->set('paymentDate', '2026-07-31')
            ->set('notes', 'Pago quincenal')
            ->call('guardar')
            ->assertDispatched('pago-guardado', wasCreated: true);

        $payment = PayrollPayment::where('concept', 'Nómina julio 2026')->firstOrFail();

        $this->assertSame($empleado->id, $payment->user_id);
        $this->assertEquals(1250.75, (float) $payment->amount);
        $this->assertSame('2026-07-31', $payment->payment_date->format('Y-m-d'));
        $this->assertSame('Pago quincenal', $payment->notes);
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(PagoModal::class)
            ->set('userId', null)
            ->set('concept', '')
            ->set('amount', '')
            ->set('paymentDate', '')
            ->call('guardar')
            ->assertHasErrors(['userId', 'concept', 'amount', 'paymentDate']);
    }

    public function test_it_updates_an_existing_payment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = PayrollPayment::factory()->create(['amount' => 100]);

        Livewire::actingAs($admin)
            ->test(PagoModal::class, ['paymentId' => $payment->id])
            ->set('amount', '500')
            ->call('guardar')
            ->assertDispatched('pago-guardado', wasCreated: false);

        $this->assertEquals(500, (float) $payment->fresh()->amount);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(PagoModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-pago');
    }

    public function test_creating_a_payment_notifies_the_employee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(PagoModal::class, ['preselectedUserId' => $empleado->id])
            ->set('concept', 'Nómina julio 2026')
            ->set('amount', '1000')
            ->set('paymentDate', '2026-07-31')
            ->call('guardar');

        $payment = PayrollPayment::where('concept', 'Nómina julio 2026')->firstOrFail();

        $this->assertDatabaseHas('alerts', [
            'user_id' => $empleado->id,
            'type' => 'pago_recibido',
            'related_type' => PayrollPayment::class,
            'related_id' => $payment->id,
        ]);
    }

    public function test_editing_a_payment_does_not_notify_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = PayrollPayment::factory()->create();

        Livewire::actingAs($admin)
            ->test(PagoModal::class, ['paymentId' => $payment->id])
            ->set('amount', '999')
            ->call('guardar');

        $this->assertSame(0, Alert::where('related_type', PayrollPayment::class)->count());
    }
}
