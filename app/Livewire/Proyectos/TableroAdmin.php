<?php

namespace App\Livewire\Proyectos;

use App\Livewire\Tablero\Index as TableroIndex;
use App\Models\Board;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tablero "macro" del administrador (ruta `/proyectos/tablero`, admin-only):
 * TODOS los proyectos, sin importar quién esté asignado — a diferencia de
 * `App\Livewire\Tablero\Index` (que filtra por `assignedUsers`). Reemplaza
 * la dona "Proyectos por Estado" que antes vivía en Reportes (brief: "la
 * sección de proyectos por estado debe estar dentro de proyectos... y solo
 * sea visible para el administrador") por una versión interactiva: mismas 4
 * columnas, con drag & drop real.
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
        return User::orderBy('name')->get(['id', 'name']);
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

    public function render()
    {
        $query = Project::query()->with(['client', 'assignedUsers', 'labels', 'board']);

        if ($this->boardIdFiltro !== '') {
            $query->where('board_id', $this->boardIdFiltro);
        }

        $projects = $query->get();

        $columnas = collect(TableroIndex::columnas())->mapWithKeys(fn (string $columna) => [
            $columna => $projects->filter(fn (Project $p) => TableroIndex::columnaDe($p) === $columna)->values(),
        ]);

        return view('livewire.proyectos.tablero-admin', [
            'columnas' => $columnas,
            'tableros' => $this->tableros(),
            'empleados' => $this->empleados(),
        ]);
    }
}
