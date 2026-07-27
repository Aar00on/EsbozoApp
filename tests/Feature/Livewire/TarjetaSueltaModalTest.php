<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\TarjetaSueltaModal;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TarjetaSueltaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_non_admin_creating_a_card_is_auto_assigned_as_the_only_responsable(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaSueltaModal::class, ['boardColumnId' => $columna->id])
            ->assertSet('selectedUserIds', [$user->id]);
    }

    public function test_guardar_creates_a_new_card_with_assigned_users_and_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $empleado = User::factory()->create();
        $etiqueta = Label::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Preparar propuesta')
            ->set('selectedUserIds', [$empleado->id])
            ->set('selectedLabelIds', [$etiqueta->id])
            ->call('guardar');

        $this->assertDatabaseHas('cards', ['title' => 'Preparar propuesta', 'board_column_id' => $columna->id]);
        $card = Card::where('title', 'Preparar propuesta')->firstOrFail();
        $this->assertTrue($card->assignedUsers->pluck('id')->contains($empleado->id));
        $this->assertTrue($card->labels->pluck('id')->contains($etiqueta->id));
    }

    public function test_guardar_can_optionally_link_a_client(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $cliente = Client::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Diseño de logo')
            ->set('clienteId', (string) $cliente->id)
            ->call('guardar');

        $this->assertDatabaseHas('cards', ['title' => 'Diseño de logo', 'client_id' => $cliente->id]);
    }

    public function test_guardar_requires_a_title_and_a_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class)
            ->call('guardar')
            ->assertHasErrors(['title' => 'required', 'boardColumnId' => 'required']);
    }

    public function test_guardar_rejects_more_than_3_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $etiquetas = Label::factory()->count(4)->create();

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Tarjeta con muchas etiquetas')
            ->set('selectedLabelIds', $etiquetas->pluck('id')->all())
            ->call('guardar')
            ->assertHasErrors(['selectedLabelIds']);
    }

    public function test_mount_prefills_an_existing_card_for_editing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Tarea existente']);

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class, ['cardId' => $card->id])
            ->assertSet('title', 'Tarea existente')
            ->assertSet('boardColumnId', $columna->id);
    }

    public function test_guardar_updates_an_existing_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Título viejo']);

        Livewire::actingAs($admin)
            ->test(TarjetaSueltaModal::class, ['cardId' => $card->id])
            ->set('title', 'Título nuevo')
            ->call('guardar');

        $this->assertSame('Título nuevo', $card->fresh()->title);
    }
}
