<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Notificaciones\Index;
use App\Models\Alert;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\PayrollPayment;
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

    public function test_abrir_redirects_to_mis_pagos_for_a_payroll_payment_related_alert(): void
    {
        $user = User::factory()->create();
        $payment = PayrollPayment::factory()->create(['user_id' => $user->id]);
        $alert = Alert::factory()->for($user)->create([
            'related_type' => PayrollPayment::class,
            'related_id' => $payment->id,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('nomina.mis-pagos'));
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

    public function test_por_defecto_solo_lista_las_no_leidas(): void
    {
        $user = User::factory()->create();
        $noLeida = Alert::factory()->for($user)->create();
        $leida = Alert::factory()->for($user)->leida()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('alerts', function ($alerts) use ($noLeida, $leida) {
                $ids = $alerts->pluck('id')->all();

                return in_array($noLeida->id, $ids, true) && ! in_array($leida->id, $ids, true);
            });
    }

    public function test_ver_todas_incluye_las_ya_leidas(): void
    {
        $user = User::factory()->create();
        $leida = Alert::factory()->for($user)->leida()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verTodas')
            ->assertViewHas('alerts', fn ($alerts) => in_array($leida->id, $alerts->pluck('id')->all(), true));
    }

    public function test_abrir_una_alert_ya_leida_sigue_funcionando_aunque_la_pestana_este_en_no_leidas(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $alert = Alert::factory()->for($user)->leida()->create([
            'related_type' => Project::class,
            'related_id' => $project->id,
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrir', $alert->id)
            ->assertRedirect(route('proyectos.show', $project->id));
    }

    public function test_eliminar_hace_soft_delete_de_la_alert(): void
    {
        $user = User::factory()->create();
        $alert = Alert::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('eliminar', $alert->id);

        $this->assertSoftDeleted('alerts', ['id' => $alert->id]);
    }

    public function test_no_puede_eliminar_una_alert_de_otro_usuario(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $alert = Alert::factory()->for($otherUser)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('eliminar', $alert->id);

        $this->assertDatabaseHas('alerts', ['id' => $alert->id, 'deleted_at' => null]);
    }

    public function test_marcar_todas_leidas_marca_solo_las_del_usuario_y_globales(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $mine = Alert::factory()->for($user)->create();
        $global = Alert::factory()->global()->create();
        $ajena = Alert::factory()->for($otherUser)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarTodasLeidas');

        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNotNull($global->fresh()->read_at);
        $this->assertNull($ajena->fresh()->read_at);
    }
}
