# Laravel 13 Starter Kit

Plantilla base limpia y segura para aplicaciones web, comerciales y administrativas desarrollada con **Laravel 13**, **PHP 8.5**, **Laravel Breeze** (Blade + **Tailwind CSS v4** + Alpine.js) y **Spatie Laravel Permission**, lista para ejecutarse sobre **Docker / Laravel Sail** o entornos locales.

## Características Principales

- **Autenticación Dual (`email` o `username`):** Configurable mediante `AUTH_LOGIN_FIELD` (`both`, `email`, `username`), con validación dinámica, normalización a minúsculas, doble limitador de intentos (`login|ip` + límite global por IP), re-hash automático de contraseñas antiguas y prevención de enumeración de cuentas (error genérico y tiempo de respuesta equivalente para usuarios inexistentes). La recuperación de contraseña (`/forgot-password` y `/reset-password`) envía los correos por cola (`ResetPasswordQueued`) e iguala el costo de hashing cuando no se emite enlace.
- **Control de Estatus y Sesiones (`App\Enums\UserStatus` + `AuthenticateSession`):**
  1. Bloqueo de acceso en login para cuentas en estado `Baja` o `Bloqueado` (solo se informa el motivo tras validar credenciales).
  2. Registro público desactivado por defecto (`AUTH_ALLOW_REGISTRATION=false`), controlado en cada petición por el middleware `registration.enabled`.
  3. Expulsión inmediata de sesión activa al cambiar el estatus (`EnsureUserIsActive`) e invalidación automática de otras sesiones abiertas al cambiar o restablecer la contraseña (`AuthenticateSession`).
- **Roles, Permisos y Guardián de Privilegios (`spatie/laravel-permission` + `PrivilegeGuard`):**
  - Convención plana `modulo.accion` (`users.view`, `roles.create`, etc.) con inclusión automática de `modulo.view` al guardar acciones de un módulo.
  - Regla estricta de subconjunto (`App\Support\PrivilegeGuard`): ningún usuario puede gestionar cuentas, asignar roles ni otorgar permisos superiores a los que él mismo posee.
  - Rol maestro `SuperAdmin` parametrizado desde `.env` (`config('auth.superadmin.*')`), oculto en listados y protegido contra edición, eliminación y auto-borrado. Nadie puede crear, renombrar ni asignar el rol `SuperAdmin` desde la interfaz.
  - Árbol de permisos agrupado dinámicamente por módulo con selección maestra en Alpine.js y traducciones en `config/permissions.php`.
- **App Shell Empresarial y Experiencia de Usuario (`v1.1.0`):**
  - Barra superior fija + barra lateral izquierda con **doble scroll independiente**, subniveles desplegables (`<x-sidebar-group>`), *drawer* móvil sin parpadeos y colapso en escritorio a **modo riel de iconos** (`lg:w-[4.5rem]`) persistente en `localStorage`.
  - Migas de pan navegables en el área de contenido (`<x-breadcrumbs>`), notificaciones flotantes globales (`<x-toast />`), botones de acción con icono SVG y serialización segura anti-XSS (`<x-icon-button>`), bloqueo global anti-doble clic con spinners en formularios, `<x-table-skeleton>` reactivos en búsquedas/paginación y estados vacíos contextuales (`<x-empty-state>`).
- **Modo Oscuro Nativo sin Parpadeo (`Tailwind CSS v4`):** variante `@custom-variant dark`, inicialización inmediata `<x-theme-init />` respetando `localStorage` o preferencia del sistema operativo, y conmutador Sol/Luna (`<x-theme-toggle />`) en la barra superior con soporte completo `dark:*` en todas las pantallas y modales.
- **Núcleo Organizacional Multi-Empresa y Motor de Módulos (`v1.2.0`):**
  - **Empresas y Módulos Activables (`companies` + `company_modules`):** clave ERP (`code`), RFC, `FormaPago` (`<select>` nativo móvil), `CtaDinero`, estatus `Activa` / `Inactiva`, borrado físico protegido y activación por empresa de suites funcionales (`hr`, `commercial`, `treasury`, `erp_sync`) mediante el middleware `module:<clave>` y la directiva `@module(...)`.
  - **Sucursales y Contexto Operativo (`branches` + `branch_user`):** claves ERP por empresa, matriz única garantizada, asignación de acceso por árbol Empresa → Sucursales en **Usuarios** (`PrivilegeGuard::canAssignBranches`) y selector híbrido `<x-branch-switcher />` en Topbar (`BranchContext`, compacto con icono en móvil).
  - **Departamentos (`departments`) y Expediente de Empleados/Aspirantes (`employees` + `employee_beneficiaries`):** catálogo de áreas generales o por sucursal, expediente laboral/personal/bancario compatible con ERP (`code`, `Empleado`/`Aspirante`, nombres y puesto en mayúsculas, `RFC`/`CURP`/`NSS`, cuenta/CLABE hasta 18 dígitos, jornada, periodicidad `Diario` a `Mensual`, sueldos en `decimal`, jefe directo, vínculo opcional con `users` y beneficiarios con suma validada `<= 100%`).
  - **Series y Folios Personalizables (`document_series`) + Logotipo para PDFs (`logo_path`):** numeración configurable por empresa o por sucursal (prefijo, separador, año, longitud de ceros y consecutivo inicial) y carga de logotipo corporativo hasta 5 MB en `Storage::disk('public')` con limpieza automática del archivo anterior.
- **Suite Capital Humano e Intranet (`module:hr`, `v1.3.0`):**
  - **Motor Polimórfico de Aprobaciones (`approval_requests` + `Approvable`):** canalización automática al jefe directo (`manager_id`), prevención de auto-aprobación, rechazo con motivo obligatorio y desglose día por día al autorizar.
  - **Jornadas (`work_schedules`), Días Festivos (`holidays`) y Vacaciones/Permisos con Kardex (`vacation_balances` + `vacation_balance_movements` + `leave_requests`):** precarga oficial Art. 74 LFT México, cálculo de periodos anuales Art. 76 LFT (*Vacaciones Dignas*), Kardex inmutable de ajustes y consumos, permisos separados de autoservicio (`leaves.manage_all` y `leaves.adjust_balance`), calendario mensual responsivo y descarga de formato oficial en **PDF (`barryvdh/laravel-dompdf`)** con logotipo, folio y firmas.
  - **Comunicados Internos (`announcements`):** tablero de avisos por empresa o sucursal con niveles de prioridad, fijados y fechas de vigencia.
- **Gestión de Usuarios Segura y Transaccional:** operaciones de múltiples pasos envueltas en `DB::transaction`, borrado físico protegido ante llaves foráneas (`QueryException`, sugiriendo cambiar a estatus `Baja` cuando existen registros vinculados), e imposibilidad de cambiar el propio estatus/rol o auto-eliminarse desde Usuarios.
- **Gestión de Perfil Segura:** `username` de solo lectura, confirmación obligatoria de `current_password` al modificar el correo electrónico propio y auto-eliminación de cuenta controlada por `AUTH_ALLOW_ACCOUNT_DELETION=false`.
- **Optimizado para Agentes de IA (`.aiignore` + Skills):** reglas de arquitectura sincronizadas en `AGENTS.md` y `CLAUDE.md`, exclusión de indexación innecesaria en `.aiignore` y habilidades especializadas bajo demanda en `.agents/skills/` (`git-release-workflow`, `laravel-starter-ui` y `laravel-starter-crud`).
- **Versionado Centralizado:** número de versión único en `config('app.version')` (`APP_VERSION` en `.env`) reflejado automáticamente en el pie de página y en el menú lateral, documentado en [`CHANGELOG.md`](CHANGELOG.md).
- **Seeder Idempotente y Seguro:** `RoleAndPermissionSeeder` puede ejecutarse varias veces sin duplicar datos, no pisa la personalización del rol `Administrador`, nunca promueve a un usuario existente a `SuperAdmin` y valida la configuración del usuario maestro antes de tocar la base de datos.
- **Localización en Español (`es` / `es_MX`):** Mensajes de validación, interfaz y datos de prueba en español.
- **Suite de Pruebas Automatizadas:** Pruebas de seguridad (`StarterKitSecurityTest`), layout/UX y modo oscuro (`AppShellLayoutTest`), núcleo organizacional, series y PDF (`CompanyAndModulesTest`, `BranchesAndContextTest`, `DepartmentsCrudTest`, `EmployeesCrudTest`, `DocumentSeriesLogoAndPdfTest`), suite de Capital Humano (`ApprovalRequestsTest`, `HolidaysAndLeavesTest`, `WorkSchedulesAndKardexTest`, `AnnouncementsCrudTest`) y flujos de autenticación/perfil sobre SQLite en memoria.

## Variables de Entorno Clave

| Variable                      | Valor por defecto       | Descripción                                                                                      |
| ----------------------------- | ----------------------- | ------------------------------------------------------------------------------------------------ |
| `APP_VERSION`                 | `1.3.0`                 | Versión visible en el pie de página y menú lateral (`config('app.version')`)                     |
| `FORWARD_HOST`                | `127.0.0.1`             | Interfaz de red de Docker para `laravel.test` (`0.0.0.0` en `.env` local permite probar en móvil por Wi-Fi) |
| `AUTH_LOGIN_FIELD`            | `both`                  | Modo de acceso: `both` (correo o usuario), `email` o `username`                                  |
| `AUTH_ALLOW_REGISTRATION`     | `false`                 | Habilita o deshabilita el registro público (`/register` responde `404` si está desactivado)      |
| `AUTH_ALLOW_ACCOUNT_DELETION` | `false`                 | Habilita o deshabilita la auto-eliminación de cuenta en `/profile`                               |
| `SESSION_SECURE_COOKIE`       | `null`                  | Definir en `true` en producción sobre HTTPS para que la cookie de sesión viaje solo cifrada      |
| `TRUSTED_PROXIES`             | `null`                  | IPs/rangos CIDR de proxies confiables (ej. `10.0.0.0/8` o `*` detrás de Cloudflare/balanceador)  |
| `SUPERADMIN_NAME`             | `Administrador General` | Nombre visible de la cuenta maestra inicial                                                      |
| `SUPERADMIN_USERNAME`         | `superadmin`            | Clave de usuario maestra (alfanumérica ASCII, máx. 10 caracteres)                                |
| `SUPERADMIN_EMAIL`            | `admin@sistema.local`   | Correo de la cuenta maestra inicial                                                              |
| `SUPERADMIN_PASSWORD`         | *(sin fallback)*        | Contraseña inicial (fuera de `local` y `testing` exige >= 12 caracteres distintos de `password`) |

> **Importante:** las variables `SUPERADMIN_*` solo se usan **la primera vez**, cuando todavía no existe ningún usuario con el rol `SuperAdmin`. Cambiarlas después y volver a ejecutar el seeder no modifica la cuenta existente; para eso edita el usuario desde la base de datos o con `tinker`. Si el `SUPERADMIN_USERNAME` o el correo ya pertenecen a otro usuario, el seeder se detiene con un error en lugar de promoverlo.

## Instalación en un Proyecto Nuevo

> **Nota sobre Git:** Si creaste tu repositorio usando el botón **"Use this template"** en GitHub, ya tendrás un historial limpio. Si clonaste directamente con `git clone`, elimina la carpeta `.git` e inicializa tu propio repositorio antes de empezar:
>
> ```bash
> # Linux / macOS / WSL2
> rm -rf .git && git init && git branch -M main
>
> # Windows PowerShell
> Remove-Item -Recurse -Force .git; git init; git branch -M main
> ```

**Antes de levantar los contenedores, edita tu `.env`** y revisa dos grupos de variables:

- **`SUPERADMIN_*`:** define el usuario maestro antes de ejecutar las migraciones con datos iniciales.
- **`DB_*`:** MySQL toma `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` **solo la primera vez que se crea su volumen**. Si los cambias después, no se aplican hasta recrearlo con `docker compose down -v` (esto borra los datos de la base). Con el MySQL de Sail usa `DB_HOST=mysql` y un `DB_USERNAME` distinto de `root`: la imagen de MySQL no permite `root` como usuario regular y el contenedor no arranca.

### Opción A: Docker / Sail en Windows (PowerShell nativo sin WSL2)

```powershell
# 1. Clonar el repositorio en la carpeta de tu nuevo proyecto
git clone https://github.com/Giovax04/laravel-13-starter mi-proyecto
cd mi-proyecto

# 2. Instalar dependencias PHP con Composer vía Docker
#    (--ignore-platform-reqs: la imagen de Composer no trae PHP 8.5; la aplicación sí lo tiene dentro de Sail)
docker run --rm -v "${PWD}:/app" -w /app composer install --ignore-platform-reqs

# 3. Copiar archivo de entorno y editarlo ANTES de levantar contenedores
#    (personaliza DB_* si lo deseas y define SUPERADMIN_*)
copy .env.example .env

# 4. Levantar contenedores (app + MySQL de Sail)
#    --wait espera a que MySQL esté listo; si tu versión de Docker Compose no lo soporta,
#    usa "docker compose up -d" y espera ~15 segundos la primera vez.
docker compose up -d --wait

# 5. Generar clave, migrar con datos iniciales y compilar assets
docker compose exec laravel.test php artisan key:generate
docker compose exec laravel.test php artisan storage:link
docker compose exec laravel.test php artisan migrate --seed
docker compose exec laravel.test npm install
docker compose exec laravel.test npm run build
```

*(Nota Windows NTFS: Si ocurre `tempnam(): file created in the system's temporary directory`, agrega `VIEW_COMPILED_PATH=/tmp` en tu `.env` local).*

### Opción B: Docker / Sail en Linux / macOS / WSL2

```bash
# 1. Clonar el repositorio en la carpeta de tu nuevo proyecto
git clone https://github.com/Giovax04/laravel-13-starter mi-proyecto
cd mi-proyecto

# 2. Instalar dependencias PHP con Composer vía Docker
#    (--ignore-platform-reqs: la imagen de Composer no trae PHP 8.5; la aplicación sí lo tiene dentro de Sail)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer install --ignore-platform-reqs

# 3. Copiar entorno y editarlo ANTES de levantar Sail
#    (personaliza DB_* si lo deseas y define SUPERADMIN_*)
cp .env.example .env

# 4. Levantar contenedores (app + MySQL de Sail)
#    --wait espera a que MySQL esté listo; si tu versión de Docker Compose no lo soporta,
#    usa "./vendor/bin/sail up -d" y espera ~15 segundos la primera vez.
./vendor/bin/sail up -d --wait

# 5. Generar clave, migrar con seeders y compilar assets
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

> **`migrate --seed` vs `migrate:fresh --seed`:** en una instalación nueva usa `migrate --seed`. `migrate:fresh --seed` **elimina todas las tablas** antes de migrar; resérvalo para reiniciar tu base de datos de desarrollo, nunca lo ejecutes sobre una base con datos que quieras conservar.

> **Puertos ocupados:** Si ya tienes otro servicio usando el puerto `80` o `3306` y aun así quieres levantar el MySQL de Sail aislado, define `APP_PORT=8080` y/o `FORWARD_DB_PORT=3307` en tu `.env` antes del paso 4.

#### Extra: Levantar solo el contenedor de la aplicación (usando un MySQL existente)

Si ya tienes un servidor MySQL activo en tu máquina o en otro contenedor Docker (por ejemplo, en el puerto `3306`) y no quieres crear otro:

1. Crea previamente la base de datos y un **usuario dedicado** para el proyecto en tu servidor existente (evita usar `root`):
   ```sql
   CREATE DATABASE mi_proyecto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'mi_usuario'@'%' IDENTIFIED BY 'tu_password';
   GRANT ALL PRIVILEGES ON mi_proyecto.* TO 'mi_usuario'@'%';
   ```
   El servidor debe aceptar conexiones desde la red de Docker (el usuario `@'%'` de arriba lo permite; restríngelo si tu servidor es accesible desde otras redes).
2. En tu `.env`, apunta `DB_HOST` hacia tu máquina y coloca tus credenciales:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=host.docker.internal
   DB_PORT=3306
   DB_DATABASE=mi_proyecto
   DB_USERNAME=mi_usuario
   DB_PASSWORD=tu_password
   ```
3. En el paso 4, levanta únicamente el contenedor de PHP con `--no-deps`:
   ```bash
   # Linux / macOS / WSL2
   ./vendor/bin/sail up -d --no-deps laravel.test

   # Windows PowerShell
   docker compose up -d --no-deps laravel.test
   ```
4. Continúa normalmente con el paso 5 (`key:generate`, `migrate --seed`, `npm install` y `npm run build`).

### Opción C: Entorno Local sin Docker (PHP 8.5 + Composer + Node.js)

Si utilizas **Laravel Herd, Laragon, XAMPP** o una instalación nativa de PHP 8.5, MySQL/SQLite y Node.js:

```bash
# 1. Clonar el repositorio en la carpeta de tu nuevo proyecto
git clone https://github.com/Giovax04/laravel-13-starter mi-proyecto
cd mi-proyecto

# 2. Instalar dependencias de PHP y Node.js
composer install
npm install

# 3. Configurar entorno (ajusta DB_CONNECTION / DB_DATABASE y SUPERADMIN_* en .env)
cp .env.example .env
php artisan key:generate
php artisan storage:link

# 4. Ejecutar migraciones con datos iniciales y compilar assets
php artisan migrate --seed
npm run build
```

### Primer acceso

Ingresa a `/login` con la clave de usuario (`SUPERADMIN_USERNAME`) o el correo (`SUPERADMIN_EMAIL`) y la contraseña que definiste en `.env`. Si dejaste los valores de ejemplo (solo recomendable en desarrollo), cámbialos antes de publicar el sistema.

## Ejecución de Pruebas

Las pruebas corren sobre una base de datos **SQLite en memoria** (configurada en `phpunit.xml`), por lo que **no tocan tu base de datos de desarrollo**. `phpunit.xml` también fija el idioma (`es`) y las variables `AUTH_*` y `SUPERADMIN_*`, de modo que los resultados no dependen del `.env` de cada desarrollador.

```powershell
# Windows PowerShell
docker compose exec laravel.test php artisan test
```

```bash
# Linux / macOS / WSL2
./vendor/bin/sail artisan test
```

Para ejecutar solo la suite de seguridad:

```bash
php artisan test --filter=StarterKitSecurityTest
```

> Requiere la extensión `pdo_sqlite` de PHP (incluida en la imagen de Sail). En instalaciones locales verifica que aparezca en `php -m`.

## Estilo de Código

El proyecto sigue el estilo de [Laravel Pint](https://laravel.com/docs/pint):

```bash
# Windows PowerShell
docker compose exec laravel.test ./vendor/bin/pint

# Linux / macOS / WSL2
./vendor/bin/sail pint
```

## Antes de Publicar en Producción

- `APP_ENV=production`, `APP_DEBUG=false` y `SESSION_SECURE_COOKIE=true` (sobre HTTPS).
- `SUPERADMIN_PASSWORD` robusta (>= 12 caracteres y distinta de `password`). **Tras ejecutar el primer `db:seed`, elimina o deja vacía `SUPERADMIN_PASSWORD` en tu `.env`** y vuelve a correr `php artisan config:cache` para que la contraseña inicial no permanezca en texto plano.
- `AUTH_ALLOW_REGISTRATION=false` y `AUTH_ALLOW_ACCOUNT_DELETION=false`, salvo que el proyecto incluya portal público de clientes.
- Si despliegas detrás de un proxy inverso, balanceador o Cloudflare, define `TRUSTED_PROXIES` en `.env` con las IPs/CIDR de tu proxy para que los limitadores por IP y las URLs HTTPS operen con la IP real del cliente.
- Configurar el correo saliente (`MAIL_*`) y mantener activo un worker de colas (`php artisan queue:work` mediante Supervisor o systemd; en desarrollo `php artisan queue:listen`) para procesar los correos de recuperación (`ResetPasswordQueued`).
- Ejecutar `php artisan config:cache`, `route:cache` y `view:cache` en el despliegue.
- Nota sobre Docker: el archivo `compose.yaml` incluido está pensado para **desarrollo local** (con puertos enlazados por defecto a `127.0.0.1`; usa `FORWARD_HOST=0.0.0.0` únicamente en tu `.env` local cuando necesites probar desde dispositivos móviles en tu misma red Wi-Fi).
- Si cambias el costo de hash (`BCRYPT_ROUNDS`), ejecuta `php artisan cache:clear` para regenerar el hash de referencia del login.

## Documentación Técnica y Hoja de Ruta

- [`docs/GUIA_TECNICA.md`](docs/GUIA_TECNICA.md): arquitectura interna, decisiones de seguridad, suite de pruebas y guía paso a paso para agregar nuevos módulos CRUD y permisos personalizados.
- [`docs/FLUJO_Y_ROADMAP.md`](docs/FLUJO_Y_ROADMAP.md): flujo de trabajo Git (`feature/*` → `pruebas` → `main`), ciclo de versionado SemVer (`Beta` → `RC` → `Estable`), organización de Skills de IA y hoja de ruta evolutiva del sistema.
