<x-guest-layout>
    <x-slot name="title">Bienvenido a Esbozo</x-slot>
    <x-slot name="subtitle">Gestiona tus clientes y proyectos de forma eficiente.</x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        {{-- Nombre de usuario: campo visual por fidelidad al mockup. La autenticación
             real solo depende de email+password; si este valor no coincide con el
             nombre del dueño del email, se muestra el mismo error genérico. --}}
        <div>
            <label for="username" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Nombre de usuario
            </label>
            <div class="mt-1.5 relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400 dark:text-gray-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="9" cy="7.5" r="2.5" stroke="currentColor" stroke-width="1.6" />
                        <path d="M4 19c0-2.8 2.2-5 5-5 1 0 1.9.3 2.7.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        <path d="M15.2 14.3l4-4 1.5 1.5-4 4-2 .5.5-2z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    </svg>
                </span>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                    placeholder="Tu nombre completo"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 pl-11 pr-4 text-sm text-gray-900 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:ring-primary-500" />
            </div>
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <div>
            <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Correo electrónico
            </label>
            <div class="mt-1.5 relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400 dark:text-gray-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 6h16v12H4V6z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                        <path d="M4 7l8 6 8-6" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                    </svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                    placeholder="tu@empresa.com"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 pl-11 pr-4 text-sm text-gray-900 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:ring-primary-500" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ visible: false }">
            <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Contraseña
            </label>
            <div class="mt-1.5 relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400 dark:text-gray-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="5" y="10" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.6" />
                        <path d="M8 10V7a4 4 0 118 0v3" stroke="currentColor" stroke-width="1.6" />
                    </svg>
                </span>
                <input id="password" name="password" :type="visible ? 'text' : 'password'" required autocomplete="current-password"
                    placeholder="••••••••"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 pl-11 pr-11 text-sm text-gray-900 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:ring-primary-500" />
                <button type="button" @click="visible = !visible"
                    class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                    :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                    <svg x-show="!visible" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" stroke="currentColor" stroke-width="1.6" />
                        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6" />
                    </svg>
                    <svg x-show="visible" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 3l18 18M10.6 10.6a3 3 0 004.24 4.24M6.5 6.7C4 8.4 2 12 2 12s3.6 7 10 7c1.8 0 3.4-.45 4.7-1.1M17.8 17.9C20.1 16.1 22 12 22 12s-1.3-2.5-3.7-4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-gradient-to-b from-primary-500 to-primary-600 py-3 text-sm font-semibold text-white shadow-sm hover:from-primary-600 hover:to-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-400 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition">
            Iniciar Sesión
        </button>

        <div class="pt-4 border-t border-gray-100 dark:border-gray-700 text-center text-sm text-gray-600 dark:text-gray-300">
            ¿Olvidaste tu contraseña?
            <a href="{{ route('password.request') }}" class="font-semibold text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300">
                Recuperar contraseña
            </a>
        </div>
    </form>
</x-guest-layout>
