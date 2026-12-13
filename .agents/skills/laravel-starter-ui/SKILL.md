---
name: laravel-starter-ui
description: >-
  Define el estándar visual y de experiencia de usuario (App Shell Empresarial) del proyecto Laravel 13 Starter Kit con Tailwind CSS v4 y Alpine.js: modo claro/oscuro sin parpadeo, barra lateral izquierda con riel de iconos, doble scroll independiente, breadcrumbs con vínculos, toasts globales, botones de acción con icono anti-XSS, spinners automáticos en formularios, table skeletons reactivos y estados vacíos. Usa esta habilidad siempre que construyas o edites vistas Blade, componentes UI, menús del sidebar o listados CRUD.
---

# Estándar UI / UX — App Shell Empresarial (Laravel 13 Starter Kit)

## 1. Reglas Base del Stack Frontend

- **Tailwind CSS v4 nativo + Modo Oscuro:** configurado en `resources/css/app.css` con `@import 'tailwindcss';`, `@plugin '@tailwindcss/forms';`, `@custom-variant dark (&:where(.dark, .dark *));` y `@tailwindcss/vite`. **Prohibido** crear `tailwind.config.js` o `postcss.config.js`.
- **Soporte obligatorio de Modo Oscuro (`dark:*`):** `<x-theme-init />` aplica `.dark` en `<html>` antes del primer pintado leyendo `localStorage.getItem('theme')` (o `prefers-color-scheme: dark`), y `<x-theme-toggle />` permite alternar el tema desde la Topbar, Login y Portada. Toda vista o componente nuevo **debe** incluir clases `dark:*` coherentes (lienzos `bg-gray-50 dark:bg-gray-950`, tarjetas/tablas/modales `bg-white dark:bg-gray-900`, bordes `border-gray-200 dark:border-gray-800`, encabezados `text-gray-900 dark:text-gray-100`, textos secundarios `text-gray-500 dark:text-gray-400` y selects/inputs `bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100`).
- **Compilación obligatoria:** tras agregar o modificar vistas Blade, JS o clases utilitarias nuevas, ejecuta `npm run build` para actualizar `public/build/manifest.json`.
- **Alpine.js + Anti-XSS:** usa `x-cloak` en elementos controlados por `x-show` que deban iniciar ocultos y serializa siempre datos dinámicos con `@js(...)`.

## 2. Arquitectura del App Shell (`layouts/app.blade.php` + `layouts/navigation.blade.php`)

1. **Doble scroll independiente (`h-screen overflow-hidden`):**
   - Barra superior fija (`h-16`) con botón de colapso/apertura del menú, marca del sistema y menú de perfil.
   - `<aside>` izquierdo en `resources/views/layouts/navigation.blade.php` con scroll propio (`.sidebar-scroll`) y pie fijo con `v{{ config('app.version') }}`.
   - Área `<main class="flex-1 overflow-y-auto">` independiente para el contenido del módulo.
2. **Modo Riel de Iconos (`sidebarCollapsed`):**
   - En escritorio (`lg+`), al contraer la barra lateral pasa de `w-64` a `lg:w-[4.5rem]` (persiste en `localStorage` bajo `starter_sidebar_collapsed`), manteniendo visibles los iconos centrados con `title` nativo como tooltip.
   - En móvil (`< lg`), funciona como *drawer* deslizable con *backdrop* oscuro.
3. **Componentes de navegación lateral:**
   - `<x-sidebar-link :href="..." :active="..." :sublevel="false" :badge="null">`: enlace individual con `<x-slot name="icon">` (SVG `w-5 h-5`).
   - `<x-sidebar-group :label="..." :active="...">`: subnivel desplegable (acordeón Alpine) para agrupar módulos del mismo dominio (ej. *Seguridad y Acceso*, *Recursos Humanos*, *Comercial*), que se expande automáticamente si alguna ruta hija está activa.

## 3. Breadcrumbs en el Área de Contenido (`<x-breadcrumbs>`)

- Se inyectan mediante `<x-slot name="breadcrumbs">` dentro de `<x-app-layout>`, renderizándose **arriba del `$header`** dentro del `<main>` (nunca dentro de la barra superior fija).
- El componente agrega automáticamente el nodo raíz **Inicio** (`route('dashboard')`) con enlace activo cuando existen niveles hijos.
- **Regla de vínculos:** cada nivel padre debe incluir `'href' => route(...)` hacia una ruta real navegable; únicamente el último elemento (página actual) va sin enlace (`aria-current="page"`). Si un listado tiene filtro activo (`$search !== ''`), incluye el enlace raíz del módulo antes de la hoja de búsqueda:
  ```blade
  <x-slot name="breadcrumbs">
      <x-breadcrumbs :items="$search !== ''
          ? [
              ['label' => __('Productos'), 'href' => route('productos.index')],
              ['label' => __('Búsqueda: :term', ['term' => $search])],
          ]
          : [
              ['label' => __('Productos')],
          ]" />
  </x-slot>
  ```

## 4. Notificaciones Globales (`<x-toast />`)

- `resources/views/layouts/app.blade.php` incluye `<x-toast />` globalmente.
- Lee automáticamente `session('success')`, `session('error')`, `session('warning')`, `session('info')` y `session('status')` (`profile-updated`, `password-updated`, `verification-link-sent`), además de escuchar eventos JS `@toast.window` (`$dispatch('toast', { type: 'success', message: '...' })`).
- **No dupliques** bloques `session('success')` / `session('error')` inline dentro de las vistas CRUD.

## 5. Botones de Acción con Icono (`<x-icon-button>`) — Regla Crítica de Compilación Blade

El compilador de etiquetas `<x-componente ...>` de Laravel **no compila** directivas `@js(...)` dentro de cadenas de atributos (deja `@js(...)` literal en el HTML y rompe Alpine) y tampoco soporta comillas dobles escapadas `\"` dentro de atributos delimitados con `"..."` (usa comillas españolas `«...»` o variables previas).

- **Correcto:** pasa el nombre del método Alpine en `action` y el arreglo PHP en `:payload="[...]"`. El componente `<x-icon-button>` serializa `@js($payload)` de forma segura sobre el `<button>` HTML nativo interno:
  ```blade
  <x-icon-button
      :label="__('Editar producto')"
      action="openEdit"
      :payload="[
          'id' => $producto->id,
          'name' => $producto->name,
      ]"
  >
      <!-- SVG Heroicon outline w-4 h-4 -->
  </x-icon-button>
  ```
- Usa `variant="danger"` para acciones de eliminación y incluye siempre `:label="__('...')"` para `title`, `aria-label` y `<span class="sr-only">`.

## 6. Loadings de Formularios, `<x-table-skeleton>` y `<x-empty-state>`

1. **Anti-doble clic y Spinner en Formularios:**
   - `resources/js/app.js` intercepta globalmente el evento `submit` de cualquier `<form>` (salvo que tenga `data-no-loading`), bloquea envíos duplicados, activa `data-loading="true"` en el botón emisor y lo deshabilita en el siguiente *tick* (`setTimeout(..., 0)`).
   - `<x-primary-button>` y `<x-danger-button>` incluyen el spinner SVG (`group-data-[loading=true]:inline-block animate-spin`) automáticamente. Si el botón lleva un icono decorativo propio (ej. lupa en *Buscar*), añade `group-data-[loading=true]:hidden` a ese SVG para que el spinner lo reemplace limpiamente.
2. **Skeletons Reactivos (`<x-table-skeleton>`):**
   - **Prohibido** introducir retrasos artificiales (`setTimeout`) al cargar una vista SSR.
   - Declara `tableLoading: false` en el `x-data` del listado (con `x-on:pageshow.window="tableLoading = false"`), actívalo únicamente al buscar (`x-on:submit="tableLoading = true"`), limpiar filtros (`x-on:click="tableLoading = true"`) o cambiar de página (`x-on:click="if ($event.target.closest('a')) tableLoading = true"`), y alterna entre `<x-table-skeleton :rows="5" :cols="N" x-show="tableLoading" x-cloak />` y `<tbody x-show="!tableLoading">`.
3. **Estados Vacíos (`<x-empty-state>`):**
   - Dentro del bloque `@empty` de toda tabla CRUD, usa `<x-empty-state :title="..." :description="...">` diferenciando cuando no hay coincidencias de `$search` (ofreciendo botón *Limpiar búsqueda* en `<x-slot name="action">`) frente a cuando el catálogo aún no tiene registros.
