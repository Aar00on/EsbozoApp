<?php

namespace App\Models;

use Database\Factories\ClientContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contrato adjunto a un cliente (brief: "sección de contratos de clientes...
 * dentro de carpetas se pueda organizar los contratos de cada cliente" — la
 * "carpeta" es el propio `Client`, ver docblock de la migración
 * `create_client_contracts_table`). Admin-only en toda la superficie
 * (Livewire + descarga), mismo patrón de disco `local` que
 * `App\Models\ProjectAttachment`.
 */
#[Fillable(['client_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class ClientContract extends Model
{
    /** @use HasFactory<ClientContractFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
