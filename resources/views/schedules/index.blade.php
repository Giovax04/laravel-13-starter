<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$search !== ''
            ? [
                ['label' => __('Jornadas y Descansos'), 'href' => route('schedules.index')],
                ['label' => __('Búsqueda: :term', ['term' => $search])],
            ]
            : [
                ['label' => __('Jornadas y Descansos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Jornadas y Días de Descanso') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Define qué días descansa cada esquema en :company (:code) para excluirlos al solicitar vacaciones y permisos.', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            @can('schedules.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-schedule')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nueva jornada') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    @php
        $createOldDays = old('_modal') === 'create-schedule' && is_array(old('rest_days'))
            ? array_map('intval', old('rest_days'))
            : [0];
        $editOldDays = old('_modal') === 'edit-schedule' && is_array(old('rest_days'))
            ? array_map('intval', old('rest_days'))
            : [0];
    @endphp

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            createRestDays: @js($createOldDays),
            toggleCreateDay(day) {
                if (this.createRestDays.includes(day)) {
                    this.createRestDays = this.createRestDays.filter(d => d !== day);
                } else {
                    this.createRestDays.push(day);
                }
            },
            editSchedule: {
                id: @js(old('_modal') === 'edit-schedule' ? (string) old('schedule_id', '') : ''),
                code: @js(old('_modal') === 'edit-schedule' ? (string) old('code', '') : ''),
                name: @js(old('_modal') === 'edit-schedule' ? (string) old('name', '') : ''),
                rest_days: @js($editOldDays),
                entry_time: @js(old('_modal') === 'edit-schedule' ? (string) old('entry_time', '') : ''),
                exit_time: @js(old('_modal') === 'edit-schedule' ? (string) old('exit_time', '') : ''),
                is_default: @js(old('_modal') === 'edit-schedule' ? (string) old('is_default', '0') : '0'),
                is_active: @js(old('_modal') === 'edit-schedule' ? (string) old('is_active', '1') : '1')
            },
            toggleEditDay(day) {
                if (this.editSchedule.rest_days.includes(day)) {
                    this.editSchedule.rest_days = this.editSchedule.rest_days.filter(d => d !== day);
                } else {
                    this.editSchedule.rest_days.push(day);
                }
            },
            openEdit(item) {
                this.editSchedule = {
                    id: String(item.id),
                    code: item.code,
                    name: item.name,
                    rest_days: Array.isArray(item.rest_days) ? item.rest_days.map(Number) : [0],
                    entry_time: item.entry_time ?? '',
                    exit_time: item.exit_time ?? '',
                    is_default: item.is_default ? '1' : '0',
                    is_active: item.is_active ? '1' : '0'
                };
                $dispatch('open-modal', 'edit-schedule');
            },
            deleteSchedule: {
                id: '',
                code: '',
                name: ''
            },
            openDelete(item) {
                this.deleteSchedule = {
                    id: String(item.id),
                    code: item.code,
                    name: item.name
                };
                $dispatch('open-modal', 'delete-schedule');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('schedules.index') }}" x-on:submit="tableLoading = true" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por clave o nombre de jornada..."
                            class="w-full"
                        />
                    </div>

                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($search !== '')
                            <a
                                href="{{ route('schedules.index') }}"
                                x-on:click="tableLoading = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                {{ __('Limpiar') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Jornadas -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Clave') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Esquema / Horario') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Días de Descanso') }}</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Colaboradores') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Estatus') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($schedules as $schedule)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $schedule->code }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $schedule->name }}
                                            </span>
                                            @if ($schedule->is_default)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                                    {{ __('Predeterminada') }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($schedule->entry_time || $schedule->exit_time)
                                            <div class="mt-0.5 text-xs font-mono text-gray-500 dark:text-gray-400">
                                                {{ $schedule->entry_time ?? '--:--' }} a {{ $schedule->exit_time ?? '--:--' }} hrs
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                            {{ $schedule->restDaysLabel() }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ $schedule->employees_count }}
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($schedule->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                {{ __('Activa') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">
                                                {{ __('Inactiva') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @can('schedules.edit')
                                                <x-icon-button
                                                    :label="__('Editar jornada')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $schedule->id,
                                                        'code' => $schedule->code,
                                                        'name' => $schedule->name,
                                                        'rest_days' => $schedule->normalizedRestDays(),
                                                        'entry_time' => $schedule->entry_time,
                                                        'exit_time' => $schedule->exit_time,
                                                        'is_default' => $schedule->is_default,
                                                        'is_active' => $schedule->is_active,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('schedules.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar jornada')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $schedule->id,
                                                        'code' => $schedule->code,
                                                        'name' => $schedule->name,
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
                                    <td colspan="6">
                                        <x-empty-state
                                            :title="__('Sin resultados')"
                                            :description="__('No encontramos jornadas que coincidan con tu búsqueda.')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($schedules->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $schedules->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR JORNADA -->
        @can('schedules.create')
            <x-modal name="create-schedule" maxWidth="lg" :show="$errors->any() && old('_modal') === 'create-schedule'" focusable>
                <form method="POST" action="{{ route('schedules.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-schedule">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Jornada y Días de Descanso') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Selecciona los días de descanso habituales de este esquema para no descontarlos de vacaciones.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="create_schedule_code" :value="__('Clave')" />
                            <x-text-input
                                id="create_schedule_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-schedule' ? old('code') : ''"
                                placeholder="Ej. MAR-DOM"
                                required
                            />
                            @if (old('_modal') === 'create-schedule')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_schedule_default" :value="__('Predeterminada en la empresa')" />
                            <select
                                id="create_schedule_default"
                                name="is_default"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="0">{{ __('No') }}</option>
                                <option value="1" @selected(old('_modal') === 'create-schedule' && (string) old('is_default') === '1')>{{ __('Sí, usar por defecto') }}</option>
                            </select>
                            <input type="hidden" name="is_active" value="1">
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_schedule_name" :value="__('Nombre descriptivo')" />
                            <x-text-input
                                id="create_schedule_name"
                                name="name"
                                type="text"
                                maxlength="120"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-schedule' ? old('name') : ''"
                                placeholder="Ej. Martes a Domingo (Descansa Lunes)"
                                required
                            />
                            @if (old('_modal') === 'create-schedule')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label :value="__('Días de descanso semanal')" />
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($weekdays as $dayInt => $dayLabel)
                                    <button
                                        type="button"
                                        x-on:click="toggleCreateDay({{ $dayInt }})"
                                        :class="createRestDays.includes({{ $dayInt }})
                                            ? 'bg-indigo-600 text-white border-indigo-600 dark:bg-indigo-500 dark:border-indigo-500'
                                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition"
                                    >
                                        {{ $dayLabel }}
                                    </button>
                                @endforeach
                            </div>
                            <template x-for="d in createRestDays" :key="'crd-' + d">
                                <input type="hidden" name="rest_days[]" :value="d">
                            </template>
                            @if (old('_modal') === 'create-schedule')
                                <x-input-error :messages="$errors->get('rest_days')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_entry_time" :value="__('Hora entrada referencial (opcional)')" />
                            <x-text-input
                                id="create_entry_time"
                                name="entry_time"
                                type="time"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-schedule' ? old('entry_time') : '09:00'"
                            />
                            @if (old('_modal') === 'create-schedule')
                                <x-input-error :messages="$errors->get('entry_time')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_exit_time" :value="__('Hora salida referencial (opcional)')" />
                            <x-text-input
                                id="create_exit_time"
                                name="exit_time"
                                type="time"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-schedule' ? old('exit_time') : '18:00'"
                            />
                            @if (old('_modal') === 'create-schedule')
                                <x-input-error :messages="$errors->get('exit_time')" class="mt-2" />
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

        <!-- MODAL: EDITAR JORNADA -->
        @can('schedules.edit')
            <x-modal name="edit-schedule" maxWidth="lg" :show="$errors->any() && old('_modal') === 'edit-schedule'" focusable>
                <form
                    method="POST"
                    :action="@js(url('/schedules')) + '/' + editSchedule.id"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-schedule">
                    <input type="hidden" name="schedule_id" :value="editSchedule.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Jornada y Días de Descanso') }}
                    </h2>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_schedule_code" :value="__('Clave')" />
                            <x-text-input
                                id="edit_schedule_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                x-model="editSchedule.code"
                                class="mt-1 block w-full font-mono uppercase"
                                required
                            />
                            @if (old('_modal') === 'edit-schedule')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_schedule_active" :value="__('Estatus')" />
                            <select
                                id="edit_schedule_active"
                                name="is_active"
                                x-model="editSchedule.is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Activa') }}</option>
                                <option value="0">{{ __('Inactiva') }}</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_schedule_name" :value="__('Nombre descriptivo')" />
                            <x-text-input
                                id="edit_schedule_name"
                                name="name"
                                type="text"
                                maxlength="120"
                                x-model="editSchedule.name"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-schedule')
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label :value="__('Días de descanso semanal')" />
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($weekdays as $dayInt => $dayLabel)
                                    <button
                                        type="button"
                                        x-on:click="toggleEditDay({{ $dayInt }})"
                                        :class="editSchedule.rest_days.includes({{ $dayInt }})
                                            ? 'bg-indigo-600 text-white border-indigo-600 dark:bg-indigo-500 dark:border-indigo-500'
                                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition"
                                    >
                                        {{ $dayLabel }}
                                    </button>
                                @endforeach
                            </div>
                            <template x-for="d in editSchedule.rest_days" :key="'erd-' + d">
                                <input type="hidden" name="rest_days[]" :value="d">
                            </template>
                            @if (old('_modal') === 'edit-schedule')
                                <x-input-error :messages="$errors->get('rest_days')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_entry_time" :value="__('Hora entrada referencial')" />
                            <x-text-input
                                id="edit_entry_time"
                                name="entry_time"
                                type="time"
                                x-model="editSchedule.entry_time"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div>
                            <x-input-label for="edit_exit_time" :value="__('Hora salida referencial')" />
                            <x-text-input
                                id="edit_exit_time"
                                name="exit_time"
                                type="time"
                                x-model="editSchedule.exit_time"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_schedule_default" :value="__('Predeterminada en la empresa')" />
                            <select
                                id="edit_schedule_default"
                                name="is_default"
                                x-model="editSchedule.is_default"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="0">{{ __('No') }}</option>
                                <option value="1">{{ __('Sí, usar por defecto') }}</option>
                            </select>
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

        <!-- MODAL: ELIMINAR JORNADA -->
        @can('schedules.delete')
            <x-modal name="delete-schedule" maxWidth="md" focusable>
                <form
                    method="POST"
                    :action="@js(url('/schedules')) + '/' + deleteSchedule.id"
                    class="p-6"
                >
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Eliminar esquema de jornada?') }}
                    </h2>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se eliminará la jornada') }}
                        <span class="font-mono font-semibold text-gray-900 dark:text-gray-100" x-text="deleteSchedule.code"></span>
                        — <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteSchedule.name"></span>.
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
