<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <x-theme-init />

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="font-sans antialiased bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 min-h-screen flex flex-col">
        <!-- Navegación pública -->
        <header class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <x-application-logo class="h-9 w-auto fill-current text-gray-900 dark:text-gray-100" />
                    <span class="font-semibold text-lg text-gray-900 dark:text-gray-100">
                        {{ config('app.name', 'Laravel') }}
                    </span>
                </a>

                <nav class="flex items-center gap-3">
                    <x-theme-toggle />

                    @if (Route::has('login'))
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex items-center px-4 py-2 bg-gray-900 dark:bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 dark:hover:bg-indigo-500 transition">
                                {{ __('Ir al panel') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                {{ __('Iniciar sesión') }}
                            </a>

                            @if (config('auth.allow_registration'))
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center px-4 py-2 bg-gray-900 dark:bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 dark:hover:bg-indigo-500 transition">
                                    {{ __('Registrarse') }}
                                </a>
                            @endif
                        @endauth
                    @endif
                </nav>
            </div>
        </header>

        <!-- Contenido principal personalizable para sitio público / comercial -->
        <main class="flex-1 flex items-center">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-200 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                    {{ config('app.name', 'Laravel') }}
                </span>

                <h1 class="mt-6 text-3xl sm:text-5xl font-bold tracking-tight text-gray-900 dark:text-gray-100">
                    Plataforma base lista para tu próximo proyecto
                </h1>

                <p class="mt-4 text-base sm:text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                    Personaliza esta portada pública para tu sitio web, tienda en línea o portal de servicios, manteniendo integrado el panel administrativo y de usuarios.
                </p>

                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center px-6 py-3 bg-gray-900 dark:bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 dark:hover:bg-indigo-500 transition">
                            {{ __('Entrar al panel') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center px-6 py-3 bg-gray-900 dark:bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 dark:hover:bg-indigo-500 transition">
                            {{ __('Acceso al sistema') }}
                        </a>

                        @if (config('auth.allow_registration'))
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center px-6 py-3 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                {{ __('Crear cuenta') }}
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </main>

        <!-- Pie de página -->
        <footer class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}</span>
                <span>v{{ config('app.version') }}</span>
            </div>
        </footer>
    </body>
</html>
