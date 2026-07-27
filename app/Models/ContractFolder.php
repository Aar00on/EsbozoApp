<?php

namespace App\Models;

use Database\Factories\ContractFolderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Carpeta de contratos creada a mano por el admin (brief: "el mismo
 * administrador debe tener la opción de agregar carpeta desde la sección de
 * contratos" — ver docblock de la migración `create_contract_folders_table`,
 * reemplaza la carpeta automática por cliente).
 */
#[Fillable(['name', 'created_by'])]
class ContractFolder extends Model
{
    /** @use HasFactory<ContractFolderFactory> */
    use HasFactory;

    /**
     * @return HasMany<ClientContract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(ClientContract::class, 'folder_id')->latest();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
