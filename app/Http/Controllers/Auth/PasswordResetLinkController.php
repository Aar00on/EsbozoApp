<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Mensajes en español para los códigos de estado que devuelve el password
     * broker de Laravel (Password::RESET_LINK_SENT, etc.). Se traduce aquí
     * en vez de publicar lang/es/passwords.php porque APP_LOCALE se mantiene
     * en "en" a propósito (ver footgun de Fase 5 sobre Carbon::locale('es'))
     * y el resto de la app tampoco usa archivos de idioma: todo el texto es
     * español literal directamente en el código (mismo patrón que
     * LoginRequest::CREDENCIALES_INVALIDAS).
     */
    private const MENSAJES = [
        Password::RESET_LINK_SENT => 'Te hemos enviado por correo el enlace para restablecer tu contraseña.',
        Password::INVALID_USER => 'No encontramos ningún usuario con ese correo electrónico.',
        Password::RESET_THROTTLED => 'Espera un momento antes de volver a intentarlo.',
    ];

    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        $mensaje = self::MENSAJES[$status] ?? __($status);

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', $mensaje)
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => $mensaje]);
    }
}
