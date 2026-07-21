<?php

namespace App\Livewire\Notificaciones;

use App\Models\Alert;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Página completa "Resumen de alertas" (brief Fase 6a, ruta /notificaciones).
 * Lista las alerts del usuario autenticado + las globales (mismo criterio de
 * visibilidad que `App\Livewire\NotificationsDropdown::alertsQuery()`).
 *
 * Click en una alert marca `read_at` y navega al recurso relacionado — ver
 * `Alert::marcarLeidaYObtenerUrl()`, único punto de esa lógica (también la
 * usa el dropdown de campana). Por defecto solo se listan las no leídas —
 * una vez vista (marcada leída) desaparece de esta vista por defecto; el
 * toggle "Todas" permite ver también las ya leídas. También se pueden
 * eliminar (soft delete) y marcar todas como leídas de una vez.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'vista', except: false)]
    public bool $mostrarTodas = false;

    /**
     * Alcance de propiedad (las del usuario + globales) SIN filtrar por
     * leída/no leída — es la única regla de seguridad para `abrir()` y
     * `eliminar()`, independiente de qué pestaña esté activa en el listado.
     *
     * @return Builder<Alert>
     */
    private function alertsQuery()
    {
        $userId = auth()->id();

        return Alert::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')->orWhere('user_id', $userId);
            });
    }

    /**
     * Alcance para el LISTADO: mismo alcance de propiedad + filtro de
     * "no leídas" salvo que `$mostrarTodas` esté activo.
     *
     * @return Builder<Alert>
     */
    private function alertsParaListado()
    {
        $query = $this->alertsQuery();

        if (! $this->mostrarTodas) {
            $query->whereNull('read_at');
        }

        return $query;
    }

    public function verNoLeidas(): void
    {
        $this->mostrarTodas = false;
        $this->resetPage();
    }

    public function verTodas(): void
    {
        $this->mostrarTodas = true;
        $this->resetPage();
    }

    /**
     * Marca la alert como leída y redirige al recurso relacionado. Ignora
     * silenciosamente alerts inexistentes o que pertenezcan a otro usuario
     * (misma regla de visibilidad que el listado).
     */
    public function abrir(int $alertId)
    {
        $alert = $this->alertsQuery()->find($alertId);

        if (! $alert) {
            return null;
        }

        $url = $alert->marcarLeidaYObtenerUrl();

        if ($url) {
            return $this->redirect($url);
        }

        return null;
    }

    /**
     * Elimina (soft delete) una alert visible para este usuario, sin
     * marcarla como leída ni navegar — acción independiente de "abrir".
     */
    public function eliminar(int $alertId): void
    {
        $alert = $this->alertsQuery()->find($alertId);

        $alert?->delete();
    }

    /**
     * Marca como leídas todas las alerts del usuario (respeta la misma
     * regla de visibilidad que el listado, sin importar la pestaña activa).
     */
    public function marcarTodasLeidas(): void
    {
        $this->alertsQuery()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        $alerts = $this->alertsParaListado()->latest()->paginate(15);

        return view('livewire.notificaciones.index', [
            'alerts' => $alerts,
        ]);
    }
}
