<?php

namespace App\Models;

use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tarjeta suelta del tablero (sin proyecto asociado obligatorio) — ver
 * docblock de la migración `create_cards_table` para el alcance elegido.
 * Sí tiene adjuntos e historial de actividad (mismo patrón que `Project`,
 * ver `App\Models\CardAttachment`/`CardActivityLog`) — solo hitos quedan
 * exclusivos de la gestión formal de proyectos.
 */
#[Fillable(['board_column_id', 'client_id', 'title', 'description', 'due_date', 'completed_at', 'archived_at', 'position'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BoardColumn, $this>
     */
    public function boardColumn(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    /**
     * @return HasMany<CardAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->latest();
    }

    /**
     * @return HasMany<CardActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(CardActivityLog::class)->latest();
    }

    /**
     * Registra una entrada en el historial de modificaciones de la tarjeta —
     * mismo patrón que `Project::registrarActividad()`.
     */
    public function registrarActividad(string $descripcion, ?int $userId = null): void
    {
        $this->activityLogs()->create([
            'user_id' => $userId ?? auth()->id(),
            'description' => $descripcion,
        ]);
    }
}
