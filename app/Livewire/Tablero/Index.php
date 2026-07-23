<?php

namespace App\Livewire\Tablero;

use App\Models\Alert;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tablero "Trello" personal (ruta `/tablero/{user?}`): una tarjeta = un
 * proyecto asignado (decisión de spec Fase 4 — más simple que un modelo de
 * tareas granulares). Reutiliza el estado ya calculado de `Project`
 * (`progress`/`in_review`) para las 4 columnas; "Atrasado" se muestra como
 * insignia sobre la tarjeta, no como columna aparte (así una tarjeta no
 * "desaparece" de su columna de flujo real solo por estar atrasada).
 *
 * Visibilidad: cada usuario ve su propio tablero por defecto. El admin
 * puede además ver el tablero de cualquier otro usuario pasando `{user}` en
 * la URL (con un selector en la vista) — un no-admin que intente ver el
 * tablero de otro por URL directa recibe un 403 real.
 *
 * Mover una tarjeta (`moverColumna`, invocado desde SortableJS vía
 * `$wire.moverColumna(...)` — ver `onEnd` en la vista) actualiza
 * `progress`/`in_review` según la columna destino, y notifica a todos los
 * administradores cuando quien mueve NO es admin (brief: "cada vez que un
 * usuario mueva algo el administrador debe ser notificado").
 */
#[Layout('layouts.app')]
class Index extends Component
{
    public User $boardOwner;

    public bool $showTarjetaModal = false;

    public ?int $tarjetaProjectId = null;

    public int $tarjetaModalNonce = 0;

    /**
     * Buscador por nombre de proyecto (admin-only en la vista, brief:
     * "la barra de búsqueda y creación de proyectos para el administrador"
     * — igual que en `App\Livewire\Proyectos\Index`, para que el admin no
     * dependa de entrar por "Gestión de proyectos" para buscar/crear).
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    public bool $showFormModal = false;

    public int $formNonce = 0;

    public ?string $flashMessage = null;

    /**
     * Las 4 columnas, en el orden en que deben aparecer de izquierda a
     * derecha.
     *
     * @return array<int, string>
     */
    public static function columnas(): array
    {
        return ['Pendiente', 'En progreso', 'Revisión', 'Completado'];
    }

    /**
     * Color de acento por columna. Pendiente/En progreso/Completado
     * reutilizan los mismos colores semánticos que `App\View\Components\Badge`
     * ya usa para estos estados (Fase 6). Revisión es la única excepción
     * deliberada: Badge la comparte con Pendiente (ámbar), pero en un
     * tablero con columnas ADYACENTES ese empate de color es confuso — aquí
     * se le da violeta propio para que las 4 columnas sean distinguibles a
     * simple vista.
     *
     * "Atrasado" no es una columna del tablero (ver docblock de la clase),
     * pero se agrega aquí también porque `Proyectos\Index` reutiliza esta
     * misma paleta para sus 5 tarjetas de "Proyectos por estado" (mismo
     * color rojo que ya usa `App\View\Components\Badge`).
     *
     * @return array<string, array{dot: string, header: string, border: string}>
     */
    public static function columnaMeta(): array
    {
        return [
            'Pendiente' => ['dot' => 'bg-amber-400', 'header' => 'text-amber-600 dark:text-amber-400', 'border' => 'border-t-amber-400'],
            'En progreso' => ['dot' => 'bg-blue-500', 'header' => 'text-blue-600 dark:text-blue-400', 'border' => 'border-t-blue-500'],
            'Revisión' => ['dot' => 'bg-violet-500', 'header' => 'text-violet-600 dark:text-violet-400', 'border' => 'border-t-violet-500'],
            'Completado' => ['dot' => 'bg-emerald-500', 'header' => 'text-emerald-600 dark:text-emerald-400', 'border' => 'border-t-emerald-500'],
            'Atrasado' => ['dot' => 'bg-red-500', 'header' => 'text-red-600 dark:text-red-400', 'border' => 'border-t-red-500'],
        ];
    }

    public function mount(?User $user = null): void
    {
        $viewer = auth()->user();
        $target = $user ?? $viewer;

        if ($target->id !== $viewer->id && $viewer->role !== 'admin') {
            abort(403, 'No tienes permiso para ver el tablero de otro usuario.');
        }

        $this->boardOwner = $target;
    }

    /**
     * @return Collection<int, User>
     */
    public function usuariosDisponibles(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Clasifica un proyecto en su columna según el mismo estado que ya usa
     * `Project::status()` (progress/in_review) — sin incluir "Atrasado"
     * como bucket propio, ver docblock de la clase.
     */
    public static function columnaDe(Project $project): string
    {
        return match (true) {
            (bool) $project->in_review => 'Revisión',
            $project->progress >= 100 => 'Completado',
            $project->progress <= 0 => 'Pendiente',
            default => 'En progreso',
        };
    }

    /**
     * Traduce la columna destino a progress/in_review y guarda — única
     * fuente de verdad de este mapeo, reutilizada por el tablero personal
     * (aquí) y por el tablero macro del admin
     * (`App\Livewire\Proyectos\TableroAdmin`).
     */
    public static function aplicarColumna(Project $project, string $columna): void
    {
        if (! in_array($columna, self::columnas(), true)) {
            return;
        }

        match ($columna) {
            'Pendiente' => $project->fill(['progress' => 0, 'in_review' => false]),
            'En progreso' => $project->fill([
                'progress' => in_array($project->progress, [0, 100], true) ? 50 : $project->progress,
                'in_review' => false,
            ]),
            'Revisión' => $project->fill(['in_review' => true]),
            'Completado' => $project->fill(['progress' => 100, 'in_review' => false]),
        };

        $project->save();
    }

    /**
     * Mueve un proyecto a una columna: traduce la columna destino a
     * progress/in_review (mismo mapeo para las 4 columnas, ver docblock de
     * la clase), y notifica a los admins si quien mueve no es admin.
     */
    public function moverColumna(int $projectId, string $columna): void
    {
        if (! in_array($columna, self::columnas(), true)) {
            return;
        }

        $project = $this->boardOwner->assignedProjects()->find($projectId);

        if (! $project) {
            return;
        }

        self::aplicarColumna($project, $columna);

        $mover = auth()->user();
        $project->registrarActividad("Movió la tarjeta a \"{$columna}\".", $mover->id);

        if ($mover->role !== 'admin') {
            User::where('role', 'admin')->get(['id'])->each(function (User $admin) use ($mover, $project, $columna) {
                Alert::create([
                    'user_id' => $admin->id,
                    'title' => 'Proyecto actualizado',
                    'body' => "{$mover->name} movió el proyecto \"{$project->name}\" a \"{$columna}\".",
                    'type' => 'cambios_solicitados',
                    'related_type' => Project::class,
                    'related_id' => $project->id,
                ]);
            });
        }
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
     * Abre `ProyectoModal` en modo "crear" — mismo componente que usa
     * `App\Livewire\Proyectos\Index`, reutilizado tal cual (maneja
     * cliente/tablero/servicio/hitos/responsables por sí solo). Guardado
     * server-side aparte del `@if (esAdmin)` de la vista: un no-admin no
     * debe poder invocar esto ni manipulando el DOM/wire:click.
     */
    public function crear(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('proyecto-guardado')]
    public function onProyectoGuardado(int $projectId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->flashMessage = $wasCreated ? 'Proyecto creado correctamente.' : 'Proyecto actualizado correctamente.';
    }

    #[On('cerrar-modal-proyecto')]
    public function cerrarModalProyecto(): void
    {
        $this->showFormModal = false;
    }

    public function render()
    {
        $projects = $this->boardOwner->assignedProjects()->with(['client', 'assignedUsers', 'labels'])->get();

        if ($this->search !== '') {
            $projects = $projects->filter(fn (Project $p) => str_contains(mb_strtolower($p->name), mb_strtolower($this->search)))->values();
        }

        $columnas = collect(self::columnas())->mapWithKeys(fn (string $columna) => [
            $columna => $projects->filter(fn (Project $p) => self::columnaDe($p) === $columna)->values(),
        ]);

        $esAdmin = auth()->user()->role === 'admin';

        return view('livewire.tablero.index', [
            'columnas' => $columnas,
            'usuarios' => $esAdmin ? $this->usuariosDisponibles() : null,
        ]);
    }
}
