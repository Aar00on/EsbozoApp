<?php

namespace App\Observers;

use App\Models\Milestone;

class MilestoneObserver
{
    /**
     * Al crear o actualizar (marcar/desmarcar) un hito, recalcular el
     * progreso cacheado del proyecto.
     */
    public function saved(Milestone $milestone): void
    {
        $milestone->project?->recalculateProgress();
    }

    /**
     * Al eliminar (soft delete) un hito, recalcular sobre los restantes.
     */
    public function deleted(Milestone $milestone): void
    {
        $milestone->project?->recalculateProgress();
    }

    /**
     * Al restaurar un hito eliminado, recalcular de nuevo.
     */
    public function restored(Milestone $milestone): void
    {
        $milestone->project?->recalculateProgress();
    }
}
