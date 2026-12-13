@props([
    'branchesByCompany',
    'branchesVar', // Ej. 'createBranches' o 'editUser.branches'
    'defaultVar',  // Ej. 'createDefaultBranch' o 'editUser.default_branch_id'
])

@php
    $allBranchIds = $branchesByCompany
        ->flatten(1)
        ->pluck('id')
        ->map(static fn ($id): string => (string) $id)
        ->values()
        ->all();
@endphp

<div
    x-data="{
        allIds: @js($allBranchIds),
        get everySelected() {
            return this.allIds.length > 0 && this.allIds.every(id => {{ $branchesVar }}.includes(id));
        },
        toggleAll() {
            if (this.everySelected) {
                {{ $branchesVar }} = [];
                {{ $defaultVar }} = '';
            } else {
                {{ $branchesVar }} = [...this.allIds];
                if (!this.allIds.includes({{ $defaultVar }})) {
                    {{ $defaultVar }} = this.allIds[0] || '';
                }
            }
        }
    }"
>
    <div class="flex items-center justify-between gap-2">
        <x-input-label :value="__('Sucursales con acceso (agrupadas por empresa)')" />

        @if (count($allBranchIds) > 1)
            <button
                type="button"
                x-on:click="toggleAll()"
                class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 dark:hover:text-indigo-300 focus:outline-none hover:underline"
            >
                <span x-text="everySelected ? '{{ __('Desmarcar todas') }}' : '{{ __('Marcar todas') }}'"></span>
            </button>
        @endif
    </div>

    <div class="mt-2 max-h-64 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-md divide-y divide-gray-200 dark:divide-gray-800 bg-gray-50/50 dark:bg-gray-950/50">
        @foreach ($branchesByCompany as $companyBranches)
            @php
                $company = $companyBranches->first()?->company;
                $companyLabel = $company
                    ? $company->code.' — '.$company->trade_name
                    : __('Sin empresa');
                $companyBranchIds = $companyBranches
                    ->pluck('id')
                    ->map(static fn ($id): string => (string) $id)
                    ->values()
                    ->all();
            @endphp

            <div
                class="p-3.5 bg-white dark:bg-gray-900"
                x-data="{
                    companyBranchIds: @js($companyBranchIds),
                    get allSelected() {
                        return this.companyBranchIds.length > 0 && this.companyBranchIds.every(id => {{ $branchesVar }}.includes(id));
                    },
                    get someSelected() {
                        return this.companyBranchIds.some(id => {{ $branchesVar }}.includes(id)) && !this.allSelected;
                    },
                    toggleCompany(checked) {
                        if (checked) {
                            this.companyBranchIds.forEach(id => {
                                if (!{{ $branchesVar }}.includes(id)) {
                                    {{ $branchesVar }}.push(id);
                                }
                            });
                            if (!{{ $branchesVar }}.includes({{ $defaultVar }})) {
                                {{ $defaultVar }} = {{ $branchesVar }}[0] || '';
                            }
                        } else {
                            {{ $branchesVar }} = {{ $branchesVar }}.filter(id => !this.companyBranchIds.includes(id));
                            if (this.companyBranchIds.includes({{ $defaultVar }})) {
                                {{ $defaultVar }} = {{ $branchesVar }}[0] || '';
                            }
                        }
                    }
                }"
            >
                <!-- Nodo Padre: Empresa -->
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        :checked="allSelected"
                        x-effect="$el.indeterminate = someSelected"
                        x-on:change="toggleCompany($event.target.checked)"
                        class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 dark:text-indigo-500 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900"
                    >
                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                        {{ __('Empresa:') }} {{ $companyLabel }}
                    </span>
                    <span class="text-xs text-gray-400 dark:text-gray-500 shrink-0">
                        ({{ count($companyBranchIds) }})
                    </span>
                </label>

                <!-- Nodos Hijos: Sucursales de la empresa -->
                <div class="mt-2.5 ml-6 pl-3.5 border-l-2 border-gray-200 dark:border-gray-700 space-y-2">
                    @foreach ($companyBranches as $branchOption)
                        @php
                            $branchIdStr = (string) $branchOption->id;
                        @endphp

                        <div class="flex items-center justify-between gap-3">
                            <label class="flex items-start gap-2 min-w-0 flex-1 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="branches[]"
                                    value="{{ $branchOption->id }}"
                                    x-model="{{ $branchesVar }}"
                                    x-on:change="if ($event.target.checked && !{{ $branchesVar }}.includes({{ $defaultVar }})) { {{ $defaultVar }} = @js($branchIdStr) } else if (!$event.target.checked && {{ $defaultVar }} === @js($branchIdStr)) { {{ $defaultVar }} = {{ $branchesVar }}[0] || '' }"
                                    class="mt-0.5 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 dark:text-indigo-500 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900"
                                >
                                <div class="leading-tight min-w-0">
                                    <span class="block text-sm text-gray-700 dark:text-gray-300 truncate">
                                        {{ $branchOption->name }}
                                    </span>
                                    <span class="block font-mono text-[11px] text-gray-400 dark:text-gray-500">
                                        {{ $branchOption->code }}@if ($branchOption->is_main) &middot; {{ __('Matriz') }}@endif
                                    </span>
                                </div>
                            </label>

                            <label
                                x-show="{{ $branchesVar }}.includes(@js($branchIdStr))"
                                x-cloak
                                class="inline-flex items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400 font-medium cursor-pointer shrink-0"
                            >
                                <input
                                    type="radio"
                                    name="default_branch_id"
                                    value="{{ $branchOption->id }}"
                                    x-model="{{ $defaultVar }}"
                                    class="border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 focus:ring-indigo-500 dark:focus:ring-offset-gray-900"
                                >
                                <span>{{ __('Principal') }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
