<?php

namespace App\Livewire\Tablero;

use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Invoice;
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
     * Tarjeta suelta (sin proyecto, ver `App\Models\Card`) — brief: "debe
     * agregarse la opción de añadir más columnas y tarjetas sin que dependa
     * de crear un nuevo proyecto". Las columnas EXTRA (`board_columns`) las
     * gestiona el admin desde el tablero macro
     * (`App\Livewire\Proyectos\TableroAdmin`); aquí solo se listan/arrastran
     * y se crean/editan/eliminan tarjetas sueltas dentro de ellas.
     */
    public bool $showCardModal = false;

    public ?int $editingCardId = null;

    public ?int $preselectedBoardColumnId = null;

    public int $cardModalNonce = 0;

    /**
     * Modal de eliminar unificado: cubre tanto tarjetas de proyecto
     * (soft-delete del `Project`) como tarjetas sueltas (soft-delete del
     * `Card`) — un solo flujo de confirmación de marca para ambos tipos.
     *
     * @var 'proyecto'|'card'|null
     */
    public ?string $deletingTarjetaTipo = null;

    public ?int $deletingTarjetaId = null;

    public bool $showDeleteTarjetaModal = false;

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
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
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
            'Pendiente' => $project->fill(['progress' => 0, 'in_review' => false, 'completed_at' => null]),
            'En progreso' => $project->fill([
                'progress' => in_array($project->progress, [0, 100], true) ? 50 : $project->progress,
                'in_review' => false,
                'completed_at' => null,
            ]),
            'Revisión' => $project->fill(['in_review' => true, 'completed_at' => null]),
            // `completed_at` es lo que alimenta el widget "Meta Semanal" del
            // escritorio (brief: "por las tareas realizadas durante la
            // semana, de lunes a viernes") — necesita saber CUÁNDO se marcó
            // completada la tarjeta, algo que `progress = 100` por sí solo no
            // registra.
            'Completado' => $project->fill(['progress' => 100, 'in_review' => false, 'completed_at' => now()]),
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
        // Brief: "que solo lleguen notificaciones al emitirse una factura...
        // no en cada movimiento o acción realizada" — antes esto notificaba
        // a todos los admins en cada movimiento de tarjeta; queda el
        // historial de actividad (auditable dentro de la tarjeta), pero sin
        // disparar una alert/notificación push por cada drag & drop.
        $project->registrarActividad("Movió la tarjeta a \"{$columna}\".", $mover->id);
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
     * Columnas EXTRA (100% personalizadas, ver docblock de la clase) con las
     * tarjetas sueltas asignadas al dueño de este tablero — mismo criterio
     * de visibilidad que `assignedProjects()` para las 4 columnas fijas.
     *
     * @return Collection<int, BoardColumn>
     */
    public function boardColumnas(): Collection
    {
        return BoardColumn::orderBy('position')->with(['cards' => function ($query) {
            // `archived_at` fuera del tablero activo (brief: "que al momento
            // de archivar una tarea ya hecha aparezca dentro del archivo") —
            // ver App\Livewire\Archivo\Index para dónde SÍ se listan.
            $query->whereNull('archived_at')
                ->whereHas('assignedUsers', fn ($q) => $q->where('users.id', $this->boardOwner->id))
                ->with(['client', 'assignedUsers', 'labels']);
        }])->get();
    }

    /**
     * Arrastrar una tarjeta suelta entre columnas extra — mismo patrón que
     * `moverColumna()`, pero aquí el destino es un `BoardColumn` real (id),
     * no uno de los 4 nombres fijos.
     */
    public function moverTarjetaSuelta(int $cardId, int $boardColumnId): void
    {
        $card = $this->boardOwner->assignedCards()->find($cardId);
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
        $this->flashMessage = 'Tarjeta guardada correctamente.';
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

    /**
     * Soft delete real, ya sea del `Project` (mismo mecanismo que
     * `Proyectos\Index::eliminar()`) o del `Card` suelto — brief: "debe
     * permitirse eliminar las tarjetas del trello".
     */
    public function eliminarTarjeta(): void
    {
        if ($this->deletingTarjetaTipo === 'proyecto') {
            $this->boardOwner->assignedProjects()->find($this->deletingTarjetaId)?->delete();
        } elseif ($this->deletingTarjetaTipo === 'card') {
            $this->boardOwner->assignedCards()->find($this->deletingTarjetaId)?->delete();
        }

        $this->showDeleteTarjetaModal = false;
        $this->deletingTarjetaTipo = null;
        $this->deletingTarjetaId = null;
        $this->flashMessage = 'Tarjeta eliminada correctamente.';
    }

    /**
     * Botón "Facturable" de una tarjeta (brief: "que al hacer click se
     * agregue a la factura del mes de ese cliente, que no se emita la
     * factura, solo sería agregar ese concepto") — admin-only, mismo
     * criterio que el resto de acciones de Finanzas.
     *
     * @param  'proyecto'|'card'  $tipo
     */
    public function marcarFacturable(string $tipo, int $id): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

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
        } else {
            return;
        }

        $this->flashMessage = "Agregado a la factura borrador de {$invoice->client_name} de este mes.";
    }

    /**
     * Archiva una tarjeta ya completada (brief: "al momento de archivar una
     * tarea ya hecha aparezca dentro del archivo") — solo aplica a tarjetas
     * con `completed_at` ya marcado; una tarea a medias no se puede
     * archivar. Reversible desde `App\Livewire\Archivo\Index`
     * (`desarchivar()`), a diferencia de eliminar (soft delete real).
     *
     * @param  'proyecto'|'card'  $tipo
     */
    public function archivarTarjeta(string $tipo, int $id): void
    {
        if ($tipo === 'proyecto') {
            $project = $this->boardOwner->assignedProjects()->find($id);

            if ($project && $project->completed_at) {
                $project->update(['archived_at' => now()]);
            }
        } elseif ($tipo === 'card') {
            $card = $this->boardOwner->assignedCards()->find($id);

            if ($card && $card->completed_at) {
                $card->update(['archived_at' => now()]);
            }
        }

        $this->flashMessage = 'Tarjeta archivada correctamente.';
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
        $projects = $this->boardOwner->assignedProjects()->whereNull('archived_at')->with(['client', 'assignedUsers', 'labels'])->get();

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
            'boardColumnas' => $this->boardColumnas(),
        ]);
    }
}
