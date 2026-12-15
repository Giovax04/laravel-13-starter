<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="[
            ['label' => __('Empresas'), 'href' => route('companies.index')],
            ['label' => $company->code.' — '.$company->trade_name],
        ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                        {{ $company->trade_name }}
                    </h2>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-mono font-medium bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-500/30">
                        ERP: <strong>{{ $company->code }}</strong>
                    </span>

                    @if ($company->is_active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300">
                            {{ __('Activa') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">
                            {{ __('Inactiva') }}
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $company->legal_name }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('companies.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>{{ __('Volver a empresas') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $canEditCompany = auth()->user()->can('companies.edit');
        $canManageModules = auth()->user()->can('companies.modules');
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- SECCIÓN 1: DATOS FISCALES, OPERATIVOS Y PARÁMETROS ERP -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                        {{ __('Identidad Fiscal, Estatus y Parámetros ERP') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Información general de la razón social, clave de empresa en ERP y valores financieros predeterminados.') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('companies.update', $company) }}" enctype="multipart/form-data" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <!-- Clave ERP -->
                        <div>
                            <x-input-label for="code" :value="__('Clave Empresa (ERP)')" />
                            <x-text-input
                                id="code"
                                name="code"
                                type="text"
                                maxlength="20"
                                class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('code', $company->code)"
                                :disabled="! $canEditCompany"
                                placeholder="Ej. EMP01"
                                required
                            />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <!-- Estatus -->
                        <div>
                            <x-input-label for="is_active" :value="__('Estatus')" />
                            <select
                                id="is_active"
                                name="is_active"
                                @disabled(! $canEditCompany)
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                            >
                                <option value="1" @selected((string) old('is_active', $company->is_active ? '1' : '0') === '1')>{{ __('Activa') }}</option>
                                <option value="0" @selected((string) old('is_active', $company->is_active ? '1' : '0') === '0')>{{ __('Inactiva') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                        </div>

                        <!-- Nombre Comercial -->
                        <div>
                            <x-input-label for="trade_name" :value="__('Nombre comercial')" />
                            <x-text-input
                                id="trade_name"
                                name="trade_name"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('trade_name', $company->trade_name)"
                                :disabled="! $canEditCompany"
                                required
                            />
                            <x-input-error :messages="$errors->get('trade_name')" class="mt-2" />
                        </div>

                        <!-- RFC -->
                        <div>
                            <x-input-label for="tax_id" :value="__('RFC (opcional)')" />
                            <x-text-input
                                id="tax_id"
                                name="tax_id"
                                type="text"
                                maxlength="13"
                                class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('tax_id', $company->tax_id)"
                                :disabled="! $canEditCompany"
                                placeholder="XAXX010101000"
                            />
                            <x-input-error :messages="$errors->get('tax_id')" class="mt-2" />
                        </div>

                        <!-- Razón Social -->
                        <div class="sm:col-span-2">
                            <x-input-label for="legal_name" :value="__('Razón social')" />
                            <x-text-input
                                id="legal_name"
                                name="legal_name"
                                type="text"
                                maxlength="180"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('legal_name', $company->legal_name)"
                                :disabled="! $canEditCompany"
                                required
                            />
                            <x-input-error :messages="$errors->get('legal_name')" class="mt-2" />
                        </div>

                        <!-- Correo -->
                        <div>
                            <x-input-label for="email" :value="__('Correo electrónico (opcional)')" />
                            <x-text-input
                                id="email"
                                name="email"
                                type="email"
                                maxlength="150"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('email', $company->email)"
                                :disabled="! $canEditCompany"
                                placeholder="contacto@empresa.com"
                            />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <!-- Teléfono -->
                        <div>
                            <x-input-label for="phone" :value="__('Teléfono (opcional)')" />
                            <x-text-input
                                id="phone"
                                name="phone"
                                type="text"
                                maxlength="30"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('phone', $company->phone)"
                                :disabled="! $canEditCompany"
                                placeholder="999 000 0000"
                            />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <!-- Domicilio -->
                        <div class="sm:col-span-2 lg:col-span-4">
                            <x-input-label for="address" :value="__('Domicilio fiscal / comercial (opcional)')" />
                            <x-text-input
                                id="address"
                                name="address"
                                type="text"
                                maxlength="255"
                                class="mt-1 block w-full disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                :value="old('address', $company->address)"
                                :disabled="! $canEditCompany"
                            />
                            <x-input-error :messages="$errors->get('address')" class="mt-2" />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                        <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">
                            {{ __('Parámetros Financieros y Valores por Defecto ERP') }}
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                            <!-- Moneda -->
                            <div>
                                <x-input-label for="currency_code" :value="__('Moneda base')" />
                                <select
                                    id="currency_code"
                                    name="currency_code"
                                    @disabled(! $canEditCompany)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    @foreach ($currencies as $code => $label)
                                        <option value="{{ $code }}" @selected(old('currency_code', $company->currency_code) === $code)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('currency_code')" class="mt-2" />
                            </div>

                            <!-- Zona horaria -->
                            <div>
                                <x-input-label for="timezone" :value="__('Zona horaria')" />
                                <select
                                    id="timezone"
                                    name="timezone"
                                    @disabled(! $canEditCompany)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    @foreach ($timezones as $tz => $label)
                                        <option value="{{ $tz }}" @selected(old('timezone', $company->timezone) === $tz)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                            </div>

                            <!-- FormaPago ERP (Select nativo para móvil y escritorio) -->
                            <div>
                                <x-input-label for="default_payment_method" :value="__('FormaPago por defecto (opcional)')" />
                                <select
                                    id="default_payment_method"
                                    name="default_payment_method"
                                    @disabled(! $canEditCompany)
                                    class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                >
                                    <option value="">{{ __('Sin especificar...') }}</option>
                                    @foreach ($paymentMethods as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('default_payment_method', (string) $company->default_payment_method) === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('default_payment_method')" class="mt-2" />
                            </div>

                            <!-- CtaDinero ERP -->
                            <div>
                                <x-input-label for="default_treasury_account_code" :value="__('CtaDinero por defecto (opcional)')" />
                                <x-text-input
                                    id="default_treasury_account_code"
                                    name="default_treasury_account_code"
                                    type="text"
                                    maxlength="20"
                                    class="mt-1 block w-full font-mono uppercase disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-500"
                                    :value="old('default_treasury_account_code', $company->default_treasury_account_code)"
                                    :disabled="! $canEditCompany"
                                    placeholder="Ej. BANCO01"
                                />
                                <x-input-error :messages="$errors->get('default_treasury_account_code')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <!-- Logotipo corporativo para reportes y PDFs -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                        <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">
                            {{ __('Identidad Visual y Logotipo para Documentos PDF') }}
                        </h4>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                            <div class="shrink-0">
                                @if ($company->logoUrl())
                                    <img
                                        src="{{ $company->logoUrl() }}"
                                        alt="{{ $company->trade_name }}"
                                        class="w-20 h-20 rounded-xl object-contain border border-gray-200 dark:border-gray-700 bg-white p-1.5 shadow-2xs"
                                    >
                                @else
                                    <div class="w-20 h-20 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 flex items-center justify-center text-xs font-mono text-gray-400 dark:text-gray-500">
                                        {{ __('Sin logo') }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 space-y-2">
                                <x-input-label for="edit_company_logo" :value="__('Subir o reemplazar logotipo (PNG, JPG o WEBP, máx. 2 MB)')" />
                                <input
                                    id="edit_company_logo"
                                    name="logo"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    @disabled(! $canEditCompany)
                                    class="block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:uppercase file:tracking-wider file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-500/15 dark:file:text-indigo-300 disabled:opacity-60"
                                >
                                <x-input-error :messages="$errors->get('logo')" class="mt-2" />

                                @if ($company->logo_path && $canEditCompany)
                                    <label class="inline-flex items-center gap-2 text-xs text-red-600 dark:text-red-400 cursor-pointer pt-1">
                                        <input
                                            type="checkbox"
                                            name="remove_logo"
                                            value="1"
                                            class="rounded border-gray-300 dark:border-gray-700 text-red-600 focus:ring-red-500"
                                        >
                                        <span>{{ __('Eliminar logotipo actual al guardar') }}</span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    @can('companies.edit')
                        <div class="flex items-center justify-end pt-2">
                            <x-primary-button>
                                {{ __('Guardar datos de empresa') }}
                            </x-primary-button>
                        </div>
                    @endcan
                </form>
            </div>

            <!-- SECCIÓN 2: MOTOR DE MÓDULOS ACTIVABLES -->
            <div
                class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl"
                x-data="{
                    activeModules: @js(array_keys(array_filter($enabledModules))),
                }"
            >
                <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('Motor de Módulos Activables') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Activa únicamente las suites que requiere esta empresa. Las rutas de un módulo desactivado responden con 404.') }}
                        </p>
                    </div>

                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 shrink-0">
                        <span x-text="activeModules.length"></span>&nbsp;/&nbsp;{{ count($modules) }} {{ __('módulos activos') }}
                    </span>
                </div>

                <form method="POST" action="{{ route('companies.modules.update', $company) }}" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($modules as $module)
                            @php
                                $key = $module->value;
                            @endphp

                            <label
                                for="module_{{ $key }}"
                                class="relative flex items-start justify-between gap-4 p-4 rounded-xl border transition-colors {{ $canManageModules ? 'cursor-pointer' : 'cursor-not-allowed opacity-80' }}"
                                :class="activeModules.includes(@js($key))
                                    ? 'border-indigo-300 bg-indigo-50/40 dark:border-indigo-500/40 dark:bg-indigo-500/10'
                                    : 'border-gray-200 bg-gray-50/40 dark:border-gray-800 dark:bg-gray-800/30'"
                            >
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $module->label() }}
                                        </span>
                                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-gray-200/70 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                            module:{{ $key }}
                                        </span>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-indigo-100/80 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 font-medium">
                                            {{ $module->milestone() }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                                        {{ $module->description() }}
                                    </p>
                                </div>

                                <div class="shrink-0 pt-0.5">
                                    <input
                                        id="module_{{ $key }}"
                                        type="checkbox"
                                        name="modules[]"
                                        value="{{ $key }}"
                                        x-model="activeModules"
                                        @disabled(! $canManageModules)
                                        class="sr-only peer"
                                    >
                                    <div class="relative w-11 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-focus:ring-2 peer-focus:ring-indigo-500/40 peer-checked:bg-indigo-600 after:content-[''] after:absolute after:top-0.5 after:start-0.5 peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <x-input-error :messages="$errors->get('modules')" class="mt-2" />

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($company->updatedBy)
                                {{ __('Última actualización por :name (:date)', [
                                    'name' => $company->updatedBy->name,
                                    'date' => $company->updated_at?->format('d/m/Y H:i'),
                                ]) }}
                            @endif
                        </div>

                        @can('companies.modules')
                            <x-primary-button>
                                {{ __('Guardar módulos activos') }}
                            </x-primary-button>
                        @endcan
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
