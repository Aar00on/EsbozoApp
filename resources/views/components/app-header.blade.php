@props(['title', 'subtitle' => null])

<header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between px-6 sm:px-8 py-6 bg-surface">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-3">
        @isset($search)
            {{ $search }}
        @endisset

        <livewire:notifications-dropdown />

        @isset($actions)
            {{ $actions }}
        @endisset
    </div>
</header>
