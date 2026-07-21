<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'client_id', 'estimated_cost', 'service', 'order_date', 'due_date',
    'description', 'in_review', 'progress',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_cost' => 'decimal:2',
            'order_date' => 'date',
            'due_date' => 'date',
            'in_review' => 'boolean',
            'progress' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position');
    }

    /**
     * Empleados responsables asignados a este proyecto (varios por proyecto).
     * Determina tanto la visibilidad (un usuario no-admin solo ve los
     * proyectos donde aparece aquí) como qué tableros "Trello" personales
     * muestran este proyecto como tarjeta.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Mapeo valor crudo de columna `service` (enum) => etiqueta en español.
     * Único lugar donde debe vivir este mapeo — lo reutilizan el dropdown de
     * filtro/formulario de Proyectos y la ficha de proyecto (Fase 4b).
     *
     * @return array<string, string>
     */
    public static function serviceLabels(): array
    {
        return [
            'branding' => 'Branding',
            'web' => 'Desarrollo Web',
            'redes_sociales' => 'Redes Sociales',
            'app' => 'Aplicación',
            'ecommerce' => 'E-commerce',
            'otro' => 'Otro',
        ];
    }

    /**
     * Etiqueta en español del servicio de este proyecto (derivado, no es
     * columna).
     */
    protected function serviceLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => self::serviceLabels()[$this->service] ?? $this->service,
        );
    }

    /**
     * Status calculado (no es columna), con precedencia exacta de 5 niveles:
     *   1. due_date pasada y progreso < 100 => Atrasado
     *   2. in_review => Revisión
     *   3. progreso = 0 => Pendiente
     *   4. progreso 1-99 => En progreso
     *   5. progreso = 100 => Completado
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $isOverdue = $this->due_date !== null
                    && $this->due_date->lt(Carbon::today())
                    && $this->progress < 100;

                return match (true) {
                    $isOverdue => 'Atrasado',
                    (bool) $this->in_review => 'Revisión',
                    $this->progress === 0 => 'Pendiente',
                    $this->progress < 100 => 'En progreso',
                    default => 'Completado',
                };
            },
        );
    }

    /**
     * Recalcula `progress` a partir de los hitos actuales del proyecto:
     * hitos completados / total hitos * 100 (0 hitos => 0%).
     */
    public function recalculateProgress(): void
    {
        $total = $this->milestones()->count();
        $completed = $this->milestones()->where('is_completed', true)->count();

        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        if ($progress !== $this->progress) {
            $this->progress = $progress;
            $this->saveQuietly();
        }
    }
}
