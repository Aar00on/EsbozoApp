<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('app.name', 'Esbozo App') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-surface">
        <div class="max-w-2xl mx-auto px-6 py-16">
            <a href="{{ route('landing') }}">
                <x-esbozo-logo size="sm" />
            </a>

            <h1 class="mt-8 text-2xl font-bold text-gray-900">{{ $title }}</h1>

            <div class="mt-3 inline-flex items-center gap-2 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-600">
                Borrador — pendiente de revisión de Will
            </div>

            <div class="mt-6 space-y-4 text-sm leading-relaxed text-gray-600">
                @foreach ($paragrafos as $parrafo)
                    <p>{{ $parrafo }}</p>
                @endforeach
            </div>

            <a href="{{ route('landing') }}" class="mt-10 inline-block text-sm font-semibold text-primary-600 hover:text-primary-700">
                &larr; Volver al inicio
            </a>
        </div>
    </body>
</html>
