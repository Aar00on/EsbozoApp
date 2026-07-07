<?php

namespace App\Livewire\Notificaciones;

use App\Models\Alert;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Página completa "Resumen de alertas" (brief Fase 6a, ruta /notificaciones).
 * Lista las alerts del usuario autenticado + las globales (mismo criterio de
 * visibilidad que `App\Livewire\NotificationsDropdown::alertsQuery()`).
 *
 * Click en una alert marca `read_at` y navega al recurso relacionado — ver
 * `Alert::marcarLeidaYObtenerUrl()`, único punto de esa lógica (también la
 * usa el dropdown de campana).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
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

    public function render()
    {
        $alerts = $this->alertsQuery()->latest()->paginate(15);

        return view('livewire.notificaciones.index', [
            'alerts' => $alerts,
        ]);
    }
}
