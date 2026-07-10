<!DOCTYPE html>
<html lang="es" class="{{ request()->cookie('theme') === 'dark' ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('app.name', 'Esbozo App') }}</title>
        <script>
            (function () {
                if (! /(?:^|;\s*)theme=/.test(document.cookie)) {
                    var dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (dark) document.documentElement.classList.add('dark');
                    document.cookie = 'theme=' + (dark ? 'dark' : 'light') + ';path=/;max-age=31536000;SameSite=Lax';
                }
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 dark:text-gray-100 antialiased bg-surface dark:bg-surface-dark">
        <div class="max-w-2xl mx-auto px-6 py-16">
            <a href="{{ route('landing') }}">
                <x-esbozo-logo size="sm" />
            </a>

            <h1 class="mt-8 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $title }}</h1>

            <div class="mt-3 inline-flex items-center gap-2 rounded-full bg-primary-50 dark:bg-primary-500/10 px-3 py-1 text-xs font-semibold text-primary-600 dark:text-primary-400">
                Borrador — pendiente de revisión de Will
            </div>

            <div class="mt-6 space-y-4 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                @foreach ($paragrafos as $parrafo)
                    <p>{{ $parrafo }}</p>
                @endforeach
            </div>

            <a href="{{ route('landing') }}" class="mt-10 inline-block text-sm font-semibold text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300">
                &larr; Volver al inicio
            </a>
        </div>
    </body>
</html>
