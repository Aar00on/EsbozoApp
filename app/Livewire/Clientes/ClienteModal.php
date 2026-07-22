<?php

namespace App\Livewire\Clientes;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Clientes\Index`) para crear/editar
 * un cliente. Se monta con `clientId` (null = crear, int = editar) y se
 * remonta con un `wire:key` fresco cada vez que el padre lo abre (ver
 * `Index::$formNonce`), así que su estado de formulario nunca se arrastra
 * entre aperturas.
 *
 * ⚠️ Footgun de Fase 1 (ver brief Fase 4a): NUNCA escribir `Client::$status`
 * directamente al guardar el estado manual elegido en el dropdown — siempre
 * pasar por `Client::setManualStatus()`, que sincroniza `manual_status` y
 * decide `status` respetando la deuda actual del cliente.
 */
class ClienteModal extends Component
{
    /**
     * Lista curada de países para el dropdown (en español). Si el cliente
     * editado ya tenía un país fuera de esta lista (p. ej. datos demo
     * sembrados en inglés por Faker en Fase 1), se agrega como opción extra
     * en `countryOptions()` para no perderlo/sobreescribirlo en silencio al
     * guardar sin tocar el campo.
     *
     * @var array<int, string>
     */
    private const COUNTRIES = [
        'Argentina', 'Bolivia', 'Brasil', 'Canadá', 'Chile', 'Colombia',
        'Costa Rica', 'Cuba', 'Ecuador', 'El Salvador', 'España',
        'Estados Unidos', 'Francia', 'Alemania', 'Guatemala', 'Honduras',
        'Italia', 'Japón', 'México', 'Nicaragua', 'Panamá', 'Paraguay',
        'Perú', 'Portugal', 'Puerto Rico', 'Reino Unido',
        'República Dominicana', 'Uruguay', 'Venezuela', 'Otro',
    ];

    public ?int $clientId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $country = '';

    /**
     * Sentinel del <select> de país que revela el input de texto libre — ver
     * blade. Nunca se persiste tal cual: `guardar()` lo resuelve al nombre
     * escrito en `countryNuevoNombre` antes de validar.
     */
    public const COUNTRY_NUEVO = '__nuevo__';

    /**
     * Texto libre para un país que no está en la lista curada — solo se usa
     * cuando `country === self::COUNTRY_NUEVO`.
     */
    public string $countryNuevoNombre = '';

    public string $type = 'otro';

    /**
     * Estado manual elegido en el modal (activo/inactivo). "Con deuda" NO es
     * seleccionable manualmente: lo fuerza el sistema (ver
     * `Client::recalculateStatus()`), por eso no aparece como opción aquí.
     */
    public string $estado = 'activo';

    public bool $isVip = false;

    public string $notes = '';

    public function mount(?int $clientId = null): void
    {
        $this->clientId = $clientId;

        if ($clientId === null) {
            return;
        }

        $client = Client::findOrFail($clientId);

        $this->name = $client->name;
        $this->email = $client->email;
        $this->phone = $client->phone;
        $this->country = $client->country;
        $this->type = $client->type;
        // El select siempre parte del último valor MANUAL, no del `status`
        // visible (que puede estar forzado a con_deuda por el sistema).
        $this->estado = $client->manual_status;
        $this->isVip = $client->is_vip;
        $this->notes = (string) $client->notes;
    }

    /**
     * @return array<int, string>
     */
    public function countryOptions(): array
    {
        if ($this->country !== '' && ! in_array($this->country, self::COUNTRIES, true)) {
            return [$this->country, ...self::COUNTRIES];
        }

        return self::COUNTRIES;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('clients', 'email')->ignore($this->clientId),
            ],
            'phone' => ['required', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['corporativo', 'particular', 'otro'])],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
            'isVip' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un cliente con este correo electrónico.',
            'phone.required' => 'El teléfono es obligatorio.',
            'country.required' => 'Selecciona un país.',
            'type.required' => 'Selecciona el tipo de cliente.',
            'estado.required' => 'Selecciona el estado del cliente.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'country' => 'país',
            'type' => 'tipo de cliente',
            'estado' => 'estado',
        ];
    }

    public function guardar(): void
    {
        // Resuelve el sentinel "+ Agregar nuevo país" al nombre escrito
        // ANTES de validar, para que las reglas de abajo (required/max)
        // apliquen sobre el valor real que se va a guardar, no sobre el
        // sentinel.
        if ($this->country === self::COUNTRY_NUEVO) {
            $this->country = trim($this->countryNuevoNombre);
        }

        $this->validate();

        $wasCreated = $this->clientId === null;
        $client = $wasCreated ? new Client() : Client::findOrFail($this->clientId);

        $client->fill([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country' => $this->country,
            'type' => $this->type,
            'is_vip' => $this->isVip,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        // Ver footgun en el docblock de la clase: jamás asignar
        // `$client->status` a mano aquí.
        $client->setManualStatus($this->estado);

        $client->save();

        $this->dispatch('cliente-guardado', clientId: $client->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-cliente');
    }

    /**
     * Últimos 3 proyectos (pedidos) del cliente, más reciente primero — solo
     * tiene sentido al editar (`$clientId` ya existe); al crear, el cliente
     * todavía no tiene ningún proyecto.
     *
     * @return Collection<int, Project>
     */
    public function ultimosProyectos(): Collection
    {
        if ($this->clientId === null) {
            return collect();
        }

        return Project::where('client_id', $this->clientId)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->take(3)
            ->get();
    }

    public function render()
    {
        return view('livewire.clientes.cliente-modal', [
            'countries' => $this->countryOptions(),
            'ultimosProyectos' => $this->ultimosProyectos(),
        ]);
    }
}
