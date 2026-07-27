<?php

namespace App\Livewire\Proyectos;

use App\Models\Board;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Panel "macro" del administrador de proyectos (ruta `/proyectos/tablero`,
 * admin-only): dona "Proyectos por Estado" (ver
 * `Project::estadisticasPorEstado()`) + gestión de tableros nombrados
 * (`App\Models\Board`, brief: "añadir la opción de agregar más tableros y
 * cambiar nombre a los ya creados") + accesos directos al tablero Trello
 * personal de cada empleado.
 *
 * Ya NO muestra tarjetas/columnas del tablero Trello (`App\Models\Card`,
 * `App\Models\BoardColumn`) — esa gestión vive por completo en
 * `App\Livewire\Tablero\Index` ("Mi tablero"), brief: "se debe separar
 * proyecto de tarjeta, no deben ser lo mismo... las tarjetas... se deben
 * crear desde mi tablero como administrador".
 */
#[Layout('layouts.app')]
class TableroAdmin extends Component
{
    #[Url(as: 'tablero', except: '')]
    public string $boardIdFiltro = '';

    public string $nuevoTableroNombre = '';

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

    public function render()
    {
        $query = Project::query()->whereNull('archived_at')->with(['client', 'board']);

        if ($this->boardIdFiltro !== '') {
            $query->where('board_id', $this->boardIdFiltro);
        }

        return view('livewire.proyectos.tablero-admin', [
            'proyectos' => $query->orderBy('name')->get(),
            'tableros' => $this->tableros(),
            'empleados' => $this->empleados(),
            'proyectosPorEstado' => Project::estadisticasPorEstado(),
        ]);
    }
}
