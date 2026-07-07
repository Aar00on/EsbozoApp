<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Mensajes en español para los códigos de estado del password broker de
     * Laravel — ver nota extensa en PasswordResetLinkController::MENSAJES
     * sobre por qué se traduce aquí en vez de vía lang/es/*.
     */
    private const MENSAJES = [
        Password::PASSWORD_RESET => 'Tu contraseña ha sido restablecida.',
        Password::INVALID_USER => 'No encontramos ningún usuario con ese correo electrónico.',
        Password::INVALID_TOKEN => 'Este enlace de restablecimiento de contraseña no es válido.',
    ];

    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        $mensaje = self::MENSAJES[$status] ?? __($status);

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', $mensaje)
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => $mensaje]);
    }
}
