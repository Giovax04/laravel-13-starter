@php
    $hasFilters = ($search !== '' || $yearFilter !== null);
    $seedYear = $yearFilter ?? $currentYear;
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$hasFilters
            ? [
                ['label' => __('Días Festivos'), 'href' => route('holidays.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Año :year', ['year' => $yearFilter])],
            ]
            : [
                ['label' => __('Días Festivos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Días Festivos e Inhábiles') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Calendario de días inhábiles de :company (:code) excluidos automáticamente al calcular vacaciones y permisos.', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            @can('holidays.create')
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('holidays.seed-official') }}">
                        @csrf
                        <input type="hidden" name="year" value="{{ $seedYear }}">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            <svg class="w-4 h-4 text-indigo-500 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            <span>{{ __('Cargar oficiales MX :year', ['year' => $seedYear]) }}</span>
                        </button>
                    </form>

                    <x-primary-button
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'create-holiday')"
                        class="gap-2"
                    >
                        <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>{{ __('Nuevo día festivo') }}</span>
                    </x-primary-button>
                </div>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            editHoliday: {
                id: @js(old('_modal') === 'edit-holiday' ? (string) old('holiday_id', '') : ''),
                holiday_date: @js(old('_modal') === 'edit-holiday' ? (string) old('holiday_date', '') : ''),
                name: @js(old('_modal') === 'edit-holiday' ? (string) old('name', '') : ''),
                branch_id: @js(old('_modal') === 'edit-holiday' ? (string) old('branch_id', '') : ''),
                is_mandatory: @js(old('_modal') === 'edit-holiday' ? (string) old('is_mandatory', '1') : '1'),
                notes: @js(old('_modal') === 'edit-holiday' ? (string) old('notes', '') : '')
            },
            openEdit(item) {
                this.editHoliday = {
                    id: String(item.id),
                    holiday_date: item.holiday_date,
                    name: item.name,
                    branch_id: item.branch_id ? String(item.branch_id) : '',
                    is_mandatory: item.is_mandatory ? '1' : '0',
                    notes: item.notes ?? ''
                };
                $dispatch('open-modal', 'edit-holiday');
            },
            deleteHoliday: {
                id: '',
                date_label: '',
                name: ''
            },
            openDelete(item) {
                this.deleteHoliday = {
                    id: String(item.id),
                    date_label: item.date_label,
                    name: item.name
                };
                $dispatch('open-modal', 'delete-holiday');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtro por Año -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('holidays.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por nombre del día festivo o notas..."
                            class="w-full"
                        />
                    </div>

                    <div class="w-full lg:w-48">
                        <select
                            name="year"
                            aria-label="{{ __('Filtrar por año') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                        >
                            <option value="">{{ __('Todos los años') }}</option>
                            @foreach ($yearOptions as $yr)
                                <option value="{{ $yr }}" @selected($yearFilter === $yr)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($hasFilters)
                            <a
                                href="{{ route('holidays.index') }}"
                                x-on:click="tableLoading = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                <svg class="w-4 h-4 -ms-0.5 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>{{ __('Limpiar') }}</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Días Festivos -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Fecha') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Festividad / Motivo') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Alcance') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Carácter') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="5" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($holidays as $holiday)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $holiday->holiday_date->format('d/m/Y') }}
                                        </span>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400 capitalize">
                                            {{ $holiday->holiday_date->locale('es')->dayName }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $holiday->name }}
                                        </div>
                                        @if ($holiday->notes)
                                            <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-sm">
                                                {{ $holiday->notes }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300">
                                        @if ($holiday->branch)
                                            {{ __('Sucursal:') }} <span class="font-medium">{{ $holiday->branch->name }}</span>
                                        @else
                                            {{ __('Toda la empresa') }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($holiday->is_mandatory)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                {{ __('Oficial / Obligatorio') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300">
                                                {{ __('Otorgado empresa') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('holidays.edit')
                                                <x-icon-button
                                                    :label="__('Editar día festivo')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $holiday->id,
                                                        'holiday_date' => $holiday->holiday_date->format('Y-m-d'),
                                                        'name' => $holiday->name,
                                                        'branch_id' => $holiday->branch_id,
                                                        'is_mandatory' => $holiday->is_mandatory,
                                                        'notes' => $holiday->notes,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('holidays.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar día festivo')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $holiday->id,
                                                        'date_label' => $holiday->holiday_date->format('d/m/Y'),
                                                        'name' => $holiday->name,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty-state
                                            :title="$hasFilters ? __('Sin resultados para tu búsqueda') : __('No hay días festivos registrados')"
                                            :description="$hasFilters
                                                ? __('No encontramos días festivos con los filtros seleccionados.')
                                                : __('Puedes cargar con un clic los días festivos oficiales de México o agregar fechas internas de la empresa.')"
                                        >
                                            @if ($hasFilters)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('holidays.index') }}"
                                                        x-on:click="tableLoading = true"
                                                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                                                    >
                                                        {{ __('Limpiar filtros') }}
                                                    </a>
                                                </x-slot>
                                            @endif
                                        </x-empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($holidays->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $holidays->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR DÍA FESTIVO -->
        @can('holidays.create')
            <x-modal name="create-holiday" maxWidth="lg" :show="$errors->any() && old('_modal') === 'create-holiday'" focusable>
                <form method="POST" action="{{ route('holidays.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-holiday">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nuevo Día Festivo') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Las fechas registradas aquí no se descontarán del saldo de vacaciones de los colaboradores aplicables.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="create_holiday_date" :value="__('Fecha')" />
                            <x-text-input
                                id="create_holiday_date"
                                name="holiday_date"
                                type="date"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-holiday' ? old('holiday_date') : ''"
                                required
                            />
                            @if (old('_modal') === 'create-holiday')
                                <x-input-error :messages="$errors->get('holiday_date')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_is_mandatory" :value="__('Carácter')" />
                            <select
                                id="create_is_mandatory"
                                name="is_mandatory"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1" @selected(old('_modal') !== 'create-holiday' || (string) old('is_mandatory', '1') === '1')>{{ __('Oficial / Obligatorio (LFT)') }}</option>
                                <option value="0" @selected(old('_modal') === 'create-holiday' && (string) old('is_mandatory') === '0')>{{ __('Otorgado por la empresa') }}</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_holiday_name" :value="__('Nombre de la festividad')" />
                            <x-text-input
                                id="create_holiday_name"
                                name="name"
                                type="text"
                                maxlength="120"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-holiday' ? old('name') : ''"
                                placeholder="Ej. Viernes Santo o Aniversario de la Empresa"
                                required
                            />
                            @if (old('_modal') === 'create-holiday')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_holiday_branch" :value="__('Alcance (opcional)')" />
                            <select
                                id="create_holiday_branch"
                                name="branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                @foreach ($branches as $br)
                                    <option
                                        value="{{ $br->id }}"
                                        @selected(old('_modal') === 'create-holiday' && (int) old('branch_id') === $br->id)
                                    >
                                        {{ $br->code }} — {{ $br->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-holiday')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_holiday_notes" :value="__('Notas (opcional)')" />
                            <x-text-input
                                id="create_holiday_notes"
                                name="notes"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-holiday' ? old('notes') : ''"
                                placeholder="Observación breve..."
                            />
                            @if (old('_modal') === 'create-holiday')
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR DÍA FESTIVO -->
        @can('holidays.edit')
            <x-modal name="edit-holiday" maxWidth="lg" :show="$errors->any() && old('_modal') === 'edit-holiday'" focusable>
                <form
                    method="POST"
                    :action="@js(url('/holidays')) + '/' + editHoliday.id"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-holiday">
                    <input type="hidden" name="holiday_id" :value="editHoliday.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Día Festivo') }}
                    </h2>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_holiday_date" :value="__('Fecha')" />
                            <x-text-input
                                id="edit_holiday_date"
                                name="holiday_date"
                                type="date"
                                x-model="editHoliday.holiday_date"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-holiday')
                                <x-input-error :messages="$errors->get('holiday_date')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_is_mandatory" :value="__('Carácter')" />
                            <select
                                id="edit_is_mandatory"
                                name="is_mandatory"
                                x-model="editHoliday.is_mandatory"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Oficial / Obligatorio (LFT)') }}</option>
                                <option value="0">{{ __('Otorgado por la empresa') }}</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_holiday_name" :value="__('Nombre de la festividad')" />
                            <x-text-input
                                id="edit_holiday_name"
                                name="name"
                                type="text"
                                maxlength="120"
                                x-model="editHoliday.name"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-holiday')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_holiday_branch" :value="__('Alcance (opcional)')" />
                            <select
                                id="edit_holiday_branch"
                                name="branch_id"
                                x-model="editHoliday.branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                @foreach ($branches as $br)
                                    <option value="{{ $br->id }}">{{ $br->code }} — {{ $br->name }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit-holiday')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_holiday_notes" :value="__('Notas (opcional)')" />
                            <x-text-input
                                id="edit_holiday_notes"
                                name="notes"
                                type="text"
                                maxlength="255"
                                x-model="editHoliday.notes"
                                class="mt-1 block w-full"
                            />
                            @if (old('_modal') === 'edit-holiday')
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Actualizar') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR DÍA FESTIVO -->
        @can('holidays.delete')
            <x-modal name="delete-holiday" maxWidth="md" focusable>
                <form
                    method="POST"
                    :action="@js(url('/holidays')) + '/' + deleteHoliday.id"
                    class="p-6"
                >
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Eliminar día festivo?') }}
                    </h2>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se eliminará') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteHoliday.name"></span>
                        (<span class="font-mono text-gray-800 dark:text-gray-200" x-text="deleteHoliday.date_label"></span>)
                        {{ __('del calendario de días inhábiles.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-danger-button>
                            {{ __('Eliminar') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
