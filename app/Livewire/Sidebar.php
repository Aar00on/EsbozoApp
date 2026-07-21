<?php

namespace App\Livewire;

use Livewire\Component;

class Sidebar extends Component
{
    /**
     * Ítems del menú principal. "Usuarios" se agrega condicionalmente en
     * render() solo si el usuario autenticado es admin — debe estar
     * realmente ausente del árbol renderizado para role=user, no solo
     * ocultado por CSS.
     *
     * @return array<int, array{label: string, route: string, icon: string}>
     */
    protected function baseItems(): array
    {
        return [
            ['label' => 'Tablero', 'route' => 'dashboard', 'icon' => 'grid'],
            ['label' => 'Clientes', 'route' => 'clientes.index', 'icon' => 'users'],
            ['label' => 'Proyectos', 'route' => 'proyectos.index', 'icon' => 'folder'],
            // No confundir con el ítem "Tablero" de arriba (Dashboard) — este
            // es el tablero "Trello" personal de tareas (Fase 4).
            ['label' => 'Mi tablero', 'route' => 'tablero.index', 'icon' => 'compass'],
            ['label' => 'Facturas', 'route' => 'facturas.index', 'icon' => 'invoice'],
            ['label' => 'Mis pagos', 'route' => 'nomina.mis-pagos', 'icon' => 'download'],
            ['label' => 'Reportes', 'route' => 'reportes.index', 'icon' => 'chart'],
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $items = $this->baseItems();

        if ($user?->role === 'admin') {
            $items[] = ['label' => 'Nómina', 'route' => 'nomina.index', 'icon' => 'wallet'];
            $items[] = ['label' => 'Usuarios', 'route' => 'usuarios.index', 'icon' => 'user-group'];
        }

        return view('livewire.sidebar', [
            'items' => $items,
            'user' => $user,
        ]);
    }
}
