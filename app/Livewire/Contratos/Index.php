<?php

namespace App\Livewire\Contratos;

use App\Models\Client;
use App\Models\ClientContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Sección de contratos de clientes (ruta `/contratos`, admin-only — brief:
 * "solo visible para el administrador"). Alcance elegido (ver
 * AskUserQuestion de esta fase): "una carpeta automática por cliente" — cada
 * `Client` YA ES su propia carpeta, no hay un árbol de carpetas manual. La
 * vista alterna entre una grilla de "carpetas" (un cliente = una carpeta) y,
 * al entrar a una, la lista de contratos de ese cliente con
 * subir/descargar/eliminar.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'cliente', except: '')]
    public ?int $selectedClientId = null;

    #[Validate('nullable|file|max:20480')] // 20MB
    public $nuevoContrato = null;

    public ?string $flashMessage = null;

    public function abrirCarpeta(int $clientId): void
    {
        $this->selectedClientId = $clientId;
    }

    public function volverACarpetas(): void
    {
        $this->selectedClientId = null;
        $this->nuevoContrato = null;
    }

    public function clienteSeleccionado(): ?Client
    {
        return $this->selectedClientId ? Client::find($this->selectedClientId) : null;
    }

    public function subirContrato(): void
    {
        $this->validate();

        $client = $this->clienteSeleccionado();

        if (! $client || ! $this->nuevoContrato) {
            return;
        }

        $path = $this->nuevoContrato->store("client-contracts/{$client->id}", 'local');

        ClientContract::create([
            'client_id' => $client->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoContrato->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoContrato->getMimeType(),
            'size' => $this->nuevoContrato->getSize(),
        ]);

        $this->nuevoContrato = null;
        $this->flashMessage = 'Contrato subido correctamente.';
    }

    public function eliminarContrato(int $contractId): void
    {
        $contract = ClientContract::where('client_id', $this->selectedClientId)->find($contractId);

        if (! $contract) {
            return;
        }

        Storage::disk('local')->delete($contract->path);
        $contract->delete();

        $this->flashMessage = 'Contrato eliminado correctamente.';
    }

    /**
     * @return Collection<int, Client>
     */
    public function carpetas(): Collection
    {
        $query = Client::query()->withCount('contracts')->orderBy('name');

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query->get();
    }

    public function render()
    {
        $cliente = $this->clienteSeleccionado();

        return view('livewire.contratos.index', [
            'carpetas' => $this->carpetas(),
            'cliente' => $cliente,
            'contratos' => $cliente?->contracts ?? collect(),
        ]);
    }
}
