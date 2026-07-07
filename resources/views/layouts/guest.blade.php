<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Esbozo App') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="relative min-h-screen overflow-hidden bg-surface flex flex-col items-center justify-center px-4 py-10">
            {{-- Blob decorativo suave (fidelidad al mockup) --}}
            <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-primary-100 opacity-70 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-10 right-10 hidden sm:grid grid-cols-3 gap-3 opacity-60">
                @for ($i = 0; $i < 6; $i++)
                    <div class="h-6 w-6 rounded-md {{ $i % 2 === 0 ? 'bg-primary-100' : 'bg-transparent' }}"></div>
                @endfor
            </div>

            <div class="relative w-full max-w-md flex flex-col items-center">
                <a href="/" class="mb-6">
                    <x-esbozo-logo size="md" />
                </a>

                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 text-center">
                    {{ $title ?? 'Bienvenido a Esbozo' }}
                </h1>

                @if (isset($subtitle))
                    <p class="mt-2 text-sm text-gray-500 text-center max-w-sm">
                        {{ $subtitle }}
                    </p>
                @endif

                <div class="mt-8 w-full bg-white rounded-2xl shadow-sm px-6 py-8 sm:px-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 flex items-center gap-1.5 text-xs uppercase tracking-wide text-gray-400">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    </svg>
                    Conexión segura en Esbozo App
                </p>
            </div>
        </div>

        {{-- Estas páginas guest no renderizan ningún componente Livewire, pero
             forzamos su asset aquí para tener una única instancia de Alpine
             en toda la app (ver nota en resources/js/app.js). --}}
        @livewireScripts
    </body>
</html>
