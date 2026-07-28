<?php

namespace App\Models;

use Database\Factories\CardActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de modificaciones de una tarjeta — ver docblock de la migración
 * `create_card_activity_logs_table` y `App\Models\Card::registrarActividad()`.
 */
#[Fillable(['card_id', 'user_id', 'description'])]
class CardActivityLog extends Model
{
    /** @use HasFactory<CardActivityLogFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
