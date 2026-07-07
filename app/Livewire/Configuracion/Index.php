<?php

namespace App\Livewire\Configuracion;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Configuración de usuario (Fase 6b): reemplaza el flujo estándar de Breeze
 * (`/profile`, en inglés) — ver decisión de spec en el reporte de la fase.
 * Full-page Livewire, 4 tarjetas según `docs/referencia/Pantallas
 * imagenes/Configuración.png`: avatar, nombre, correo, contraseña + toggles
 * de notificación.
 *
 * Cada tarjeta es un sub-formulario independiente con su propio método de
 * guardado — así un error de validación en una tarjeta no afecta el estado
 * de las otras (mismo patrón que los 3 formularios que reemplaza en
 * profile.edit original de Breeze).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    /** Subida temporal del avatar (Livewire la mueve al guardar). */
    public $avatar = null;

    public string $nuevoNombre = '';

    public string $nuevoCorreo = '';

    public string $passwordActual = '';

    public string $passwordNueva = '';

    public string $passwordConfirmacion = '';

    public bool $notifyEmail = true;

    public bool $notifyApp = true;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $user = Auth::user();

        $this->notifyEmail = (bool) $user->notify_email;
        $this->notifyApp = (bool) $user->notify_app;
    }

    /**
     * Se dispara automáticamente al seleccionar un archivo en el input del
     * avatar (Livewire llama a `updated{Prop}` cuando `wire:model` cambia).
     * No hay botón "Guardar" separado para el avatar en el mockup — el ícono
     * de cámara abre el selector y la subida se confirma sola.
     */
    public function updatedAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'max:2048'],
        ], [], ['avatar' => 'avatar']);

        $user = Auth::user();
        $rutaAnterior = $user->avatar_path;

        $nuevaRuta = $this->avatar->store('avatars', 'public');

        $user->avatar_path = $nuevaRuta;
        $user->save();

        // Se borra el archivo viejo DESPUÉS de guardar el nuevo (no antes) —
        // si el store() fallara, no se pierde el avatar anterior.
        if ($rutaAnterior && Storage::disk('public')->exists($rutaAnterior)) {
            Storage::disk('public')->delete($rutaAnterior);
        }

        $this->avatar = null;
        $this->flashMessage = 'Avatar actualizado correctamente.';
    }

    public function actualizarNombre(): void
    {
        $this->validate([
            'nuevoNombre' => ['required', 'string', 'max:255'],
        ], [
            'nuevoNombre.required' => 'El nuevo nombre es obligatorio.',
        ]);

        $user = Auth::user();
        $user->name = $this->nuevoNombre;
        $user->save();

        $this->nuevoNombre = '';
        $this->flashMessage = 'Nombre de usuario actualizado correctamente.';
    }

    public function actualizarCorreo(): void
    {
        $user = Auth::user();

        $this->validate([
            'nuevoCorreo' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'nuevoCorreo.required' => 'El nuevo correo electrónico es obligatorio.',
            'nuevoCorreo.email' => 'Ingresa un correo electrónico válido.',
            'nuevoCorreo.unique' => 'Ya existe una cuenta con este correo electrónico.',
        ]);

        $user->email = $this->nuevoCorreo;
        $user->save();

        $this->nuevoCorreo = '';
        $this->flashMessage = 'Correo electrónico actualizado correctamente.';
    }

    public function actualizarContrasena(): void
    {
        $this->validate([
            'passwordActual' => ['required', 'current_password'],
            'passwordNueva' => ['required', 'string', 'min:8'],
            // `confirmed` (la regla mágica de Laravel) exigiría que la
            // propiedad se llame exactamente `passwordNueva_confirmation` —
            // se usa `same` en el campo de confirmación en su lugar para
            // poder mantener el nombre `passwordConfirmacion` (coherente con
            // el resto del componente, camelCase).
            'passwordConfirmacion' => ['required', 'same:passwordNueva'],
        ], [
            'passwordActual.required' => 'La contraseña actual es obligatoria.',
            'passwordActual.current_password' => 'La contraseña actual no es correcta.',
            'passwordNueva.required' => 'La nueva contraseña es obligatoria.',
            'passwordNueva.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'passwordConfirmacion.required' => 'Confirma la nueva contraseña.',
            'passwordConfirmacion.same' => 'La confirmación no coincide con la nueva contraseña.',
        ]);

        $user = Auth::user();
        $user->password = $this->passwordNueva; // cast 'hashed' de User hashea automáticamente.
        $user->save();

        $this->passwordActual = '';
        $this->passwordNueva = '';
        $this->passwordConfirmacion = '';
        $this->flashMessage = 'Contraseña actualizada correctamente.';
    }

    /**
     * Los toggles persisten de inmediato (sin botón "Guardar" en el mockup).
     * v1 solo guarda el dato — no dispara ningún envío de correo nuevo (ver
     * Decisión de spec: los mails de alerts no se implementan en v1, ver
     * brief punto 7 y Fase 6a).
     */
    public function toggleNotifyEmail(): void
    {
        $this->notifyEmail = ! $this->notifyEmail;

        $user = Auth::user();
        $user->notify_email = $this->notifyEmail;
        $user->save();
    }

    public function toggleNotifyApp(): void
    {
        $this->notifyApp = ! $this->notifyApp;

        $user = Auth::user();
        $user->notify_app = $this->notifyApp;
        $user->save();
    }

    public function render()
    {
        return view('livewire.configuracion.index', [
            'user' => Auth::user()->fresh(),
        ]);
    }
}
