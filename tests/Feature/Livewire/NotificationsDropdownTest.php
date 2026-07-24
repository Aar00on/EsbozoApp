<?php

namespace Tests\Feature\Livewire;

use App\Livewire\NotificationsDropdown;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_the_authenticated_users_alerts_and_global_alerts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $mine = Alert::factory()->for($user)->create(['title' => 'Alerta propia']);
        $global = Alert::factory()->global()->create(['title' => 'Alerta global']);
        $ajena = Alert::factory()->for($otherUser)->create(['title' => 'Alerta ajena']);

        Livewire::actingAs($user)
            ->test(NotificationsDropdown::class)
            ->call('toggle')
            ->assertSet('open', true)
            ->assertSee($mine->body)
            ->assertSee($global->body)
            ->assertDontSee($ajena->body);
    }

    public function test_toggle_opens_and_closes_the_dropdown(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(NotificationsDropdown::class)
            ->assertSet('open', false);

        $component->call('toggle')->assertSet('open', true);
        $component->call('toggle')->assertSet('open', false);
    }

    public function test_unread_badge_reflects_only_unread_alerts_for_the_user(): void
    {
        $user = User::factory()->create();

        Alert::factory()->for($user)->leida()->create();
        Alert::factory()->for($user)->create();
        Alert::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(NotificationsDropdown::class)
            ->assertViewHas('unreadCount', 2);
    }

    public function test_it_does_not_dispatch_the_sound_on_initial_load_even_with_pre_existing_unread_alerts(): void
    {
        $user = User::factory()->create();
        Alert::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(NotificationsDropdown::class)
            ->assertNotDispatched('sonido-notificacion');
    }

    public function test_it_dispatches_the_sound_when_a_new_alert_arrives(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(NotificationsDropdown::class);

        Alert::factory()->for($user)->create();

        $component->call('$refresh')->assertDispatched('sonido-notificacion');
    }

    public function test_it_does_not_dispatch_the_sound_when_the_unread_count_is_unchanged(): void
    {
        $user = User::factory()->create();
        Alert::factory()->for($user)->create();

        $component = Livewire::actingAs($user)->test(NotificationsDropdown::class);

        $component->call('$refresh')->assertNotDispatched('sonido-notificacion');
    }

    public function test_eliminar_hace_soft_delete_y_no_afecta_a_otro_usuario(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $mine = Alert::factory()->for($user)->create();
        $ajena = Alert::factory()->for($otherUser)->create();

        $component = Livewire::actingAs($user)->test(NotificationsDropdown::class);

        $component->call('eliminar', $ajena->id);
        $this->assertDatabaseHas('alerts', ['id' => $ajena->id, 'deleted_at' => null]);

        $component->call('eliminar', $mine->id);
        $this->assertSoftDeleted('alerts', ['id' => $mine->id]);
    }
}
