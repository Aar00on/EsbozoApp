import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

window.Chart = Chart;

// OJO: Alpine.js NO se importa/arranca aquí a propósito. Livewire 3 trae su
// propio Alpine empaquetado y lo expone en `window.Alpine`; si además
// importáramos e iniciáramos nuestra propia instancia, tendríamos DOS
// instancias de Alpine corriendo sobre el mismo DOM (doble inicialización de
// x-data, listeners duplicados) en cualquier página que combine Livewire con
// directivas Alpine sueltas. Por eso las páginas guest (login, recuperar
// contraseña) que usan x-data sin ningún componente Livewire fuerzan la carga
// de Alpine vía @livewireStyles/@livewireScripts en layouts/guest.blade.php,
// para que exista una única instancia de Alpine en toda la app.
