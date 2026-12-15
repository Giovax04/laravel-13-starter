# Guía Técnica de Arquitectura y Funcionamiento — Laravel 13 Starter Kit

Documento de referencia interna que explica cómo operan la autenticación dual, el control de estatus, la parametrización del usuario maestro, la gestión de usuarios, el árbol de permisos, las pruebas automatizadas, la creación de nuevos módulos CRUD y la ampliación de permisos en módulos existentes.

---

## 1. Stack y Entorno Base

- **Backend:** Laravel 13.x sobre PHP 8.5 con Laravel Sail (Docker) y MySQL 8.4.
- **Frontend:** Plantilla base de Laravel Breeze actualizada a **Tailwind CSS v4** (`@tailwindcss/vite`, `@tailwindcss/forms` y modo oscuro nativo con `@custom-variant dark`) y Alpine.js (`<x-theme-init />` y `<x-theme-toggle />`).
- **Autorización:** `spatie/laravel-permission` con nomenclatura plana `modulo.accion` (`users.view`, `roles.create`, etc.), regla de subconjunto en `App\Support\PrivilegeGuard` y bypass global mediante `Gate::before` para el rol maestro `SuperAdmin`.
- **Localización:** Español (`es` y `es_MX`) mediante `laravel-lang/common`.
- **Pruebas:** PHPUnit sobre SQLite en memoria (ver sección 6).

---

## 2. Flujo de Autenticación y Estatus en 3 Capas

El acceso al sistema está protegido en tres momentos distintos del ciclo de vida del usuario:

### Capa 1: Inicio de Sesión (`app/Http/Requests/Auth/LoginRequest.php`)

1. Normaliza el valor ingresado en el campo `login` a minúsculas y sin espacios (`Str::lower(trim(...))`).
2. Evalúa el modo configurado en `config('auth.login_field')` (`both`, `email`, `username`; el valor se normaliza a minúsculas en `config/auth.php`):
   - En modo `both`, permite hasta `255` caracteres cuando el valor es un correo válido (`FILTER_VALIDATE_EMAIL`) y restringe a `10` caracteres cuando se trata de una clave de usuario (`username`).
   - En modo `email`, exige formato de correo (`email`, `max:255`).
   - En modo `username`, restringe a `max:10`.
3. **Prevención de enumeración de cuentas (error genérico):** Consulta el usuario y valida primero la contraseña. Si el usuario no existe o la contraseña no coincide, incrementa el `RateLimiter` y devuelve siempre el error genérico `auth.failed`.
4. **Prevención de enumeración por tiempo (hash dummy):** Si el usuario no existe, se ejecuta igualmente `Hash::check` contra un hash de referencia (`Cache::rememberForever('auth.dummy_hash', ...)`) generado con el mismo costo configurado. Así, el tiempo de respuesta de un usuario inexistente es equivalente al de uno existente con contraseña incorrecta.
   - Si cambias `BCRYPT_ROUNDS` en un entorno ya desplegado, ejecuta `php artisan cache:clear` para regenerar ese hash.
5. **Validación de estatus post-credenciales:** Únicamente cuando las credenciales son válidas comprueba `$user->isActive()`. Si la cuenta está en `UserStatus::Baja` o `UserStatus::Bloqueado`, incrementa los contadores de intentos (`RateLimiter::hit`) y muestra el mensaje específico (`account.baja`, `account.bloqueado` o `account.inactivo`) sin abrir sesión. Si el hash requiere actualizarse (`Hash::needsRehash`), se re-hashea automáticamente al autenticar.
6. Aplica doble protección contra fuerza bruta (`RateLimiter`): 5 intentos por combinación `login|ip` y 30 intentos por minuto globales por `ip`.

### Capa 2: Registro Público Controlado (`routes/auth.php` + `EnsureRegistrationIsEnabled`)

1. Las rutas `/register` **siempre están definidas**, pero están envueltas en el middleware `registration.enabled` (`App\Http\Middleware\EnsureRegistrationIsEnabled`), que responde `404` cuando `config('auth.allow_registration')` es `false` (`AUTH_ALLOW_REGISTRATION` en `.env`).
2. La decisión se toma **en cada petición**, no al registrar las rutas. Por eso:
   - Cambiar el valor no requiere limpiar la caché de rutas (solo la de configuración si usas `config:cache`).
   - Las pruebas pueden activar o desactivar el registro con `config(['auth.allow_registration' => true])`.
3. Las vistas deben consultar `config('auth.allow_registration')` para mostrar u ocultar enlaces de registro; **no** usar `Route::has('register')`, porque la ruta siempre existe.
4. `RegisteredUserController` normaliza `username` (`alpha_num:ascii`, `max:10`, minúsculas) y `email` (minúsculas) en `store()` y asigna `UserStatus::Activo` por defecto, protegido con `throttle:6,1`.

### Capa 3: Expulsión en Caliente e Invalidación de Sesiones (`EnsureUserIsActive` + `AuthenticateSession`)

1. Registrados en el grupo `web` dentro de `bootstrap/app.php` (`AuthenticateSession::class` y `EnsureUserIsActive::class`), cubriendo todas las rutas web.
2. `AuthenticateSession` invalida automáticamente cualquier otra sesión abierta si cambia la contraseña del usuario (por restablecimiento o edición administrativa).
3. En cada petición autenticada, `EnsureUserIsActive` comprueba `$request->user()->isActive()`.
4. Si un administrador cambia el estatus de un usuario a `Baja` o `Bloqueado` mientras el usuario tiene sesión abierta, el middleware cierra su sesión inmediatamente (`Auth::guard('web')->logout()`), invalida la sesión, regenera el token CSRF y redirige a `/login` con el motivo como error del campo `login` (`->withErrors(['login' => $message])`).

### Recuperación de contraseña sin enumeración de cuentas

El flujo de Breeze viene con fugas que el kit corrige:

1. **`PasswordResetLinkController@store` (`/forgot-password`):** ignora a propósito el resultado de `Password::sendResetLink()`, envía la notificación en segundo plano (`App\Notifications\ResetPasswordQueued`) y, cuando no se genera token (correo inexistente o en enfriamiento), ejecuta un `Hash::check` contra `auth.dummy_hash` para igualar el costo de bcrypt. Siempre responde con el mismo mensaje (`account.reset_link_sent`).
2. **`NewPasswordController@store` (`/reset-password`):** cuando el restablecimiento falla, "usuario inexistente" y "token inválido" devuelven el mismo error (`account.reset_invalid`) sobre el campo `email`. Ambas rutas cuentan con `throttle:6,1`.

### Mensajes de cuenta (`lang/es/account.php`)

Archivo propio del kit (no lo sobrescribe `laravel-lang`):

```php
<?php

return [
    'baja' => 'Tu cuenta se encuentra dada de baja. Contacta al administrador.',
    'bloqueado' => 'Tu cuenta se encuentra bloqueada. Contacta al administrador.',
    'inactivo' => 'Tu cuenta no está activa. Contacta al administrador.',
    'superadmin_undeletable' => 'La cuenta maestra SuperAdmin no puede eliminarse.',
    'cannot_delete_linked' => 'No es posible eliminar la cuenta porque tiene registros asociados.',
    'reset_link_sent' => 'Si el correo está registrado, te enviaremos un enlace para restablecer tu contraseña.',
    'reset_invalid' => 'El enlace de restablecimiento no es válido o ha expirado. Solicita uno nuevo.',
];
```

---

## 3. Parametrización del Usuario Maestro (`SuperAdmin`)

Para evitar credenciales fijas en el repositorio Git y facilitar la reutilización de la plantilla:

1. **Variables en `.env` y `.env.example`:**
   - `SUPERADMIN_NAME`, `SUPERADMIN_USERNAME`, `SUPERADMIN_EMAIL` y `SUPERADMIN_PASSWORD`.
2. **Mapeo en `config/auth.php` (`auth.superadmin`):**
   - Centraliza la lectura de `env()` y normaliza `username` y `email` a minúsculas para que el sistema siga operando incluso cuando se cachea la configuración (`php artisan config:cache`).
   - También define `login_field`, `allow_registration` y `allow_account_deletion`.
3. **Consumo desacoplado (`database/seeders/RoleAndPermissionSeeder.php`):**
   - **Idempotente:** puede ejecutarse varias veces sin duplicar permisos, roles ni el usuario maestro. Todo corre dentro de una transacción (`DB::transaction`).
   - **Permisos y rol `Administrador`:** el rol recibe todos los permisos solo cuando se crea. En ejecuciones posteriores únicamente recibe los **permisos nuevos** agregados al arreglo, para no revertir personalizaciones hechas desde la interfaz (por ejemplo, haberle quitado `users.delete`).
   - **Usuario maestro:** solo se crea si todavía no existe un usuario con el rol `SuperAdmin`. Nunca promueve a un usuario preexistente: si el `username` o el correo ya pertenecen a otro usuario, lanza una `RuntimeException`.
   - **Validaciones previas a tocar la base de datos:** nombre, `username`, correo y contraseña no vacíos; `username` alfanumérico ASCII de máximo 10 caracteres; y, fuera de los entornos `local` y `testing`, contraseña distinta de `password` y de al menos 12 caracteres (esto cubre también `staging`).
   - `email_verified_at` no es asignable en masa (`#[Fillable]`), por lo que se asigna de forma explícita con `forceFill(...)->save()`.
   - Las variables `SUPERADMIN_*` solo se usan la primera vez; cambiarlas después no modifica al usuario existente.
4. **Pruebas:** `StarterKitSecurityTest` consulta `config('auth.superadmin.username')` dinámicamente, y `phpunit.xml` fija valores `SUPERADMIN_*` para que los resultados no dependan del `.env` de cada desarrollador.

---

## 4. Estructura de Módulos Administrativos Core

### A. Módulo de Usuarios (`UserController`)

- **Validación:** `StoreUserRequest` y `UpdateUserRequest` normalizan `username` y `email` a minúsculas en `prepareForValidation()` y validan:
  - `username`: `alpha_num:ascii` (solo letras y números ASCII, alineado con el seeder), `max:10`, único.
  - `status`: contra el Enum `App\Enums\UserStatus`.
  - `role`: debe existir en `roles` con `guard_name = web` y **no** ser `SuperAdmin`, por lo que nadie puede crear ni asignar el rol maestro manipulando la petición.
- **Restricciones de auto-edición (`UpdateUserRequest`):** cuando el usuario edita su propio registro, su `status` debe seguir siendo `Activo` y su `role` no puede cambiar. Evita bloquearse por accidente o escalar privilegios.
- **Aislamiento del `SuperAdmin`:**
  - `User::withoutRole('SuperAdmin')` oculta al usuario maestro de la tabla principal.
  - `Role::where('name', '!=', 'SuperAdmin')` excluye el rol maestro de los selectores de alta y edición.
  - `UpdateUserRequest::authorize()` y `UserController@destroy` rechazan con `403` cualquier intento de editar o eliminar a un usuario `SuperAdmin`, así como la auto-eliminación del usuario en sesión.
- **Perfil de Usuario (`resources/views/profile/partials/update-profile-information-form.blade.php`):**
  - El campo `username` se presenta con `readonly` y `disabled`, y `ProfileUpdateRequest` solo valida `name` y `email`, por lo que `username` y `status` enviados manualmente se ignoran.
  - `ProfileUpdateRequest` normaliza el correo a minúsculas antes de validar.
- **Auto-eliminación controlada por configuración (`AUTH_ALLOW_ACCOUNT_DELETION`):**
  - Por defecto `AUTH_ALLOW_ACCOUNT_DELETION=false` (`config('auth.allow_account_deletion')`) oculta el bloque `delete-user-form` en `resources/views/profile/edit.blade.php` y bloquea con `404` el endpoint `DELETE /profile` mediante `abort_unless(config('auth.allow_account_deletion'), 404)` en `ProfileController@destroy`.
  - Si un proyecto futuro (por ejemplo un portal de clientes) requiere permitir el borrado de cuenta propio, basta con activar `AUTH_ALLOW_ACCOUNT_DELETION=true` en `.env`; `ProfileController@destroy` mantiene además `abort_if($request->user()->hasRole('SuperAdmin'), 403)` como protección permanente de la cuenta maestra.
- **Interfaz con Modales (`resources/views/users/index.blade.php`):**
  - Emplea `<x-modal name="create-user">` y un único `<x-modal name="edit-user">` reutilizable controlado por Alpine.js (`openEdit(...)`).
  - El campo oculto `<input type="hidden" name="_modal" value="...">` permite reabrir automáticamente el modal exacto con sus errores si falla la validación en el servidor.

### B. Módulo de Roles y Permisos (`RoleController`)

- **Árbol dinámico sin tabla extra:**
  - `RoleController@index` agrupa todos los permisos de Spatie por su prefijo (`Permission::orderBy('name')->get()->groupBy(fn ($p) => explode('.', $p->name)[0])`).
  - Cruza las claves con `config/permissions.php` (`modules` y `actions`) para mostrar etiquetas legibles en español en la interfaz.
- **Componente Parcial (`resources/views/roles/partials/permission-tree.blade.php`):**
  - Reutilizado en los modales de creación y edición mediante la prop `modelVar` (`createPermissions` o `editRole.permissions`).
  - Cada módulo incorpora un checkbox maestro en Alpine.js que selecciona/deselecciona todos sus permisos hijos y activa el estado visual `:indeterminate` cuando solo algunos permisos están marcados.
- **Reglas de Integridad (`StoreRoleRequest`, `UpdateRoleRequest` y `RoleController@destroy`):**
  - El nombre `SuperAdmin` está reservado **sin distinguir mayúsculas** (`strcasecmp`): no se puede crear ni renombrar otro rol como `SUPERADMIN`, `superAdmin`, etc.
  - Los permisos enviados se validan con `exists` sobre `permissions.name` y `guard_name = web`.
  - `UpdateRoleRequest::authorize()` y `destroy()` bloquean modificar o borrar el rol `SuperAdmin`.
  - Antes de eliminar un rol, `$role->users()->exists()` verifica que no tenga usuarios asignados para evitar cuentas huérfanas.

### C. Núcleo Organizacional Multi-Empresa (`Company`, `Branch`, `Department`, `Employee`)

1. **Empresas, Logotipo y Motor de Módulos (`CompanyController` + `SystemModule`):**
   - `companies` almacena clave ERP única (`code`), datos fiscales (`legal_name`, `trade_name`, `tax_id`), logotipo opcional (`logo_path` en `Storage::disk('public')` hasta 5 MB con limpieza automática de archivos anteriores e incrustación Base64 segura para DomPDF), valores financieros predeterminados (`default_payment_method` / `FormaPago`, `default_treasury_account_code` / `CtaDinero`, `currency_code`, `timezone`) y `is_active`.
   - `company_modules` habilita o deshabilita por empresa los módulos definidos en `App\Enums\SystemModule` (`hr`, `commercial`, `treasury`, `erp_sync`).
   - La eliminación física de una empresa está protegida por `restrictOnDelete()` y `try / catch (QueryException)`; si ya tiene sucursales, departamentos o empleados asociados, el sistema impide borrarla e invita a desactivarla.
2. **Sucursales y Contexto Híbrido (`BranchController` + `App\Support\BranchContext`):**
   - `branches` maneja clave ERP única por empresa (`['company_id', 'code']`) y asegura dentro de `DB::transaction()` que exista una sola sucursal matriz (`is_main = true`) activa por empresa.
   - `branch_user` vincula usuarios con las sucursales a las que tienen acceso (`is_default = true` marca su sucursal predeterminada). En **Usuarios**, el parcial `resources/views/users/partials/branch-tree.blade.php` agrupa sucursales por empresa con selección maestra y `PrivilegeGuard::canAssignBranches()` impide que un administrador otorgue acceso a sucursales que él mismo no posee.
   - `BranchContext` resuelve en cada petición autenticada (`ResolveBranchContext`) la sucursal y empresa activas validando `active_branch_user_id` en sesión para evitar fugas entre sesiones/pruebas. El componente `<x-branch-switcher />` muestra etiqueta informativa cuando el usuario solo tiene 1 sucursal, selector desplegable cuando tiene 2+ (o es `SuperAdmin`) y vista compacta de icono en móvil.
3. **Departamentos (`DepartmentController`):**
   - `departments` define áreas con clave ERP única por empresa (`['company_id', 'code']`) y `branch_id` opcional (`null` para departamentos corporativos generales o vinculado a una sucursal de la misma empresa).
4. **Expediente de Empleados y Aspirantes (`EmployeeController`):**
   - `employees` y `employee_beneficiaries` gestionan personal y candidatos (`EmployeeType::Empleado` / `Aspirante`, `EmployeeStatus::Activo` / `Inactivo` / `Baja`), normalizando nombres separados (`first_name`, `paternal_surname`, `maternal_surname`), puesto y beneficiarios a mayúsculas.
   - Incluye validaciones mexicanas opcionales (`rfc`, `curp`, `nss` de 11 dígitos), campos numéricos limpios para teléfono (`7-15` dígitos) y cuenta/CLABE (`bank_account`, `6-18` dígitos), jornada (`workday_type`), esquema de días de descanso (`work_schedule_id`), periodicidad de pago (`period_type`), salarios en `decimal(12,2)` (`daily_salary`, `sdi`), jefe directo (`manager_id` validado dentro de la misma empresa y sin ciclos directos), vínculo opcional 1-a-1 con `users` y validación de que la suma de porcentajes de beneficiarios no exceda `100%`.
5. **Series y Folios Personalizables (`DocumentSeriesController`):**
   - `document_series` permite personalizar por empresa o por sucursal el prefijo, separador, formato de año (`none`, `2`, `4`), longitud de dígitos (`3..8`) y consecutivo actual (`current_number`) para cada `DocumentType` (`approvals`, `leaves`, y futuros documentos comerciales/financieros), reservando folios atómicamente con `lockForUpdate()`.

### D. Suite Capital Humano e Intranet (`module:hr`)

Todos los endpoints y menús de esta suite están protegidos por el middleware `module:hr` (`EnsureModuleIsEnabled`) y la directiva `@module('hr')`:

1. **Motor Polimórfico de Aprobaciones (`ApprovalRequestController` + `App\Contracts\Approvable`):**
   - `approval_requests` gestiona solicitudes internas y documentos polimórficos (`LeaveRequest`), canalizando automáticamente al usuario activo del jefe directo (`manager_id`), impidiendo la auto-aprobación (salvo `SuperAdmin`), exigiendo motivo al rechazar y mostrando el desglose día por día en los modales de revisión.
2. **Jornadas (`WorkScheduleController`) y Días Festivos (`HolidayController`):**
   - `work_schedules` define los días de descanso semanal (`0 = Domingo ... 6 = Sábado`) por esquema laboral; `holidays` administra días inhábiles generales o por sucursal e incluye carga idempotente de festivos oficiales de México (Art. 74 LFT).
3. **Vacaciones, Permisos, Kardex y PDF (`LeaveRequestController`):**
   - `vacation_balances` y `vacation_balance_movements` generan todos los periodos anuales devengados conforme al Art. 76 LFT (*Vacaciones Dignas*), limpiando periodos sobrantes intactos si se corrige la antigüedad y registrando un Kardex inmutable por cada apertura, ajuste manual (con motivo obligatorio), reserva, aprobación o devolución.
   - Aísla estrictamente el autoservicio del colaborador (`leaves.view`, `leaves.create`, `leaves.cancel`) respecto a la gestión de terceros (`leaves.manage_all`) y al ajuste de saldos (`leaves.adjust_balance`), incluye calendario mensual responsivo y genera el formato oficial en PDF con `barryvdh/laravel-dompdf` (`GET /leaves/{leave}/pdf`).
4. **Comunicados Internos (`AnnouncementController`):**
   - `announcements` publica avisos generales o por sucursal con nivel (`Informativo`, `Importante`, `Urgente`), fijado y vigencias (`published_at` / `expires_at`), filtrando automáticamente avisos vencidos o programados para lectores sin permisos de edición.

---

## 5. Capa de Autorización y Enrutamiento (`bootstrap/app.php` y `routes/web.php`)

1. **Alias de Middlewares y Directivas (`bootstrap/app.php` y `AppServiceProvider.php`):**
   - Registra `role`, `permission` y `role_or_permission` de Spatie, `registration.enabled` y `module` (`EnsureModuleIsEnabled`), además de `EnsureUserIsActive` y `ResolveBranchContext` en el grupo `web`, conservando `withExceptions` con `shouldRenderJsonWhen(...)`.
   - `AppServiceProvider` registra la directiva Blade `@module('hr') ... @endmodule`, que consulta `BranchContext::isModuleEnabled(...)` sobre la empresa activa del usuario.
2. **Bypass Global (`app/Providers/AppServiceProvider.php`):**
   - `Gate::before` retorna `true` cuando `$user->hasRole('SuperAdmin')` y `null` para cualquier otro usuario (nunca `false`), otorgando acceso automático a todas las rutas `@can` y middlewares `permission:*` sin bloquear la evaluación de Spatie para el resto de roles.
3. **Protección por Capas (`routes/web.php`):**
   - Grupo externo `auth` → grupo de módulo (`permission:users.view` / `permission:roles.view`) → middleware específico por acción (`permission:users.create`, `permission:users.edit`, `permission:users.delete`).
   - Como los grupos están anidados, **`modulo.view` es requisito para cualquier otra acción del módulo**. Un rol con `users.create` pero sin `users.view` no podrá crear usuarios. Tenlo presente al armar roles personalizados.

---

## 6. Pruebas Automatizadas (`tests/Feature/`)

La suite utiliza **PHPUnit** con `RefreshDatabase` sobre **SQLite en memoria**. `phpunit.xml` define:

- `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` (no se toca la base de datos de desarrollo).
- `APP_LOCALE=es`, porque las pruebas comparan textos en español.
- `AUTH_LOGIN_FIELD=both`, `AUTH_ALLOW_REGISTRATION=false`, `AUTH_ALLOW_ACCOUNT_DELETION=false` y las variables `SUPERADMIN_*`, para que los resultados no dependan del `.env` de cada desarrollador (los valores de `phpunit.xml` tienen prioridad).

Todas las pruebas usan nombres descriptivos en español con el atributo `#[Test]`.

### `StarterKitSecurityTest.php`

| Área | Qué verifica |
| :--- | :--- |
| **Login y estatus** | Login con correo o `username` (en mayúsculas). Rechazo de cuentas en `Baja`/`Bloqueado` con su mensaje específico (`#[DataProvider]`). Expulsión en caliente al cambiar el estatus. Error genérico para cuentas bloqueadas con contraseña incorrecta y para usuarios inexistentes (con hash dummy). Bloqueo temporal tras 5 intentos fallidos. `/register` devuelve `404` con el registro desactivado. |
| **Permisos y SuperAdmin** | `403` para usuarios sin permisos y acceso total para `SuperAdmin`. Ocultamiento y blindaje del usuario y rol `SuperAdmin`. Imposible crear o asignar el rol `SuperAdmin` desde `/users`. Un administrador sí puede cambiar el estatus de **otro** usuario, pero no el suyo ni su propio rol. Nombre `SuperAdmin` reservado sin importar mayúsculas. Un rol con usuarios asignados no puede eliminarse. |
| **Perfil** | El `SuperAdmin` no puede eliminar su cuenta aunque el borrado esté habilitado. El perfil ignora `username` y `status` enviados a la fuerza y normaliza el correo. |
| **Seeder** | Idempotencia (un solo `SuperAdmin`, dos roles). No pisa permisos quitados al rol `Administrador`. No promueve a un usuario existente con el mismo `username`. Rechaza un `SUPERADMIN_USERNAME` de más de 10 caracteres. |

### Suites de Layout, Núcleo Organizacional y Capital Humano (`v1.1.0` – `v1.3.0`)

- `AppShellLayoutTest`: verifica el renderizado del App Shell lateral, migas de pan, toasts, componentes de tema oscuro (`<x-theme-init />` y `<x-theme-toggle />`) y pie de página con `config('app.version')`.
- `CompanyAndModulesTest`: CRUD multi-empresa, unicidad de clave ERP y RFC, bloqueo de eliminación con registros hijos, activación/desactivación de módulos por empresa, middleware `module:<clave>` y directiva `@module`.
- `BranchesAndContextTest`: CRUD de sucursales, unicidad de matriz por empresa, árbol de asignación de sucursales en Usuarios con `PrivilegeGuard`, cambio de sucursal activa en sesión y aislamiento de contexto entre usuarios.
- `DepartmentsCrudTest`: CRUD de departamentos generales y por sucursal, validación cruzada empresa-sucursal y protección de permisos.
- `EmployeesCrudTest`: alta rápida en modal y edición integral de empleados/aspirantes, normalización a mayúsculas, validaciones numéricas (`nss`, `phone`, `bank_account` hasta 18 dígitos), jornada/periodicidad, vínculo con `users` y tope `100%` en beneficiarios.
- `ApprovalRequestsTest`: bandeja y motor polimórfico `Approvable`, canalización a jefe directo, bloqueo de auto-aprobación, aislamiento de visibilidad y protección `module:hr`.
- `HolidaysAndLeavesTest`: días festivos con carga idempotente oficial MX, tabla LFT de vacaciones, descuento de descansos/festivos y sincronización bidireccional con aprobaciones.
- `WorkSchedulesAndKardexTest`: esquemas personalizados de días de descanso, separación estricta de permisos (`leaves.manage_all` y `leaves.adjust_balance`), periodos anuales, recálculo por antigüedad y Kardex inmutable.
- `DocumentSeriesLogoAndPdfTest`: series y folios personalizados por empresa y sucursal, subida/reemplazo/eliminación de logotipo en `Storage::disk('public')` y descarga segura de solicitud en PDF (`DomPDF`).
- `AnnouncementsCrudTest`: CRUD de comunicados internos, prioridades, filtrado por vigencia/sucursal y protección `module:hr`.

### Pruebas de Breeze adaptadas (`tests/Feature/Auth/`)

- `AuthenticationTest`: login con el campo `login` (correo), contraseña inválida y cierre de sesión.
- `RegistrationTest`: activa el registro con `config(['auth.allow_registration' => true])` en `setUp()` y registra con `username`.
- `EmailVerificationTest`, `PasswordConfirmationTest` y `PasswordUpdateTest`: flujos estándar de Breeze.
- `PasswordResetTest`: flujos estándar de Breeze más la verificación de respuesta genérica: un correo inexistente y uno existente reciben el mismo mensaje en `/forgot-password`, una segunda solicitud inmediata no revela el límite de envío, y un token inválido y un correo inexistente devuelven el mismo error en `/reset-password`.

### Cómo ejecutarlas

```bash
# Windows PowerShell
docker compose exec laravel.test php artisan test
docker compose exec laravel.test php artisan test --filter=StarterKitSecurityTest

# Linux / macOS / WSL2
./vendor/bin/sail artisan test
./vendor/bin/sail artisan test --filter=StarterKitSecurityTest
```

> **SQLite vs. MySQL / PostgreSQL:** SQLite distingue mayúsculas y minúsculas en comparaciones exactas (`=`) mientras MySQL no (según la collation), y PostgreSQL sí distingue mayúsculas en `LIKE` estándar. Por ello los buscadores del Kit usan `whereLike()` / `orWhereLike()` (que compilan a `ILIKE` en PostgreSQL y `LIKE` en MySQL/SQLite). Ten en cuenta además que `addcslashes($search, '%_\\')` escapa `%` y `_` con `\` como esperan MySQL y PostgreSQL, mientras que SQLite en `LIKE` no interpreta `\` como escape por defecto; conviene validar el despliegue contra el motor real de producción (MySQL o PostgreSQL).

---

## 7. Guía para Crear un Nuevo Módulo CRUD (con Permisos Básicos y Personalizados)

Para agregar un módulo de negocio nuevo (por ejemplo `Productos`) respetando las convenciones del Starter Kit, se generan **8 archivos nuevos** (modelo, migración, factory, controlador, 2 form requests, vista Blade y test) y se actualizan **4 archivos existentes**.

### Paso 1: Generar los artefactos con Artisan

```bash
# Windows PowerShell (sin WSL2)
docker compose exec laravel.test php artisan make:model Producto -mf
docker compose exec laravel.test php artisan make:controller ProductoController
docker compose exec laravel.test php artisan make:request StoreProductoRequest
docker compose exec laravel.test php artisan make:request UpdateProductoRequest
docker compose exec laravel.test php artisan make:test ProductoCrudTest
```

```bash
# Linux / macOS / WSL2
./vendor/bin/sail artisan make:model Producto -mf
./vendor/bin/sail artisan make:controller ProductoController
./vendor/bin/sail artisan make:request StoreProductoRequest
./vendor/bin/sail artisan make:request UpdateProductoRequest
./vendor/bin/sail artisan make:test ProductoCrudTest
```

### Paso 2: Implementar los archivos generados (con las consideraciones de seguridad del Kit)

1. **`database/migrations/xxxx_create_productos_table.php`**: Define las columnas e índices del recurso.
   - *Relaciones con usuarios:* si guardas quién creó un registro interno (`created_by`), usa `->constrained('users')->restrictOnDelete()` para impedir borrar empleados con historial; si guardas compras de clientes públicos (`customer_id`), usa `->nullable()->constrained('users')->nullOnDelete()` para conservar el historial contable aunque el cliente elimine su cuenta.
2. **`database/factories/ProductoFactory.php`**: Define datos de prueba en español (`es_MX`) para los tests.
3. **`app/Models/Producto.php`**: Utiliza atributos modernos de PHP 8.5 (`#[Fillable([...])]`) y el método `casts()`.
4. **`app/Http/Requests/StoreProductoRequest.php`**: Valida `$this->user()->can('productos.create')` en `authorize()`, normaliza datos en `prepareForValidation()` y define reglas y mensajes en español.
5. **`app/Http/Requests/UpdateProductoRequest.php`**: Valida `$this->user()->can('productos.edit')` en `authorize()`, aplica reglas `Rule::unique(...)->ignore(...)` y define mensajes en español.
6. **`app/Http/Controllers/ProductoController.php`**: Implementa `index`, `store`, `update`, `destroy` y cualquier método adicional (ej. `export()`), omitiendo `create` y `edit` porque la captura ocurre en modales:
   - En `index()`: escapa comodines del buscador con `$escapedSearch = addcslashes($search, '%_\\');`, filtra con `whereLike()` / `orWhereLike()` (para mantener compatibilidad insensible a mayúsculas en PostgreSQL mediante `ILIKE`, además de MySQL y SQLite, agrupando condiciones `orWhereLike` dentro de `$query->where(fn ($q) => ...)`) y carga relaciones con `with(...)` para evitar consultas N+1.
   - En `store()` y `update()`: si guardas en más de una tabla (ej. producto + imágenes o categorías), envuelve la operación en `DB::transaction(...)`.
   - En `destroy()`: envuelve `$producto->delete()` en `try / catch (QueryException)` para mostrar un mensaje amigable si existen registros hijos vinculados.
7. **`resources/views/productos/index.blade.php`**: Extiende `<x-app-layout>`, define `<x-slot name="breadcrumbs">` con `<x-breadcrumbs :items="..." />`, incluye barra de búsqueda, tabla paginada con `<x-table-skeleton>` (`tableLoading`) y `<x-empty-state>`, botones de acción con icono `<x-icon-button>` protegidos con `@can('productos.*')` y los **tres modales `<x-modal>`** (`create-producto`, `edit-producto` y `delete-producto`):
   - **Notificaciones y Estados de Carga:** no agregues alertas flash inline en la vista (`<x-toast />` en `layouts/app.blade.php` muestra automáticamente `session('success')` y `session('error')`), y utiliza `<x-primary-button>` / `<x-danger-button>` en formularios para heredar bloqueo anti-doble clic y spinner automático.
   - **Seguridad XSS en Alpine.js y Blade Components:** dentro de `x-data`, pasa **siempre** valores dinámicos y `old()` mediante `@js(...)` (nunca interpoles `'{{ $valor }}'` entre comillas simples). Para botones de fila en la tabla, usa `<x-icon-button :label="..." action="openEdit" :payload="[...]">` (no coloques `@js(...)` crudo dentro de atributos de etiquetas `<x-*>`, ya que Blade no compila directivas dentro de tags de componentes), y muestra el nombre en el modal de borrado con `x-text` en lugar de `confirm()` nativo.
   - Usa `<input type="hidden" name="_modal" value="...">` para reabrir automáticamente el modal activo si falla la validación.
8. **`lang/es/productos.php` y `tests/Feature/ProductoCrudTest.php`**:
   - Crea `lang/es/productos.php` para los mensajes flash (`trans('productos.created')`, etc.), igual que `lang/es/users.php` y `lang/es/roles.php`. No modifiques los archivos de `laravel-lang` (`auth.php`, `validation.php`, `passwords.php`, `pagination.php`), porque una actualización puede sobrescribirlos.
   - En `ProductoCrudTest.php`, usa `RefreshDatabase`, nombres en español con `#[Test]` y verifica tanto `403` sin permisos como el flujo completo CRUD.

### Paso 3: Registrar el módulo y permisos (básicos y personalizados) en los 4 archivos del núcleo

1. **`database/seeders/RoleAndPermissionSeeder.php`**: Agrega los 4 permisos básicos (`view`, `create`, `edit`, `delete`) y cualquier acción adicional al arreglo `PERMISSIONS`, siguiendo siempre la convención plana `modulo.accion`:

   ```php
   'productos.view',
   'productos.create',
   'productos.edit',
   'productos.delete',
   'productos.export', // Ejemplo de permiso personalizado adicional
   ```

   *(El seeder asigna automáticamente los permisos **nuevos** al rol `Administrador`. Para cualquier otro rol personalizado, asígnalos desde la interfaz de Roles y Permisos).*

2. **`config/permissions.php`**: Registra la etiqueta legible del módulo en `modules` y, **si agregaste acciones distintas a las 4 básicas (`view`, `create`, `edit`, `delete`), decláralas en `actions`** para que el árbol de permisos las traduzca automáticamente en español en lugar de mostrar la clave técnica en inglés:

   ```php
   return [
       'modules' => [
           'users'     => 'Usuarios',
           'roles'     => 'Roles y Permisos',
           'productos' => 'Productos',
       ],

       'actions' => [
           'view'    => 'Ver listado',
           'create'  => 'Crear',
           'edit'    => 'Editar',
           'delete'  => 'Eliminar',
           'export'  => 'Exportar',  // Traducción de productos.export
           'import'  => 'Importar',  // Otras acciones reutilizables
           'approve' => 'Aprobar',
       ],
   ];
   ```

   *(Nota: Como `config/permissions.php` es un diccionario global de acciones, una vez que agregas `'export' => 'Exportar'` en `actions`, cualquier módulo futuro que use `*.export` lo traducirá automáticamente).*

3. **`routes/web.php`**: Declara las rutas protegidas dentro de `Route::middleware('auth')->group(...)`, asignando el middleware `permission:modulo.accion` correspondiente a cada endpoint (colocando las rutas estáticas como `/productos/export` **antes** de cualquier ruta con parámetro dinámico como `/productos/{producto}`):

   ```php
   Route::middleware('permission:productos.view')->group(function () {
       Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
       Route::get('/productos/export', [ProductoController::class, 'export'])
           ->middleware('permission:productos.export')
           ->name('productos.export');
       Route::post('/productos', [ProductoController::class, 'store'])
           ->middleware('permission:productos.create')
           ->name('productos.store');
       Route::put('/productos/{producto}', [ProductoController::class, 'update'])
           ->middleware('permission:productos.edit')
           ->name('productos.update');
       Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])
           ->middleware('permission:productos.delete')
           ->name('productos.destroy');
   });
   ```

4. **`resources/views/layouts/navigation.blade.php` y vista del módulo**:

   - En `navigation.blade.php`, registra el enlace dentro del `<aside>` lateral único usando `<x-sidebar-link>` (o como `:sublevel="true"` dentro de un `<x-sidebar-group>` de su dominio) protegido por `@can('productos.view')` — el mismo `<aside>` cubre escritorio, modo riel de iconos y *drawer* móvil.
   - Dentro de `resources/views/productos/index.blade.php`, envuelve el botón de exportación con su directiva `@can`:

     ```blade
     @can('productos.export')
         <a href="{{ route('productos.export') }}" class="...">
             Exportar
         </a>
     @endcan
     ```

### Paso 4: Ejecutar migración y sincronizar permisos

```bash
# Windows PowerShell (en Linux/macOS/WSL2 usa ./vendor/bin/sail)
docker compose exec laravel.test php artisan migrate
docker compose exec laravel.test php artisan db:seed --class=RoleAndPermissionSeeder
docker compose exec laravel.test php artisan permission:cache-reset
```

---

## 8. Caso Práctico: Agregar Permisos Adicionales a un Módulo Existente

Si necesitas incorporar una acción extra a un módulo que ya existe (por ejemplo, agregar `users.export` al módulo **Usuarios**), **no debes crear ninguna migración nueva**: Spatie almacena los permisos como filas en la tabla `permissions`, por lo que basta con registrar el permiso en el seeder, traducirlo y limpiar la caché.

### Paso 1: Agregar el permiso en `database/seeders/RoleAndPermissionSeeder.php`

Incluye el nuevo permiso dentro de la constante `PERMISSIONS` usando la convención `modulo.accion`. Como el seeder usa `Permission::firstOrCreate()`, ejecutarlo nuevamente no duplica ni altera los permisos existentes, y solo los permisos **recién creados** se asignan al rol `Administrador`:

```php
private const PERMISSIONS = [
    'users.view',
    'users.create',
    'users.edit',
    'users.delete',
    'users.export', // <-- Nuevo permiso agregado al módulo existente
    // ... resto de permisos
];
```

### Paso 2: Traducir la acción en `config/permissions.php`

Si la acción (`export`) aún no existe en el arreglo `'actions'`, agrégala para que el árbol de permisos del modal de Roles la muestre en español:

```php
'actions' => [
    'view'   => 'Ver listado',
    'create' => 'Crear',
    'edit'   => 'Editar',
    'delete' => 'Eliminar',
    'export' => 'Exportar', // <-- Traducción en el árbol de permisos
],
```

### Paso 3: Ejecutar el Seeder y limpiar la caché de Spatie

Ejecuta únicamente `RoleAndPermissionSeeder` (nunca `migrate:fresh` en entornos con datos) y limpia la caché interna de permisos de Spatie:

```bash
# Windows PowerShell (sin WSL2)
docker compose exec laravel.test php artisan db:seed --class=RoleAndPermissionSeeder
docker compose exec laravel.test php artisan permission:cache-reset
```

```bash
# Linux / macOS / WSL2
./vendor/bin/sail artisan db:seed --class=RoleAndPermissionSeeder
./vendor/bin/sail artisan permission:cache-reset
```

### Paso 4: Proteger la ruta, la vista y asignar a los roles

1. **En `routes/web.php`** (dentro del grupo `permission:users.view`, y **antes** de cualquier ruta `/users/{user}`):

   ```php
   Route::get('/users/export', [UserController::class, 'export'])
       ->middleware('permission:users.export')
       ->name('users.export');
   ```

2. **En `resources/views/users/index.blade.php`:**

   ```blade
   @can('users.export')
       <a href="{{ route('users.export') }}" class="...">
           Exportar
       </a>
   @endcan
   ```

3. **Asignación de acceso:**
   - El rol `SuperAdmin` obtiene el permiso automáticamente mediante `Gate::before`.
   - El rol `Administrador` lo recibe automáticamente la primera vez que el seeder crea el permiso. Si alguien se lo quitó después, el seeder **no** se lo devuelve.
   - Para otros roles personalizados, ingresa a **Roles y Permisos → Editar** y marca la casilla **Exportar** dentro del módulo **Usuarios**.

---

## 9. Decisiones de Diseño y Límites Conocidos

Estos puntos son decisiones conscientes y conviene tenerlos presentes al extender el kit:

1. **Regla de subconjunto de privilegios (`PrivilegeGuard`).** Ningún usuario puede editar/eliminar cuentas ni crear/editar/asignar roles que posean permisos fuera de su propio conjunto de permisos; `SuperAdmin` permanece blindado y oculto en todo momento.
2. **`modulo.view` como prerrequisito garantizado.** El anidamiento de rutas exige `modulo.view`, y `StoreRoleRequest` / `UpdateRoleRequest` lo agregan automáticamente cuando se marca cualquier otra acción del módulo.
3. **Borrado físico protegido + estatus `Baja`.** `UserController@destroy` ejecuta eliminación física envuelta en `try / catch (QueryException)`: las cuentas creadas por error sin actividad se limpian sin dejar `username`/`email` bloqueados, y cuando existan tablas relacionadas con `restrictOnDelete()`, el sistema impide el borrado e invita a usar el estatus `Baja`. En portales con clientes (`AUTH_ALLOW_ACCOUNT_DELETION=true`), esto permite cumplir privacidad usando `nullOnDelete()` sobre el historial transaccional.
4. **El rol `Administrador` es personalizable.** Si se renombra o elimina desde la interfaz, el seeder lo vuelve a crear con todos los permisos al ejecutarse de nuevo; si solo se le quitan permisos puntuales, el seeder respeta esa personalización.
5. **Registro público y enumeración.** Si en un proyecto futuro habilitas `AUTH_ALLOW_REGISTRATION=true`, ten presente que las reglas `unique` de registro informan si un correo o `username` ya está ocupado.
6. **Worker de colas requerido para correos.** `ResetPasswordQueued` encola los correos de recuperación; asegúrate de ejecutar `php artisan queue:listen` en desarrollo y `php artisan queue:work` (Supervisor/systemd) en producción.
7. **SQLite en pruebas vs. MySQL / PostgreSQL en producción.** Ver nota de la sección 6.
8. **Traducciones desacopladas y versionado.** Los mensajes de controladores viven en `lang/es/users.php` y `lang/es/roles.php`, y la versión visible en el pie de página se controla desde un único punto en `config('app.version')` (`APP_VERSION`).
