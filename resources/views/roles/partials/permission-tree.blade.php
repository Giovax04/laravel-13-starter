@props([
    'permissionTree',
    'moduleLabels' => [],
    'actionLabels' => [],
    'modelVar', // Nombre de la variable Alpine en el modal (ej. 'createPermissions' o 'editRole.permissions')
])

<div class="mt-2 max-h-80 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-md divide-y divide-gray-200 dark:divide-gray-800 bg-gray-50/50 dark:bg-gray-950/50">
    @forelse ($permissionTree as $moduleKey => $permissions)
        @php
            $moduleName = $moduleLabels[$moduleKey] ?? ucfirst($moduleKey);
            $modulePermNames = $permissions->pluck('name')->values()->all();
        @endphp

        <div class="p-4 bg-white dark:bg-gray-900"
             x-data="{
                 modulePerms: @js($modulePermNames),
                 get allSelected() {
                     return this.modulePerms.length > 0 && this.modulePerms.every(p => {{ $modelVar }}.includes(p));
                 },
                 get someSelected() {
                     return this.modulePerms.some(p => {{ $modelVar }}.includes(p)) && !this.allSelected;
                 },
                 toggleModule(checked) {
                     if (checked) {
                         this.modulePerms.forEach(p => {
                             if (!{{ $modelVar }}.includes(p)) {
                                 {{ $modelVar }}.push(p);
                             }
                         });
                     } else {
                         {{ $modelVar }} = {{ $modelVar }}.filter(p => !this.modulePerms.includes(p));
                     }
                 }
             }">

            <!-- Nodo Padre: Módulo -->
            <label class="flex items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox"
                       :checked="allSelected"
                       x-effect="$el.indeterminate = someSelected"
                       x-on:change="toggleModule($event.target.checked)"
                       class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 dark:text-indigo-500 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900">
                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                    Módulo: {{ $moduleName }}
                </span>
                <span class="text-xs text-gray-400 dark:text-gray-500">
                    ({{ count($modulePermNames) }})
                </span>
            </label>

            <!-- Nodos Hijos: Acciones del módulo -->
            <div class="mt-3 ml-6 pl-4 border-l-2 border-gray-200 dark:border-gray-700 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach ($permissions as $permission)
                    @php
                        $actionKey = explode('.', $permission->name)[1] ?? $permission->name;
                        $actionLabel = $actionLabels[$actionKey] ?? ucfirst($actionKey);
                    @endphp

                    <label class="flex items-start gap-2 cursor-pointer select-none">
                        <input type="checkbox"
                               name="permissions[]"
                               value="{{ $permission->name }}"
                               x-model="{{ $modelVar }}"
                               class="mt-0.5 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-indigo-600 dark:text-indigo-500 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-gray-900">
                        <div class="leading-tight">
                            <span class="block text-sm text-gray-700 dark:text-gray-300">{{ $actionLabel }}</span>
                            <span class="block font-mono text-[11px] text-gray-400 dark:text-gray-500">{{ $permission->name }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
    @empty
        <div class="p-4 text-sm text-gray-500 dark:text-gray-400 text-center">
            No hay permisos registrados en el sistema.
        </div>
    @endforelse
</div>
