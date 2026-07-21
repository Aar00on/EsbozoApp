import { Chart, registerables } from 'chart.js';
import Sortable from 'sortablejs';

Chart.register(...registerables);

window.Chart = Chart;

// Tablero "Trello" (App\Livewire\Tablero\Index): drag & drop entre columnas
// vía SortableJS, inicializado desde x-init en la vista (soporte táctil
// incluido, a diferencia de la API nativa de drag & drop del navegador).
window.Sortable = Sortable;

// Colores de ejes/grid/leyenda de Chart.js según el tema activo. Los charts
// viven en nodos wire:ignore, así que al togglear el tema no se re-renderizan
// solos: cada `init()` de chart escucha el evento window `theme-changed` (lo
// dispara livewire/theme-toggle.blade.php) y se reconstruye leyendo esto.
window.esbozoChartTheme = () => document.documentElement.classList.contains('dark')
    ? { ticks: '#9CA3AF', grid: 'rgba(255, 255, 255, 0.08)', legend: '#D1D5DB' }
    : { ticks: '#666666', grid: 'rgba(0, 0, 0, 0.1)', legend: '#374151' };

// OJO: Alpine.js NO se importa/arranca aquí a propósito. Livewire 3 trae su
// propio Alpine empaquetado y lo expone en `window.Alpine`; si además
// importáramos e iniciáramos nuestra propia instancia, tendríamos DOS
// instancias de Alpine corriendo sobre el mismo DOM (doble inicialización de
// x-data, listeners duplicados) en cualquier página que combine Livewire con
// directivas Alpine sueltas. Por eso las páginas guest (login, recuperar
// contraseña) que usan x-data sin ningún componente Livewire fuerzan la carga
// de Alpine vía @livewireStyles/@livewireScripts en layouts/guest.blade.php,
// para que exista una única instancia de Alpine en toda la app.
