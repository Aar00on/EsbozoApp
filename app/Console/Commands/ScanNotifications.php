<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Console\Command;

/**
 * Scan diario (brief Fase 6a) que genera 3 tipos de `Alert` a partir del
 * estado ya calculado de facturas/proyectos, con dedupe: no crea una alert
 * nueva si ya existe una NO LEÍDA del mismo `related_type`+`related_id`+
 * `type` — si la anterior ya fue leída, sí se genera una nueva la próxima
 * vez que la condición siga cumpliéndose.
 *
 * OJO: este comando NO marca facturas como vencidas — eso ya lo hace
 * `invoices:mark-overdue` (Fase 5), registrado ANTES que este en
 * routes/console.php para que corra primero en el mismo `schedule:run`.
 * Aquí solo se lee el estado `vencida` ya persistido, sin reimplementar la
 * regla "está vencida" en un segundo lugar.
 */
class ScanNotifications extends Command
{
    protected $signature = 'notifications:scan';

    protected $description = 'Genera alerts de pago_pendiente/proyecto_retrasado/entrega_proxima con dedupe de no-leídas.';

    public function handle(): int
    {
        $creadas = 0;
        $creadas += $this->scanFacturasVencidas();
        $creadas += $this->scanProyectosRetrasados();
        $creadas += $this->scanEntregasProximas();

        $this->info("Alerts generadas: {$creadas}.");

        return self::SUCCESS;
    }

    /**
     * No repetir alert `pago_pendiente`/`proyecto_retrasado`/`entrega_proxima`
     * si ya existe una NO LEÍDA para el mismo recurso+tipo (regla de dedupe
     * del brief). Devuelve false y permite crear una nueva si la anterior ya
     * fue marcada como leída.
     */
    private function yaExisteAlertaNoLeida(string $relatedType, int $relatedId, string $type): bool
    {
        return Alert::query()
            ->where('related_type', $relatedType)
            ->where('related_id', $relatedId)
            ->where('type', $type)
            ->whereNull('read_at')
            ->exists();
    }

    private function scanFacturasVencidas(): int
    {
        $creadas = 0;

        foreach (Invoice::where('status', 'vencida')->get() as $invoice) {
            if ($this->yaExisteAlertaNoLeida(Invoice::class, $invoice->id, 'pago_pendiente')) {
                continue;
            }

            Alert::create([
                'user_id' => null,
                'title' => 'Pago pendiente',
                'body' => sprintf(
                    'La factura %s de %s está vencida. Da seguimiento al cobro.',
                    $invoice->code,
                    $invoice->client_name,
                ),
                'type' => 'pago_pendiente',
                'related_type' => Invoice::class,
                'related_id' => $invoice->id,
            ]);

            $creadas++;
        }

        return $creadas;
    }

    /**
     * `Project::status` (accessor) es la única fuente de verdad para
     * "Atrasado" — no se reimplementa la fórmula aquí (due_date pasada +
     * progreso < 100).
     */
    private function scanProyectosRetrasados(): int
    {
        $creadas = 0;

        foreach (Project::all() as $project) {
            if ($project->status !== 'Atrasado') {
                continue;
            }

            if ($this->yaExisteAlertaNoLeida(Project::class, $project->id, 'proyecto_retrasado')) {
                continue;
            }

            Alert::create([
                'user_id' => null,
                'title' => 'Proyecto retrasado',
                'body' => "El proyecto {$project->name} presenta un retraso respecto a su fecha de entrega.",
                'type' => 'proyecto_retrasado',
                'related_type' => Project::class,
                'related_id' => $project->id,
            ]);

            $creadas++;
        }

        return $creadas;
    }

    private function scanEntregasProximas(): int
    {
        $creadas = 0;

        $proyectos = Project::where('progress', '<', 100)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [today(), today()->addDays(7)])
            ->get();

        foreach ($proyectos as $project) {
            if ($this->yaExisteAlertaNoLeida(Project::class, $project->id, 'entrega_proxima')) {
                continue;
            }

            Alert::create([
                'user_id' => null,
                'title' => 'Entrega próxima',
                'body' => "El proyecto {$project->name} debe entregarse antes del {$project->due_date->format('d/m/Y')}.",
                'type' => 'entrega_proxima',
                'related_type' => Project::class,
                'related_id' => $project->id,
            ]);

            $creadas++;
        }

        return $creadas;
    }
}
