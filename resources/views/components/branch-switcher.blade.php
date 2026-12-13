@php
    $activeBranch = \App\Support\BranchContext::current();
    $accessibleBranches = \App\Support\BranchContext::accessible();
    $multipleCompanies = $accessibleBranches->pluck('company_id')->unique()->count() > 1;
@endphp

@if ($activeBranch !== null && $accessibleBranches->count() === 1)
    <!-- En escritorio (sm+): etiqueta fija informativa sin desplegable -->
    <div
        title="{{ $activeBranch->company?->trade_name ? $activeBranch->company->trade_name.' — '.$activeBranch->name : $activeBranch->name }}"
        class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-gray-100/90 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200/80 dark:border-gray-700"
    >
        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" />
        </svg>
        <span class="max-w-[13rem] truncate">
            {{ $activeBranch->name }}
        </span>
    </div>

    <!-- En móvil (< sm): solo icono compacto que al tocar muestra qué sucursal está activa sin tapar la marca -->
    <div class="sm:hidden">
        <x-dropdown align="right" width="w-60">
            <x-slot name="trigger">
                <button
                    type="button"
                    aria-label="{{ __('Ver sucursal activa') }}"
                    title="{{ $activeBranch->name }}"
                    class="inline-flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-100 dark:hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 transition-colors"
                >
                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" />
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="px-3.5 py-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                        {{ __('Sucursal asignada') }}
                    </p>
                    <p class="mt-1 text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">
                        {{ $activeBranch->name }}
                    </p>
                    <p class="font-mono text-[11px] text-gray-500 dark:text-gray-400 truncate">
                        @if ($activeBranch->company)
                            {{ $activeBranch->company->code }} &middot;
                        @endif
                        {{ $activeBranch->code }}
                    </p>
                </div>
            </x-slot>
        </x-dropdown>
    </div>
@elseif ($activeBranch !== null && $accessibleBranches->count() > 1)
    <!-- Selector rápido desplegable: solo icono en móvil (< sm) y pastilla con texto en escritorio (sm+) -->
    <x-dropdown align="right" width="w-64">
        <x-slot name="trigger">
            <button
                type="button"
                aria-label="{{ __('Cambiar sucursal activa') }}"
                title="{{ __('Cambiar sucursal activa') }}: {{ $activeBranch->name }}"
                class="inline-flex items-center justify-center gap-1.5 p-2 sm:px-2.5 sm:py-1.5 rounded-lg text-xs font-medium text-indigo-700 hover:bg-gray-100 dark:text-indigo-300 dark:hover:bg-gray-800 sm:bg-indigo-50/80 sm:hover:bg-indigo-100/80 dark:sm:bg-indigo-500/15 dark:sm:hover:bg-indigo-500/25 sm:text-indigo-800 dark:sm:text-indigo-200 sm:border sm:border-indigo-200/80 dark:sm:border-indigo-500/30 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 transition-colors"
            >
                <svg class="w-5 h-5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" />
                </svg>
                <span class="hidden sm:inline max-w-[13rem] truncate">
                    @if ($multipleCompanies && $activeBranch->company)
                        <span class="font-mono opacity-80">{{ $activeBranch->company->code }}</span> &middot;
                    @endif
                    {{ $activeBranch->name }}
                </span>
                <svg class="hidden sm:block w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </x-slot>

        <x-slot name="content">
            <div class="px-3 py-2 border-b border-gray-100 dark:border-gray-700/80">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    {{ __('Sucursal activa') }}
                </p>
            </div>

            <div class="max-h-64 overflow-y-auto py-1">
                @foreach ($accessibleBranches as $branchOption)
                    <form method="POST" action="{{ route('branch-context.switch') }}" data-no-loading>
                        @csrf
                        <input type="hidden" name="branch_id" value="{{ $branchOption->id }}">
                        <button
                            type="submit"
                            class="w-full px-3 py-2 text-start text-xs flex items-center justify-between gap-2 transition-colors {{ $branchOption->id === $activeBranch->id ? 'bg-indigo-50/80 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 font-semibold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700/70' }}"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate">{{ $branchOption->name }}</span>
                                <span class="block font-mono text-[11px] text-gray-400 dark:text-gray-500 truncate">
                                    @if ($branchOption->company)
                                        {{ $branchOption->company->code }} &middot;
                                    @endif
                                    {{ $branchOption->code }}
                                </span>
                            </span>

                            @if ($branchOption->id === $activeBranch->id)
                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            @endif
                        </button>
                    </form>
                @endforeach
            </div>
        </x-slot>
    </x-dropdown>
@endif
