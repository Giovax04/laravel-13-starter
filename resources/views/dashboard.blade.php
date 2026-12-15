<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    {{ __("You're logged in!") }}
                </div>
            </div>

            @module('hr')
                <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                {{ __('Comunicados Internos') }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Avisos vigentes para tu empresa y sucursal activa.') }}
                            </p>
                        </div>

                        @can('announcements.view')
                            <a
                                href="{{ route('announcements.index') }}"
                                class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline shrink-0"
                            >
                                {{ __('Ver todos') }} &rarr;
                            </a>
                        @endcan
                    </div>

                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($dashboardAnnouncements ?? [] as $notice)
                            <div class="p-5 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($notice->is_pinned)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                                                {{ __('Fijado') }}
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $notice->level->badgeColor() }}">
                                            {{ $notice->level->label() }}
                                        </span>
                                        <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $notice->title }}
                                        </h4>
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $notice->published_at->format('d/m/Y') }}
                                        @if ($notice->branch)
                                            &middot; {{ $notice->branch->name }}
                                        @endif
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line">{{ $notice->body }}</p>
                            </div>
                        @empty
                            <div class="p-6 text-sm text-gray-500 dark:text-gray-400 text-center">
                                {{ __('No hay comunicados vigentes publicados en este momento.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endmodule
        </div>
    </div>
</x-app-layout>
