---
name: laravel-starter-crud
description: >-
  Guía y estandariza la creación o modificación de módulos CRUD, roles, permisos y vistas dentro del proyecto Laravel 13 Starter Kit (PHP 8.5, Breeze, Tailwind CSS v4, Alpine.js y Spatie Permission). Usa esta habilidad siempre que el usuario pida crear un módulo nuevo (ej. Productos, Clientes, Ventas), agregar permisos personalizados (formato modulo.accion), construir pantallas con modales de alta/edición/eliminación o extender la seguridad y autenticación del sistema.
---

# Estándar de Desarrollo — Laravel 13 Starter Kit

Antes de generar o modificar un módulo, lee las **Secciones 7, 8 y 9** de `docs/GUIA_TECNICA.md` para seguir la estructura exacta del proyecto.

## Flujo obligatorio para crear un módulo CRUD nuevo

1. **Modelo, Migración y Factory:**
   - En el modelo usa atributos de PHP 8.5 (`#[Fillable([...])]`) y método `casts(): array`.
   - En llaves foráneas hacia `users`:
     - Para auditoría/empleados (`created_by`, `updated_by`): `->constrained('users')->restrictOnDelete()`.
     - Para cuentas de clientes públicos (`customer_id`): `->nullable()->constrained('users')->nullOnDelete()`.
   - En el Factory genera datos coherentes con `es_MX`.

2. **Form Requests (`Store*Request` y `Update*Request`):**
   - Autoriza con `$this->user()->can('modulo.create')` y `$this->user()->can('modulo.edit')`.
   - Normaliza cadenas (`trim`, `Str::lower` si aplica) en `prepareForValidation()`.
   - Si el módulo asigna roles o permisos, valida siempre contra `App\Support\PrivilegeGuard`.

3. **Controlador (`*Controller`):**
   - Implementa `index`, `store`, `update`, `destroy` (sin `create`/`edit` separados).
   - En `index`: escapa `%`, `_` y `\` con `$escapedSearch = addcslashes($search, '%_\\')`, filtra con `whereLike('campo', "%{$escapedSearch}%")` / `orWhereLike(...)` (compatible con PostgreSQL `ILIKE`, MySQL y SQLite; agrupa varios `orWhereLike` dentro de `$query->where(fn ($q) => ...)`), usa `with(...)` para evitar N+1 y pagina con `paginate(10)->withQueryString()`.
   - En `store` y `update`: envuelve escrituras en más de una tabla con `DB::transaction()`.
   - En `destroy`: envuelve `$modelo->delete()` en `try / catch (QueryException)` devolviendo mensaje amigable si existen registros hijos vinculados.
   - Guarda los mensajes flash en `lang/es/<modulo>.php` (nunca edites archivos de `laravel-lang`).

4. **Vista (`resources/views/<modulo>/index.blade.php`) — seguir skill `laravel-starter-ui`:**
   - Extiende `<x-app-layout>` y usa clases de **Tailwind CSS v4** con soporte completo de **Modo Oscuro** (`dark:*`, tarjetas `bg-white dark:bg-gray-900`, bordes `dark:border-gray-800`, textos `dark:text-gray-100`; no crear `tailwind.config.js` ni `postcss.config.js`).
   - Define `<x-slot name="breadcrumbs">` con `<x-breadcrumbs :items="..." />` (incluyendo enlace raíz al módulo cuando `$search !== ''`). No agregues alertas flash inline: el layout ya renderiza `<x-toast />` globalmente.
   - Controla `tableLoading: false` en `x-data` (con `x-on:pageshow.window="tableLoading = false"`) para alternar `<x-table-skeleton :rows="5" :cols="N" x-show="tableLoading" x-cloak />` y `<tbody x-show="!tableLoading">` al buscar, limpiar o paginar, y usa `<x-empty-state>` dentro de `@empty`.
   - Protege acciones con `@can('modulo.create')`, `@can('modulo.edit')`, `@can('modulo.delete')`. En la columna de acciones usa `<x-icon-button :label="..." action="openEdit" :payload="[...]">` (y `variant="danger"` para `openDelete`); **nunca** escribas `@js(...)` crudo dentro de atributos de etiquetas `<x-*>`.
   - Implementa los **3 modales `<x-modal>`**:
     - `create-<recurso>` y `edit-<recurso>` con `<input type="hidden" name="_modal" value="...">` para reapertura automática ante errores.
     - `delete-<recurso>` mostrando el nombre mediante `x-text` y `<x-danger-button>` (prohibido usar `onsubmit="return confirm(...)"`).
   - En elementos HTML nativos (`x-data`), pasa valores dinámicos y `old()` exclusivamente con `@js(...)`.

5. **Registro en el núcleo (4 puntos):**
   - `database/seeders/RoleAndPermissionSeeder.php`: añadir permisos `modulo.view`, `modulo.create`, `modulo.edit`, `modulo.delete` (y extras) en `PERMISSIONS`.
   - `config/permissions.php`: traducir el módulo en `modules` y acciones nuevas en `actions`.
   - `routes/web.php`: envolver en `Route::middleware('permission:modulo.view')` colocando rutas estáticas (ej. `/export`) **antes** de `/{parametro}`.
   - `resources/views/layouts/navigation.blade.php`: registrar el módulo dentro del `<aside>` lateral único usando `<x-sidebar-link>` (o agrupado dentro de un `<x-sidebar-group>` del dominio correspondiente) envuelto en `@can('modulo.view')`.

6. **Verificación final:**
   - Crear `tests/Feature/<Modulo>CrudTest.php` con `RefreshDatabase`, nombres descriptivos en español y `#[Test]`.
   - Ejecutar `npm run build`, `./vendor/bin/pint` y `php artisan test`.
