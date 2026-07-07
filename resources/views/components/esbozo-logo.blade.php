@props(['size' => 'md', 'withText' => true])

@php
    $sizes = [
        'sm' => ['box' => 'h-8 w-8', 'radius' => 'rounded-lg', 'icon' => 'h-4 w-4', 'text' => 'text-sm', 'tracking' => 'tracking-[0.2em]', 'gap' => 'gap-2'],
        'md' => ['box' => 'h-10 w-10', 'radius' => 'rounded-xl', 'icon' => 'h-5 w-5', 'text' => 'text-xl', 'tracking' => 'tracking-[0.3em]', 'gap' => 'gap-3'],
        'lg' => ['box' => 'h-14 w-14', 'radius' => 'rounded-2xl', 'icon' => 'h-7 w-7', 'text' => 'text-3xl', 'tracking' => 'tracking-[0.35em]', 'gap' => 'gap-4'],
    ][$size];
@endphp

{{--
    Logotipo de marca Esbozo: cuadro coral con glifo abstracto (espiral/enlace,
    inspirado en el ícono de docs/referencia/*.png — no se tiene el vector
    original) + wordmark "ESBOZO". Reutilizable en tamaños sm/md/lg.
--}}
<div {{ $attributes->merge(['class' => "inline-flex items-center {$sizes['gap']}"]) }}>
    <span class="flex items-center justify-center {{ $sizes['box'] }} {{ $sizes['radius'] }} bg-gradient-to-br from-primary-400 to-primary-600 shadow-sm shrink-0">
        <svg viewBox="0 0 24 24" fill="none" class="{{ $sizes['icon'] }} text-white" xmlns="http://www.w3.org/2000/svg">
            <path d="M7 12c0-2.76 2.24-5 5-5s5 2.24 5 5-2.24 5-5 5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
            <path d="M12 7c-2.76 0-5 2.24-5 5s2.24 5 5 5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" opacity="0.55" />
        </svg>
    </span>
    @if ($withText)
        <span class="font-bold {{ $sizes['text'] }} {{ $sizes['tracking'] }} text-gray-900 whitespace-nowrap">ESBOZO</span>
    @endif
</div>
