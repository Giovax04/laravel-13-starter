@props([
    'loading' => false,
])

<button
    @if ($loading) data-loading="true" disabled @endif
    {{ $attributes->merge([
        'type' => 'submit',
        'class' => 'group inline-flex items-center justify-center px-4 py-2 bg-gray-900 dark:bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 dark:hover:bg-indigo-500 focus:bg-gray-800 dark:focus:bg-indigo-500 active:bg-gray-950 dark:active:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 disabled:opacity-70 disabled:cursor-not-allowed data-[loading=true]:opacity-75 data-[loading=true]:cursor-wait transition ease-in-out duration-150',
    ]) }}
>
    <svg
        class="hidden group-data-[loading=true]:inline-block animate-spin -ms-0.5 me-2 h-4 w-4 text-white shrink-0"
        xmlns="http://www.w3.org/2000/svg"
        fill="none"
        viewBox="0 0 24 24"
        aria-hidden="true"
    >
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
    </svg>

    {{ $slot }}
</button>
