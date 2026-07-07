<x-app-layout>
    <x-slot name="title">Vista General</x-slot>
    <x-slot name="subtitle">Bienvenido de nuevo, vamos a diseñar algo increíble hoy.</x-slot>

    <div class="bg-white rounded-2xl shadow-sm p-10 text-center">
        <p class="text-sm font-semibold uppercase tracking-wide text-primary-500">Próximamente</p>
        <p class="mt-2 text-gray-500 max-w-md mx-auto">
            El contenido real del tablero (métricas, proyectos activos, facturas recientes) se construye en la
            Fase 3. Has iniciado sesión correctamente como {{ auth()->user()->name }}.
        </p>
    </div>
</x-app-layout>
