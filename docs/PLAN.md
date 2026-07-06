# Esbozo App — Sistema interno de gestión para Will

## Contexto

Will (Wilnor Miranda, agencia de diseño "Esbozo") entregó un esbozo completo de una app de gestión interna: documento funcional de 20 secciones (`AppEsbozo.docx`) + 20 pantallas de referencia con diseño ya definido. El sistema cubre: landing pública, login/recuperación, dashboard con métricas, clientes, proyectos con hitos/checklist y progreso automático, facturación con PDF, cuentas con roles, notificaciones y configuración de perfil.

**Decisiones tomadas con Javi (6-jul-2026):**
- **Stack**: Laravel (última estable, la que soporte PHP 8.3 de DreamHost — Emmental corre 13.x) + Livewire 3 + Tailwind + Alpine + MySQL. Mismo patrón operativo que emmental-app.
- **Entrega**: repo GitHub privado + **deploy vivo en DreamHost** (`kapitec-dh`) en `https://kapitec.pro/esbozo/` para que Will lo pruebe.
- **Reportes**: versión simple derivada de datos existentes (no hay spec de Will).

Este plan está escrito para que lo ejecute un agente (Opus/Sonnet/Haiku) en tareas atómicas con criterios de aceptación. **El plan es autosuficiente**: las reglas funcionales críticas están embebidas; las imágenes son para fidelidad visual.

## Materiales de referencia

> ✅ **Ya asegurados (6-jul-2026)**: contenido del zip en `~/esbozo-app/docs/referencia/Esbozo/` (pantallas + docx), spec en texto plano en `~/esbozo-app/docs/referencia/AppEsbozo.txt`, zip original respaldado en `~/esbozo-app/docs/EsbozoApp-original.zip`. La tarea 0.1 queda CUMPLIDA — el ejecutor empieza en la 0.2.
- Pantallas clave: `Dashboard.png`, `Login.png`, `Pagina de inicio.png`, `Modulo de clientes/*`, `Modulo de proyectos/*` (la ficha de hitos es `Mitos y caracteristicas de un proyecto.png`), `Modulo de facturación/*`, `Modulo de usuarios/*`, `Configuración.png`, `Notificciones.png`, `Todas las notificaciones.png`, `Recuperar contraseña.png`, `Modal de confirmar eliminacion*.jpg`, `Flujo app Esbozo.png`.

## Arquitectura

- **Proyecto local**: `~/esbozo-app/` · repo GitHub privado `kapitecsoluciones/esbozo-app` (org donde viven los repos de Kapitec).
- **Monolito Laravel + Livewire 3** (componentes full-page por módulo + modales Livewire). Sin SPA, sin API separada.
- **Auth**: Laravel Breeze (stack Blade) instalado y luego **re-estilizado por completo** al diseño Esbozo. Sin registro público (ver Decisiones de spec).
- **DB**: MySQL. Local dev: MySQL de brew (root sin pass, como el harness de Emmental) con DB `esbozo_dev`. Prod: DB nueva en DreamHost (ver Fase 7).
- **Sesiones y colas en DB** (`SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`) — DreamHost shared no permite daemons; el schedule corre por cron (patrón ADR-011 de Emmental).
- **PDF**: `barryvdh/laravel-dompdf` para descarga de facturas.
- **Gráficas (Reportes)**: Chart.js **bundleado via npm** (no CDN).
- **Assets**: Vite; build local (`npm run build`) se sube tal cual — en emmental-app el manifest es relativo y `ASSET_URL` se resuelve en runtime, replicar eso.
- **Idioma**: toda la UI en español (textos literales de la spec). Moneda: USD con formato `$12,450.00` (las pantallas mezclan formatos; estandarizar a en-US como el dashboard). `Tipo de moneda` de factura es un campo seleccionable (USD/MXN/COP/EUR) que solo afecta la etiqueta.

## Modelo de datos

Todas las tablas con `timestamps` y **`softDeletes`** (la spec exige eliminación lógica y trazabilidad). Toda eliminación en UI pasa por modal de confirmación.

### users
- `name` (nombre de usuario, único), `email` (único), `password`
- `role` enum: `admin` | `user`
- `status` enum: `activo` | `inactivo` | `suspendido` (default activo; inactivo/suspendido no pueden hacer login)
- `avatar_path` nullable
- `notify_email` bool (default true), `notify_app` bool (default true)

### clients
- `name`, `email`, `phone`, `country`, `type` enum: `corporativo`|`particular`|`otro`
- `status` enum: `activo`|`con_deuda`|`inactivo` — **campo almacenado con recálculo automático**: un observer/job recalcula al cambiar facturas → si el cliente tiene facturas `pendiente` o `vencida` ⇒ `con_deuda` (fuerza); si no, conserva el valor manual (activo/inactivo). El modal permite elegir estado manual, pero la deuda manda.
- `is_vip` bool (para el filtro VIP del dashboard; "Nuevos" = creados en los últimos 90 días, no es campo)
- `notes` text nullable
- Derivados (no columnas): `projects_count`, `total_facturado` = suma de facturas no-anuladas del cliente.

### projects
- `name`, `client_id` FK, `estimated_cost` decimal(12,2), `service` enum: `branding`|`web`|`redes_sociales`|`app`|`ecommerce`|`otro`
- `order_date` date, `due_date` date (validación: `due_date >= order_date`)
- `description` text, `in_review` bool (marca manual "Revisión")
- `progress` entero 0-100 **calculado y cacheado** al cambiar hitos: `hitos completados / total hitos * 100` (0 hitos ⇒ 0%).
- `status` **accessor calculado** (no columna), con esta precedencia exacta (sección 12 de la spec):
  1. `due_date` pasada y progreso < 100 ⇒ **Atrasado**
  2. `in_review` ⇒ **Revisión**
  3. progreso = 0 ⇒ **Pendiente**
  4. progreso 1-99 ⇒ **En progreso**
  5. progreso = 100 ⇒ **Completado**

### milestones (hitos)
- `project_id` FK, `title`, `is_completed` bool, `position` int
- Al marcar/desmarcar/crear/eliminar ⇒ recalcular `projects.progress` (evento del modelo).

### invoices
- `code` autogenerado `FAC-{YYYY}-{NNN}` (secuencial por año, único)
- `client_id` FK **+ snapshot denormalizado** (la spec pide capturar datos del cliente en la factura): `client_name`, `client_tax_id` (número de identificación), `client_address`, `client_city`, `client_phone`, `client_email`, `client_country`
- `issue_date` date (fecha de pedido/emisión), `due_date` date nullable (para calcular "vencida"), `payment_method` enum: `transferencia`|`efectivo`|`tarjeta`|`otro`, `currency` enum: `USD`|`MXN`|`COP`|`EUR`
- `status` enum: `pagada`|`pendiente`|`vencida`|`en_progreso`|`anulada`. Regla: `vencida` se marca automáticamente (scheduler diario) si `pendiente` y `due_date` pasada. `anulada` es la alternativa recomendada a eliminar.
- `total` decimal(12,2) cacheado.

### invoice_items
- `invoice_id` FK, `description`, `quantity` decimal, `unit_price` decimal(12,2), `line_total` decimal(12,2) — **calculado**: `quantity * unit_price`. La spec/pantalla muestra un solo servicio, pero modelar como items deja crecer; la UI v1 puede permitir múltiples filas.

### notifications (tabla propia `alerts`, no la de Laravel)
- `user_id` FK nullable (null = para todos los usuarios), `title`, `body`, `type` enum: `pago_pendiente`|`proyecto_retrasado`|`nueva_solicitud`|`entrega_proxima`|`feedback`|`pago_recibido`|`cambios_solicitados`|`cliente_nuevo`|`proyecto_aprobado`
- `related_type`/`related_id` (morph al módulo relacionado), `read_at` nullable
- Click en notificación ⇒ redirige al detalle del recurso relacionado.

**Generadores de notificaciones:**
- Eventos inmediatos: cliente creado (`cliente_nuevo`), proyecto creado ("notificar al equipo" = alert para todos), factura marcada pagada (`pago_recibido`).
- Scheduler diario (`notifications:scan`, corre con `schedule:run`): facturas pendientes vencidas ⇒ marcar `vencida` + alert `pago_pendiente`; proyectos con status Atrasado ⇒ `proyecto_retrasado` (dedupe: no repetir si ya existe alert no-leída del mismo recurso/tipo); proyectos con entrega en ≤7 días y <100% ⇒ `entrega_proxima`.

## Roles y permisos (Policies + Gate)

| Acción | admin | user |
|---|---|---|
| Dashboard, Clientes, Proyectos, Facturas, Reportes, Notificaciones, Configuración propia | ✅ | ✅ |
| Módulo Cuentas (CRUD usuarios) | ✅ | ❌ (ítem oculto en sidebar + middleware) |

## Decisiones de spec (resolver así, y anotarlas en el README para validar con Will)

1. **Sin registro público**: la pantalla de login del mockup tiene enlace "Registrarse", pero la sección 16-17 dice que solo un admin crea cuentas. Se omite el enlace. (Contradicción de la spec resuelta a favor del sistema interno.)
2. **Login con 3 campos**: el mockup pide usuario + correo + contraseña. Autenticar por `email + password`; el campo usuario se muestra y, si no coincide con el `name` del dueño del email, error genérico de credenciales. (Fidelidad al mockup sin debilitar auth.)
3. **Botón mal etiquetado**: en el modal "Crear nueva factura" el mockup dice "Crear Nuevo Proyecto" — la propia spec (sec. 14) pide corregirlo a "Crear nueva factura".
4. **Egresos totales** (tarjeta de Facturación): no hay módulo de egresos. V1: registro manual simple — tabla `expenses` (`concept`, `amount`, `date`) con un mini-CRUD dentro de Facturación (botón secundario "Registrar egreso"), la tarjeta suma el mes corriente. Si se prefiere menos scope, dejar la tarjeta con $0.00 y tooltip "módulo financiero futuro" — la spec lo permite explícitamente.
5. **Ficha de cliente**: la spec la menciona como opcional ("si se implementa esa vista"). V1: click en cliente del dashboard abre el módulo Clientes filtrado. No construir ficha dedicada.
6. **Meta Semanal** (widget del dashboard): sin spec de datos. V1: ingresos de la semana vs meta configurable (constante en config o campo en settings); mini-gráfica de barras de 7 días.
7. **"Nueva solicitud de cliente" / "Feedback recibido" / "Cambios solicitados" / "Proyecto aprobado"**: no existe canal de entrada (no hay portal de cliente). Los tipos quedan en el enum y se pueden crear manualmente en el futuro; v1 solo genera los tipos automatizables (listados arriba).
8. **Búsqueda del header**: busca proyectos por nombre (spec 6.2) y navega al módulo Proyectos con el filtro aplicado.

## Sistema de diseño (fidelidad a mockups)

- **Layout**: sidebar blanco fijo izq. (logo ESBOZO arriba; ítems Tablero/Clientes/Proyectos/Facturas/Reportes/Usuarios; abajo Configuración + tarjeta de perfil con avatar, nombre, rol y botón logout). Ítem activo = **pill rojo con texto blanco**. Contenido sobre fondo `#F7F8FA`, cards blancas `rounded-2xl` con sombra suave.
- **Header por módulo**: título + subtítulo gris, buscador pill gris, campana de notificaciones (dropdown), botones de acción: primario rojo pill ("+ Añadir Nuevo proyecto"), secundario negro pill ("+ Añadir Nuevo cliente").
- **Color acento**: rojo coral `#F44B3B` aprox (muestrear del PNG del logo en Tarea de setup; usar como `primary` en Tailwind, con gradiente sutil en botones primarios).
- **Badges de estado** (pill, fondo claro + texto del color): En Progreso = azul; Revisión = amarillo; Completado = verde; Pagado = verde; Pendiente = amarillo; Vencido/Con Deuda/Atrasado = rojo; Inactivo/Anulada = gris.
- **Barras de progreso**: track gris claro, fill rojo (en la ficha de proyecto el fill es oscuro/negro — usar rojo consistente, es aceptable).
- **Tablas**: encabezados uppercase gris pequeños, filas con avatar-iniciales de color por cliente, acciones como íconos (descargar/lápiz/basura), paginación con pills ("Mostrando X de Y").
- **Modales**: sobre fondo desenfocado (`backdrop-blur`), cierre con X.
- **Tipografía**: Inter o Plus Jakarta Sans (self-host via `@fontsource`, no Google Fonts CDN).
- **Modal de eliminación**: confirmación con estado posterior "Contenido eliminado" (ver mockup del modal).
- Página de inicio (landing): logo, botón WhatsApp arriba der. (link `wa.me/<num>` configurable en `.env` → `config/esbozo.php`), etiqueta "Esbozo Web", título, texto de bienvenida, CTA "Iniciar Sesión", footer con Derechos/Privacidad/Términos/Cookies (páginas estáticas placeholder con texto genérico marcado "borrador para revisión de Will").

## Fases de ejecución

> Cada tarea es atómica y verificable. Ejecutar en orden; las fases 3-5 pueden paralelizarse entre agentes si se usa worktrees, pero secuencial también funciona.

### Fase 0 — Materiales y esqueleto
1. Crear `~/esbozo-app/docs/referencia/` y copiar ahí el contenido del zip (fuentes arriba). Convertir el docx a txt si no está (`textutil -convert txt`).
2. `composer create-project laravel/laravel` (versión estable actual compatible PHP 8.3), instalar Breeze (Blade), Livewire 3, Tailwind, dompdf, Chart.js, @fontsource. Configurar `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`.
3. MySQL local: crear DB `esbozo_dev` (brew mysql, root sin pass). `.env.example` documentado.
4. Git init + primer commit + repo privado `kapitecsoluciones/esbozo-app` (gh CLI). **Nunca commitear `.env`**.
5. **Criterio**: `php artisan migrate` limpio + página welcome carga en `php artisan serve`.

### Fase 1 — Migraciones, modelos, seeds
1. Migraciones + modelos + factories de todas las tablas del modelo de datos (users con columnas extra, clients, projects, milestones, invoices, invoice_items, alerts, expenses).
2. Lógica de dominio en modelos: accessor `Project::status`, recálculo de `progress` (evento en Milestone), recálculo de `Client::status` (observer en Invoice), autogeneración `Invoice::code`, `line_total`/`total` calculados.
3. Seeder: usuario admin `will@esbozo.app` / password en `ESBOZO_SEED_PASSWORD` (env, default fuerte) + 1 usuario rol user + **datos demo fieles a los mockups** (~12 clientes con estados variados y 2 VIP, ~10 proyectos con hitos en distintos avances incluyendo 1 atrasado y 1 en revisión, ~15 facturas en todos los estados, egresos del mes, alerts variadas).
4. **Criterio**: tests unitarios Pest de las 4 reglas de negocio (status de proyecto con las 5 precedencias, progreso por hitos, estado de cliente por deuda, total de factura). `migrate:fresh --seed` limpio.

### Fase 2 — Auth + layout base
1. Re-estilizar Breeze: Login (3 campos + ojo mostrar/ocultar + enlaces según mockup, sin Registrarse), Recuperar contraseña (flujo estándar de Laravel con email), logout.
2. Bloquear login de users `inactivo`/`suspendido` (mensaje claro).
3. Layout app: sidebar + header por módulo + dropdown de notificaciones (campana con badge de no-leídas) como componente Livewire compartido.
4. Landing pública + 4 páginas de footer.
5. Middleware `admin` para /usuarios.
6. **Criterio**: flujo landing→login→dashboard funcional; reset de contraseña deja el email en `log` local y se puede completar con el link del log; user no-admin no ve ni accede a /usuarios (403).

### Fase 3 — Dashboard
1. Tarjetas de métricas: Total clientes, Proyectos activos (status En progreso/Revisión), Pagos pendientes (suma facturas pendiente+vencida), Ingresos mensuales (facturas pagadas del mes). Los % de variación vs mes anterior: calcular real donde se pueda (ingresos, clientes); si no hay dato previo, ocultar la flecha.
2. Tabla Proyectos Activos (solo En progreso/Revisión, barra + badge, botón "Ver Todos" → /proyectos).
3. Facturas Recientes (últimas 4 por emisión, badge de estado, botón "Crear Nueva Factura" abre el modal de Fase 5).
4. Resumen de Clientes con filtros Todos/VIP/Nuevos (chips), click → /clientes.
5. Widget Meta Semanal (ver Decisión 6).
6. Buscador del header → /proyectos?q=.
7. **Criterio**: cifras del dashboard cuadran con los seeds (verificar a mano contra queries) y con los mockups en estructura visual.

### Fase 4 — Clientes y Proyectos
1. **Clientes**: tabla (avatar iniciales, teléfono, # proyectos, badge estado, total facturado — en rojo si con deuda), chips de filtro Todos/Activo/Con Deuda/Inactivo, buscador, paginación. Modal crear/editar con todos los campos de la spec (país dropdown, tipo, estado, VIP, notas). Eliminar = soft delete con modal de confirmación.
2. **Proyectos**: tabla (progreso, badge, entrega — fecha en rojo si atrasado), filtros: servicio, estado, cliente, fecha de entrega (rango), limpiar filtros. Modal crear/editar (validaciones spec: entrega ≥ pedido, costo numérico; botón "Crear Nuevo Cliente" abre el modal de cliente **anidado** y al guardar vuelve con el cliente preseleccionado — regla explícita de la spec sec. 8).
3. **Ficha de proyecto** (`/proyectos/{id}`): información general con ícono lápiz (abre modal editar), badge "A tiempo"/"Atrasado" junto a la entrega, checklist de hitos en 2 columnas con checkbox rojo, eliminar hito (confirmación), input "Nuevo hito del proyecto…" + botón "Añadir Hito", % de progreso grande arriba a la derecha + barra. Todo reactivo (Livewire) — marcar un hito actualiza barra y % sin recargar.
4. **Criterio**: tests feature de CRUD + filtros + la regla del modal anidado; marcar 13 de 20 hitos muestra 65%.

### Fase 5 — Facturación
1. Tarjetas Ingresos totales (pagadas, "actualizado hace X") / Egresos totales (mes, "proyectado") + mini-CRUD egresos.
2. Tabla de facturas: ID, cliente (avatar), fecha, badge estado, monto formateado, acciones descargar/editar/eliminar. Filtros estado/cliente/fecha + limpiar. Paginación.
3. Modal crear/editar con 3 secciones (Datos del cliente / Detalles de facturación / Servicio a facturar). Al elegir cliente existente se precargan sus datos en el snapshot (editables). Items con cantidad × valor unitario ⇒ total automático en vivo. Botón correcto: "Crear nueva factura".
4. Acción **Anular** además de eliminar (recomendación de la spec: preferir anular).
5. PDF con dompdf: plantilla limpia con logo Esbozo, datos snapshot, items, total, estado. Ruta `/facturas/{id}/pdf`.
6. Estados automáticos: comando `invoices:mark-overdue` (diario en scheduler) + al pagar ⇒ alert `pago_recibido` + recálculo de estado del cliente.
7. **Criterio**: crear factura de cantidad 3 × $100 muestra total $300; el PDF descarga y abre; marcar pagada quita la deuda del cliente si no tiene otras pendientes.

### Fase 6 — Cuentas, Notificaciones, Configuración, Reportes
1. **Cuentas** (solo admin): tabla (usuario, correo, contraseña como puntos •••• — nunca el hash real, es solo decorativo), rol badge, estado, acciones. Modal crear/editar con rol dropdown y ojo en contraseña. Email único. Soft delete con confirmación; no permitir auto-eliminarse ni eliminar al último admin.
2. **Notificaciones**: dropdown de campana (últimas 5 + "Ver todas las notificaciones") y página completa "Resumen de alertas" (lista con título, descripción, tipo con ícono/color, fecha, no-leídas resaltadas, click marca leída y navega al recurso). Comando `notifications:scan` + eventos inmediatos (ver modelo de datos). Registrar todo en `routes/console.php` / scheduler.
3. **Configuración**: 4 tarjetas como el mockup — avatar (upload, storage público con symlink), cambiar nombre de usuario, cambiar correo, cambiar contraseña (actual + nueva + confirmar, min 8), toggles de preferencias de notificación (email/app). `notify_email` de momento solo controla si el scheduler enviaría mails (v1: los mails de alerts NO se implementan, solo el de reset de password; dejar el toggle funcional a nivel de dato).
4. **Reportes** (versión simple): 4 gráficas Chart.js — ingresos por mes (últimos 12), proyectos por estado (dona), facturas por estado (dona), top 5 clientes por facturación (barras). Tarjetas de resumen arriba. Todo derivado de queries, sin config nueva.
5. **Criterio**: tests feature de permisos de cuentas y de generación/dedupe de alerts; los 4 charts renderizan con seeds.

### Fase 7 — QA integral + deploy a DreamHost
1. **QA local**: suite Pest completa verde + smoke con navegador (usar `/browse` o Playwright MCP): recorrer landing→login→cada módulo→crear/editar/eliminar en cada uno→PDF→logout. Revisar consola sin errores. Comparar lado a lado contra los PNG de referencia (fidelidad razonable, no pixel-perfect).
2. **DB prod**: crear DB MySQL nueva en DreamHost (panel o API — ver `reference_dreamhost_api_key.md`; si la API no expone mysql, es **paso manual de Javi en el panel DH**: DB `esbozo_app`, user propio, host tipo `mysql.kapitec.pro` o el hostname que asigne DH). ⚠️ No reusar credenciales de otros proyectos (regla de Javi).
3. **Deploy** (patrón emmental-app, memoria `project_emmental_app_deploy.md`):
   - Código a `~/esbozo-app-src/` en DH (tar por SSH directo con alias `kapitec-dh`; excluir vendor/node_modules/.env; tar de macOS genera `._*` AppleDouble — limpiarlos después).
   - En DH: `/usr/local/php83/bin/php ~/bin/composer install --no-dev --optimize-autoloader` (**nunca** composer a secas: el php default 8.2 rompe), `.env` de prod (APP_URL=https://kapitec.pro/esbozo, ASSET_URL=https://kapitec.pro/esbozo, credenciales DB nuevas, MAIL sendmail), `migrate --force`, `db:seed` solo del admin (no demo data en prod... **decisión**: sí cargar demo data la primera vez para que Will vea el sistema vivo como los mockups; documentar cómo resetear), `config/route/view:cache`, `storage:link`.
   - Symlink público: `~/kapitec.pro/esbozo → ~/esbozo-app-src/public`.
   - ⚠️ **`.htaccess` raíz de kapitec.pro**: tiene rewrite de SPA con excepciones (/carlos, /emmental-app) y NO está en ningún repo. Hacer backup (`cp .htaccess .htaccess.bak-esbozo`) y añadir la excepción para `/esbozo` replicando el patrón de emmental-app. Verificar que kapitec.pro raíz sigue sirviendo la SPA después.
   - Cron en DH crontab: `* * * * * cd ~/esbozo-app-src && /usr/local/php83/bin/php artisan schedule:run >> ~/logs/esbozo-schedule.log 2>&1` (espaciar sesiones SSH — fail2ban de DH castiga ráfagas).
4. **Verificación en prod**: `curl -sI https://kapitec.pro/esbozo/login` → 200; login con el admin seed; smoke de cada módulo en prod con navegador; descargar un PDF; confirmar que kapitec.pro y /emmental-app siguen intactos.
5. **Cierre**: README con arquitectura + receta de deploy overlay quirúrgico (tar solo archivos cambiados sobre `~/esbozo-app-src/`, preserva .env/storage/vendor — patrón probado de Emmental) + lista de "Decisiones de spec" para validar con Will. Push final. Actualizar dossier en `~/.ai-context/` y memoria.

## Verificación end-to-end (resumen)

1. `php artisan test` (Pest) — unit de reglas de negocio + feature por módulo, todo verde.
2. Smoke navegador local completo (flujo de las 20 pantallas).
3. Deploy y smoke en `https://kapitec.pro/esbozo/` con el usuario seed.
4. Regresión: kapitec.pro raíz y /emmental-app responden igual que antes del cambio de .htaccess.

## Riesgos y pendientes de Javi

- **Crear la DB MySQL en el panel DreamHost** si la API no lo permite (único posible bloqueo humano, aparece en Fase 7).
- **Número de WhatsApp de Will** para el botón de la landing (mientras: placeholder en `.env`).
- El zip vive en tmp de WhatsApp — la Fase 0 lo asegura; ejecutar pronto.
- Emails de alerts (no solo reset) quedan fuera de v1 — decidir con Will si los quiere y con qué remitente.
- Textos legales del footer son borradores genéricos — Will debe revisarlos.
