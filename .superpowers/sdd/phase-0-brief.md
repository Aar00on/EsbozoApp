# Fase 0 — Materiales y esqueleto

> Extraído literal de docs/PLAN.md. Task 0.1 (materiales de referencia) ya está CUMPLIDA — no la repitas, ya existen en `docs/referencia/`.

## Tareas

2. `composer create-project laravel/laravel` (versión estable actual compatible PHP 8.3), instalar Breeze (Blade), Livewire 3, Tailwind, dompdf, Chart.js, @fontsource. Configurar `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`.
3. MySQL local: crear DB `esbozo_dev` (brew mysql, root sin pass). `.env.example` documentado.
4. Git init + primer commit + repo privado `kapitecsoluciones/esbozo-app` (gh CLI). **Nunca commitear `.env`**.
5. **Criterio**: `php artisan migrate` limpio + página welcome carga en `php artisan serve`.

## Notas de entorno (verificadas por el controller antes de despachar)

- PHP local: 8.5.6 (homebrew). El objetivo de producción (DreamHost) es PHP 8.3 — el proyecto debe declarar en `composer.json` un constraint de PHP compatible con 8.3 (no asumas que "la última Laravel" es automáticamente compatible; revisa el `composer.json` que Laravel genera y ajusta si hace falta para que el requerimiento mínimo/máximo incluya 8.3). Esto es importante para que el deploy en DreamHost (Fase 7) no falle.
- `composer` **no está instalado** en este Mac (`which composer` no encuertra nada). Instálalo tú mismo (ej. `brew install composer` o descargar `composer.phar` a una ruta local) como parte de esta tarea.
- MySQL de Homebrew ya corre localmente, root sin contraseña (mismo patrón que emmental-app). Usa `mysql -uroot -e "CREATE DATABASE IF NOT EXISTS esbozo_dev"` o equivalente.
- `gh` CLI ya está autenticado como la cuenta/org `kapitecsoluciones` con permisos de repo. Usa `gh repo create kapitecsoluciones/esbozo-app --private --source=. --remote=origin` (o el flujo equivalente) después del primer commit. No hagas push todavía si no es necesario para el criterio de aceptación — pero si haces push, es un repo privado nuevo, no hay riesgo de pisar nada existente.
- El directorio de trabajo `~/esbozo-app/` YA contiene `docs/` (con el PLAN.md, la referencia y el zip original de 100MB). No lo borres. El `composer create-project` normalmente falla si el directorio destino no está vacío — genera el proyecto Laravel en un directorio temporal y mueve/fusiona su contenido a `~/esbozo-app/` preservando `docs/`, o usa `composer create-project laravel/laravel . ` con las flags necesarias para instalar en un directorio no vacío (revisa qué opción de Composer aplica). El `.gitignore` final debe excluir `vendor/`, `node_modules/`, `.env`, y probablemente todo `docs/EsbozoApp-original.zip` (100MB, no debe ir al repo — puedes excluirlo del git pero dejarlo en disco).
- No hay `.git` todavía en este directorio — es un repo completamente nuevo, no hay riesgo de tocar historia existente.
