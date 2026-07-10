<x-guest-layout>
    <x-slot name="title">Elige tu nueva contraseña</x-slot>
    <x-slot name="subtitle">Termina de recuperar tu cuenta con una nueva contraseña.</x-slot>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Correo electrónico
            </label>
            <div class="mt-1.5">
                <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 px-4 text-sm text-gray-900 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:focus:ring-primary-500" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Nueva contraseña
            </label>
            <div class="mt-1.5">
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 px-4 text-sm text-gray-900 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:focus:ring-primary-500" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Confirmar contraseña
            </label>
            <div class="mt-1.5">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                    class="block w-full rounded-xl border-0 bg-gray-100 py-3 px-4 text-sm text-gray-900 focus:ring-2 focus:ring-primary-400 dark:bg-gray-900 dark:text-gray-100 dark:focus:ring-primary-500" />
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-gradient-to-b from-primary-500 to-primary-600 py-3 text-sm font-semibold text-white shadow-sm hover:from-primary-600 hover:to-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-400 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition">
            Restablecer contraseña
        </button>
    </form>
</x-guest-layout>
