<!-- Fondo oscuro para drawer móvil -->
<div
    x-show="sidebarOpen"
    x-cloak
    x-on:click="sidebarOpen = false"
    x-transition:enter="transition-opacity ease-linear duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-30 bg-gray-900/50 dark:bg-black/70 lg:hidden"
    aria-hidden="true"
></div>

<!-- Menú Lateral Izquierdo (scroll independiente y modo riel de íconos al contraer) -->
<aside
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:w-[4.5rem]': sidebarCollapsed,
        'lg:w-64': !sidebarCollapsed,
        'transition-all duration-200 ease-in-out': sidebarReady,
    }"
    class="-translate-x-full w-64 lg:w-64 fixed inset-y-0 left-0 z-40 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 flex flex-col shrink-0 overflow-hidden lg:static lg:z-auto lg:translate-x-0"
    aria-label="{{ __('Navegación principal') }}"
>
    <div
        :class="{
            'lg:w-[4.5rem]': sidebarCollapsed,
            'lg:w-64': !sidebarCollapsed,
            'transition-all duration-200 ease-in-out': sidebarReady,
        }"
        class="w-64 lg:w-64 flex-1 flex flex-col min-h-0"
    >
        <!-- Encabezado del drawer en móvil -->
        <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 dark:border-gray-800 shrink-0 lg:hidden">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <x-application-logo class="block h-8 w-auto fill-current text-gray-900 dark:text-gray-100 shrink-0" />
                <span class="font-semibold text-base text-gray-900 dark:text-gray-100 truncate">
                    {{ config('app.name', 'Laravel') }}
                </span>
            </a>

            <button
                type="button"
                x-on:click="sidebarOpen = false"
                class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:text-gray-200 dark:hover:bg-gray-800 transition-colors"
                aria-label="{{ __('Cerrar menú') }}"
            >
                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Área de enlaces con scroll propio -->
        <nav
            :class="sidebarCollapsed ? 'lg:px-2' : ''"
            class="flex-1 overflow-y-auto overscroll-contain sidebar-scroll px-3 py-4 space-y-6"
        >
            <!-- Principal -->
            <div class="space-y-1">
                <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-slot name="icon">
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                    </x-slot>
                    {{ __('Dashboard') }}
                </x-sidebar-link>
            </div>

            <!-- Suite Capital Humano e Intranet (module:hr) -->
            @module('hr')
                @canany(['announcements.view', 'leaves.view', 'approvals.view', 'schedules.view', 'holidays.view'])
                    <div class="space-y-1.5">
                        <p
                            :class="{ 'lg:hidden': sidebarCollapsed }"
                            class="px-3 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                        >
                            {{ __('Capital Humano') }}
                        </p>
                        <div
                            x-cloak
                            :class="sidebarCollapsed ? 'hidden lg:block mx-2 my-2 border-t border-gray-200 dark:border-gray-800' : 'hidden'"
                            aria-hidden="true"
                        ></div>

                        <x-sidebar-group
                            :label="__('Intranet y RH')"
                            :active="request()->routeIs('announcements.*', 'leaves.*', 'approvals.*', 'schedules.*', 'holidays.*')"
                        >
                            <x-slot name="icon">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                </svg>
                            </x-slot>

                            @can('announcements.view')
                                <x-sidebar-link
                                    :href="route('announcements.index')"
                                    :active="request()->routeIs('announcements.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Comunicados') }}
                                </x-sidebar-link>
                            @endcan

                            @can('leaves.view')
                                <x-sidebar-link
                                    :href="route('leaves.index')"
                                    :active="request()->routeIs('leaves.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Vacaciones y Permisos') }}
                                </x-sidebar-link>
                            @endcan

                            @can('approvals.view')
                                <x-sidebar-link
                                    :href="route('approvals.index')"
                                    :active="request()->routeIs('approvals.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Aprobaciones') }}
                                </x-sidebar-link>
                            @endcan

                            @can('schedules.view')
                                <x-sidebar-link
                                    :href="route('schedules.index')"
                                    :active="request()->routeIs('schedules.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Jornadas y Descansos') }}
                                </x-sidebar-link>
                            @endcan

                            @can('holidays.view')
                                <x-sidebar-link
                                    :href="route('holidays.index')"
                                    :active="request()->routeIs('holidays.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Días Festivos') }}
                                </x-sidebar-link>
                            @endcan
                        </x-sidebar-group>
                    </div>
                @endcanany
            @endmodule

            <!-- Administración, Organización y Seguridad (con subniveles desplegables) -->
            @canany(['companies.view', 'branches.view', 'departments.view', 'employees.view', 'series.view', 'users.view', 'roles.view'])
                <div class="space-y-1.5">
                    <p
                        :class="{ 'lg:hidden': sidebarCollapsed }"
                        class="px-3 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                    >
                        {{ __('Administración') }}
                    </p>
                    <div
                        x-cloak
                        :class="sidebarCollapsed ? 'hidden lg:block mx-2 my-2 border-t border-gray-200 dark:border-gray-800' : 'hidden'"
                        aria-hidden="true"
                    ></div>

                    @canany(['companies.view', 'branches.view', 'departments.view', 'employees.view', 'series.view'])
                        <x-sidebar-group
                            :label="__('Organización')"
                            :active="request()->routeIs('companies.*', 'branches.*', 'departments.*', 'employees.*', 'series.*')"
                        >
                            <x-slot name="icon">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                </svg>
                            </x-slot>

                            @can('companies.view')
                                <x-sidebar-link
                                    :href="route('companies.index')"
                                    :active="request()->routeIs('companies.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Empresas') }}
                                </x-sidebar-link>
                            @endcan

                            @can('branches.view')
                                <x-sidebar-link
                                    :href="route('branches.index')"
                                    :active="request()->routeIs('branches.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Sucursales') }}
                                </x-sidebar-link>
                            @endcan

                            @can('departments.view')
                                <x-sidebar-link
                                    :href="route('departments.index')"
                                    :active="request()->routeIs('departments.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Departamentos') }}
                                </x-sidebar-link>
                            @endcan

                            @can('employees.view')
                                <x-sidebar-link
                                    :href="route('employees.index')"
                                    :active="request()->routeIs('employees.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Empleados') }}
                                </x-sidebar-link>
                            @endcan

                            @can('series.view')
                                <x-sidebar-link
                                    :href="route('series.index')"
                                    :active="request()->routeIs('series.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 8.25h15m-16.5 7.5h15m-1.8-13.5-3.9 19.5m-2.1-19.5-3.9 19.5" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Series y Folios') }}
                                </x-sidebar-link>
                            @endcan
                        </x-sidebar-group>
                    @endcanany

                    @canany(['users.view', 'roles.view'])
                        <x-sidebar-group
                            :label="__('Seguridad y Acceso')"
                            :active="request()->routeIs('users.*', 'roles.*')"
                        >
                            <x-slot name="icon">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                </svg>
                            </x-slot>

                            @can('users.view')
                                <x-sidebar-link
                                    :href="route('users.index')"
                                    :active="request()->routeIs('users.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Usuarios') }}
                                </x-sidebar-link>
                            @endcan

                            @can('roles.view')
                                <x-sidebar-link
                                    :href="route('roles.index')"
                                    :active="request()->routeIs('roles.*')"
                                    :sublevel="true"
                                >
                                    <x-slot name="icon">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                        </svg>
                                    </x-slot>
                                    {{ __('Roles y Permisos') }}
                                </x-sidebar-link>
                            @endcan
                        </x-sidebar-group>
                    @endcanany
                </div>
            @endcanany

            <!-- Cuenta -->
            <div class="space-y-1.5">
                <p
                    :class="{ 'lg:hidden': sidebarCollapsed }"
                    class="px-3 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                >
                    {{ __('Cuenta') }}
                </p>
                <div
                    x-cloak
                    :class="sidebarCollapsed ? 'hidden lg:block mx-2 my-2 border-t border-gray-200 dark:border-gray-800' : 'hidden'"
                    aria-hidden="true"
                ></div>

                <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                    <x-slot name="icon">
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </x-slot>
                    {{ __('Profile') }}
                </x-sidebar-link>
            </div>
        </nav>

        <!-- Pie compacto del menú lateral -->
        <div
            :class="sidebarCollapsed ? 'lg:justify-center lg:px-1' : ''"
            class="shrink-0 px-4 py-3 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 flex items-center justify-between text-xs text-gray-400 dark:text-gray-500"
        >
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">&copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}</span>
            <span
                title="v{{ config('app.version') }}"
                class="font-mono text-[11px] bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 px-1.5 py-0.5 rounded truncate max-w-full"
            >v{{ config('app.version') }}</span>
        </div>
    </div>
</aside>
