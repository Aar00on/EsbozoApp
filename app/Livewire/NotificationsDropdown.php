<?php

namespace App\Livewire;

use App\Models\Alert;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class NotificationsDropdown extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    /**
     * Alertas relevantes para el usuario autenticado: las suyas + las
     * globales (user_id null).
     */
    protected function alertsQuery()
    {
        $userId = auth()->id();

        return Alert::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')->orWhere('user_id', $userId);
            });
    }

    /**
     * Marca la alert como leída y navega al recurso relacionado (Fase 6a) —
     * misma lógica que la página completa "Resumen de alertas", ver
     * `Alert::marcarLeidaYObtenerUrl()` (único punto de esta regla, evita
     * duplicarla entre el dropdown y la página completa).
     */
    public function abrir(int $alertId)
    {
        $alert = $this->alertsQuery()->find($alertId);

        if (! $alert) {
            return null;
        }

        $url = $alert->marcarLeidaYObtenerUrl();

        if ($url) {
            $this->open = false;

            return $this->redirect($url);
        }

        return null;
    }

    /**
     * Elimina (soft delete) una alert visible para este usuario desde el
     * dropdown, sin marcarla como leída ni navegar.
     */
    public function eliminar(int $alertId): void
    {
        $alert = $this->alertsQuery()->find($alertId);

        $alert?->delete();
    }

    public function render()
    {
        /** @var Collection<int, Alert> $alerts */
        // Últimas 5 (brief Fase 6a: "mostrar solo las últimas 5").
        $alerts = $this->alertsQuery()->latest()->limit(5)->get();
        $unreadCount = (clone $this->alertsQuery())->whereNull('read_at')->count();

        return view('livewire.notifications-dropdown', [
            'alerts' => $alerts,
            'unreadCount' => $unreadCount,
        ]);
    }
}
