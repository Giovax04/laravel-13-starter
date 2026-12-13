# Historial de Cambios (Changelog)

Todos los cambios relevantes de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto sigue [Versionado Semántico](https://semver.org/lang/es/).

## [1.2.0] - 2026-12-13

### Agregado
- **Modo oscuro nativo con Tailwind CSS v4** (`@custom-variant dark` en `resources/css/app.css`), inicialización sin parpadeo (`<x-theme-init />`), selector Sol/Luna en Topbar (`<x-theme-toggle />`) con persistencia en `localStorage` y variantes `dark:*` en todo el App Shell, componentes reutilizables, modales y vistas de autenticación/administración.
- **Módulo multi-empresa (`companies`) y motor de módulos activables:** catálogo con clave ERP (`code`), datos fiscales (`legal_name`, `trade_name`, `tax_id`/RFC), parámetros financieros (`default_payment_method` / `FormaPago` con `<select>` nativo compatible con dispositivos móviles, `default_treasury_account_code` / `CtaDinero`, `currency_code`, `timezone`), estatus `Activa` / `Inactiva`, eliminación física protegida cuando tiene registros dependientes y activación granular de módulos por empresa (`App\Enums\SystemModule`: `hr`, `commercial`, `treasury`, `erp_sync`) respaldada por el middleware `module:<clave>` (`EnsureModuleIsEnabled`) y la directiva Blade `@module(...)`.
- **Módulo de Sucursales (`branches`) y contexto híbrido de sucursal:** claves ERP únicas por empresa (`['company_id', 'code']`), garantía transaccional de una sola matriz (`is_main`) por empresa, relación muchos-a-muchos `branch_user` (`is_default`), selector agrupado Empresa → Sucursales con casillas maestras en **Usuarios** (`resources/views/users/partials/branch-tree.blade.php` validado por `PrivilegeGuard::canAssignBranches`) y selector rápido `<x-branch-switcher />` en Topbar (`App\Support\BranchContext` + `ResolveBranchContext`) con vista compacta de solo icono en pantallas móviles.
- **Módulo de Departamentos (`departments`):** catálogo organizacional con clave ERP única por empresa (`['company_id', 'code']`), alcance general corporativo o acotado a una sucursal específica (`branch_id` opcional con validación cruzada de empresa) y `DepartmentSeeder`.
- **Módulo de Empleados y Aspirantes (`employees` + `employee_beneficiaries`):** expediente integral con clave ERP por empresa, clasificación `App\Enums\EmployeeType` (`Empleado` / `Aspirante`) y `App\Enums\EmployeeStatus` (`Activo`, `Inactivo`, `Baja`), normalización a mayúsculas en nombres separados (`first_name`, `paternal_surname`, `maternal_surname`) y `position`, identificadores validados opcionales (`rfc`, `curp`, `nss` numérico de 11 dígitos), teléfono y cuenta/CLABE (`PersonalCuenta` hasta 18 dígitos) restringidos a dígitos, condiciones laborales (`contract_type`, `workday_type`, `period_type` de `Diario` a `Mensual`), fechas (`hire_date`, `seniority_date`, `termination_date`), salarios `decimal` (`daily_salary`, `sdi`) con `inputmode="decimal"`, jefe directo (`manager_id`), vínculo opcional con cuenta `users` y beneficiarios dinámicos en mayúsculas con tope validado del `100%`.
- Nuevas suites de pruebas automatizadas: `CompanyAndModulesTest`, `BranchesAndContextTest`, `DepartmentsCrudTest` y `EmployeesCrudTest`.

### Cambiado
- Actualización de `README.md`, `docs/GUIA_TECNICA.md`, `docs/FLUJO_Y_ROADMAP.md` y habilidades de IA al cierre estable `v1.2.0`.

## [1.1.0] - 2026-12-12

### Agregado
- Nuevo **App Shell Empresarial** con barra superior fija, barra lateral izquierda colapsable a **modo riel de iconos** (`lg:w-[4.5rem]`) persistente en `localStorage`, subniveles desplegables (`<x-sidebar-group>`), *drawer* móvil sin parpadeos y doble scroll independiente.
- Componente `<x-breadcrumbs>` integrado en el área de contenido con vínculos jerárquicos navegables y soporte para filtros de búsqueda activos.
- Sistema global de notificaciones flotantes `<x-toast />` con auto-cierre, barra de progreso y escucha de sesiones flash y eventos Alpine `@toast.window`.
- Componente `<x-icon-button>` para acciones de tabla con iconos SVG accesibles y serialización segura anti-XSS mediante `:payload`.
- Bloqueo global anti-doble clic y spinners automáticos en formularios (`resources/js/app.js`, `<x-primary-button>` y `<x-danger-button>`) con restauración ante `bfcache` (`pageshow`).
- Componentes reutilizables `<x-table-skeleton>` (reactivo durante búsquedas y paginación sin retrasar la carga inicial SSR) y `<x-empty-state>` contextual en **Usuarios** y **Roles y Permisos**.
- Variable opcional `FORWARD_HOST` en `compose.yaml` (`127.0.0.1` por defecto) para facilitar pruebas desde dispositivos móviles en red local.
- Archivo `.aiignore`, documento `docs/FLUJO_Y_ROADMAP.md` y habilidades para agentes de IA en `.agents/skills/` (`git-release-workflow` y `laravel-starter-ui`), además de la actualización de `laravel-starter-crud`, `AGENTS.md` y `CLAUDE.md`.
- Nueva suite de pruebas `tests/Feature/AppShellLayoutTest.php`.

### Cambiado
- Reemplazo de la barra de navegación superior tradicional de Breeze y alertas flash inline en vistas CRUD por el nuevo App Shell lateral y `<x-toast />` global.
- Actualización de `README.md` y `docs/GUIA_TECNICA.md` (Sección 7) al estándar visual y de flujo de trabajo `v1.1.0`.

## [1.0.0] - 2026-12-04

### Agregado
- Autenticación dual (`email` o `username`) configurable con `AUTH_LOGIN_FIELD` y protección contra enumeración de cuentas.
- Control de estatus de usuario en 3 capas (`Activo`, `Baja`, `Bloqueado`) con expulsión inmediata en sesión mediante `EnsureUserIsActive`.
- Módulo administrativo de Usuarios y de Roles/Permisos (`spatie/laravel-permission`) con árbol dinámico por módulo y rol maestro `SuperAdmin`.
- Regla de subconjunto de privilegios (`App\Support\PrivilegeGuard`) para impedir escalada horizontal y vertical en usuarios y roles.
- Notificación de recuperación de contraseña en cola (`ResetPasswordQueued`) e invalidación automática de otras sesiones al cambiar contraseña (`AuthenticateSession`).
- Portada pública personalizable en español con **Tailwind CSS v4** y número de versión centralizado en `config('app.version')`.
- Suite de pruebas automatizadas en español sobre SQLite en memoria (`StarterKitSecurityTest` y flujos de autenticación/perfil).
