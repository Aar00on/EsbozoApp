<?php

namespace App\Models;

use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'title', 'body', 'type', 'related_type', 'related_id', 'read_at'])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Metadatos de presentación (ícono de `<x-icon>` + clases de color +
     * etiqueta en español) por cada `type` del enum de la columna `alerts.type`
     * (ver migración `2026_07_06_233746_create_alerts_table`). Único lugar
     * donde debe vivir este mapeo — lo reutilizan el dropdown de campana y la
     * página "Resumen de alertas" (Fase 6a), siguiendo el mismo patrón que
     * `App\View\Components\Badge::MAP` / `Project::serviceLabels()`.
     *
     * @return array<string, array{label: string, icon: string, classes: string}>
     */
    public static function typeMeta(): array
    {
        return [
            'pago_pendiente' => ['label' => 'Pago pendiente', 'icon' => 'wallet', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
            'proyecto_retrasado' => ['label' => 'Proyecto retrasado', 'icon' => 'calendar', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],
            'nueva_solicitud' => ['label' => 'Nueva solicitud', 'icon' => 'info', 'classes' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'],
            'entrega_proxima' => ['label' => 'Entrega próxima', 'icon' => 'calendar', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
            'feedback' => ['label' => 'Feedback recibido', 'icon' => 'info', 'classes' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'],
            'pago_recibido' => ['label' => 'Pago recibido', 'icon' => 'wallet', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
            'cambios_solicitados' => ['label' => 'Cambios solicitados', 'icon' => 'pencil', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
            'cliente_nuevo' => ['label' => 'Cliente nuevo', 'icon' => 'user', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
            'proyecto_aprobado' => ['label' => 'Proyecto aprobado', 'icon' => 'check', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        ];
    }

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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * URL del recurso relacionado, para el click-to-navigate del dropdown de
     * campana y la página "Resumen de alertas". `Invoice`/`Client` no tienen
     * ficha dedicada todavía (Fase 6a brief), así que navegan a su listado.
     */
    public function resourceUrl(): ?string
    {
        return match ($this->related_type) {
            Project::class => route('proyectos.show', $this->related_id),
            Client::class => route('clientes.index'),
            Invoice::class => route('facturas.index'),
            PayrollPayment::class => route('nomina.mis-pagos'),
            default => null,
        };
    }

    /**
     * Marca la alert como leída (si no lo estaba ya) y devuelve la URL del
     * recurso relacionado. Único punto de esta lógica: lo usan tanto
     * `NotificationsDropdown` como `App\Livewire\Notificaciones\Index`, para
     * no duplicar la regla "click marca leída y navega".
     */
    public function marcarLeidaYObtenerUrl(): ?string
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }

        return $this->resourceUrl();
    }
}
