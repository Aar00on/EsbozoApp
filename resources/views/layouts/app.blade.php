<!DOCTYPE html>
<html lang="es" class="{{ auth()->user()?->theme === 'dark' ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Esbozo App') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">

        {{-- Autenticado, la DB manda: se resincroniza la cookie `theme` (la
             leen los layouts guest server-side) por si difiere — p. ej. login
             desde otro navegador. --}}
        <script>document.cookie = 'theme={{ auth()->user()?->theme ?? 'light' }};path=/;max-age=31536000;SameSite=Lax';</script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-surface dark:bg-surface-dark" x-data="{ sidebarOpen: false }">
        <div class="min-h-screen lg:pl-64">
            {{-- Barra superior solo en móvil: el sidebar fijo es la navegación principal en desktop --}}
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-800 lg:hidden">
                <x-esbozo-logo size="sm" />
                <button type="button" @click="sidebarOpen = true" class="p-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200" aria-label="Abrir menú">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 bg-black/30 lg:hidden" @click="sidebarOpen = false"></div>

            <livewire:sidebar />

            @if (isset($title))
                <x-app-header :title="$title" :subtitle="$subtitle ?? null">
                    @isset($search)
                        <x-slot name="search">{{ $search }}</x-slot>
                    @endisset
                    @isset($actions)
                        <x-slot name="actions">{{ $actions }}</x-slot>
                    @endisset
                </x-app-header>
            @elseif (isset($header))
                <div class="px-6 sm:px-8 pt-8 pb-2 bg-surface dark:bg-surface-dark">
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $header }}</h1>
                </div>
            @endif

            <main class="px-6 sm:px-8 pb-12">
                {{ $slot }}
            </main>
        </div>

        <livewire:chat.widget />
    </body>
</html>
