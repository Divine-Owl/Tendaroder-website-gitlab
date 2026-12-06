{{-- The register table (concept/11-ui-visual-direction.md): caps 11px
     headers, hairline row rules, right-aligned tabular figures, no radii and
     no shadows.

     Pure template — takes head + rows from the caller:
       - `head`: array of ['label' => string, 'align' => 'right'|null]
       - `rows`: array of rows; each cell is a string, or
           ['html' => ...]   (escaped markup, e.g. chips/actions)
           ['figure' => ...] (right-aligned tabular number)
     Extra attributes (including `data-*`) land on the <table> element. --}}

@props([
    'head' => [],
    'rows' => [],
])

<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'w-full min-w-[640px] border-collapse text-left']) }}>
    @if (! empty($head))
        <thead>
            <tr class="border-b border-hairline">
                @foreach ($head as $column)
                    <th scope="col" @class([
                        'py-3 pr-4 text-[11px] uppercase tracking-[0.14em]',
                        'text-right' => ($column['align'] ?? null) === 'right',
                    ])>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
    @endif

    <tbody>
        @foreach ($rows as $row)
            <tr class="border-b border-hairline">
                @foreach ($row as $cell)
                    @if (is_array($cell) && isset($cell['html']))
                        <td class="py-3 pr-4 text-[13px]">{!! $cell['html'] !!}</td>
                    @elseif (is_array($cell) && isset($cell['figure']))
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $cell['figure'] }}</td>
                    @else
                        <td class="py-3 pr-4 text-[13px]">{{ $cell }}</td>
                    @endif
                @endforeach
            </tr>
        @endforeach
    </tbody>
    </table>
</div>
