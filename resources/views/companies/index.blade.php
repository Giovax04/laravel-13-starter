<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$search !== ''
            ? [
                ['label' => __('Empresas'), 'href' => route('companies.index')],
                ['label' => __('Búsqueda: :term', ['term' => $search])],
            ]
            : [
                ['label' => __('Empresas')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Empresas') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Administra las razones sociales, claves de enlace ERP y configuración de suites activas.') }}
                </p>
            </div>

            @can('companies.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-company')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nueva empresa') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            deleteCompany: {
                id: '',
                code: '',
                name: ''
            },
            openDelete(company) {
                this.deleteCompany = {
                    id: company.id,
                    code: company.code,
                    name: company.name
                };
                $dispatch('open-modal', 'delete-company');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('companies.index') }}" x-on:submit="tableLoading = true" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por clave ERP, nombre comercial, razón social o RFC..."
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
                                href="{{ route('companies.index') }}"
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

            <!-- Tabla de Empresas -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Clave ERP</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Empresa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">RFC / Parámetros</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Módulos</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estatus</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="6" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($companies as $company)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ $company->code }}
                                            </span>
                                            @if ($activeCompanyId === $company->id)
                                                <span class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400" title="{{ __('Empresa activa en contexto') }}">
                                                    &bull; {{ __('Principal') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            @if ($company->logoUrl())
                                                <img
                                                    src="{{ $company->logoUrl() }}"
                                                    alt="{{ $company->trade_name }}"
                                                    class="w-9 h-9 rounded-lg object-contain border border-gray-200 dark:border-gray-700 bg-white p-0.5 shrink-0"
                                                >
                                            @endif
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                    <a href="{{ route('companies.edit', $company) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                        {{ $company->trade_name }}
                                                    </a>
                                                </div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                    {{ $company->legal_name }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-mono text-xs text-gray-800 dark:text-gray-200">
                                            {{ $company->tax_id ?? __('Sin RFC') }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $company->currency_code }}
                                            @if ($company->default_payment_method)
                                                &middot; {{ $company->default_payment_method }}
                                            @endif
                                            @if ($company->default_treasury_account_code)
                                                &middot; <span class="font-mono">{{ $company->default_treasury_account_code }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">
                                            {{ $company->activeModulesCount() }} / 4 {{ __('activos') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($company->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300">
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
                                            <a
                                                href="{{ route('companies.edit', $company) }}"
                                                title="{{ __('Configurar empresa y módulos') }}"
                                                aria-label="{{ __('Configurar empresa y módulos') }}"
                                                class="inline-flex items-center justify-center p-2 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:text-gray-400 dark:hover:text-indigo-400 dark:hover:bg-indigo-500/10 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition-colors duration-150"
                                            >
                                                <span class="sr-only">{{ __('Configurar empresa y módulos') }}</span>
                                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                </svg>
                                            </a>

                                            @can('companies.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar empresa')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $company->id,
                                                        'code' => $company->code,
                                                        'name' => $company->trade_name,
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
                                            :title="$search !== '' ? __('Sin resultados para tu búsqueda') : __('No hay empresas registradas')"
                                            :description="$search !== ''
                                                ? __('No encontramos empresas que coincidan con «:term». Intenta con otros términos.', ['term' => $search])
                                                : __('Comienza registrando la primera empresa del sistema.')"
                                        >
                                            @if ($search !== '')
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('companies.index') }}"
                                                        x-on:click="tableLoading = true"
                                                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                                                    >
                                                        {{ __('Limpiar búsqueda') }}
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

                @if ($companies->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $companies->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: CREAR EMPRESA -->
        @can('companies.create')
            <x-modal name="create-company" maxWidth="2xl" :show="$errors->any() && old('_modal') === 'create-company'" focusable>
                <form method="POST" action="{{ route('companies.store') }}" enctype="multipart/form-data" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-company">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Nueva Empresa') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Registra una nueva razón social con su clave ERP. Después podrás personalizar sus módulos activos desde su ficha.') }}
                    </p>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="create_code" :value="__('Clave Empresa (ERP)')" />
                            <x-text-input
                                id="create_code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-company' ? old('code') : ''"
                                placeholder="Ej. EMP02"
                                required
                            />
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="create_is_active" :value="__('Estatus')" />
                            <select
                                id="create_is_active"
                                name="is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1" @selected(old('_modal') !== 'create-company' || (string) old('is_active', '1') === '1')>{{ __('Activa') }}</option>
                                <option value="0" @selected(old('_modal') === 'create-company' && (string) old('is_active') === '0')>{{ __('Inactiva') }}</option>
                            </select>
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Nombre comercial -->
                        <div>
                            <x-input-label for="create_trade_name" :value="__('Nombre comercial')" />
                            <x-text-input
                                id="create_trade_name"
                                name="trade_name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-company' ? old('trade_name') : ''"
                                required
                            />
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('trade_name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- RFC -->
                        <div>
                            <x-input-label for="create_tax_id" :value="__('RFC (opcional)')" />
                            <x-text-input
                                id="create_tax_id"
                                name="tax_id"
                                type="text"
                                maxlength="13"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-company' ? old('tax_id') : ''"
                                placeholder="XAXX010101000"
                            />
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('tax_id')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Razón social -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_legal_name" :value="__('Razón social')" />
                            <x-text-input
                                id="create_legal_name"
                                name="legal_name"
                                type="text"
                                maxlength="180"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-company' ? old('legal_name') : ''"
                                required
                            />
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('legal_name')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Moneda -->
                        <div>
                            <x-input-label for="create_currency_code" :value="__('Moneda base')" />
                            <select
                                id="create_currency_code"
                                name="currency_code"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($currencies as $code => $label)
                                    <option value="{{ $code }}" @selected((old('_modal') === 'create-company' ? old('currency_code', 'MXN') : 'MXN') === $code)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('currency_code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Zona horaria -->
                        <div>
                            <x-input-label for="create_timezone" :value="__('Zona horaria')" />
                            <select
                                id="create_timezone"
                                name="timezone"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach ($timezones as $tz => $label)
                                    <option value="{{ $tz }}" @selected((old('_modal') === 'create-company' ? old('timezone', 'America/Mexico_City') : 'America/Mexico_City') === $tz)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                            @endif
                        </div>

                        <!-- FormaPago ERP (Select nativo para móvil y escritorio) -->
                        <div>
                            <x-input-label for="create_default_payment_method" :value="__('FormaPago por defecto (opcional)')" />
                            <select
                                id="create_default_payment_method"
                                name="default_payment_method"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Sin especificar...') }}</option>
                                @foreach ($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('_modal') === 'create-company' && old('default_payment_method') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('default_payment_method')" class="mt-2" />
                            @endif
                        </div>

                        <!-- CtaDinero ERP -->
                        <div>
                            <x-input-label for="create_default_treasury_account_code" :value="__('CtaDinero por defecto (opcional)')" />
                            <x-text-input
                                id="create_default_treasury_account_code"
                                name="default_treasury_account_code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase"
                                :value="old('_modal') === 'create-company' ? old('default_treasury_account_code') : ''"
                                placeholder="Ej. BANCO01"
                            />
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('default_treasury_account_code')" class="mt-2" />
                            @endif
                        </div>

                        <!-- Logotipo de Empresa -->
                        <div class="sm:col-span-2">
                            <x-input-label for="create_company_logo" :value="__('Logotipo para formatos PDF y membretes (PNG, JPG o WEBP, máx. 2 MB)')" />
                            <input
                                id="create_company_logo"
                                name="logo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:uppercase file:tracking-wider file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-500/15 dark:file:text-indigo-300"
                            >
                            @if (old('_modal') === 'create-company')
                                <x-input-error :messages="$errors->get('logo')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Guardar empresa') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: ELIMINAR EMPRESA -->
        @can('companies.delete')
            <x-modal name="delete-company" maxWidth="lg" focusable>
                <form method="POST" :action="`{{ url('/companies') }}/${deleteCompany.id}`" class="p-6">
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Seguro que deseas eliminar esta empresa?') }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Estás a punto de eliminar permanentemente la empresa') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteCompany.name"></span>
                        (<span class="font-mono text-xs text-gray-800 dark:text-gray-200" x-text="deleteCompany.code"></span>).
                        {{ __('Solo se eliminará si está vacía (sin sucursales ni movimientos); si ya tiene operación, cámbiala a estatus Inactiva desde su ficha.') }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-danger-button>
                            {{ __('Eliminar empresa') }}
                        </x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
