# Historial de Cambios (Changelog)

Todos los cambios relevantes de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto sigue [Versionado Semántico](https://semver.org/lang/es/).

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
