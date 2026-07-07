# Progreso — Esbozo App (docs/PLAN.md)

Fase 0.1 (materiales de referencia) ya estaba CUMPLIDA antes de empezar (ver PLAN.md).

Fase 0: complete (commits 4b825dc..58849c5, review encontró 1 Importante — binarios de referencia duplicados en git — arreglado en e10c277, verificado directamente por el controller). Repo: https://github.com/kapitecsoluciones/esbozo-app (privado). Livewire fijado en ^3.0 (v3.8.2) — cuidado si alguien vuelve a tocar composer.json, sin fijar versión instala v4 por defecto en este entorno.

Minor pendientes para la revisión final de rama completa:
- `package.json` tiene `@tailwindcss/vite: ^4.0.0` en devDependencies, inerte (el pipeline real usa Tailwind v3 vía postcss.config.js). Limpiar si se toca package.json.
- `Invoice::nextCodeFor()` usa SELECT MAX sin lock/transacción — riesgo de colisión bajo concurrencia real al crear facturas (Fase 5). Vigilar cuando exista el formulario de creación.
- `tests/Feature/ClientStatusTest.php` línea ~379 no ejercita recálculo real, solo valor inicial del factory — cobertura floja, no bloqueante.

Fase 1: complete (commits e10c277..65650db + fix e5d20fd, review encontró 1 Importante — seeder sembraba proyecto "en revisión" con ~32% de probabilidad de quedar "Atrasado" por due_date no forzada al futuro — arreglado y verificado con 3 corridas deterministas). 55/55 tests Pest passing.
⚠️ Footgun anotado para Fase 4 (módulo Clientes, modal de edición de estado): `Client::manual_status` (columna sombra que guarda el valor manual activo/inactivo) NO tiene mutator/accessor que la mantenga sincronizada con `status`. Si el modal de Fase 4 actualiza `status` directamente sin también actualizar `manual_status`, `Client::recalculateStatus()` puede revertir silenciosamente al valor manual viejo la próxima vez que cambie una factura del cliente. El implementador/reviewer de Fase 4 debe asegurarse de que el modal escriba ambas columnas o pase por un setter que las sincronice.

Fase 2: complete (ver `.superpowers/sdd/phase-2-report.md` para detalle completo). Auth restilizado (login 3 campos + toggle contraseña, bloqueo real de status inactivo/suspendido, sin `/register`), layout de app (sidebar Livewire + header reutilizable + notificaciones Livewire), landing + 4 páginas legales placeholder, middleware `admin` con 403 real en `/usuarios`. 66/66 tests Pest passing.
- Resuelto el pendiente de Fase 0: se quitó `@tailwindcss/vite` (inerte) y también `alpinejs` de `package.json` — Livewire 3 trae su propio Alpine empaquetado; importar uno propio causaba dos instancias de Alpine corriendo a la vez en cualquier página con componentes Livewire. Ver nota en `resources/js/app.js`.
⚠️ Footgun para quien toque Blade/Tailwind de aquí en adelante: Tailwind (JIT) solo compila las clases que existan en archivos `.blade.php` YA CREADOS al momento de `npm run build`. Si agregas un Blade nuevo con clases nuevas y no hay build después, esas clases faltan en el CSS compilado silenciosamente (sin error) — pasó en esta fase con el sidebar/drawer móvil (`z-50`, `-translate-x-full`, `bg-black/30`, etc. no estaban en el primer build). Corre `npm run build` como último paso antes de dar por buena cualquier fase que toque vistas nuevas, y verifica visualmente (no solo con tests, que no dependen del CSS compilado).
⚠️ Placeholders pendientes de fases futuras: rutas `clientes.index`, `proyectos.index`, `facturas.index`, `reportes.index` (Fase 4/5/6) y `usuarios.index` (Fase 6, CRUD real; el middleware `admin` y la protección 403 ya están listos) todas apuntan hoy a la misma vista `resources/views/modulos/proximamente.blade.php`. Reemplázalas por las vistas reales en su fase correspondiente sin tocar el sidebar (ya usa esos nombres de ruta).

