@props([
    'label',
    'variant' => 'default',
    'type' => 'button',
    'action' => null,
    'payload' => null,
])

@php
$variantClasses = match ($variant) {
    'danger' => 'text-gray-500 hover:text-red-600 hover:bg-red-50 dark:text-gray-400 dark:hover:text-red-400 dark:hover:bg-red-500/10 focus:ring-red-500/30',
    'primary' => 'text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 focus:ring-indigo-500/30',
    default => 'text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 focus:ring-indigo-500/30',
};
@endphp

<button
    type="{{ $type }}"
    title="{{ $label }}"
    aria-label="{{ $label }}"
    @if ($action !== null)
        x-on:click="{{ $action }}(@js($payload))"
    @endif
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center p-2 rounded-lg transition-colors duration-150 focus:outline-none focus:ring-2 ' . $variantClasses]) }}
>
    <span class="sr-only">{{ $label }}</span>
    {{ $slot }}
</button>
