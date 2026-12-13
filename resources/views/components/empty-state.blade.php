@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'px-6 py-12 text-center']) }}>
    <div class="mx-auto w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 flex items-center justify-center">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
        @endisset
    </div>

    <h3 class="mt-3 text-sm font-semibold text-gray-900 dark:text-gray-100">
        {{ $title }}
    </h3>

    @if ($description)
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400 max-w-md mx-auto">
            {{ $description }}
        </p>
    @endif

    @isset($action)
        <div class="mt-5 flex justify-center">
            {{ $action }}
        </div>
    @endisset
</div>
