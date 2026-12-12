---
name: git-release-workflow
description: >-
  Estandariza el flujo de ramas Git (feature/fix -> pruebas en Beta/RC -> main estable), el checklist de calidad (Pint, Vite build, PHPUnit) y el versionado SemVer del proyecto Laravel 13 Starter Kit. Usa esta habilidad siempre que el usuario pida iniciar o cerrar una tarea, crear o fusionar ramas, avanzar una versión (beta, rc o release final), actualizar CHANGELOG.md o preparar un Pull Request hacia main.
---

# Flujo de Ramas, Calidad y Versionado — Laravel 13 Starter Kit

Consulta también `docs/FLUJO_Y_ROADMAP.md` cuando necesites revisar el estado general de los hitos del proyecto.

## 1. Modelo de Ramas (3 Niveles)

1. **`main` (Producción / Estable):**
   - Nunca se programa directamente sobre `main`.
   - Solo recibe cambios mediante **Pull Request desde `pruebas`** cuando una versión completa (`vX.Y.Z`) superó la etapa Release Candidate (`rc`).
2. **`pruebas` (Integración / Beta y Release Candidate):**
   - Rama donde convergen las tareas terminadas del hito en curso para pruebas integrales.
   - Maneja versiones previas con sufijo `-beta.N` y `-rc.N`.
3. **`feature/<tarea>` y `fix/<tarea>` (Trabajo diario / Alpha):**
   - Nacen **siempre desde `pruebas`** actualizada (`git checkout pruebas && git pull origin pruebas && git checkout -b feature/<tarea>`).
   - Deben ser pequeñas y enfocadas en una sola entrega funcional.
4. **`hotfix/<urgencia>` (Solo emergencias en producción):**
   - Nace desde `main` únicamente si hay un fallo crítico en producción mientras `pruebas` contiene cambios aún no listos. Al cerrarse, se integra tanto a `main` (`vX.Y.Z+1`) como a `pruebas`.

## 2. Ciclo Obligatorio por Tarea (Definition of Done)

Antes de fusionar cualquier rama `feature/*` o `fix/*` hacia `pruebas`:

1. **Formateo de código PHP (Laravel Pint):**
   - `./vendor/bin/sail bin pint` (o `docker compose exec laravel.test ./vendor/bin/pint`).
2. **Compilación de assets (si hubo cambios en vistas, JS o clases Tailwind CSS v4):**
   - `./vendor/bin/sail npm run build` (o `docker compose exec laravel.test npm run build`).
3. **Suite completa de pruebas automatizadas en verde:**
   - `./vendor/bin/sail artisan test` (o `docker compose exec laravel.test php artisan test`).
4. **Sincronización documental (si cambiaron reglas o arquitectura):**
   - Mantener `AGENTS.md` y `CLAUDE.md` exactamente idénticos (`diff -u AGENTS.md CLAUDE.md`).
5. **Integración limpia hacia `pruebas`:**
   ```bash
   git checkout pruebas
   git merge --no-ff feature/<tarea>
   git push origin pruebas
   git branch -d feature/<tarea>
   ```

## 3. Ciclo de Versionado SemVer (`Beta` -> `RC` -> `Estable`)

La versión del sistema se controla en `config/app.php` (`'version' => env('APP_VERSION', '...')`) y `.env.example` (`APP_VERSION=...`).
*(Nota: si el archivo `.env` local define `APP_VERSION`, actualízalo también para que el pie de página refleje la versión activa).*

| Etapa | Formato | Rama | Regla operativa |
| :--- | :--- | :--- | :--- |
| **Beta** | `1.1.0-beta.1`, `1.1.0-beta.2` | `pruebas` | Se incrementa al integrar nuevas ramas `feature/*` del hito en `pruebas`. |
| **Release Candidate** | `1.1.0-rc.1`, `1.1.0-rc.2` | `pruebas` | Todas las tareas del hito están completas. **Congelamiento de funciones nuevas**: solo validación manual y ramas `fix/*`. |
| **Estable** | `1.1.0` | `main` | Se quita el sufijo `-rc.N`, se documenta `CHANGELOG.md`, se abre **PR `pruebas` -> `main`** y se etiqueta `v1.1.0`. |

## 4. Plantilla para Pull Request (`pruebas` -> `main`)

Al preparar el cierre de una versión hacia `main`, entrega al usuario un título claro y descripción con estas secciones:

- **Resumen:** objetivo del hito (`vX.Y.Z`).
- **Cambios principales:** agrupados por área (UI/UX, Seguridad, Módulos de Negocio, Base de Datos, Documentación/IA).
- **Migraciones / Comandos post-despliegue:** indicar si requiere `php artisan migrate`, `db:seed --class=RoleAndPermissionSeeder`, `permission:cache-reset` o `npm run build`.
- **Pruebas:** resumen de suites ejecutadas y verificadas.
