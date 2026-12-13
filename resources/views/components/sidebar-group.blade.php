@props([
    'label',
    'active' => false,
])

@php
$buttonClasses = ($active ?? false)
    ? 'bg-gray-100/80 text-gray-900 dark:bg-gray-800/80 dark:text-gray-100 font-semibold'
    : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100 font-medium';

$iconClasses = ($active ?? false)
    ? 'text-indigo-600 dark:text-indigo-400'
    : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300';
@endphp

<div x-data="{ expanded: @js((bool) $active) }" class="space-y-1">
    <button
        type="button"
        title="{{ $label }}"
        x-on:click="expanded = !expanded"
        :aria-expanded="expanded.toString()"
        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
        class="group w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors duration-150 {{ $buttonClasses }}"
    >
        <span class="flex items-center gap-3 min-w-0" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
            @isset($icon)
                <span class="shrink-0 w-5 h-5 flex items-center justify-center {{ $iconClasses }} transition-colors duration-150">
                    {{ $icon }}
                </span>
            @endisset

            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $label }}</span>
        </span>

        <svg
            :class="[
                expanded ? 'rotate-180 text-gray-600 dark:text-gray-300' : '',
                sidebarCollapsed ? 'lg:hidden' : ''
            ]"
            class="shrink-0 w-4 h-4 text-gray-400 dark:text-gray-500 transition-transform duration-200"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="2"
            stroke="currentColor"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div
        x-show="expanded"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        :class="sidebarCollapsed
            ? 'ms-5 ps-3 border-s border-gray-200 dark:border-gray-800 lg:ms-0 lg:ps-0 lg:border-s-0 lg:bg-gray-50/90 dark:lg:bg-gray-800/60 lg:rounded-lg lg:py-1 space-y-1'
            : 'ms-5 ps-3 border-s border-gray-200 dark:border-gray-800 space-y-1'"
    >
        {{ $slot }}
    </div>
</div>
