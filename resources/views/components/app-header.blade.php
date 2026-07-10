@props(['title', 'subtitle' => null])

<header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between px-6 sm:px-8 py-6 bg-surface dark:bg-surface-dark">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-3">
        @isset($search)
            {{ $search }}
        @endisset

        <livewire:theme-toggle />
        <livewire:notifications-dropdown />

        @isset($actions)
            {{ $actions }}
        @endisset
    </div>
</header>
