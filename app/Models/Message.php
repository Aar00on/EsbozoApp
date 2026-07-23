<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje directo 1 a 1 entre dos usuarios (chat interno, brief: "un chat
 * para esta plataforma... como un Slack simple"). No hay modelo de
 * "Conversación" aparte: una conversación es simplemente el conjunto de
 * mensajes entre `sender_id` y `recipient_id` en cualquiera de las dos
 * direcciones — ver `App\Livewire\Chat\Widget` para cómo se arma el hilo.
 */
#[Fillable([
    'sender_id', 'recipient_id', 'body', 'read_at',
    'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * Determina si el adjunto (si lo hay) debe renderizarse inline como
     * imagen en el hilo, en vez de como una tarjeta de archivo descargable
     * — ver `App\Http\Controllers\MessageAttachmentDownloadController`,
     * que sirve el mismo criterio para decidir el Content-Disposition.
     */
    public function attachmentEsImagen(): bool
    {
        return $this->attachment_mime !== null && str_starts_with($this->attachment_mime, 'image/');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
