@php
    $hasFilters = ($search !== '' || $companyId !== null);
    $branchesForJs = $branches
        ->map(static fn ($b) => [
            'id' => (string) $b->id,
            'company_id' => (string) $b->company_id,
            'label' => $b->code.' — '.$b->name,
        ])
        ->values()
        ->all();

    $defaultCompanyId = (string) (old('_modal') === 'create-series'
        ? old('company_id', $activeCompanyId ?? $companies->first()?->id ?? '')
        : ($activeCompanyId ?? $companies->first()?->id ?? ''));
    $currentYearFull = today()->format('Y');
    $currentYearShort = today()->format('y');
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$hasFilters
            ? [
                ['label' => __('Series y Folios'), 'href' => route('series.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Filtro por empresa')],
            ]
            : [
                ['label' => __('Series y Folios')],
            ]"/>
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Series y Folios de Documentos') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Personaliza prefijos, separadores, año, dígitos y consecutivo inicial por empresa o por sucursal.') }}
                </p>
            </div>

            @can('series.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-series')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                         stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span>{{ __('Nueva serie por sucursal') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            branchesList: @js($branchesForJs),
            yearFull: @js($currentYearFull),
            yearShort: @js($currentYearShort),
            formatPreview(prefix, separator, yearFormat, padding, currentNumber) {
                const segs = [];
                const cleanPrefix = String(prefix || '').trim().toUpperCase();
                if (cleanPrefix !== '') segs.push(cleanPrefix);
                if (yearFormat === '4') segs.push(this.yearFull);
                else if (yearFormat === '2') segs.push(this.yearShort);
                const digits = Math.max(3, Math.min(8, Number(padding) || 5));
                const nextNum = Math.max(1, (Number(currentNumber) || 0) + 1);
                segs.push(String(nextNum).padStart(digits, '0'));
                return segs.join(String(separator ?? ''));
            },
            createForm: {
                company_id: @js($defaultCompanyId),
                branch_id: @js(old('_modal') === 'create-series' ? (string) old('branch_id', '') : ''),
                document_type: @js(old('_modal') === 'create-series' ? (string) old('document_type', 'leaves') : 'leaves'),
                prefix: @js(old('_modal') === 'create-series' ? (string) old('prefix', 'MTZ') : 'MTZ'),
                separator: @js(old('_modal') === 'create-series' ? (string) old('separator', '-') : '-'),
                year_format: @js(old('_modal') === 'create-series' ? (string) old('year_format', 'none') : 'none'),
                padding: @js(old('_modal') === 'create-series' ? (int) old('padding', 5) : 5),
                current_number: @js(old('_modal') === 'create-series' ? (int) old('current_number', 0) : 0),
                is_active: @js(old('_modal') === 'create-series' ? (string) old('is_active', '1') : '1')
            },
            editForm: {
                id: @js(old('_modal') === 'edit-series' ? (string) old('series_id', '') : ''),
                company_id: @js(old('_modal') === 'edit-series' ? (string) old('company_id', '') : ''),
                branch_id: @js(old('_modal') === 'edit-series' ? (string) old('branch_id', '') : ''),
                document_type: @js(old('_modal') === 'edit-series' ? (string) old('document_type', 'approvals') : 'approvals'),
                prefix: @js(old('_modal') === 'edit-series' ? (string) old('prefix', '') : ''),
                separator: @js(old('_modal') === 'edit-series' ? (string) old('separator', '-') : '-'),
                year_format: @js(old('_modal') === 'edit-series' ? (string) old('year_format', 'none') : 'none'),
                padding: @js(old('_modal') === 'edit-series' ? (int) old('padding', 5) : 5),
                current_number: @js(old('_modal') === 'edit-series' ? (int) old('current_number', 0) : 0),
                is_active: @js(old('_modal') === 'edit-series' ? (string) old('is_active', '1') : '1')
            },
            openEdit(item) {
                this.editForm = {
                    id: String(item.id),
                    company_id: String(item.company_id),
                    branch_id: item.branch_id ? String(item.branch_id) : '',
                    document_type: item.document_type,
                    prefix: item.prefix ?? '',
                    separator: item.separator ?? '',
                    year_format: item.year_format ?? 'none',
                    padding: Number(item.padding),
                    current_number: Number(item.current_number),
                    is_active: item.is_active ? '1' : '0'
                };
                $dispatch('open-modal', 'edit-series');
            },
            deleteSeries: {
                id: '',
                doc_label: '',
                preview: ''
            },
            openDelete(item) {
                this.deleteSeries = {
                    id: String(item.id),
                    doc_label: item.doc_label,
                    preview: item.preview
                };
                $dispatch('open-modal', 'delete-series');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtro por Empresa -->
            <div
                class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('series.index') }}" x-on:submit="tableLoading = true"
                      class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por prefijo o sucursal..."
                            class="w-full"
                        />
                    </div>

                    @if ($companies->count() > 1)
                        <div class="w-full lg:w-64">
                            <select
                                name="company_id"
                                aria-label="{{ __('Filtrar por empresa') }}"
                                class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Todas las empresas') }}</option>
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}" @selected($companyId === $comp->id)>
                                        {{ $comp->code }} — {{ $comp->trade_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <x-primary-button type="submit" class="gap-1.5">
                            <svg class="group-data-[loading=true]:hidden w-4 h-4 -ms-0.5"
                                 xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                 stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                            <span>{{ __('Buscar') }}</span>
                        </x-primary-button>

                        @if ($hasFilters)
                            <a
                                href="{{ route('series.index') }}"
                                x-on:click="tableLoading = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                {{ __('Limpiar') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Series y Folios -->
            <div
                class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Documento') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Alcance') }}</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Último Emitido') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Próximo Folio') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Estatus') }}</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                        </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak/>

                        <tbody x-show="!tableLoading"
                               class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($seriesList as $series)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $series->document_type->label() }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ __('Prefijo:') }} <span
                                            class="font-mono font-semibold">{{ $series->prefix ?? __('(Sin prefijo)') }}</span>
                                        · {{ $series->padding }} {{ __('dígitos') }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                        {{ $series->company?->trade_name }}
                                        <span
                                            class="font-mono text-xs text-gray-400">({{ $series->company?->code }})</span>
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        @if ($series->branch)
                                            {{ __('Sucursal:') }} <span
                                                class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $series->branch->name }}</span>
                                        @else
                                            {{ __('General de la empresa') }}
                                        @endif
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-center font-mono text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    {{ $series->current_number }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="font-mono text-xs font-bold px-3 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $series->previewNext() }}
                                        </span>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($series->is_active)
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                {{ __('Activa') }}
                                            </span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ __('Inactiva') }}
                                            </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        @can('series.edit')
                                            <x-icon-button
                                                :label="__('Personalizar serie y folio')"
                                                action="openEdit"
                                                :payload="[
                                                        'id' => $series->id,
                                                        'company_id' => $series->company_id,
                                                        'branch_id' => $series->branch_id,
                                                        'document_type' => $series->document_type->value,
                                                        'prefix' => $series->prefix,
                                                        'separator' => $series->separator,
                                                        'year_format' => $series->year_format,
                                                        'padding' => $series->padding,
                                                        'current_number' => $series->current_number,
                                                        'is_active' => $series->is_active,
                                                    ]"
                                            >
                                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                     viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/>
                                                </svg>
                                            </x-icon-button>
                                        @endcan

                                        @if ($series->branch_id !== null)
                                            @can('series.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar serie de sucursal')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                            'id' => $series->id,
                                                            'doc_label' => $series->document_type->label().' ('.$series->branch?->name.')',
                                                            'preview' => $series->previewNext(),
                                                        ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                         viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                                    </svg>
                                                </x-icon-button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state
                                        :title="__('Sin resultados')"
                                        :description="__('No encontramos series de folios con los filtros aplicados.')"
                                    />
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($seriesList->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800"
                         x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $seriesList->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR SERIE (POR SUCURSAL O EMPRESA) -->
        @can('series.create')
            <x-modal name="create-series" maxWidth="xl" :show="$errors->any() && old('_modal') === 'create-series'"
                     focusable>
                <form method="POST" action="{{ route('series.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-series">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Serie de Folios') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Permite asignar una numeración y prefijo independiente a una sucursal específica.') }}
                    </p>

                    <!-- Vista previa en vivo -->
                    <div
                        class="mt-4 rounded-xl border border-indigo-200/80 bg-indigo-50/70 dark:border-indigo-500/30 dark:bg-indigo-500/10 px-4 py-3 flex items-center justify-between">
                        <span
                            class="text-xs font-medium text-indigo-900 dark:text-indigo-200">{{ __('Vista previa del próximo folio:') }}</span>
                        <span
                            class="font-mono text-base font-bold text-indigo-700 dark:text-indigo-300"
                            x-text="formatPreview(createForm.prefix, createForm.separator, createForm.year_format, createForm.padding, createForm.current_number)"
                        ></span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="create_series_company" :value="__('Empresa')"/>
                            <select
                                id="create_series_company"
                                name="company_id"
                                x-model="createForm.company_id"
                                x-on:change="createForm.branch_id = ''"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($companies as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->code }} — {{ $comp->trade_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_series_branch" :value="__('Sucursal (opcional)')"/>
                            <select
                                id="create_series_branch"
                                name="branch_id"
                                x-model="createForm.branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                <template
                                    x-for="br in branchesList.filter(b => b.company_id === String(createForm.company_id))"
                                    :key="br.id">
                                    <option :value="br.id" x-text="br.label"
                                            :selected="br.id === String(createForm.branch_id)"></option>
                                </template>
                            </select>
                            @if (old('_modal') === 'create-series')
                                <x-input-error :messages="$errors->get('branch_id')" class="mt-2"/>
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_series_doc" :value="__('Documento')"/>
                            <select
                                id="create_series_doc"
                                name="document_type"
                                x-model="createForm.document_type"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($documentTypes as $dt)
                                    <option value="{{ $dt->value }}">{{ $dt->label() }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-series')
                                <x-input-error :messages="$errors->get('document_type')" class="mt-2"/>
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_series_prefix" :value="__('Prefijo / Serie (opcional)')"/>
                            <x-text-input
                                id="create_series_prefix"
                                name="prefix"
                                type="text"
                                maxlength="15"
                                x-model="createForm.prefix"
                                class="mt-1 block w-full font-mono uppercase"
                                placeholder="Ej. MTZ, VAC o vacío"
                            />
                            @if (old('_modal') === 'create-series')
                                <x-input-error :messages="$errors->get('prefix')" class="mt-2"/>
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_series_sep" :value="__('Separador')"/>
                            <select
                                id="create_series_sep"
                                name="separator"
                                x-model="createForm.separator"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($separators as $sepVal => $sepLabel)
                                    <option value="{{ $sepVal }}">{{ $sepLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_series_year" :value="__('Incluir año')"/>
                            <select
                                id="create_series_year"
                                name="year_format"
                                x-model="createForm.year_format"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($yearFormats as $yfVal => $yfLabel)
                                    <option value="{{ $yfVal }}">{{ $yfLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_series_padding" :value="__('Dígitos numéricos (3 a 8)')"/>
                            <x-text-input
                                id="create_series_padding"
                                name="padding"
                                type="number"
                                min="3"
                                max="8"
                                x-model="createForm.padding"
                                class="mt-1 block w-full font-mono"
                                required
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_series_current"
                                           :value="__('Último consecutivo emitido (0 para iniciar en 1)')"/>
                            <x-text-input
                                id="create_series_current"
                                name="current_number"
                                type="number"
                                min="0"
                                max="99999999"
                                x-model="createForm.current_number"
                                class="mt-1 block w-full font-mono"
                                required
                            />
                            <input type="hidden" name="is_active" value="1">
                            @if (old('_modal') === 'create-series')
                                <x-input-error :messages="$errors->get('current_number')" class="mt-2"/>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar serie') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR SERIE Y CONSECUTIVO -->
        @can('series.edit')
            <x-modal name="edit-series" maxWidth="xl" :show="$errors->any() && old('_modal') === 'edit-series'"
                     focusable>
                <form
                    method="POST"
                    :action="@js(url('/document-series')) + '/' + editForm.id"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-series">
                    <input type="hidden" name="series_id" :value="editForm.id">
                    <input type="hidden" name="company_id" :value="editForm.company_id">
                    <input type="hidden" name="branch_id" :value="editForm.branch_id">
                    <input type="hidden" name="document_type" :value="editForm.document_type">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Personalizar Serie y Consecutivo') }}
                    </h2>

                    <!-- Vista previa en vivo -->
                    <div
                        class="mt-4 rounded-xl border border-indigo-200/80 bg-indigo-50/70 dark:border-indigo-500/30 dark:bg-indigo-500/10 px-4 py-3 flex items-center justify-between">
                        <span
                            class="text-xs font-medium text-indigo-900 dark:text-indigo-200">{{ __('Próximo folio a generar:') }}</span>
                        <span
                            class="font-mono text-base font-bold text-indigo-700 dark:text-indigo-300"
                            x-text="formatPreview(editForm.prefix, editForm.separator, editForm.year_format, editForm.padding, editForm.current_number)"
                        ></span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_series_prefix" :value="__('Prefijo / Serie (opcional)')"/>
                            <x-text-input
                                id="edit_series_prefix"
                                name="prefix"
                                type="text"
                                maxlength="15"
                                x-model="editForm.prefix"
                                class="mt-1 block w-full font-mono uppercase"
                                placeholder="Vacío para solo número"
                            />
                            @if (old('_modal') === 'edit-series')
                                <x-input-error :messages="$errors->get('prefix')" class="mt-2"/>
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_series_sep" :value="__('Separador')"/>
                            <select
                                id="edit_series_sep"
                                name="separator"
                                x-model="editForm.separator"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($separators as $sepVal => $sepLabel)
                                    <option value="{{ $sepVal }}">{{ $sepLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_series_year" :value="__('Incluir año')"/>
                            <select
                                id="edit_series_year"
                                name="year_format"
                                x-model="editForm.year_format"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($yearFormats as $yfVal => $yfLabel)
                                    <option value="{{ $yfVal }}">{{ $yfLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_series_padding" :value="__('Dígitos numéricos (3 a 8)')"/>
                            <x-text-input
                                id="edit_series_padding"
                                name="padding"
                                type="number"
                                min="3"
                                max="8"
                                x-model="editForm.padding"
                                class="mt-1 block w-full font-mono"
                                required
                            />
                        </div>

                        <div>
                            <x-input-label for="edit_series_current" :value="__('Último consecutivo emitido')"/>
                            <x-text-input
                                id="edit_series_current"
                                name="current_number"
                                type="number"
                                min="0"
                                max="99999999"
                                x-model="editForm.current_number"
                                class="mt-1 block w-full font-mono"
                                required
                            />
                            @if (old('_modal') === 'edit-series')
                                <x-input-error :messages="$errors->get('current_number')" class="mt-2"/>
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_series_active" :value="__('Estatus')"/>
                            <select
                                id="edit_series_active"
                                name="is_active"
                                x-model="editForm.is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Activa') }}</option>
                                <option value="0">{{ __('Inactiva') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar cambios') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR SERIE DE SUCURSAL -->
        @can('series.delete')
            <x-modal name="delete-series" maxWidth="md" focusable>
                <form
                    method="POST"
                    :action="@js(url('/document-series')) + '/' + deleteSeries.id"
                    class="p-6"
                >
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Eliminar serie por sucursal?') }}
                    </h2>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se eliminará la serie') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100"
                              x-text="deleteSeries.doc_label"></span>
                        (<span class="font-mono"
                               x-text="deleteSeries.preview"></span>) {{ __('y esa sucursal volverá a usar la serie general de la empresa.') }}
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
