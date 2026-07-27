<?php

namespace App\Livewire\Tablero;

use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Label;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Crear/editar una tarjeta suelta (sin proyecto asociado) — brief: "debe
 * agregarse la opción de añadir más columnas y tarjetas sin que dependa de
 * crear un nuevo proyecto". Deliberadamente más simple que
 * `App\Livewire\Tablero\TarjetaModal` (tarjetas de proyecto): sin hitos, sin
 * adjuntos, sin historial — ver docblock de `App\Models\Card`.
 *
 * Un no-admin que crea una tarjeta queda como único responsable (sin
 * selector); un admin puede elegir cualquier combinación de responsables,
 * mismo criterio que `ProyectoModal` para los responsables de un proyecto.
 */
class TarjetaSueltaModal extends Component
{
    public ?int $cardId = null;

    public ?int $boardColumnId = null;

    public string $title = '';

    public string $description = '';

    public string $dueDate = '';

    public string $clienteId = '';

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    /** @var array<int, int> */
    public array $selectedLabelIds = [];

    public ?string $flashMessage = null;

    public function mount(?int $cardId = null, ?int $boardColumnId = null): void
    {
        $this->cardId = $cardId;
        $this->boardColumnId = $boardColumnId;

        if ($cardId) {
            $card = Card::with(['assignedUsers', 'labels'])->findOrFail($cardId);
            $this->boardColumnId = $card->board_column_id;
            $this->title = $card->title;
            $this->description = (string) $card->description;
            $this->dueDate = $card->due_date?->format('Y-m-d') ?? '';
            $this->clienteId = $card->client_id ? (string) $card->client_id : '';
            $this->selectedUserIds = $card->assignedUsers->pluck('id')->all();
            $this->selectedLabelIds = $card->labels->pluck('id')->all();

            return;
        }

        if (auth()->user()->role !== 'admin') {
            $this->selectedUserIds = [auth()->id()];
        }
    }

    /**
     * @return Collection<int, BoardColumn>
     */
    public function columnasDisponibles(): Collection
    {
        return BoardColumn::orderBy('position')->get();
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, User>
     */
    public function usuariosDisponibles(): Collection
    {
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, Label>
     */
    public function etiquetasDisponibles(): Collection
    {
        return Label::orderBy('name')->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'boardColumnId' => ['required', 'exists:board_columns,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'dueDate' => ['nullable', 'date'],
            'clienteId' => ['nullable', 'exists:clients,id'],
            'selectedUserIds' => ['array'],
            'selectedUserIds.*' => ['exists:users,id'],
            'selectedLabelIds' => ['array', 'max:3'],
            'selectedLabelIds.*' => ['exists:labels,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => 'Escribe un título para la tarjeta.',
            'boardColumnId.required' => 'Elige una columna.',
            'selectedLabelIds.max' => 'Una tarjeta admite máximo 3 etiquetas.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $card = Card::updateOrCreate(
            ['id' => $this->cardId],
            [
                'board_column_id' => $this->boardColumnId,
                'client_id' => $this->clienteId !== '' ? $this->clienteId : null,
                'title' => $this->title,
                'description' => $this->description !== '' ? $this->description : null,
                'due_date' => $this->dueDate !== '' ? $this->dueDate : null,
            ]
        );

        $card->assignedUsers()->sync($this->selectedUserIds);
        $card->labels()->sync($this->selectedLabelIds);

        $this->dispatch('card-guardada');
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-card-suelta');
    }

    public function render()
    {
        return view('livewire.tablero.tarjeta-suelta-modal');
    }
}
