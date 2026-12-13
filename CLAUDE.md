<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== starter-kit rules ===

# Laravel 13 Starter Kit — Reglas de Arquitectura del Proyecto

- **Idioma:** Responde siempre en español salvo que el usuario pida otro idioma. Los textos de interfaz, validaciones y nombres de pruebas (`#[Test]`) van en español.
- **Stack Frontend (Tailwind CSS v4 + Modo Oscuro):** El proyecto usa **Tailwind CSS v4** nativo mediante `@tailwindcss/vite`, `@plugin '@tailwindcss/forms'` y `@custom-variant dark (&:where(.dark, .dark *));` en `resources/css/app.css` + Alpine.js (`<x-theme-init />` y `<x-theme-toggle />`). Toda vista o componente nuevo debe incluir variantes `dark:*`. No crear `tailwind.config.js` ni `postcss.config.js`. Tras cambios visuales o de clases CSS, ejecutar `npm run build`.
- **Autorización y `PrivilegeGuard`:** Permisos planos con formato `modulo.accion` (`spatie/laravel-permission`). El grupo de rutas del módulo exige `permission:modulo.view`. Toda gestión de usuarios/roles debe respetar la regla de subconjunto en `App\Support\PrivilegeGuard` (nadie gestiona ni otorga permisos que no posee; `SuperAdmin` permanece oculto y blindado).
- **Vistas CRUD, App Shell y Anti-XSS:** Cada módulo usa una sola vista `index.blade.php` dentro del App Shell (`<x-breadcrumbs>`, `<x-toast />` global sin alertas flash inline, `<x-table-skeleton>`, `<x-empty-state>`, spinners automáticos en `<x-primary-button>`/`<x-danger-button>`) con 3 componentes `<x-modal>` (`create-*`, `edit-*` y `delete-*` con `x-text`, nunca `confirm()` nativo del navegador). Dentro de atributos Alpine en etiquetas HTML nativas (`x-data`, `x-on:click`), serializar siempre valores dinámicos y `old()` con `@js(...)` (nunca `'{{ $var }}'`); en etiquetas de componentes Blade usar `<x-icon-button action="..." :payload="[...]">` (nunca `@js(...)` crudo dentro de atributos `<x-*>`).
- **Controladores e Integridad de Datos:** En búsquedas de listados, escapar comodines con `addcslashes($search, '%_\\')` y usar `whereLike()` / `orWhereLike()` (nunca `where(..., 'like', ...)` crudo, para mantener búsquedas insensibles a mayúsculas en PostgreSQL con `ILIKE` además de MySQL/SQLite), agrupando múltiples `orWhereLike` dentro de `$query->where(fn ($q) => ...)` para no romper filtros de seguridad previos. Envolver escrituras de múltiples pasos en `DB::transaction()` y proteger eliminaciones físicas con `try / catch (QueryException)` (en `users` no se usa `SoftDeletes`, sino estatus `UserStatus::Baja` + `restrictOnDelete()` para empleados y `nullOnDelete()` para clientes).
- **Traducciones y Versionado:** Mensajes flash propios en `lang/es/<modulo>.php` (no editar archivos de `laravel-lang`). La versión visible en el pie de página vive únicamente en `config('app.version')` (`config/app.php`) junto con `CHANGELOG.md`.
- **Guías y Skills bajo demanda:** Antes de crear un módulo o ampliar permisos, consulta `docs/GUIA_TECNICA.md` y activa la skill correspondiente en `.agents/skills/` (`laravel-starter-crud`, `laravel-starter-ui`, `git-release-workflow`).
- **Flujo de Ramas y Versionado:** Nunca trabajes directo sobre `main` ni `pruebas`; crea ramas `feature/*` o `fix/*` desde `pruebas` siguiendo `docs/FLUJO_Y_ROADMAP.md` (`Beta` → `RC` en `pruebas` → PR a `main`).

</laravel-boost-guidelines>
