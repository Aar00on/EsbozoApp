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
     * globales (user_id null). La generación real de alertas es de Fase 6;
     * aquí solo se listan las que ya existan.
     */
    protected function alertsQuery()
    {
        $userId = auth()->id();

        return Alert::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')->orWhere('user_id', $userId);
            });
    }

    public function render()
    {
        /** @var Collection<int, Alert> $alerts */
        $alerts = $this->alertsQuery()->latest()->limit(6)->get();
        $unreadCount = (clone $this->alertsQuery())->whereNull('read_at')->count();

        return view('livewire.notifications-dropdown', [
            'alerts' => $alerts,
            'unreadCount' => $unreadCount,
        ]);
    }
}
