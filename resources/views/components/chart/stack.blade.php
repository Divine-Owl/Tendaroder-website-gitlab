{{-- One 100% stacked bar — a composition, whole to parts.

     Server-rendered, no JavaScript, no entrance animation. The bar is one
     `role="img"` carrying its own label, and the legend beneath it prints
     every segment's label **and** its count, so the colours (status tones) are
     never the only signal (concept/11-ui-visual-direction.md:263-265).

     Segments are separated by a 1px ivory gap rather than by hue, so an
     all-ink stack still reads as several parts — the internal register is
     achromatic and colour is spent on state only.

     Props:
       - `segments` list of `{label, count, tone}`
                    · `tone` one of `ink` (default), `muted`, `forest`,
                      `rust`, `hairline`
       - `label`    the accessible name; an `aria-label` attribute wins --}}

@props([
    'segments' => [],
    'label' => 'Komposisi',
])

@php
    $ariaLabel = $attributes->get('aria-label', $label);
    $rest = $attributes->except('aria-label');

    $colors = [
        'ink' => 'var(--color-ink)',
        'muted' => 'var(--color-ink-70)',
        'forest' => 'var(--color-forest)',
        'rust' => 'var(--color-rust)',
        'hairline' => 'var(--color-hairline)',
        'paper' => 'var(--color-paper)',
    ];

    $normalised = [];
    $total = 0;

    foreach ($segments as $segment) {
        $count = (int) ($segment['count'] ?? 0);

        if ($count < 0) {
            $count = 0;
        }

        $total += $count;

        $normalised[] = [
            'label' => (string) ($segment['label'] ?? ''),
            'count' => $count,
            'tone' => (string) ($segment['tone'] ?? 'ink'),
        ];
    }
@endphp

<figure {{ $rest->merge(['class' => 'flex flex-col gap-5']) }}>
    <div role="img" aria-label="{{ $ariaLabel }}" class="flex flex-col gap-4">
        @if ($total === 0)
            <p class="text-ink-70">Belum ada data</p>
            <span aria-hidden="true" class="block h-3 w-full border-t border-hairline"></span>
        @else
            <span aria-hidden="true" class="flex h-3 w-full overflow-hidden" style="background: var(--color-paper)">
                @foreach ($normalised as $segment)
                    @continue ($segment['count'] === 0)

                    <span
                        aria-hidden="true"
                        class="block h-full"
                        style="width: {{ number_format($segment['count'] / $total * 100, 3, '.', '') }}%; background: {{ $colors[$segment['tone']] ?? $colors['ink'] }}; border-right: 1px solid var(--color-ivory)"
                    ></span>
                @endforeach
            </span>

            {{-- The total the shares are of, stated rather than inferred. --}}
            <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70 tabular-nums">
                Total {{ number_format($total, 0, ',', '.') }}
            </p>
        @endif
    </div>

    @if ($normalised !== [])
        <ul class="grid grid-cols-1 gap-x-10 gap-y-3 sm:grid-cols-2">
            @foreach ($normalised as $segment)
                <li class="flex items-baseline justify-between gap-4 border-t border-hairline pt-3 text-[15px]">
                    <span class="flex items-baseline gap-3">
                        <span
                            aria-hidden="true"
                            class="inline-block h-2.5 w-2.5 shrink-0"
                            style="background: {{ $colors[$segment['tone']] ?? $colors['ink'] }}"
                        ></span>
                        <span>{{ $segment['label'] }}</span>
                    </span>

                    <span class="tabular-nums text-right">{{ number_format($segment['count'], 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    <details class="text-ink-70">
        <summary class="inline-flex min-h-[44px] cursor-pointer items-center text-[13px] uppercase tracking-[0.14em]">
            Lihat angka
        </summary>

        <table class="mt-2 w-full border-collapse text-left text-sm tabular-nums">
            <caption class="sr-only">{{ $ariaLabel }}</caption>
            <thead>
                <tr class="border-b border-hairline text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    <th scope="col" class="py-2 pr-4 text-left font-normal">Bagian</th>
                    <th scope="col" class="py-2 text-right font-normal">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($normalised as $segment)
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">{{ $segment['label'] }}</th>
                        <td class="py-2 text-right">{{ number_format($segment['count'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Data</th>
                        <td class="py-2 text-right">Belum ada data</td>
                    </tr>
                @endforelse
                <tr class="border-t-2 border-ink">
                    <th scope="row" class="py-2 pr-4 text-left font-normal">Total</th>
                    <td class="py-2 text-right">{{ number_format($total, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </details>
</figure>
