@props(['size' => 'md', 'withText' => true])

@php
    $sizes = [
        'sm' => ['box' => 'h-8 w-8', 'radius' => 'rounded-lg', 'icon' => 'h-4 w-4', 'text' => 'text-sm', 'tracking' => 'tracking-[0.2em]', 'gap' => 'gap-2'],
        'md' => ['box' => 'h-10 w-10', 'radius' => 'rounded-xl', 'icon' => 'h-5 w-5', 'text' => 'text-xl', 'tracking' => 'tracking-[0.3em]', 'gap' => 'gap-3'],
        'lg' => ['box' => 'h-14 w-14', 'radius' => 'rounded-2xl', 'icon' => 'h-7 w-7', 'text' => 'text-3xl', 'tracking' => 'tracking-[0.35em]', 'gap' => 'gap-4'],
    ][$size];
@endphp

{{--
    Logotipo de marca Esbozo: asset real (public/images/logo-icon.png) recortado
    del glifo del mockup (docs/referencia/Pantallas imagenes/Login.png, mejor
    resolución disponible ~34x34px, fondo transparente fuera del cuadro
    redondeado) + wordmark "ESBOZO". Reutilizable en tamaños sm/md/lg.
--}}
<div {{ $attributes->merge(['class' => "inline-flex items-center {$sizes['gap']}"]) }}>
    <img src="{{ asset('images/logo-icon.png') }}" alt="Esbozo" class="{{ $sizes['box'] }} {{ $sizes['radius'] }} shrink-0 object-contain">
    @if ($withText)
        <span class="font-bold {{ $sizes['text'] }} {{ $sizes['tracking'] }} text-gray-900 dark:text-gray-100 whitespace-nowrap">ESBOZO</span>
    @endif
</div>
