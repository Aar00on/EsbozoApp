<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Esbozo App') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-surface">
        {{-- Header con degradado suave rosa/coral, como en el mockup de la landing --}}
        <header class="bg-gradient-to-r from-primary-50 via-white to-primary-50">
            <div class="max-w-6xl mx-auto px-6 py-5 flex items-center justify-between">
                <x-esbozo-logo size="sm" />

                <a href="https://wa.me/{{ config('esbozo.whatsapp_number') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold uppercase tracking-wide text-primary-600 hover:text-primary-700">
                    <x-icon name="whatsapp" class="h-4 w-4" />
                    Contactar en WhatsApp
                </a>
            </div>
        </header>

        <main class="max-w-3xl mx-auto px-6 py-20 sm:py-28 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-500 px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-white">
                <x-icon name="grid" class="h-3.5 w-3.5" />
                Esbozo Web
            </span>

            <h1 class="mt-6 text-4xl sm:text-6xl font-extrabold tracking-tight text-gray-900">
                Esbozo web <span class="text-primary-500">APP</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg text-gray-500 max-w-xl mx-auto">
                Bienvenido a Esbozo. Accede a tu panel de gestión para administrar clientes, proyectos y
                facturación de la agencia, todo en un solo lugar.
            </p>

            <a href="{{ route('login') }}"
               class="mt-10 inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-primary-500 to-primary-600 px-8 py-3.5 text-sm font-semibold text-white shadow-sm hover:from-primary-600 hover:to-primary-700 transition">
                Iniciar Sesión
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M14 5l7 7-7 7M21 12H3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        </main>

        <footer class="border-t border-gray-100">
            <div class="max-w-6xl mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-400">
                <p>&copy; {{ now()->year }} Todos los derechos reservados a Esbozo.</p>
                <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-1">
                    <a href="{{ route('legal.derechos') }}" class="hover:text-gray-600">Derechos de autor</a>
                    <a href="{{ route('legal.privacidad') }}" class="hover:text-gray-600">Política de privacidad</a>
                    <a href="{{ route('legal.terminos') }}" class="hover:text-gray-600">Términos de servicio</a>
                    <a href="{{ route('legal.cookies') }}" class="hover:text-gray-600">Cookies</a>
                </nav>
            </div>
        </footer>
    </body>
</html>
