@php
$initialToasts = [];

foreach (['success', 'error', 'warning', 'info'] as $type) {
    if (session()->has($type)) {
        $initialToasts[] = [
            'type' => $type,
            'message' => (string) session($type),
        ];
    }
}
@endphp

<div
    x-data="{
        toasts: [],
        nextId: 1,
        add(type, message) {
            if (!message) {
                return;
            }
            const id = this.nextId++;
            this.toasts.push({ id, type: type || 'info', message });
            setTimeout(() => this.remove(id), 5000);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail.type ?? 'info', $event.detail.message ?? '')"
    aria-live="polite"
    class="fixed top-20 right-4 z-50 flex flex-col gap-3 w-full max-w-sm pointer-events-none"
>
    @foreach ($initialToasts as $flashToast)
        @php
            $styles = match ($flashToast['type']) {
                'success' => [
                    'box' => 'bg-white dark:bg-gray-900 border-green-200 dark:border-green-500/30 text-gray-800 dark:text-gray-100',
                    'iconWrap' => 'bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400',
                ],
                'error' => [
                    'box' => 'bg-white dark:bg-gray-900 border-red-200 dark:border-red-500/30 text-gray-800 dark:text-gray-100',
                    'iconWrap' => 'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400',
                ],
                'warning' => [
                    'box' => 'bg-white dark:bg-gray-900 border-amber-200 dark:border-amber-500/30 text-gray-800 dark:text-gray-100',
                    'iconWrap' => 'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400',
                ],
                default => [
                    'box' => 'bg-white dark:bg-gray-900 border-indigo-200 dark:border-indigo-500/30 text-gray-800 dark:text-gray-100',
                    'iconWrap' => 'bg-indigo-100 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400',
                ],
            };
        @endphp

        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 5000)"
            x-show="show"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-4"
            role="alert"
            class="pointer-events-auto flex items-start gap-3 p-4 rounded-xl border shadow-lg {{ $styles['box'] }}"
        >
            <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $styles['iconWrap'] }}">
                @if ($flashToast['type'] === 'success')
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @elseif ($flashToast['type'] === 'error')
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                @elseif ($flashToast['type'] === 'warning')
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                @else
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                @endif
            </span>

            <p class="flex-1 text-sm font-medium leading-5 pt-1">
                {{ $flashToast['message'] }}
            </p>

            <button
                type="button"
                x-on:click="show = false"
                class="shrink-0 p-1 rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:text-gray-200 dark:hover:bg-gray-800 transition-colors"
                aria-label="{{ __('Cerrar notificación') }}"
            >
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endforeach

    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-4"
            role="alert"
            class="pointer-events-auto flex items-start gap-3 p-4 rounded-xl border shadow-lg bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-100"
            :class="{
                'border-green-200 dark:border-green-500/30': toast.type === 'success',
                'border-red-200 dark:border-red-500/30': toast.type === 'error',
                'border-amber-200 dark:border-amber-500/30': toast.type === 'warning',
                'border-indigo-200 dark:border-indigo-500/30': !['success', 'error', 'warning'].includes(toast.type)
            }"
        >
            <span
                class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg"
                :class="{
                    'bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400': toast.type === 'success',
                    'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400': toast.type === 'error',
                    'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400': toast.type === 'warning',
                    'bg-indigo-100 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400': !['success', 'error', 'warning'].includes(toast.type)
                }"
            >
                <svg x-show="toast.type === 'success'" class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <svg x-show="toast.type !== 'success'" class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </span>

            <p class="flex-1 text-sm font-medium leading-5 pt-1" x-text="toast.message"></p>

            <button
                type="button"
                x-on:click="remove(toast.id)"
                class="shrink-0 p-1 rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:text-gray-200 dark:hover:bg-gray-800 transition-colors"
                aria-label="{{ __('Cerrar notificación') }}"
            >
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>
</div>
