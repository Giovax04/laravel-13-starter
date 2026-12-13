@props([
    'active' => false,
    'sublevel' => false,
    'badge' => null,
    'label' => null,
])

@php
$tooltip = $label ?? trim(strip_tags((string) $slot));
$baseClasses = 'group flex items-center justify-between gap-3 rounded-lg transition-colors duration-150 ';

if ($sublevel) {
    $sizeClasses = 'px-3 py-2 text-sm ';
    $stateClasses = ($active ?? false)
        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 font-semibold'
        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100 font-medium';
} else {
    $sizeClasses = 'px-3 py-2.5 text-sm ';
    $stateClasses = ($active ?? false)
        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 font-semibold'
        : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100 font-medium';
}

$iconClasses = ($active ?? false)
    ? 'text-indigo-600 dark:text-indigo-400'
    : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300';
@endphp

<a
    title="{{ $tooltip }}"
    :class="sidebarCollapsed ? 'lg:justify-center lg:px-2 lg:py-2.5' : ''"
    {{ $attributes->merge(['class' => $baseClasses . $sizeClasses . $stateClasses]) }}
>
    <span class="flex items-center gap-3 min-w-0" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
        @isset($icon)
            <span class="shrink-0 w-5 h-5 flex items-center justify-center {{ $iconClasses }} transition-colors duration-150">
                {{ $icon }}
            </span>
        @elseif($sublevel)
            <span class="shrink-0 w-1.5 h-1.5 rounded-full {{ ($active ?? false) ? 'bg-indigo-600 dark:bg-indigo-400' : 'bg-gray-300 group-hover:bg-gray-400 dark:bg-gray-600 dark:group-hover:bg-gray-400' }}"></span>
        @endisset

        <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $slot }}</span>
    </span>

    @if ($badge !== null && $badge !== '')
        <span
            :class="{ 'lg:hidden': sidebarCollapsed }"
            class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ ($active ?? false) ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}"
        >
            {{ $badge }}
        </span>
    @endif
</a>
