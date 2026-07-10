<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Toggle de tema claro/oscuro del app-header. El cambio visual (clase `dark`
 * en <html> + cookie `theme`) lo hace Alpine de forma síncrona en la vista;
 * este componente solo persiste la preferencia en `users.theme` para que el
 * siguiente page load salga pintado del servidor sin FOUC (ver layouts).
 */
class ThemeToggle extends Component
{
    /**
     * Persiste de inmediato, sin botón "Guardar" — mismo patrón que
     * toggleNotifyEmail/toggleNotifyApp en Configuracion\Index.
     */
    public function setTheme(string $theme): void
    {
        if (! in_array($theme, ['light', 'dark'], true)) {
            return;
        }

        $user = Auth::user();
        $user->theme = $theme;
        $user->save();
    }

    public function render()
    {
        return view('livewire.theme-toggle');
    }
}
