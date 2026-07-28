@props(['icon', 'iconClass' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300', 'label', 'value', 'variacion' => null, 'hint' => null])

<div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
    <div class="flex items-center justify-between">
        <span class="flex h-11 w-11 items-center justify-center rounded-full {{ $iconClass }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>

        @if ($variacion)
            <span class="inline-flex items-center gap-1 text-sm font-semibold {{ $variacion['up'] ? 'text-emerald-500 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                <x-icon :name="$variacion['up'] ? 'arrow-up' : 'arrow-down'" class="h-3.5 w-3.5" />
                {{ $variacion['value'] }}%
            </span>
        @endif
    </div>

    <p class="mt-5 text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">{{ $hint }}</p>
    @endif
</div>
