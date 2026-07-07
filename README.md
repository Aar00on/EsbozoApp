# Esbozo App

Sistema interno de gestión para la agencia de diseño **Esbozo** (Wilnor Miranda): dashboard con métricas, clientes, proyectos con hitos y progreso automático, facturación con PDF, cuentas con roles, notificaciones, configuración de perfil y reportes.

- **Producción**: https://esbozo.kapitec.pro/ (DreamHost shared, usuario `esbozoapp`)
- **Repo**: `kapitecsoluciones/esbozo-app` (privado)
- **Spec original**: `docs/PLAN.md` + materiales de referencia de Will en `docs/referencia/` (solo en disco local, no versionados)

## Stack

- **Laravel 13** (PHP 8.3 en producción; `composer.json` fija `config.platform.php = 8.3.30` para que el lock siempre resuelva compatible con DreamHost — no lo quites)
- **Livewire 3** (fijado en `^3.0`; sin fijar versión, composer instala v4 y rompe todo)
- **Tailwind CSS 3** (vía PostCSS) + Alpine (el empaquetado de Livewire — no instalar `alpinejs` aparte)
- **MySQL** · sesiones, colas y cache en DB (DreamHost shared no permite daemons)
- **dompdf** (`barryvdh/laravel-dompdf`) para PDFs de factura
- **Chart.js** bundleado vía npm (sin CDN) · **Inter** self-hosted vía `@fontsource`
- Tests: **Pest 4** (standalone; `pest-plugin-laravel` no soporta Laravel 13 aún)

## Desarrollo local

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# MySQL de brew, root sin password:
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS esbozo_dev"
php artisan migrate:fresh --seed
php artisan serve
```

Admin seed: `will@esbozo.app` / usuario `Will` / password en `ESBOZO_SEED_PASSWORD` (env). El login pide 3 campos (usuario + correo + contraseña) pero autentica por correo+contraseña; el usuario debe coincidir con el `name` del dueño del correo.

Tests: `php artisan test` (224 tests). ⚠️ Tras tocar cualquier vista Blade, correr `npm run build` — Tailwind JIT solo compila clases de archivos existentes al momento del build.

## Arquitectura

- Monolito Laravel + Livewire 3: componentes full-page por módulo (`app/Livewire/{Clientes,Proyectos,Facturas,Cuentas,Notificaciones,Configuracion,Reportes}`) + modales Livewire anidados. Sin SPA, sin API separada.
- Reglas de negocio en modelos/observers (`app/Models`, `app/Observers`):
  - `Project::status` — accessor calculado con precedencia: Atrasado > Revisión > Pendiente > En progreso > Completado.
  - `Project::progress` — cacheado, recalculado por `MilestoneObserver` al crear/marcar/eliminar hitos.
  - `Client::status` — la deuda (facturas pendiente/vencida) fuerza `con_deuda`; el valor manual vive en `manual_status` y se escribe SOLO vía `Client::setManualStatus()`.
  - `Invoice::code` — `FAC-{YYYY}-{NNN}` secuencial por año; la creación pasa por `Invoice::crearFacturaConItems()` (lock atómico + transacción, no crear facturas por otra vía).
- Scheduler (registrado en `routes/console.php`, corre por cron): `invoices:mark-overdue` y `notifications:scan` diarios.

## Deploy a producción (DreamHost)

Layout en el servidor (usuario `esbozoapp`, alias SSH local `esbozo-dh`):

- Código: `~/esbozo-app-src/` (`.env` y `vendor/` viven SOLO ahí, nunca en git)
- Docroot: `~/esbozo.kapitec.pro` → symlink a `~/esbozo-app-src/public`
- DB: `esbozo_app` @ `mysql.kapitec.pro` (credenciales en el `.env` del servidor)
- Cron: `* * * * * cd ~/esbozo-app-src && /usr/local/php83/bin/php artisan schedule:run >> ~/logs/esbozo-schedule.log 2>&1`

⚠️ **Siempre** usar `/usr/local/php83/bin/php` explícito en el servidor (el `php` default es otra versión) y `~/bin/composer` con ese binario:
`/usr/local/php83/bin/php ~/bin/composer install --no-dev --optimize-autoloader`

### Receta de deploy overlay (cambios incrementales)

```bash
# 1. Local: build + tar SOLO de archivos trackeados cambiados (o todo el árbol, es chico)
npm run build
git archive --format=tar HEAD > /tmp/esbozo-src.tar
COPYFILE_DISABLE=1 tar -rf /tmp/esbozo-src.tar public/build
gzip -f /tmp/esbozo-src.tar

# 2. Subir y extraer SOBRE el dir existente (preserva .env, vendor, storage)
scp /tmp/esbozo-src.tar.gz esbozo-dh:~/
ssh esbozo-dh 'tar -xzf ~/esbozo-src.tar.gz -C ~/esbozo-app-src && rm ~/esbozo-src.tar.gz'

# 3. En el servidor: deps (si cambió composer.lock), migraciones, caches
ssh esbozo-dh 'cd ~/esbozo-app-src && php83=/usr/local/php83/bin/php && \
  $php83 ~/bin/composer install --no-dev --optimize-autoloader --no-interaction && \
  $php83 artisan migrate --force && \
  $php83 artisan config:cache && $php83 artisan route:cache && $php83 artisan view:cache'
```

Notas:
- `fakerphp/faker` es dependencia dev: si hay que re-seedear demo en prod, instalar con dev, seedear, y volver a `--no-dev` (como se hizo en el deploy inicial).
- El manifest de Vite es relativo y `ASSET_URL` se resuelve en runtime — el build local se sube tal cual.
- Para resetear la demo en prod: `php artisan migrate:fresh --seed --force` (destruye todos los datos).

## Decisiones de spec (a validar con Will)

1. **Sin registro público** — el mockup de login tenía enlace "Registrarse", pero la spec (sec. 16-17) dice que solo un admin crea cuentas. Se omitió el enlace y la ruta.
2. **Login con 3 campos** — se autentica por correo+contraseña; el campo usuario es de fidelidad visual y produce el mismo error genérico si no coincide (sin filtrar qué correos existen).
3. **Botón "Crear nueva factura"** — el mockup decía "Crear Nuevo Proyecto" por error; corregido según la propia spec (sec. 14).
4. **Egresos totales** — no hay módulo financiero; v1 tiene un mini-CRUD de egresos (`concepto`, `monto`, `fecha`) dentro de Facturación y la tarjeta suma el mes corriente.
5. **Ficha de cliente** — no se construyó vista dedicada (la spec la marca opcional); el click desde el dashboard abre el módulo Clientes filtrado.
6. **Meta Semanal** — ingresos de la semana vs meta configurable (`ESBOZO_WEEKLY_GOAL` en `.env`), mini-gráfica de 7 días.
7. **Tipos de notificación sin canal** — `nueva_solicitud`, `feedback`, `cambios_solicitados`, `proyecto_aprobado` existen en el enum pero v1 no los genera (no hay portal de cliente).
8. **Búsqueda del header** — busca proyectos por nombre y navega a Proyectos con el filtro aplicado.
9. **"Proyecto creado ⇒ notificar al equipo"** — no implementado como alert automática: ningún tipo del enum describe un proyecto creado internamente sin reusar `nueva_solicitud` de forma engañosa. Decidir con Will: ¿tipo nuevo `proyecto_creado` o descartar?

## Pendientes conocidos

- **Número de WhatsApp de Will** para el botón de la landing — placeholder en `ESBOZO_WHATSAPP_NUMBER` (`.env`), cambiarlo cuando lo pase.
- **Textos legales del footer** (Derechos/Privacidad/Términos/Cookies) — borradores genéricos marcados para revisión de Will.
- **Emails de alerts** — v1 solo manda el email de reset de contraseña; los toggles de preferencias guardan el dato pero no hay envío de correos de notificaciones. Decidir con Will si los quiere y con qué remitente.
- Los **datos demo** del seeder usan nombres Faker en inglés (`APP_FAKER_LOCALE=en_US`); la UI está 100% en español. Cambiar a `es_ES` si se quiere una demo más pulida.
