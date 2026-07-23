<?php

namespace App\Livewire\Cuentas;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Cuentas (solo admin, la ruta /usuarios ya está
 * protegida por el middleware `admin` desde Fase 2 — ver routes/web.php).
 * Reemplaza el placeholder `modulos.proximamente` (Fase 6a).
 *
 * Sigue el mismo patrón que `App\Livewire\Clientes\Index`: ver
 * `resources/views/livewire/cuentas/index.blade.php` para el footgun de
 * Livewire (todo el contenido reactivo, incluidos los modales anidados,
 * dentro del único <div> raíz).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showFormModal = false;

    public ?int $editingUserId = null;

    /**
     * Ver `Clientes\Index::$formNonce` — mismo propósito: forzar un
     * `wire:key` fresco al abrir "Crear nueva cuenta" varias veces seguidas.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingUserId = null;

    public ?string $flashMessage = null;

    /**
     * Mensaje de error de negocio (auto-eliminación / último admin) — se
     * muestra en rojo, distinto de `$flashMessage` (verde, éxito).
     */
    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function crear(): void
    {
        $this->editingUserId = null;
        $this->formNonce++;
        $this->showFormModal = true;
        $this->errorMessage = null;
    }

    public function editar(int $userId): void
    {
        $this->editingUserId = $userId;
        $this->showFormModal = true;
        $this->errorMessage = null;
    }

    #[On('cuenta-guardada')]
    public function onCuentaGuardada(int $userId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingUserId = null;
        $this->flashMessage = $wasCreated ? 'Cuenta creada correctamente.' : 'Cuenta actualizada correctamente.';
    }

    #[On('cerrar-modal-cuenta')]
    public function cerrarModalCuenta(): void
    {
        $this->showFormModal = false;
        $this->editingUserId = null;
    }

    /**
     * Antes de abrir el modal de confirmación, valida las 2 reglas de
     * negocio (brief Fase 6a): no auto-eliminación, no eliminar al último
     * admin. Si alguna aplica, muestra el mensaje y ni siquiera abre el
     * modal — `eliminar()` vuelve a validar por defensa en profundidad.
     */
    public function confirmarEliminar(int $userId): void
    {
        $user = User::find($userId);

        if (! $user) {
            return;
        }

        $this->flashMessage = null;
        $motivo = $this->motivoBloqueoEliminacion($user);

        if ($motivo) {
            $this->errorMessage = $motivo;

            return;
        }

        $this->errorMessage = null;
        $this->deletingUserId = $userId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingUserId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en `User`, ya presente desde Fase 1).
     * Vuelve a validar las 2 reglas de negocio antes de borrar: `eliminar()`
     * puede llamarse aunque `confirmarEliminar()` ya lo haya bloqueado si el
     * estado del componente se manipula directamente (ver test de defensa en
     * profundidad).
     */
    public function eliminar(): void
    {
        $user = $this->deletingUserId ? User::find($this->deletingUserId) : null;

        if ($user) {
            $motivo = $this->motivoBloqueoEliminacion($user);

            if ($motivo) {
                $this->errorMessage = $motivo;
                $this->showDeleteModal = false;
                $this->deletingUserId = null;

                return;
            }

            $user->delete();
            $this->flashMessage = 'Cuenta eliminada correctamente.';
        }

        $this->showDeleteModal = false;
        $this->deletingUserId = null;
        $this->resetPage();
    }

    /**
     * Devuelve el mensaje de bloqueo si aplica alguna de las 2 reglas de
     * negocio, o null si la eliminación es válida.
     */
    private function motivoBloqueoEliminacion(User $user): ?string
    {
        if ($user->id === auth()->id()) {
            return 'No puedes eliminar tu propia cuenta.';
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return 'No puedes eliminar al último administrador del sistema.';
        }

        return null;
    }

    /**
     * @return Builder<User>
     */
    private function baseQuery()
    {
        // El "Asistente IA" (App\Services\AsistenteIA) es una cuenta de
        // sistema sembrada por migración, no un empleado — no debe
        // aparecer en la gestión de usuarios.
        $query = User::where('is_bot', false);

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            });
        }

        return $query;
    }

    public function render()
    {
        $users = $this->baseQuery()->orderBy('name')->paginate(10);

        return view('livewire.cuentas.index', [
            'users' => $users,
        ]);
    }
}
