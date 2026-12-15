# Flujo de Trabajo, Versionado y Hoja de Ruta (Roadmap)

Documento guía para la evolución ordenada de **`laravel-13-starter`** hacia un **Núcleo Empresarial Modular (Intranet / Sistema Administrativo / POS *Local-First* con Conector ERP Opcional)**.

---

## 1. Metodología de Gestión (Kanban por Hitos)

Para mantener velocidad y orden sin burocracia innecesaria, el desarrollo se organiza por **Hitos (*Milestones*)** cortos en un tablero Kanban de 4 columnas (ej. GitHub Projects):

1. **Por hacer:** Tareas definidas del hito actual.
2. **En desarrollo:** Máximo **1 tarea activa** a la vez en su propia rama `feature/*`.
3. **En pruebas:** Tarea integrada en la rama `pruebas` (`beta` / `rc`) validándose en conjunto.
4. **Terminado:** Funcionalidad liberada y fusionada en `main` dentro de una versión estable.

---

## 2. Arquitectura de Ramas y Ciclo de Versiones

```text
main (Estable / Producción: v1.0.0 ──► v1.1.0 ────────────────────────► v1.2.0)
  ▲                                                                       │
  │                                                             Pull Request final
pruebas (Integración: ──────────► 1.2.0-beta.1 ──► 1.2.0-beta.N ──► 1.2.0-rc.1)
  ▲                      ▲                        ▲
  │                      │                        │
feature/tarea-1        feature/tarea-2          fix/ajuste-rc      (Trabajo diario)
```

### Reglas de oro por rama
- **`feature/<nombre>` y `fix/<nombre>` (Alpha / Trabajo diario):**
  - Siempre nacen desde `pruebas` (`git checkout pruebas && git checkout -b feature/<nombre>`).
  - Nunca se programa directamente sobre `main` ni sobre `pruebas`.
- **`pruebas` (Beta y Release Candidate):**
  - **Etapa Beta (`X.Y.Z-beta.N`):** integración progresiva de las tareas del hito.
  - **Etapa RC (`X.Y.Z-rc.N`):** hito funcionalmente completo. Se congelan las funciones nuevas y solo se permiten pruebas integrales y correcciones puntuales (`fix/*`).
- **`main` (Estable):**
  - Al aprobar el RC en `pruebas`, se fija la versión final `X.Y.Z` en `config/app.php` y `.env.example`, se documenta `CHANGELOG.md`, se abre **Pull Request de `pruebas` → `main`** y se genera el tag `vX.Y.Z`.

### Checklist obligatorio antes de integrar una tarea (*Definition of Done*)
```bash
# Linux / macOS / WSL2 (con Laravel Sail)
./vendor/bin/sail bin pint
./vendor/bin/sail npm run build
./vendor/bin/sail artisan test

# Windows PowerShell (con Docker Compose)
docker compose exec laravel.test ./vendor/bin/pint
docker compose exec laravel.test npm run build
docker compose exec laravel.test php artisan test
```

---

## 3. Organización de Contexto para Agentes de IA

Para optimizar precisión y consumo de tokens en IDEs (PhpStorm / JetBrains AI / Antigravity / Claude):

- **`.aiignore`:** Excluye `/vendor/`, `/node_modules/`, `/storage/`, `/public/build/`, archivos `.env` y `*.lock` para que los agentes no indexen código de terceros ni artefactos compilados.
- **`AGENTS.md` y `CLAUDE.md`:** Contienen únicamente las reglas globales permanentes del proyecto (deben mantenerse idénticos entre sí).
- **`.agents/skills/` (Carga bajo demanda):**
  - `git-release-workflow`: Flujo de ramas, checklist de calidad y versionado Beta/RC/Estable.
  - `laravel-starter-ui`: Sistema de diseño `App Shell` con sidebar colapsable, subniveles, doble scroll independiente, breadcrumbs, toasts, loadings, skeletons, empty states e íconos en acciones.
  - `laravel-starter-crud`: Estándar de construcción de módulos CRUD seguros (`PrivilegeGuard`, `whereLike`, transacciones y modales).

---

## 4. Hoja de Ruta Evolutiva (Roadmap)

### `v1.0.0` — Base de Seguridad y Autenticación *(Completado)*
- Login dual (`email` / `username`) anti-enumeración, control de estatus en 3 capas (`Activo`, `Baja`, `Bloqueado`), roles/permisos dinámicos con `PrivilegeGuard`, Tailwind CSS v4 y compatibilidad SQLite / MySQL / PostgreSQL.

### `v1.1.0` — App Shell Empresarial, UX y Skills IA *(Completado)*
1. **`feature/dx-aiignore-y-skills`:** Configuración de `.aiignore`, documentación de flujo/roadmap y skill `git-release-workflow`.
2. **`feature/ui-shell-sidebar`:** Nuevo layout estilo panel empresarial (inspirado en Mercado Pago Gestión) con **Topbar fija**, **Sidebar izquierdo colapsable con scroll independiente y subniveles desplegables**, `<x-breadcrumbs>` y notificaciones `<x-toast>` globales.
3. **`feature/ui-crud-acciones-y-loadings`:** Componentes `<x-table-skeleton>` (para búsquedas/paginación), `<x-empty-state>`, bloqueo anti-doble clic con spinner en formularios, botones de acción con íconos SVG en **Usuarios**, **Roles** y **Perfil**, y creación/actualización de las skills `laravel-starter-ui` y `laravel-starter-crud`.

### `v1.2.0` — Núcleo Organizacional Común y Motor de Módulos Activables *(Completado)*
Base compartida para cualquier giro (Intranet corporativa, PyME comercial o interfaz satélite de ERP):
1. **`feature/ui-dark-mode`:** Modo oscuro nativo con Tailwind CSS v4 (`@custom-variant dark`), inicialización sin parpadeo (`<x-theme-init />`) y selector Sol/Luna (`<x-theme-toggle />`).
2. **`feature/empresa-y-modulos`:** CRUD multi-empresa (`companies`) con tabla paginada, alta en modal, ficha completa de configuración, estatus `Activa` / `Inactiva`, eliminación física protegida si está vacía, clave ERP (`code`), datos fiscales (`legal_name`, `trade_name`, `tax_id`), parámetros financieros (`default_payment_method` / `FormaPago` con selector nativo móvil, `default_treasury_account_code` / `CtaDinero`, `currency_code`, `timezone`) y panel de activación de módulos (`hr`, `commercial`, `treasury`, `erp_sync`) con middleware `module:<clave>`.
3. **`feature/sucursales`:** Tabla `branches` con clave ERP (`code`), relación `branch_user` (`is_default`), middleware de contexto híbrido y selector rápido de sucursal en Topbar (etiqueta informativa con 1 sucursal; desplegable con 2+ sucursales o `SuperAdmin`).
4. **`feature/departamentos`:** Catálogo de áreas/departamentos organizacionales (`departments`) con clave ERP (`code`) y vínculo opcional a sucursal.
5. **`feature/empleados`:** Expediente integral (`employees` + `employee_beneficiaries`) con clave ERP (`code`), tipo (`Aspirante` / `Empleado`), nombres separados (`first_name`, `paternal_surname`, `maternal_surname`), identificadores opcionales (`rfc`, `curp`, `nss`), datos personales/bancarios (`gender`, `marital_status`, `birth_date`, `bank_name`, `bank_account`, `payment_method`), contratación/jornada/periodicidad (`Diario`, `Semanal`, `Catorcenal`, `Quincenal`, `Mensual`), fechas y salarios en `decimal` (`contract_type`, `workday_type`, `period_type`, `hire_date`, `termination_date`, `seniority_date`, `daily_salary`, `sdi`), jefe directo (`manager_id`) y vínculo opcional (`nullable`) con `users`.

### `v1.3.0` — Suite Intranet y Capital Humano (`module:hr`) *(En curso)*
1. **`feature/motor-aprobaciones` (`1.3.0-beta.1`):** Motor polimórfico reutilizable (`approval_requests` + contrato `Approvable`), canalización automática al jefe directo (`manager_id`), prevención de auto-aprobación y bandeja **Aprobaciones** protegida por `module:hr`.
2. **`feature/vacaciones-y-permisos` (`1.3.0-beta.2`):** Días festivos/inhábiles (`holidays`) con precarga oficial LFT México, saldos de vacaciones por antigüedad (`vacation_balances`) y solicitudes de vacaciones/permisos (`leave_requests`) sincronizadas con el motor de aprobaciones.
3. **`feature/jornadas-kardex-vacaciones` (`1.3.0-beta.3`):** Catálogo de jornadas y días de descanso (`work_schedules`) asignable al empleado, aislamiento estricto de autoservicio (`leaves.manage_all` y `leaves.adjust_balance`), periodos anuales con Kardex inmutable (`vacation_balance_movements`), desglose visual día por día y pestaña de **Calendario Mensual**.
4. **`feature/folios-logo-y-pdf` (`1.3.0-beta.4`):** Motor central de series y folios personalizables (`document_series`) por empresa/sucursal, carga de logotipo en empresas (`logo_path` + `storage:link`) y generación de solicitudes en PDF (`barryvdh/laravel-dompdf`).
5. **`feature/comunicados-internos` (`1.3.0-rc.1`):** Tablero y administración de comunicados internos (`announcements`) por empresa/sucursal con niveles de prioridad, vigencias y resumen en Dashboard.

### `v1.4.0` — Suite Comercial, Catálogo y POS (`module:commercial`)
- Catálogo de artículos/servicios con impuestos desglosados y soporte `allow_negative_stock`, listas de precios, Kardex inmutable (`inventory_movements`), clientes/fiados, retornables satélite (`customer_returnables`) y punto de venta ágil.

### `v1.5.0` — Suite Tesorería, Compras y Gastos (`module:treasury`)
- Cuentas financieras (`cash`, `bank`, `terminal`, `route`), apertura/arqueo/cierre de turnos (`account_shifts`), libro mayor (`treasury_movements`), compras a proveedores y gastos/viáticos.

### `v1.6.0` — Conector Empresarial ERP Opcional (`module:erp_sync`)
- Patrón *Transactional Outbox* (`erp_outbox`), interfaz `ErpConnectorInterface` (`NullErpConnector` por defecto + drivers como `IntelisisConnector` / `OdooConnector`), tabla `erp_mappings` y monitor de sincronización e idempotencia.
