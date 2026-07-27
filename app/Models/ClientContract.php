<?php

namespace App\Models;

use Database\Factories\ClientContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contrato dentro de una carpeta creada a mano por el admin (brief: "sección
 * de contratos de clientes... el mismo administrador debe tener la opción de
 * agregar carpeta" — ver docblock de `create_contract_folders_table`).
 * `client_id` es opcional, solo de referencia (ya no es la carpeta).
 * Admin-only en toda la superficie (Livewire + descarga), mismo patrón de
 * disco `local` que `App\Models\ProjectAttachment`.
 */
#[Fillable(['folder_id', 'client_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class ClientContract extends Model
{
    /** @use HasFactory<ClientContractFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ContractFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(ContractFolder::class, 'folder_id');
    }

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
