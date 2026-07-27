<?php

namespace App\Livewire\Proyectos;

use App\Livewire\Tablero\Index as TableroIndex;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tablero "macro" del administrador (ruta `/proyectos/tablero`, admin-only):
 * TODOS los proyectos, sin importar quién esté asignado — a diferencia de
 * `App\Livewire\Tablero\Index` (que filtra por `assignedUsers`). También
 * muestra la dona "Proyectos por Estado" (ver `Project::estadisticasPorEstado()`)
 * para que el admin la vea sin importar si entró por Proyectos o por "Mi
 * tablero" directamente.
 *
 * También es donde el admin crea/renombra tableros nombrados (brief:
 * "añadir la opción de agregar más tableros y cambiar nombre a los ya
 * creados") y filtra la vista por uno de ellos.
 */
#[Layout('layouts.app')]
class TableroAdmin extends Component
{
    #[Url(as: 'tablero', except: '')]
    public string $boardIdFiltro = '';

    public string $nuevoTableroNombre = '';

    public bool $showTarjetaModal = false;

    public ?int $tarjetaProjectId = null;

    public int $tarjetaModalNonce = 0;

    /**
     * Gestión de columnas EXTRA (100% personalizadas) — brief: "añadir más
     * columnas y tarjetas sin que dependa de crear un nuevo proyecto,
     * también de poder editar tanto las columnas como las tarjetas
     * creadas". Toda la ruta `/proyectos/tablero` ya es admin-only (ver
     * routes/web.php), así que no hace falta `abort_if` por método aquí.
     */
    public bool $showColumnaForm = false;

    public string $nuevaColumnaNombre = '';

    public string $nuevaColumnaColor = 'amber';

    /**
     * Color libre opcional (brief: "más variado... paleta rgb") — igual
     * criterio que `TarjetaModal::$nuevaEtiquetaHex`: vacío usa
     * `nuevaColumnaColor` (paleta curada), lleno manda sobre ella.
     */
    public string $nuevaColumnaHex = '';

    public bool $showCardModal = false;

    public ?int $editingCardId = null;

    public ?int $preselectedBoardColumnId = null;

    public int $cardModalNonce = 0;

    /**
     * @var 'proyecto'|'card'|null
     */
    public ?string $deletingTarjetaTipo = null;

    public ?int $deletingTarjetaId = null;

    public bool $showDeleteTarjetaModal = false;

    /**
     * @return Collection<int, Board>
     */
    public function tableros(): Collection
    {
        return Board::orderBy('name')->get();
    }

    /**
     * Lista de empleados para entrar al tablero personal de cada uno (brief:
     * "debe haber una sección para entrar al tablero de cada
     * usuario/empleado para poder ver el seguimiento de cada uno").
     *
     * @return Collection<int, User>
     */
    public function empleados(): Collection
    {
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
    }

    public function crearTablero(): void
    {
        $this->validate([
            'nuevoTableroNombre' => ['required', 'string', 'max:255'],
        ], [
            'nuevoTableroNombre.required' => 'Escribe el nombre del nuevo tablero.',
        ]);

        Board::create(['name' => $this->nuevoTableroNombre]);
        $this->nuevoTableroNombre = '';
    }

    public function renombrarTablero(int $boardId, string $nuevoNombre): void
    {
        $nuevoNombre = trim($nuevoNombre);

        if ($nuevoNombre === '') {
            return;
        }

        Board::whereKey($boardId)->update(['name' => $nuevoNombre]);
    }

    public function moverColumna(int $projectId, string $columna): void
    {
        $project = Project::find($projectId);

        if (! $project) {
            return;
        }

        TableroIndex::aplicarColumna($project, $columna);
        $project->registrarActividad("Movió la tarjeta a \"{$columna}\" (tablero admin).");
    }

    public function abrirTarjeta(int $projectId): void
    {
        $this->tarjetaProjectId = $projectId;
        $this->tarjetaModalNonce++;
        $this->showTarjetaModal = true;
    }

    #[On('cerrar-modal-tarjeta')]
    public function cerrarTarjetaModal(): void
    {
        $this->showTarjetaModal = false;
    }

    /**
     * @return Collection<int, BoardColumn>
     */
    public function boardColumnas(): Collection
    {
        return BoardColumn::orderBy('position')->with(['cards' => function ($query) {
            $query->whereNull('archived_at')->with(['client', 'assignedUsers', 'labels']);
        }])->get();
    }

    public function crearColumna(): void
    {
        $this->validate([
            'nuevaColumnaNombre' => ['required', 'string', 'max:100'],
            'nuevaColumnaColor' => ['required', Rule::in(array_keys(BoardColumn::colorOptions()))],
            'nuevaColumnaHex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'nuevaColumnaNombre.required' => 'Escribe el nombre de la columna.',
            'nuevaColumnaHex.regex' => 'El color libre debe ser un hex válido.',
        ]);

        $siguientePosicion = ((int) BoardColumn::max('position')) + 1;

        BoardColumn::create([
            'name' => $this->nuevaColumnaNombre,
            'position' => $siguientePosicion,
            'color' => $this->nuevaColumnaColor,
            'hex_color' => $this->nuevaColumnaHex !== '' ? $this->nuevaColumnaHex : null,
        ]);

        $this->nuevaColumnaNombre = '';
        $this->nuevaColumnaHex = '';
        $this->showColumnaForm = false;
    }

    public function renombrarColumna(int $boardColumnId, string $nuevoNombre): void
    {
        $nuevoNombre = trim($nuevoNombre);

        if ($nuevoNombre === '') {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['name' => $nuevoNombre]);
    }

    /**
     * Elegir un swatch de la paleta curada limpia cualquier color libre
     * previo (`hex_color`) — la paleta siempre manda cuando se usa
     * explícitamente, evita el estado confuso de "elegí un color de la
     * paleta pero sigue viéndose el hex viejo".
     */
    public function cambiarColorColumna(int $boardColumnId, string $color): void
    {
        if (! array_key_exists($color, BoardColumn::colorOptions())) {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['color' => $color, 'hex_color' => null]);
    }

    /**
     * Color libre (brief: "paleta rgb") — manda sobre `color` mientras esté
     * presente, ver `BoardColumn::meta()`.
     */
    public function cambiarColorHexColumna(int $boardColumnId, string $hex): void
    {
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['hex_color' => $hex]);
    }

    /**
     * Marca/desmarca una columna como "de cierre" — al mover una tarjeta
     * suelta ahí se marca `completed_at`, lo que alimenta la Meta Semanal
     * del escritorio (ver `App\Livewire\Dashboard::metaSemanal()`).
     */
    public function toggleColumnaDeCierre(int $boardColumnId): void
    {
        $columna = BoardColumn::find($boardColumnId);
        $columna?->update(['is_closing_column' => ! $columna->is_closing_column]);
    }

    /**
     * Elimina una columna extra: sus tarjetas se eliminan (soft delete) con
     * ella, no quedan huérfanas sin columna.
     */
    public function eliminarColumna(int $boardColumnId): void
    {
        $columna = BoardColumn::find($boardColumnId);

        if (! $columna) {
            return;
        }

        $columna->cards()->get()->each->delete();
        $columna->delete();
    }

    public function moverTarjetaSuelta(int $cardId, int $boardColumnId): void
    {
        $card = Card::find($cardId);
        $boardColumn = BoardColumn::find($boardColumnId);

        if (! $card || ! $boardColumn) {
            return;
        }

        $card->board_column_id = $boardColumn->id;
        $card->completed_at = $boardColumn->is_closing_column ? now() : null;
        $card->save();
    }

    public function crearTarjetaSuelta(int $boardColumnId): void
    {
        $this->editingCardId = null;
        $this->preselectedBoardColumnId = $boardColumnId;
        $this->cardModalNonce++;
        $this->showCardModal = true;
    }

    public function editarTarjetaSuelta(int $cardId): void
    {
        $this->editingCardId = $cardId;
        $this->preselectedBoardColumnId = null;
        $this->cardModalNonce++;
        $this->showCardModal = true;
    }

    #[On('card-guardada')]
    public function onCardGuardada(): void
    {
        $this->showCardModal = false;
        $this->editingCardId = null;
    }

    #[On('cerrar-modal-card-suelta')]
    public function cerrarModalCardSuelta(): void
    {
        $this->showCardModal = false;
    }

    /**
     * @param  'proyecto'|'card'  $tipo
     */
    public function confirmarEliminarTarjeta(string $tipo, int $id): void
    {
        $this->deletingTarjetaTipo = $tipo;
        $this->deletingTarjetaId = $id;
        $this->showDeleteTarjetaModal = true;
    }

    public function cancelarEliminarTarjeta(): void
    {
        $this->showDeleteTarjetaModal = false;
        $this->deletingTarjetaTipo = null;
        $this->deletingTarjetaId = null;
    }

    public function eliminarTarjeta(): void
    {
        if ($this->deletingTarjetaTipo === 'proyecto') {
            Project::find($this->deletingTarjetaId)?->delete();
        } elseif ($this->deletingTarjetaTipo === 'card') {
            Card::find($this->deletingTarjetaId)?->delete();
        }

        $this->showDeleteTarjetaModal = false;
        $this->deletingTarjetaTipo = null;
        $this->deletingTarjetaId = null;
    }

    /**
     * Mismo botón "Facturable" que en el tablero personal (ver
     * `App\Livewire\Tablero\Index::marcarFacturable()`) — toda esta ruta ya
     * es admin-only, no hace falta `abort_if` aquí.
     *
     * @param  'proyecto'|'card'  $tipo
     */
    public function marcarFacturable(string $tipo, int $id): void
    {
        if ($tipo === 'proyecto') {
            $project = Project::find($id);

            if (! $project || ! $project->client) {
                return;
            }

            $invoice = Invoice::borradorDelMes($project->client);
            $invoice->items()->create([
                'description' => $project->name,
                'quantity' => 1,
                'unit_price' => (float) ($project->estimated_cost ?? 0),
            ]);
        } elseif ($tipo === 'card') {
            $card = Card::find($id);

            if (! $card || ! $card->client) {
                return;
            }

            $invoice = Invoice::borradorDelMes($card->client);
            $invoice->items()->create([
                'description' => $card->title,
                'quantity' => 1,
                'unit_price' => 0,
            ]);
        }
    }

    /**
     * Mismo criterio que `App\Livewire\Tablero\Index::archivarTarjeta()`,
     * sin scoping por dueño (esta vista ya es org-wide/admin-only).
     *
     * @param  'proyecto'|'card'  $tipo
     */
    public function archivarTarjeta(string $tipo, int $id): void
    {
        if ($tipo === 'proyecto') {
            $project = Project::find($id);

            if ($project && $project->completed_at) {
                $project->update(['archived_at' => now()]);
            }
        } elseif ($tipo === 'card') {
            $card = Card::find($id);

            if ($card && $card->completed_at) {
                $card->update(['archived_at' => now()]);
            }
        }
    }

    public function render()
    {
        $query = Project::query()->whereNull('archived_at')->with(['client', 'assignedUsers', 'labels', 'board']);

        if ($this->boardIdFiltro !== '') {
            $query->where('board_id', $this->boardIdFiltro);
        }

        $projects = $query->get();

        $columnas = collect(TableroIndex::columnas())->mapWithKeys(fn (string $columna) => [
            $columna => $projects->filter(fn (Project $p) => TableroIndex::columnaDe($p) === $columna)->values(),
        ]);

        return view('livewire.proyectos.tablero-admin', [
            'columnas' => $columnas,
            'boardColumnas' => $this->boardColumnas(),
            'tableros' => $this->tableros(),
            'empleados' => $this->empleados(),
            'proyectosPorEstado' => Project::estadisticasPorEstado(),
        ]);
    }
}
