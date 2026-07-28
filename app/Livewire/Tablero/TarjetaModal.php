<?php

namespace App\Livewire\Tablero;

use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\CardActivityLog;
use App\Models\CardAttachment;
use App\Models\Client;
use App\Models\Label;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Crear/editar una tarjeta del tablero (brief: "las tarjetas son tareas
 * asignadas que se deben crear desde mi tablero como administrador") —
 * admin-only, `App\Livewire\Tablero\Index` ya gatea `crearTarjeta()`/
 * `editarTarjeta()`, pero se re-valida aquí también (una llamada directa a
 * este componente sin pasar por esos métodos no debe colarse).
 *
 * Tiene adjuntos e historial de actividad (mismo patrón que
 * `App\Livewire\Proyectos\Ficha` para proyectos) — solo visibles al editar
 * una tarjeta ya existente (`$cardId` no null), porque ambos dependen de que
 * la tarjeta ya tenga un id real. Sin hitos: eso sigue siendo exclusivo de
 * la gestión formal de proyectos.
 */
class TarjetaModal extends Component
{
    use WithFileUploads;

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

    /**
     * Crear/editar/eliminar etiquetas — antes solo se podían SELECCIONAR
     * etiquetas ya existentes (creadas desde la Ficha de un proyecto), sin
     * ninguna forma de gestionarlas desde una tarjeta. `editingLabelId` null
     * = el form crea una etiqueta nueva; con valor = edita esa etiqueta
     * existente (afecta a TODAS las tarjetas/proyectos que ya la usan, no
     * solo a esta).
     */
    public bool $mostrarFormEtiqueta = false;

    public ?int $editingLabelId = null;

    public string $etiquetaNombre = '';

    public string $etiquetaColor = '';

    public string $etiquetaHex = '';

    #[Validate('nullable|file|max:10240')] // 10MB
    public $nuevoArchivo = null;

    public ?string $flashMessage = null;

    public function mount(?int $cardId = null, ?int $boardColumnId = null): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->cardId = $cardId;
        $this->boardColumnId = $boardColumnId;
        $this->etiquetaColor = array_key_first(Label::colorOptions());

        if ($cardId) {
            $card = Card::with(['assignedUsers', 'labels'])->findOrFail($cardId);
            $this->boardColumnId = $card->board_column_id;
            $this->title = $card->title;
            $this->description = (string) $card->description;
            $this->dueDate = $card->due_date?->format('Y-m-d') ?? '';
            $this->clienteId = $card->client_id ? (string) $card->client_id : '';
            $this->selectedUserIds = $card->assignedUsers->pluck('id')->all();
            $this->selectedLabelIds = $card->labels->pluck('id')->all();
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
     * @return Collection<int, CardAttachment>
     */
    public function attachments(): Collection
    {
        return $this->cardId
            ? CardAttachment::where('card_id', $this->cardId)->latest()->get()
            : collect();
    }

    /**
     * @return Collection<int, CardActivityLog>
     */
    public function historial(): Collection
    {
        return $this->cardId
            ? CardActivityLog::where('card_id', $this->cardId)->with('user')->latest()->get()
            : collect();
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

    /**
     * Abre el form en modo "crear etiqueta nueva".
     */
    public function toggleFormEtiqueta(): void
    {
        if ($this->mostrarFormEtiqueta) {
            $this->mostrarFormEtiqueta = false;

            return;
        }

        $this->editingLabelId = null;
        $this->etiquetaNombre = '';
        $this->etiquetaHex = '';
        $this->etiquetaColor = array_key_first(Label::colorOptions());
        $this->mostrarFormEtiqueta = true;
    }

    /**
     * Abre el form pre-cargado con los datos de una etiqueta existente.
     */
    public function editarEtiqueta(int $labelId): void
    {
        $label = Label::findOrFail($labelId);

        $this->editingLabelId = $label->id;
        $this->etiquetaNombre = $label->name;
        $this->etiquetaColor = $label->hex_color ? array_key_first(Label::colorOptions()) : $label->color_classes;
        $this->etiquetaHex = (string) $label->hex_color;
        $this->mostrarFormEtiqueta = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function etiquetaRules(): array
    {
        return [
            'etiquetaNombre' => ['required', 'string', 'max:50'],
            'etiquetaHex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function guardarEtiqueta(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate($this->etiquetaRules(), [
            'etiquetaNombre.required' => 'Escribe el nombre de la etiqueta.',
            'etiquetaHex.regex' => 'El color libre debe ser un hex válido.',
        ]);

        if ($this->editingLabelId === null && count($this->selectedLabelIds) >= 3) {
            $this->flashMessage = 'Una tarjeta admite máximo 3 etiquetas.';

            return;
        }

        $wasCreated = $this->editingLabelId === null;

        $label = Label::updateOrCreate(
            ['id' => $this->editingLabelId],
            [
                'name' => $this->etiquetaNombre,
                'color_classes' => $this->etiquetaColor,
                'hex_color' => $this->etiquetaHex !== '' ? $this->etiquetaHex : null,
            ]
        );

        if ($wasCreated) {
            $this->selectedLabelIds[] = $label->id;
        }

        if ($this->cardId) {
            Card::find($this->cardId)?->registrarActividad(
                $wasCreated ? "Creó y agregó la etiqueta \"{$label->name}\"." : "Editó la etiqueta \"{$label->name}\"."
            );
        }

        $this->mostrarFormEtiqueta = false;
        $this->editingLabelId = null;
        $this->etiquetaNombre = '';
        $this->etiquetaHex = '';
    }

    /**
     * Elimina la etiqueta por completo (no solo de esta tarjeta) — afecta a
     * cualquier tarjeta/proyecto que ya la use, mismo criterio que borrar
     * una columna: es un recurso compartido, no algo exclusivo de esta
     * tarjeta.
     */
    public function eliminarEtiqueta(int $labelId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $label = Label::find($labelId);

        if (! $label) {
            return;
        }

        $nombre = $label->name;
        $label->delete();

        $this->selectedLabelIds = array_values(array_diff($this->selectedLabelIds, [$labelId]));

        if ($this->editingLabelId === $labelId) {
            $this->mostrarFormEtiqueta = false;
            $this->editingLabelId = null;
        }

        if ($this->cardId) {
            Card::find($this->cardId)?->registrarActividad("Eliminó la etiqueta \"{$nombre}\".");
        }
    }

    public function subirArchivo(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate(['nuevoArchivo' => ['nullable', 'file', 'max:10240']]);

        if (! $this->nuevoArchivo || ! $this->cardId) {
            return;
        }

        $card = Card::findOrFail($this->cardId);
        $path = $this->nuevoArchivo->store("card-attachments/{$card->id}", 'local');

        CardAttachment::create([
            'card_id' => $card->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoArchivo->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoArchivo->getMimeType(),
            'size' => $this->nuevoArchivo->getSize(),
        ]);

        $card->registrarActividad("Adjuntó el archivo \"{$this->nuevoArchivo->getClientOriginalName()}\".");
        $this->nuevoArchivo = null;
        $this->flashMessage = 'Archivo adjuntado correctamente.';
    }

    public function eliminarArchivo(int $attachmentId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $attachment = CardAttachment::where('card_id', $this->cardId)->find($attachmentId);

        if (! $attachment) {
            return;
        }

        Storage::disk('local')->delete($attachment->path);
        $nombre = $attachment->original_name;
        $attachment->delete();

        Card::find($this->cardId)?->registrarActividad("Eliminó el archivo \"{$nombre}\".");
    }

    public function guardar(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate();

        $wasCreated = $this->cardId === null;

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

        if (! $wasCreated) {
            $card->registrarActividad('Actualizó la tarjeta.');
        }

        $this->dispatch('card-guardada');
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-card-suelta');
    }

    public function render()
    {
        return view('livewire.tablero.tarjeta-modal', [
            'attachments' => $this->attachments(),
            'historial' => $this->historial(),
        ]);
    }
}
