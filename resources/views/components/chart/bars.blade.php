{{-- N horizontal bars on one shared axis — the comparison chart.

     Server-rendered, no JavaScript, no entrance animation. The plot is one
     `role="img"` with its own label; every row's value is also printed at the
     end of the row, and the `Lihat angka` disclosure repeats the set as a
     table, so the chart is readable with the bars ignored entirely.

     Widths are percentages inside flex tracks (`style="width: X%"`) — no
     viewBox arithmetic, no client-side measurement.

     Props:
       - `rows`    list of `{label, value, percent, over, tone}`
                   · `percent` is the bar's length on the axis when given;
                     `null` falls back to `value / max`, so a plain series
                     needs no percentages of its own
                   · `over` switches the row to rust unless `tone` says
                     otherwise
                   · `tone` one of `ink` (default), `muted`, `forest`,
                     `rust`, `hairline`
       - `max`     the axis maximum; defaults to the largest row's value
       - `format`  `rupiah` (default) | `raw` | `masked` — how every value
                   prints. `masked` is the review mode's form (`Rp ••••••`)
       - `label`   the accessible name; an `aria-label` attribute wins

     Rows are sorted largest first (ties alphabetically), so the caller may
     hand over whatever order its query produced. --}}

@props([
    'rows' => [],
    'max' => null,
    'format' => 'rupiah',
    'label' => 'Perbandingan',
])

@php
    $ariaLabel = $attributes->get('aria-label', $label);
    $rest = $attributes->except('aria-label');

    $money = static function (mixed $amount) use ($format): string {
        if ($amount === null) {
            return '—';
        }

        return match ($format) {
            'masked' => \App\Support\ReviewMode::money((int) $amount),
            'raw' => (string) $amount,
            default => \App\Support\Rupiah::format((int) $amount),
        };
    };

    $colors = [
        'ink' => 'var(--color-ink)',
        'muted' => 'var(--color-ink-70)',
        'forest' => 'var(--color-forest)',
        'rust' => 'var(--color-rust)',
        'hairline' => 'var(--color-hairline)',
    ];

    $normalised = [];

    foreach ($rows as $row) {
        $normalised[] = [
            'label' => (string) ($row['label'] ?? ''),
            'value' => (int) ($row['value'] ?? 0),
            'percent' => array_key_exists('percent', $row) && $row['percent'] !== null ? (float) $row['percent'] : null,
            'over' => (bool) ($row['over'] ?? false),
            'tone' => (string) ($row['tone'] ?? 'ink'),
        ];
    }

    usort($normalised, static function (array $a, array $b): int {
        return [$b['value'], $a['label']] <=> [$a['value'], $b['label']];
    });

    $axisMax = $max === null
        ? max(array_map(static fn (array $row): int => $row['value'], $normalised) ?: [0])
        : (float) $max;

    if ($axisMax <= 0) {
        $axisMax = 1.0;
    }
@endphp

<figure {{ $rest->merge(['class' => 'flex flex-col gap-6']) }}>
    @if ($normalised === [])
        <p class="text-ink-70">Belum ada data</p>
    @else
        <div role="img" aria-label="{{ $ariaLabel }}" class="flex flex-col gap-5">
            <ul class="flex flex-col gap-4">
                @foreach ($normalised as $row)
                    @php
                        $tone = $row['over'] ? 'rust' : $row['tone'];
                        $color = $colors[$tone] ?? $colors['ink'];
                        $length = $row['percent'] !== null
                            ? $row['percent']
                            : ($row['value'] / $axisMax * 100);
                        $length = max(0.0, min(100.0, (float) $length));
                    @endphp

                    <li class="grid grid-cols-1 items-baseline gap-x-6 gap-y-2 sm:grid-cols-[14rem_1fr_auto] sm:items-center">
                        <span class="text-[15px]">{{ $row['label'] }}</span>

                        <span aria-hidden="true" class="block h-3 w-full" style="background: var(--color-paper)">
                            <span
                                aria-hidden="true"
                                class="block h-full"
                                style="width: {{ number_format($length, 2, '.', '') }}%; background: {{ $color }}"
                            ></span>
                        </span>

                        <span class="text-[15px] tabular-nums text-right">
                            {{ $money($row['value']) }}
                            @if ($row['over'])
                                <span class="ml-2 text-[13px] uppercase tracking-[0.14em]" style="color: var(--color-rust)">Melebihi</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>

            {{-- The shared axis: the zero mark and the maximum the bars scale to. --}}
            <div aria-hidden="true" class="flex justify-between border-t border-hairline pt-2 text-[13px] text-ink-70 tabular-nums">
                <span>{{ $money(0) }}</span>
                <span>{{ $money((int) round($axisMax)) }}</span>
            </div>
        </div>
    @endif

    <details class="text-ink-70">
        <summary class="inline-flex min-h-[44px] cursor-pointer items-center text-[13px] uppercase tracking-[0.14em]">
            Lihat angka
        </summary>

        <table class="mt-2 w-full border-collapse text-left text-sm tabular-nums">
            <caption class="sr-only">{{ $ariaLabel }}</caption>
            <thead>
                <tr class="border-b border-hairline text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    <th scope="col" class="py-2 pr-4 text-left font-normal">Label</th>
                    <th scope="col" class="py-2 text-right font-normal">Nilai</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($normalised as $row)
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">{{ $row['label'] }}</th>
                        <td class="py-2 text-right">{{ $money($row['value']) }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Data</th>
                        <td class="py-2 text-right">Belum ada data</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </details>
</figure>
