<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <x-theme-init />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 dark:text-gray-100 bg-gray-50 dark:bg-gray-950">
        @php
            $authUser = Auth::user();
            $initials = collect(explode(' ', trim((string) $authUser?->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div
            x-data="{
                sidebarReady: false,
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
                toggleSidebar() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
                }
            }"
            x-init="requestAnimationFrame(() => { sidebarReady = true })"
            class="h-screen overflow-hidden flex flex-col bg-gray-50 dark:bg-gray-950"
        >
            <!-- Barra Superior Fija (Topbar limpia en móvil y escritorio) -->
            <header class="h-16 shrink-0 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 z-30">
                <div class="h-full px-4 sm:px-6 flex items-center justify-between gap-4">
                    <!-- Izquierda: Botón móvil, Marca y Toggle de panel lateral -->
                    <div class="flex items-center gap-3 min-w-0">
                        <!-- Botón abrir menú en móvil -->
                        <button
                            type="button"
                            x-on:click="sidebarOpen = true"
                            class="inline-flex items-center justify-center p-2 -ms-2 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-800 focus:outline-none transition lg:hidden"
                            aria-label="{{ __('Abrir menú de navegación') }}"
                        >
                            <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <!-- Marca -->
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                            <x-application-logo class="block h-8 w-auto fill-current text-gray-900 dark:text-gray-100" />
                            <span class="font-semibold text-base text-gray-900 dark:text-gray-100 truncate">
                                {{ config('app.name', 'Laravel') }}
                            </span>
                        </a>

                        <!-- Botón contraer/expandir riel lateral en escritorio -->
                        <button
                            type="button"
                            x-on:click="toggleSidebar()"
                            class="hidden lg:inline-flex items-center justify-center p-1.5 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-100 dark:hover:bg-gray-800 focus:outline-none transition"
                            :title="sidebarCollapsed ? '{{ __('Expandir menú lateral') }}' : '{{ __('Contraer menú a íconos') }}'"
                            :aria-label="sidebarCollapsed ? '{{ __('Expandir menú lateral') }}' : '{{ __('Contraer menú a íconos') }}'"
                        >
                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v16" />
                            </svg>
                        </button>
                    </div>

                    <!-- Derecha: Selector híbrido de sucursal + Acciones contextuales + Modo oscuro + Perfil -->
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <x-branch-switcher />

                        @isset($topbarActions)
                            <div class="flex items-center gap-2">
                                {{ $topbarActions }}
                            </div>
                        @endisset

                        <x-theme-toggle />

                        <x-dropdown align="right" width="w-56">
                            <x-slot name="trigger">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800 focus:outline-none transition"
                                >
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300 font-semibold text-xs shrink-0">
                                        {{ $initials !== '' ? $initials : 'U' }}
                                    </span>
                                    <span class="hidden md:inline max-w-[10rem] truncate">
                                        {{ $authUser?->name }}
                                    </span>
                                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="px-4 py-2.5 border-b border-gray-100 dark:border-gray-700/80">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">{{ $authUser?->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $authUser?->email }}</p>
                                </div>

                                <x-dropdown-link :href="route('profile.edit')" class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                    </svg>
                                    <span>{{ __('Profile') }}</span>
                                </x-dropdown-link>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf

                                    <x-dropdown-link
                                        :href="route('logout')"
                                        class="flex items-center gap-2 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"
                                        onclick="event.preventDefault(); this.closest('form').submit();"
                                    >
                                        <svg class="w-4 h-4 text-red-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                        </svg>
                                        <span>{{ __('Log Out') }}</span>
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </div>
            </header>

            <!-- Cuerpo dividido: Sidebar con scroll propio + Panel principal con scroll propio -->
            <div class="flex-1 flex overflow-hidden relative">
                @include('layouts.navigation')

                <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
                    <!-- Breadcrumbs y Encabezado dentro del layout de contenido -->
                    @if (isset($breadcrumbs) || isset($header))
                        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-2 space-y-2">
                            @isset($breadcrumbs)
                                <div>
                                    {{ $breadcrumbs }}
                                </div>
                            @endisset

                            @isset($header)
                                <div>
                                    {{ $header }}
                                </div>
                            @endisset
                        </div>
                    @endif

                    <!-- Contenido principal -->
                    <main class="flex-1">
                        {{ $slot }}
                    </main>

                    <footer class="py-4 border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 mt-auto">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <span>&copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}</span>
                            <span>v{{ config('app.version') }}</span>
                        </div>
                    </footer>
                </div>
            </div>

            <!-- Notificaciones Toast Globales -->
            <x-toast />
        </div>
    </body>
</html>
