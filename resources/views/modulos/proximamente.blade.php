<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>
    <x-slot name="subtitle">{{ $subtitle }}</x-slot>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm dark:shadow-none dark:ring-1 dark:ring-white/10 p-10 text-center">
        <p class="text-sm font-semibold uppercase tracking-wide text-primary-500">Próximamente</p>
        <p class="mt-2 text-gray-500 dark:text-gray-400 max-w-md mx-auto">
            El módulo de {{ strtolower($title) }} se construye en una fase posterior del proyecto.
        </p>
    </div>
</x-app-layout>
