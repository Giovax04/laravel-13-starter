@php
    $hasFilters = ($search !== '' || $levelFilter !== '');
@endphp

<x-app-layout>
    <x-slot name="breadcrumbs">
        <x-breadcrumbs :items="$hasFilters
            ? [
                ['label' => __('Comunicados Internos'), 'href' => route('announcements.index')],
                ['label' => $search !== '' ? __('Búsqueda: :term', ['term' => $search]) : __('Filtro por nivel')],
            ]
            : [
                ['label' => __('Comunicados Internos')],
            ]" />
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Comunicados Internos') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Tablero de avisos oficiales para :company (:code), generales o por sucursal.', ['company' => $company->trade_name, 'code' => $company->code]) }}
                </p>
            </div>

            @can('announcements.create')
                <x-primary-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-announcement')"
                    class="gap-2"
                >
                    <svg class="w-4 h-4 -ms-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Nuevo comunicado') }}</span>
                </x-primary-button>
            @endcan
        </div>
    </x-slot>

    <div
        class="py-6"
        x-data="{
            tableLoading: false,
            detailItem: {
                title: '',
                body: '',
                level_label: '',
                level_badge: '',
                scope_label: '',
                published_label: '',
                expires_label: '',
                author_name: '',
                is_pinned: false
            },
            openDetail(item) {
                this.detailItem = { ...item };
                $dispatch('open-modal', 'detail-announcement');
            },
            editItem: {
                id: @js(old('_modal') === 'edit-announcement' ? (string) old('announcement_id', '') : ''),
                title: @js(old('_modal') === 'edit-announcement' ? (string) old('title', '') : ''),
                body: @js(old('_modal') === 'edit-announcement' ? (string) old('body', '') : ''),
                level: @js(old('_modal') === 'edit-announcement' ? (string) old('level', 'informativo') : 'informativo'),
                branch_id: @js(old('_modal') === 'edit-announcement' ? (string) old('branch_id', '') : ''),
                published_at: @js(old('_modal') === 'edit-announcement' ? (string) old('published_at', '') : ''),
                expires_at: @js(old('_modal') === 'edit-announcement' ? (string) old('expires_at', '') : ''),
                is_pinned: @js(old('_modal') === 'edit-announcement' ? (string) old('is_pinned', '0') : '0'),
                is_active: @js(old('_modal') === 'edit-announcement' ? (string) old('is_active', '1') : '1')
            },
            openEdit(item) {
                this.editItem = {
                    id: String(item.id),
                    title: item.title,
                    body: item.body,
                    level: item.level,
                    branch_id: item.branch_id ? String(item.branch_id) : '',
                    published_at: item.published_at,
                    expires_at: item.expires_at ?? '',
                    is_pinned: item.is_pinned ? '1' : '0',
                    is_active: item.is_active ? '1' : '0'
                };
                $dispatch('open-modal', 'edit-announcement');
            },
            deleteItem: {
                id: '',
                title: ''
            },
            openDelete(item) {
                this.deleteItem = {
                    id: String(item.id),
                    title: item.title
                };
                $dispatch('open-modal', 'delete-announcement');
            }
        }"
        x-on:pageshow.window="tableLoading = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Buscador y Filtro por Nivel -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl p-5">
                <form method="GET" action="{{ route('announcements.index') }}" x-on:submit="tableLoading = true" class="flex flex-col lg:flex-row gap-3">
                    <div class="flex-1">
                        <x-text-input
                            type="text"
                            name="search"
                            :value="$search"
                            placeholder="Buscar por título o contenido del comunicado..."
                            class="w-full"
                        />
                    </div>

                    <div class="w-full lg:w-52">
                        <select
                            name="level"
                            aria-label="{{ __('Filtrar por nivel') }}"
                            class="block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                        >
                            <option value="">{{ __('Todos los niveles') }}</option>
                            @foreach (\App\Enums\AnnouncementLevel::cases() as $lvl)
                                <option value="{{ $lvl->value }}" @selected($levelFilter === $lvl->value)>
                                    {{ $lvl->label() }}
                                </option>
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
                                href="{{ route('announcements.index') }}"
                                x-on:click="tableLoading = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            >
                                {{ __('Limpiar') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Comunicados -->
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-xs border border-gray-200/80 dark:border-gray-800 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Comunicado') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Nivel / Alcance') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Vigencia') }}</th>
                                @if ($canManage)
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Estado') }}</th>
                                @endif
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Acciones') }}</th>
                            </tr>
                        </thead>

                        <x-table-skeleton :rows="5" :cols="$canManage ? 5 : 4" x-show="tableLoading" x-cloak />

                        <tbody x-show="!tableLoading" class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($announcements as $announcement)
                                @php
                                    $scopeLabel = $announcement->branch
                                        ? __('Sucursal: :name', ['name' => $announcement->branch->name])
                                        : __('Toda la empresa');
                                @endphp
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            @if ($announcement->is_pinned)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300" title="{{ __('Fijado al inicio') }}">
                                                    {{ __('Fijado') }}
                                                </span>
                                            @endif
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $announcement->title }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2 max-w-xl">
                                            {{ $announcement->body }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $announcement->level->badgeColor() }}">
                                            {{ $announcement->level->label() }}
                                        </span>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $scopeLabel }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300">
                                        <div>{{ __('Publicación:') }} <span class="font-medium">{{ $announcement->published_at->format('d/m/Y') }}</span></div>
                                        @if ($announcement->expires_at)
                                            <div class="mt-0.5 text-gray-500 dark:text-gray-400">
                                                {{ __('Vence:') }} {{ $announcement->expires_at->format('d/m/Y') }}
                                            </div>
                                        @else
                                            <div class="mt-0.5 text-gray-400 dark:text-gray-500">
                                                {{ __('Sin fecha de vencimiento') }}
                                            </div>
                                        @endif
                                    </td>

                                    @if ($canManage)
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $announcement->validityBadgeColor() }}">
                                                {{ $announcement->validityLabel() }}
                                            </span>
                                        </td>
                                    @endif

                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <x-icon-button
                                                :label="__('Leer comunicado')"
                                                action="openDetail"
                                                :payload="[
                                                    'title' => $announcement->title,
                                                    'body' => $announcement->body,
                                                    'level_label' => $announcement->level->label(),
                                                    'level_badge' => $announcement->level->badgeColor(),
                                                    'scope_label' => $scopeLabel,
                                                    'published_label' => $announcement->published_at->format('d/m/Y'),
                                                    'expires_label' => $announcement->expires_at?->format('d/m/Y') ?? __('Permanente'),
                                                    'author_name' => $announcement->createdBy?->name ?? '—',
                                                    'is_pinned' => $announcement->is_pinned,
                                                ]"
                                            >
                                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                            </x-icon-button>

                                            @can('announcements.edit')
                                                <x-icon-button
                                                    :label="__('Editar comunicado')"
                                                    action="openEdit"
                                                    :payload="[
                                                        'id' => $announcement->id,
                                                        'title' => $announcement->title,
                                                        'body' => $announcement->body,
                                                        'level' => $announcement->level->value,
                                                        'branch_id' => $announcement->branch_id,
                                                        'published_at' => $announcement->published_at->format('Y-m-d'),
                                                        'expires_at' => $announcement->expires_at?->format('Y-m-d'),
                                                        'is_pinned' => $announcement->is_pinned,
                                                        'is_active' => $announcement->is_active,
                                                    ]"
                                                >
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </x-icon-button>
                                            @endcan

                                            @can('announcements.delete')
                                                <x-icon-button
                                                    :label="__('Eliminar comunicado')"
                                                    variant="danger"
                                                    action="openDelete"
                                                    :payload="[
                                                        'id' => $announcement->id,
                                                        'title' => $announcement->title,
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
                                    <td colspan="{{ $canManage ? 5 : 4 }}">
                                        <x-empty-state
                                            :title="$hasFilters ? __('Sin resultados para tu búsqueda') : __('No hay comunicados publicados')"
                                            :description="$hasFilters
                                                ? __('No encontramos comunicados con los filtros seleccionados.')
                                                : __('Los avisos vigentes para la empresa o tu sucursal aparecerán aquí y en el Dashboard.')"
                                        >
                                            @if ($hasFilters)
                                                <x-slot name="action">
                                                    <a
                                                        href="{{ route('announcements.index') }}"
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

                @if ($announcements->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800" x-on:click="if ($event.target.closest('a')) tableLoading = true">
                        {{ $announcements->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL: LEER COMUNICADO -->
        <x-modal name="detail-announcement" maxWidth="lg" focusable>
            <div class="p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="detailItem.level_badge" x-text="detailItem.level_label"></span>
                            <span x-show="detailItem.is_pinned" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">{{ __('Fijado') }}</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400" x-text="detailItem.scope_label"></span>
                        </div>
                        <h2 class="mt-2 text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="detailItem.title"></h2>
                    </div>
                </div>

                <div class="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-line bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-800 rounded-xl p-4" x-text="detailItem.body"></div>

                <div class="text-xs text-gray-500 dark:text-gray-400 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ __('Publicado:') }} <strong x-text="detailItem.published_label"></strong> · {{ __('Vigencia:') }} <strong x-text="detailItem.expires_label"></strong></span>
                    <span x-text="'Por: ' + detailItem.author_name"></span>
                </div>

                <div class="pt-2 flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        {{ __('Cerrar') }}
                    </x-secondary-button>
                </div>
            </div>
        </x-modal>

        <!-- MODAL: CREAR COMUNICADO -->
        @can('announcements.create')
            <x-modal name="create-announcement" maxWidth="xl" :show="$errors->any() && old('_modal') === 'create-announcement'" focusable>
                <form method="POST" action="{{ route('announcements.store') }}" class="p-6">
                    @csrf
                    <input type="hidden" name="_modal" value="create-announcement">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Publicar Nuevo Comunicado') }}
                    </h2>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <x-input-label for="create_ann_title" :value="__('Título')" />
                            <x-text-input
                                id="create_ann_title"
                                name="title"
                                type="text"
                                maxlength="160"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-announcement' ? old('title') : ''"
                                placeholder="Ej. Horario especial de fin de año"
                                required
                            />
                            @if (old('_modal') === 'create-announcement')
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_ann_level" :value="__('Nivel de prioridad')" />
                            <select
                                id="create_ann_level"
                                name="level"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach (\App\Enums\AnnouncementLevel::cases() as $lvl)
                                    <option
                                        value="{{ $lvl->value }}"
                                        @selected((old('_modal') === 'create-announcement' ? old('level', 'informativo') : 'informativo') === $lvl->value)
                                    >
                                        {{ $lvl->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_ann_branch" :value="__('Alcance')" />
                            <select
                                id="create_ann_branch"
                                name="branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                @foreach ($branches as $br)
                                    <option
                                        value="{{ $br->id }}"
                                        @selected(old('_modal') === 'create-announcement' && (int) old('branch_id') === $br->id)
                                    >
                                        {{ $br->code }} — {{ $br->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_ann_pub" :value="__('Fecha de publicación')" />
                            <x-text-input
                                id="create_ann_pub"
                                name="published_at"
                                type="date"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-announcement' ? old('published_at', today()->format('Y-m-d')) : today()->format('Y-m-d')"
                                required
                            />
                            @if (old('_modal') === 'create-announcement')
                                <x-input-error :messages="$errors->get('published_at')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_ann_exp" :value="__('Vence el (opcional)')" />
                            <x-text-input
                                id="create_ann_exp"
                                name="expires_at"
                                type="date"
                                class="mt-1 block w-full"
                                :value="old('_modal') === 'create-announcement' ? old('expires_at') : ''"
                            />
                            @if (old('_modal') === 'create-announcement')
                                <x-input-error :messages="$errors->get('expires_at')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="create_ann_pinned" :value="__('Fijar arriba en tablero')" />
                            <select
                                id="create_ann_pinned"
                                name="is_pinned"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="0">{{ __('No') }}</option>
                                <option value="1" @selected(old('_modal') === 'create-announcement' && (string) old('is_pinned') === '1')>{{ __('Sí, fijar comunicado') }}</option>
                            </select>
                            <input type="hidden" name="is_active" value="1">
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="create_ann_body" :value="__('Mensaje')" />
                            <textarea
                                id="create_ann_body"
                                name="body"
                                rows="4"
                                maxlength="4000"
                                required
                                placeholder="Escribe los detalles del aviso..."
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >{{ old('_modal') === 'create-announcement' ? old('body') : '' }}</textarea>
                            @if (old('_modal') === 'create-announcement')
                                <x-input-error :messages="$errors->get('body')" class="mt-2" />
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancelar') }}
                        </x-secondary-button>
                        <x-primary-button>
                            {{ __('Publicar') }}
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        <!-- MODAL: EDITAR COMUNICADO -->
        @can('announcements.edit')
            <x-modal name="edit-announcement" maxWidth="xl" :show="$errors->any() && old('_modal') === 'edit-announcement'" focusable>
                <form
                    method="POST"
                    :action="@js(url('/announcements')) + '/' + editItem.id"
                    class="p-6"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-announcement">
                    <input type="hidden" name="announcement_id" :value="editItem.id">

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Editar Comunicado') }}
                    </h2>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <x-input-label for="edit_ann_title" :value="__('Título')" />
                            <x-text-input
                                id="edit_ann_title"
                                name="title"
                                type="text"
                                maxlength="160"
                                x-model="editItem.title"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-announcement')
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_ann_level" :value="__('Nivel de prioridad')" />
                            <select
                                id="edit_ann_level"
                                name="level"
                                x-model="editItem.level"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                @foreach (\App\Enums\AnnouncementLevel::cases() as $lvl)
                                    <option value="{{ $lvl->value }}">{{ $lvl->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_ann_branch" :value="__('Alcance')" />
                            <select
                                id="edit_ann_branch"
                                name="branch_id"
                                x-model="editItem.branch_id"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Toda la empresa (General)') }}</option>
                                @foreach ($branches as $br)
                                    <option value="{{ $br->id }}">{{ $br->code }} — {{ $br->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_ann_pub" :value="__('Fecha de publicación')" />
                            <x-text-input
                                id="edit_ann_pub"
                                name="published_at"
                                type="date"
                                x-model="editItem.published_at"
                                class="mt-1 block w-full"
                                required
                            />
                            @if (old('_modal') === 'edit-announcement')
                                <x-input-error :messages="$errors->get('published_at')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_ann_exp" :value="__('Vence el (opcional)')" />
                            <x-text-input
                                id="edit_ann_exp"
                                name="expires_at"
                                type="date"
                                x-model="editItem.expires_at"
                                class="mt-1 block w-full"
                            />
                            @if (old('_modal') === 'edit-announcement')
                                <x-input-error :messages="$errors->get('expires_at')" class="mt-2" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="edit_ann_pinned" :value="__('Fijar arriba en tablero')" />
                            <select
                                id="edit_ann_pinned"
                                name="is_pinned"
                                x-model="editItem.is_pinned"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="0">{{ __('No') }}</option>
                                <option value="1">{{ __('Sí, fijar comunicado') }}</option>
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_ann_active" :value="__('Estatus')" />
                            <select
                                id="edit_ann_active"
                                name="is_active"
                                x-model="editItem.is_active"
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            >
                                <option value="1">{{ __('Activo') }}</option>
                                <option value="0">{{ __('Inactivo') }}</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="edit_ann_body" :value="__('Mensaje')" />
                            <textarea
                                id="edit_ann_body"
                                name="body"
                                rows="4"
                                maxlength="4000"
                                x-model="editItem.body"
                                required
                                class="mt-1 block w-full bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 rounded-md shadow-sm"
                            ></textarea>
                            @if (old('_modal') === 'edit-announcement')
                                <x-input-error :messages="$errors->get('body')" class="mt-2" />
                            @endif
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

        <!-- MODAL: ELIMINAR COMUNICADO -->
        @can('announcements.delete')
            <x-modal name="delete-announcement" maxWidth="md" focusable>
                <form
                    method="POST"
                    :action="@js(url('/announcements')) + '/' + deleteItem.id"
                    class="p-6"
                >
                    @csrf
                    @method('DELETE')

                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('¿Eliminar comunicado interno?') }}
                    </h2>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Se eliminará permanentemente el aviso') }}
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="deleteItem.title"></span>.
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
