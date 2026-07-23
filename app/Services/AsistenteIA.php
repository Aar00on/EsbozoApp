<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Lib\Tools\BetaRunnableTool;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\ProjectAttachment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Chatbot con IA del chat interno (brief: "quiero buscar un documento de
 * hace 3 meses... puedo pedirle al chatbot que lo busque por mi y lo
 * adjunte en nuestro chat"). Se invoca desde `App\Livewire\Chat\Widget`
 * cuando el destinatario del mensaje es el usuario reservado `is_bot`
 * sembrado por la migración `..._add_is_bot_to_users_table_and_seed...`.
 *
 * Usa el Tool Runner del SDK de Anthropic (`Client::$beta->messages->toolRunner()`)
 * con dos herramientas de solo lectura/escritura controlada:
 * - `buscar_documentos`: consulta facturas y/o adjuntos de proyecto reales.
 * - `adjuntar_documento`: resuelve el archivo real de UN resultado ya
 *   encontrado y lo deja disponible en `$adjuntoResuelto` para que el
 *   caller lo adjunte al `Message` de respuesta (reutiliza
 *   `Message::attachment_path`, servido por
 *   `MessageAttachmentDownloadController` sin cambios).
 *
 * Ambas herramientas re-validan el acceso del usuario (mismo criterio que
 * `ProjectAttachmentDownloadController`: admin o asignado al proyecto) para
 * que el modelo no pueda "colarse" a un archivo fuera del alcance de quien
 * escribe, incluso si alucina un id.
 */
class AsistenteIA
{
    private const MODEL = 'claude-haiku-4-5';

    private const MAX_RESULTADOS = 10;

    public function responder(User $usuario, string $mensajeUsuario, Collection $historial): array
    {
        if (! config('services.anthropic.api_key')) {
            return [
                'body' => 'El Asistente IA todavía no está configurado (falta la clave de la API de Anthropic). Avísale a un administrador.',
                'attachment' => null,
            ];
        }

        $adjuntoResuelto = null;

        $client = new Client(apiKey: config('services.anthropic.api_key'));

        $buscarTool = new BetaRunnableTool(
            definition: [
                'name' => 'buscar_documentos',
                'description' => 'Busca facturas y/o archivos adjuntos de proyectos reales por palabra clave, tipo y rango de fechas. Úsala siempre antes de responder cuando el usuario pida encontrar, buscar o recuperar un documento, factura o archivo.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'consulta' => [
                            'type' => 'string',
                            'description' => 'Palabra clave: nombre de archivo, cliente, proyecto o código de factura. Opcional.',
                        ],
                        'tipo' => [
                            'type' => 'string',
                            'enum' => ['factura', 'adjunto', 'cualquiera'],
                            'description' => 'Qué tipo de documento buscar.',
                        ],
                        'desde' => [
                            'type' => 'string',
                            'description' => 'Fecha inicial en formato YYYY-MM-DD. Opcional.',
                        ],
                        'hasta' => [
                            'type' => 'string',
                            'description' => 'Fecha final en formato YYYY-MM-DD. Opcional.',
                        ],
                    ],
                    'required' => ['tipo'],
                ],
            ],
            run: fn (array $input): string => $this->buscarDocumentos($usuario, $input),
        );

        $adjuntarTool = new BetaRunnableTool(
            definition: [
                'name' => 'adjuntar_documento',
                'description' => 'Adjunta al chat un documento específico ya encontrado con buscar_documentos. Llama a esta función únicamente con un id devuelto por esa búsqueda, nunca con uno inventado.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'tipo' => ['type' => 'string', 'enum' => ['factura', 'adjunto']],
                        'id' => ['type' => 'integer'],
                    ],
                    'required' => ['tipo', 'id'],
                ],
            ],
            run: function (array $input) use ($usuario, &$adjuntoResuelto): string {
                return $this->adjuntarDocumento($usuario, $input, $adjuntoResuelto);
            },
        );

        $mensajes = $historial
            ->map(fn (Message $m) => [
                'role' => $m->sender_id === $usuario->id ? 'user' : 'assistant',
                'content' => $m->body !== '' ? $m->body : '(mensaje sin texto)',
            ])
            ->values()
            ->all();

        $mensajes[] = ['role' => 'user', 'content' => $mensajeUsuario];

        $runner = $client->beta->messages->toolRunner(
            maxTokens: 1024,
            messages: $mensajes,
            model: self::MODEL,
            tools: [$buscarTool, $adjuntarTool],
            maxIterations: 6,
            extraParams: [
                'system' => $this->systemPrompt(),
            ],
        );

        $textoFinal = '';

        foreach ($runner as $mensaje) {
            foreach ($mensaje->content as $bloque) {
                if ($bloque->type === 'text' && trim($bloque->text) !== '') {
                    $textoFinal = $bloque->text;
                }
            }
        }

        if ($textoFinal === '') {
            $textoFinal = 'No encontré información suficiente para responder. ¿Puedes darme más detalles?';
        }

        return ['body' => $textoFinal, 'attachment' => $adjuntoResuelto];
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        Eres el Asistente IA de Esbozo, integrado en el chat interno de la agencia. Ayudas a los empleados a encontrar facturas y archivos adjuntos de proyectos reales usando las herramientas disponibles, y a adjuntarlos directamente en esta conversación.

        Reglas:
        - Si el usuario pide buscar, encontrar o recuperar un documento, factura o archivo, usa primero buscar_documentos.
        - Si buscar_documentos devuelve una única coincidencia clara, adjúntala directamente con adjuntar_documento sin pedir confirmación.
        - Si hay varias coincidencias, descríbelas brevemente (título y fecha) y pregunta cuál adjuntar.
        - Si no hay coincidencias, dilo con claridad y sugiere afinar la búsqueda (otro nombre, cliente o rango de fechas).
        - Nunca inventes documentos ni ids: solo puedes adjuntar resultados que buscar_documentos haya devuelto en este turno.
        - Responde siempre en español, de forma breve y directa.
        PROMPT;
    }

    /**
     * Herramienta de solo lectura: nunca modifica datos, solo consulta
     * facturas/adjuntos reales dentro de lo que `$usuario` puede ver.
     */
    public function buscarDocumentos(User $usuario, array $input): string
    {
        $tipo = $input['tipo'] ?? 'cualquiera';
        $consulta = trim((string) ($input['consulta'] ?? ''));
        $desde = $this->parseFecha($input['desde'] ?? null);
        $hasta = $this->parseFecha($input['hasta'] ?? null);

        $resultados = [];

        if (in_array($tipo, ['factura', 'cualquiera'], true)) {
            array_push($resultados, ...$this->buscarFacturas($consulta, $desde, $hasta));
        }

        if (in_array($tipo, ['adjunto', 'cualquiera'], true)) {
            array_push($resultados, ...$this->buscarAdjuntos($usuario, $consulta, $desde, $hasta));
        }

        return json_encode(['resultados' => $resultados, 'total' => count($resultados)], JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buscarFacturas(string $consulta, ?Carbon $desde, ?Carbon $hasta): array
    {
        $query = Invoice::query();

        if ($consulta !== '') {
            $query->where(function ($q) use ($consulta) {
                $q->where('code', 'like', "%{$consulta}%")
                    ->orWhere('client_name', 'like', "%{$consulta}%");
            });
        }

        if ($desde) {
            $query->whereDate('issue_date', '>=', $desde);
        }

        if ($hasta) {
            $query->whereDate('issue_date', '<=', $hasta);
        }

        return $query->orderByDesc('issue_date')
            ->limit(self::MAX_RESULTADOS)
            ->get()
            ->map(fn (Invoice $factura) => [
                'id' => $factura->id,
                'tipo' => 'factura',
                'titulo' => "Factura {$factura->code}",
                'detalle' => "Cliente: {$factura->client_name} · Total: {$factura->total} · Estado: {$factura->status}",
                'fecha' => optional($factura->issue_date)->format('Y-m-d'),
            ])
            ->all();
    }

    /**
     * Adjuntos de proyecto: admin ve todos, un empleado solo los de
     * proyectos donde aparece como asignado — mismo criterio que
     * `App\Http\Controllers\ProjectAttachmentDownloadController`.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buscarAdjuntos(User $usuario, string $consulta, ?Carbon $desde, ?Carbon $hasta): array
    {
        $query = ProjectAttachment::query()->with(['project.client']);

        if ($usuario->role !== 'admin') {
            $query->whereHas('project.assignedUsers', fn ($q) => $q->where('users.id', $usuario->id));
        }

        if ($consulta !== '') {
            $query->where(function ($q) use ($consulta) {
                $q->where('original_name', 'like', "%{$consulta}%")
                    ->orWhereHas('project', fn ($p) => $p->where('name', 'like', "%{$consulta}%"))
                    ->orWhereHas('project.client', fn ($c) => $c->where('name', 'like', "%{$consulta}%"));
            });
        }

        if ($desde) {
            $query->whereDate('created_at', '>=', $desde);
        }

        if ($hasta) {
            $query->whereDate('created_at', '<=', $hasta);
        }

        return $query->orderByDesc('created_at')
            ->limit(self::MAX_RESULTADOS)
            ->get()
            ->map(fn (ProjectAttachment $adjunto) => [
                'id' => $adjunto->id,
                'tipo' => 'adjunto',
                'titulo' => $adjunto->original_name,
                'detalle' => "Proyecto: {$adjunto->project->name} · Cliente: {$adjunto->project->client->name}",
                'fecha' => $adjunto->created_at->format('Y-m-d'),
            ])
            ->all();
    }

    /**
     * Herramienta de escritura controlada: resuelve el archivo REAL de un
     * resultado de `buscarDocumentos()` y lo deja en `$adjuntoResuelto` (por
     * referencia) para que `responder()` lo adjunte al mensaje de
     * respuesta. Re-valida acceso por si el modelo alucina un id fuera de
     * lo que ya se le mostró.
     *
     * @param  array{path: string, name: string, mime: ?string, size: int}|null  $adjuntoResuelto
     */
    public function adjuntarDocumento(User $usuario, array $input, ?array &$adjuntoResuelto): string
    {
        $tipo = $input['tipo'] ?? null;
        $id = isset($input['id']) ? (int) $input['id'] : null;

        if (! in_array($tipo, ['factura', 'adjunto'], true) || ! $id) {
            return json_encode(['error' => 'Tipo o id inválido.']);
        }

        return $tipo === 'adjunto'
            ? $this->adjuntarArchivoDeProyecto($usuario, $id, $adjuntoResuelto)
            : $this->adjuntarFactura($id, $adjuntoResuelto);
    }

    private function adjuntarArchivoDeProyecto(User $usuario, int $id, ?array &$adjuntoResuelto): string
    {
        $adjunto = ProjectAttachment::with('project')->find($id);

        if (! $adjunto) {
            return json_encode(['error' => 'No se encontró el adjunto indicado.']);
        }

        $tieneAcceso = $usuario->role === 'admin'
            || $adjunto->project->assignedUsers()->where('users.id', $usuario->id)->exists();

        if (! $tieneAcceso) {
            return json_encode(['error' => 'El usuario no tiene permiso para acceder a ese archivo.']);
        }

        if (! Storage::disk('local')->exists($adjunto->path)) {
            return json_encode(['error' => 'El archivo ya no existe en el almacenamiento.']);
        }

        $adjuntoResuelto = [
            'path' => $adjunto->path,
            'name' => $adjunto->original_name,
            'mime' => $adjunto->mime_type,
            'size' => $adjunto->size,
        ];

        return json_encode(['ok' => true, 'mensaje' => "Adjuntado: {$adjunto->original_name}."], JSON_UNESCAPED_UNICODE);
    }

    private function adjuntarFactura(int $id, ?array &$adjuntoResuelto): string
    {
        $factura = Invoice::with('items')->find($id);

        if (! $factura) {
            return json_encode(['error' => 'No se encontró la factura indicada.']);
        }

        $nombreArchivo = "{$factura->code}.pdf";
        $path = 'chat-attachments/asistente-ia/'.$factura->id.'-'.$nombreArchivo;

        $pdf = Pdf::loadView('pdf.factura', ['invoice' => $factura])->output();
        Storage::disk('local')->put($path, $pdf);

        $adjuntoResuelto = [
            'path' => $path,
            'name' => $nombreArchivo,
            'mime' => 'application/pdf',
            'size' => Storage::disk('local')->size($path),
        ];

        return json_encode(['ok' => true, 'mensaje' => "Adjuntada la factura {$factura->code}."], JSON_UNESCAPED_UNICODE);
    }

    private function parseFecha(mixed $valor): ?Carbon
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        try {
            return Carbon::parse($valor);
        } catch (\Throwable) {
            return null;
        }
    }
}
