@props([
    'items' => [],
])

<nav aria-label="Breadcrumb" class="overflow-x-auto no-scrollbar">
    <ol class="flex items-center gap-1.5 text-sm whitespace-nowrap min-w-0">
        <li class="inline-flex items-center shrink-0">
            @if (count($items) > 0)
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center gap-1.5 font-medium text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>{{ __('Inicio') }}</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 font-semibold text-gray-800 dark:text-gray-100" aria-current="page">
                    <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>{{ __('Inicio') }}</span>
                </span>
            @endif
        </li>

        @foreach ($items as $item)
            <li class="inline-flex items-center gap-1.5 min-w-0">
                <svg class="w-3.5 h-3.5 text-gray-400 dark:text-gray-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>

                @if (! empty($item['href']) && ! $loop->last)
                    <a
                        href="{{ $item['href'] }}"
                        class="font-medium text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 hover:underline transition-colors truncate max-w-[12rem] sm:max-w-xs"
                    >
                        {{ $item['label'] }}
                    </a>
                @else
                    <span
                        class="{{ $loop->last ? 'font-semibold text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400' }} truncate max-w-[14rem] sm:max-w-sm"
                        @if ($loop->last) aria-current="page" @endif
                    >
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
