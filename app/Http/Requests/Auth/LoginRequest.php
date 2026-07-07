<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Mensaje genérico de credenciales inválidas. Se reutiliza deliberadamente
     * para el mismo caso "contraseña incorrecta" Y para "el nombre de usuario
     * no coincide con el dueño del email" — así no revelamos si un email
     * existe en el sistema por el valor tecleado en el campo visual "usuario".
     */
    private const CREDENCIALES_INVALIDAS = 'Estas credenciales no coinciden con nuestros registros.';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Mensajes en español para las reglas de formato de rules() de arriba.
     * Sin esto, Laravel cae en sus mensajes por defecto en inglés (vendor
     * lang/en/validation.php) porque APP_LOCALE se mantiene en "en" a
     * propósito (ver footgun de Fase 5 sobre Carbon::locale('es')) y la app
     * no publica lang/es/*. Detectado en QA: un correo con formato inválido
     * (ej. "usuario@dominio", sin TLD, que el atributo HTML type="email" del
     * navegador no bloquea) mostraba "The email field must be a valid email
     * address." en inglés.
     */
    public function messages(): array
    {
        return [
            'username.required' => 'El nombre de usuario es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * El formulario visual tiene 3 campos (usuario, correo, contraseña) por
     * fidelidad al mockup, pero la autenticación real solo depende de
     * email+password (lo único que Laravel valida contra la base de datos).
     * El campo "usuario" se revisa DESPUÉS de un Auth::attempt() exitoso: si
     * no coincide con el name real del dueño del email, se deshace el login y
     * se muestra el mismo error genérico de "credenciales inválidas" (nunca
     * un mensaje distinto que delate que el email sí existe).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => self::CREDENCIALES_INVALIDAS,
            ]);
        }

        $user = Auth::user();

        if ($user->status !== 'activo') {
            Auth::logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => match ($user->status) {
                    'inactivo' => 'Tu cuenta está inactiva. Contacta a un administrador de Esbozo para reactivarla.',
                    'suspendido' => 'Tu cuenta ha sido suspendida. Contacta a un administrador de Esbozo para más información.',
                    default => self::CREDENCIALES_INVALIDAS,
                },
            ]);
        }

        if (Str::lower(trim($user->name)) !== Str::lower(trim($this->string('username')))) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => self::CREDENCIALES_INVALIDAS,
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutos = (int) ceil($seconds / 60);

        throw ValidationException::withMessages([
            'email' => "Demasiados intentos de acceso. Intenta de nuevo en {$seconds} segundos ({$minutos} min).",
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
