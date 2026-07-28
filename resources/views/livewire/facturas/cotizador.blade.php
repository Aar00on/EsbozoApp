{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (mismo
    footgun documentado en resources/views/livewire/facturas/index.blade.php).
--}}
<x-slot name="title">Cotizador de precios</x-slot>
<x-slot name="subtitle">Ganancia real por empleado según el precio y tiempo estimado de la tarea</x-slot>

<div class="space-y-6">
    <a href="{{ route('facturas.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
        Volver a Finanzas
    </a>

    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    {{-- Gastos fijos diarios (Internet/Luz/Oficina) --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Gastos fijos diarios</h3>
                <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">Se suman completos a la tarifa de cada empleado — es lo que cuesta operar la agencia ese día, sin importar cuántos empleados trabajen en él.</p>
            </div>
            <button type="button" wire:click="toggleEditarGastos" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-icon :name="$editandoGastos ? 'x' : 'pencil'" class="h-3.5 w-3.5" />
                {{ $editandoGastos ? 'Cancelar' : 'Editar' }}
            </button>
        </div>

        @if (! $editandoGastos)
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Internet</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $gastos->internet, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Luz</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $gastos->luz, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Oficina</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $gastos->oficina, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-500">Total/día</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format($gastos->totalDiario(), 2) }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">${{ number_format($gastos->totalHorario(), 2) }}/hora</p>
                </div>
            </div>
        @else
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Internet (por día)</label>
                    <input type="number" step="0.01" min="0" wire:model="internetInput" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('internetInput') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Luz (por día)</label>
                    <input type="number" step="0.01" min="0" wire:model="luzInput" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('luzInput') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Oficina (por día)</label>
                    <input type="number" step="0.01" min="0" wire:model="oficinaInput" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('oficinaInput') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="button" wire:click="guardarGastos" class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                Guardar gastos fijos
            </button>
        @endif
    </div>

    {{-- Cotizar tarea --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
        <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Cotizar tarea</h3>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Precio a cobrar al cliente</label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400">$</span>
                    <input type="number" step="0.01" min="0" wire:model.live="precio" placeholder="60" class="w-full rounded-xl border-gray-200 pl-7 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Tiempo estimado</label>
                <input type="number" step="0.5" min="0" wire:model.live="cantidad" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Unidad</label>
                <select wire:model.live="unidad" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="horas">Horas</option>
                    <option value="dias">Días</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Ganancia/pérdida por empleado --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Ganancia por empleado</h3>
            <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">Ordenado de mayor a menor ganancia.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-700">
                        <th class="px-6 py-3">Empleado</th>
                        <th class="px-6 py-3">Tarifa ({{ $unidad === 'dias' ? 'día' : 'hora' }} + gastos)</th>
                        <th class="px-6 py-3">Costo real</th>
                        <th class="px-6 py-3">Ganancia / Pérdida</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($resultados as $fila)
                        <tr wire:key="cotizador-empleado-{{ $fila['user']->id }}">
                            <td class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">{{ $fila['user']->name }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">${{ number_format($fila['tarifa'], 2) }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">${{ number_format($fila['costoReal'], 2) }}</td>
                            <td class="px-6 py-3 font-bold {{ $fila['ganancia'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $fila['ganancia'] >= 0 ? '+' : '−' }}${{ number_format(abs($fila['ganancia']), 2) }}
                                <span class="ml-1 text-xs font-semibold uppercase tracking-wide">{{ $fila['ganancia'] >= 0 ? 'Ganancia' : 'Pérdida' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay empleados activos con salario registrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
