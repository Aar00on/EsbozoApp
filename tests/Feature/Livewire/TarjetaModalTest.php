<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\TarjetaModal;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\CardActivityLog;
use App\Models\CardAttachment;
use App\Models\Client;
use App\Models\Label;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TarjetaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_aborts_with_403_for_a_non_admin(): void
    {
        // Brief: "las tarjetas son tareas asignadas que se deben crear
        // desde mi tablero como administrador" — crear/editar es admin-only.
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->assertForbidden();
    }

    public function test_guardar_creates_a_new_card_with_assigned_users_and_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $empleado = User::factory()->create();
        $etiqueta = Label::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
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
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Diseño de logo')
            ->set('clienteId', (string) $cliente->id)
            ->call('guardar');

        $this->assertDatabaseHas('cards', ['title' => 'Diseño de logo', 'client_id' => $cliente->id]);
    }

    public function test_guardar_requires_a_title_and_a_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('guardar')
            ->assertHasErrors(['title' => 'required', 'boardColumnId' => 'required']);
    }

    public function test_guardar_rejects_more_than_3_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $etiquetas = Label::factory()->count(4)->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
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
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('title', 'Tarea existente')
            ->assertSet('boardColumnId', $columna->id);
    }

    public function test_guardar_updates_an_existing_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Título viejo']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('title', 'Título nuevo')
            ->call('guardar');

        $this->assertSame('Título nuevo', $card->fresh()->title);
    }

    public function test_guardar_etiqueta_creates_a_new_label_and_selects_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('etiquetaNombre', 'Urgente')
            ->call('guardarEtiqueta');

        $label = Label::where('name', 'Urgente')->firstOrFail();
        $component->assertSet('selectedLabelIds', [$label->id]);
    }

    public function test_guardar_etiqueta_can_use_a_free_hex_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('etiquetaNombre', 'Prioridad')
            ->set('etiquetaHex', '#ff5733')
            ->call('guardarEtiqueta');

        $label = Label::where('name', 'Prioridad')->firstOrFail();
        $this->assertSame('#ff5733', $label->hex_color);
    }

    public function test_guardar_etiqueta_refuses_a_4th_label_when_creating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiquetas = Label::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('selectedLabelIds', $etiquetas->pluck('id')->all())
            ->set('etiquetaNombre', 'Cuarta')
            ->call('guardarEtiqueta');

        $this->assertDatabaseMissing('labels', ['name' => 'Cuarta']);
    }

    public function test_editar_etiqueta_prefills_the_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create(['name' => 'Vieja', 'hex_color' => '#123456']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('editarEtiqueta', $etiqueta->id)
            ->assertSet('editingLabelId', $etiqueta->id)
            ->assertSet('etiquetaNombre', 'Vieja')
            ->assertSet('etiquetaHex', '#123456')
            ->assertSet('mostrarFormEtiqueta', true);
    }

    public function test_guardar_etiqueta_updates_an_existing_label_in_place(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create(['name' => 'Vieja']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('editarEtiqueta', $etiqueta->id)
            ->set('etiquetaNombre', 'Nueva')
            ->call('guardarEtiqueta');

        $this->assertSame('Nueva', $etiqueta->fresh()->name);
        $this->assertSame(1, Label::count());
    }

    public function test_eliminar_etiqueta_deletes_it_and_unselects_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('selectedLabelIds', [$etiqueta->id])
            ->call('eliminarEtiqueta', $etiqueta->id)
            ->assertSet('selectedLabelIds', []);

        $this->assertDatabaseMissing('labels', ['id' => $etiqueta->id]);
    }

    public function test_eliminar_etiqueta_also_detaches_it_from_a_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create();
        $project = Project::factory()->create();
        $project->labels()->attach($etiqueta->id);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('eliminarEtiqueta', $etiqueta->id);

        $this->assertDatabaseMissing('label_project', ['label_id' => $etiqueta->id]);
    }

    public function test_guardar_registers_activity_when_updating_an_existing_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Título viejo']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('title', 'Título nuevo')
            ->call('guardar');

        $this->assertDatabaseHas('card_activity_logs', [
            'card_id' => $card->id,
            'description' => 'Actualizó la tarjeta.',
        ]);
    }

    public function test_guardar_does_not_register_activity_when_creating_a_new_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Tarjeta nueva')
            ->call('guardar');

        $this->assertSame(0, CardActivityLog::count());
    }

    public function test_subir_archivo_stores_it_and_creates_an_attachment(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $file = UploadedFile::fake()->create('documento.pdf', 100);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo');

        $attachment = CardAttachment::where('card_id', $card->id)->firstOrFail();
        $this->assertSame('documento.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertDatabaseHas('card_activity_logs', [
            'card_id' => $card->id,
            'description' => 'Adjuntó el archivo "documento.pdf".',
        ]);
    }

    public function test_eliminar_archivo_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $path = 'card-attachments/'.$card->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = CardAttachment::factory()->create(['card_id' => $card->id, 'path' => $path]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('eliminarArchivo', $attachment->id);

        $this->assertDatabaseMissing('card_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
