<?php

namespace App\Livewire\Archivo;

use App\Models\Card;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Archivo de tareas (brief: "un archivo de tareas organizado por clientes...
 * al momento de archivar una tarea ya hecha aparezca dentro del archivo y se
 * deba buscar con un filtro") — une tarjetas de proyecto archivadas
 * (`Project::archived_at`) y tarjetas sueltas archivadas
 * (`Card::archived_at`, ver `App\Models\Card`) en una sola vista de solo
 * lectura + acción "Desarchivar", agrupada por cliente.
 *
 * No pagina: el volumen de tareas archivadas de esta agencia es bajo (son
 * tareas YA completadas y archivadas manualmente, no el histórico completo
 * de todo lo que existe) — mismo criterio de escala ya usado en
 * `Proyectos\Index::estadisticasPorEstado()` para "traer todo y filtrar en
 * memoria".
 */
#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'cliente', except: '')]
    public string $clienteId = '';

    public ?string $flashMessage = null;

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @param  'proyecto'|'card'  $tipo
     */
    public function desarchivar(string $tipo, int $id): void
    {
        if ($tipo === 'proyecto') {
            $this->tareaVisible('proyecto', $id)?->update(['archived_at' => null]);
        } elseif ($tipo === 'card') {
            $this->tareaVisible('card', $id)?->update(['archived_at' => null]);
        }

        $this->flashMessage = 'Tarjeta devuelta al tablero activo.';
    }

    private function tareaVisible(string $tipo, int $id): Project|Card|null
    {
        $esAdmin = auth()->user()->role === 'admin';

        if ($tipo === 'proyecto') {
            $query = Project::whereKey($id)->whereNotNull('archived_at');
        } else {
            $query = Card::whereKey($id)->whereNotNull('archived_at');
        }

        if (! $esAdmin) {
            $query->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
        }

        return $query->first();
    }

    public function render()
    {
        $esAdmin = auth()->user()->role === 'admin';

        $proyectosQuery = Project::whereNotNull('archived_at')->with('client');
        $cardsQuery = Card::whereNotNull('archived_at')->with('client');

        if (! $esAdmin) {
            $proyectosQuery->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
            $cardsQuery->whereHas('assignedUsers', fn ($q) => $q->where('users.id', auth()->id()));
        }

        $tareas = $proyectosQuery->get()->map(fn (Project $p) => [
            'tipo' => 'proyecto',
            'id' => $p->id,
            'titulo' => $p->name,
            'clienteId' => $p->client_id,
            'clienteNombre' => $p->client?->name,
            'completedAt' => $p->completed_at,
            'archivedAt' => $p->archived_at,
        ])->concat($cardsQuery->get()->map(fn (Card $c) => [
            'tipo' => 'card',
            'id' => $c->id,
            'titulo' => $c->title,
            'clienteId' => $c->client_id,
            'clienteNombre' => $c->client?->name,
            'completedAt' => $c->completed_at,
            'archivedAt' => $c->archived_at,
        ]));

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $tareas = $tareas->filter(fn (array $t) => str_contains(mb_strtolower($t['titulo']), $needle));
        }

        if ($this->clienteId !== '') {
            $tareas = $tareas->filter(fn (array $t) => (string) $t['clienteId'] === $this->clienteId);
        }

        $porCliente = $tareas
            ->sortByDesc(fn (array $t) => $t['archivedAt'])
            ->groupBy(fn (array $t) => $t['clienteNombre'] ?? 'Sin cliente')
            ->sortKeys();

        return view('livewire.archivo.index', [
            'porCliente' => $porCliente,
            'clientes' => $this->clientesDisponibles(),
            'totalArchivadas' => $tareas->count(),
        ]);
    }
}
