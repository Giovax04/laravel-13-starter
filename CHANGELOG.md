# Historial de Cambios (Changelog)

Todos los cambios relevantes de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto sigue [Versionado Semántico](https://semver.org/lang/es/).

## [1.0.0] - 2026-12-04

### Agregado
- Autenticación dual (`email` o `username`) configurable con `AUTH_LOGIN_FIELD` y protección contra enumeración de cuentas.
- Control de estatus de usuario en 3 capas (`Activo`, `Baja`, `Bloqueado`) con expulsión inmediata en sesión mediante `EnsureUserIsActive`.
- Módulo administrativo de Usuarios y de Roles/Permisos (`spatie/laravel-permission`) con árbol dinámico por módulo y rol maestro `SuperAdmin`.
- Regla de subconjunto de privilegios (`App\Support\PrivilegeGuard`) para impedir escalada horizontal y vertical en usuarios y roles.
- Notificación de recuperación de contraseña en cola (`ResetPasswordQueued`) e invalidación automática de otras sesiones al cambiar contraseña (`AuthenticateSession`).
- Portada pública personalizable en español con **Tailwind CSS v4** y número de versión centralizado en `config('app.version')`.
- Suite de pruebas automatizadas en español sobre SQLite en memoria (`StarterKitSecurityTest` y flujos de autenticación/perfil).
