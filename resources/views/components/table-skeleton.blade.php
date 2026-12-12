@props([
    'rows' => 5,
    'cols' => 5,
])

<tbody
    {{ $attributes->merge(['class' => 'bg-white divide-y divide-gray-200 animate-pulse']) }}
    aria-busy="true"
    aria-label="{{ __('Cargando registros...') }}"
>
    @for ($row = 0; $row < $rows; $row++)
        <tr>
            @for ($col = 0; $col < $cols; $col++)
                <td class="px-6 py-4 whitespace-nowrap">
                    @if ($col === 0)
                        <div class="space-y-2">
                            <div class="h-3.5 bg-gray-200 rounded w-36"></div>
                            <div class="h-2.5 bg-gray-100 rounded w-48"></div>
                        </div>
                    @elseif ($col === $cols - 1)
                        <div class="flex justify-end gap-2">
                            <div class="h-7 w-7 bg-gray-200 rounded-lg"></div>
                            <div class="h-7 w-7 bg-gray-200 rounded-lg"></div>
                        </div>
                    @else
                        <div class="h-3.5 bg-gray-200 rounded {{ $col % 2 === 0 ? 'w-20' : 'w-24' }}"></div>
                    @endif
                </td>
            @endfor
        </tr>
    @endfor
</tbody>
