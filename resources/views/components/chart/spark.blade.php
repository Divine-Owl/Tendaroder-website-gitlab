{{-- Twelve discrete monthly bars — the trend, drawn as months, not a line.

     A line would imply a continuous function between two months, and money is
     counted per month: twelve bars on a shared baseline say that honestly.
     A month with no spend is drawn as a tick on the baseline, never as a
     floating dash, so "no money this month" reads as a value rather than as a
     missing point.

     Server-rendered, no JavaScript, no entrance animation. The plot is one
     `role="img"` with its own label; the month amounts live in the
     `Lihat angka` disclosure.

     Props:
       - `values`  array<string, int> keyed `Y-m`, oldest first (the shape
                   `App\Dashboard\Metrics::spendByMonth()` returns)
       - `format`  `rupiah` (default) | `raw` | `masked` — how the amounts
                   print. `masked` is the review mode's form (`Rp ••••••`): the
                   bars keep their heights, the figures leave the markup
       - `label`   the accessible name; an `aria-label` attribute wins

     Month labels are the three-letter Indonesian short forms; the map is the
     same one `App\Support\Tanggal::bulan()` carries, shortened here because a
     chart axis is a label, not a date. --}}

@props([
    'values' => [],
    'format' => 'rupiah',
    'label' => 'Belanja per bulan',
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

    // Januari → Jan, and so on: the axis cannot carry twelve full month names.
    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $points = [];

    foreach ($values as $key => $amount) {
        $amount = (int) $amount;
        $month = (int) substr((string) $key, 5, 2);

        $points[] = [
            'key' => (string) $key,
            'label' => $shortMonths[$month] ?? (string) $key,
            'year' => (string) substr((string) $key, 0, 4),
            'value' => $amount,
        ];
    }

    $peak = max(array_map(static fn (array $point): int => $point['value'], $points) ?: [0]);
@endphp

<figure {{ $rest->merge(['class' => 'flex flex-col gap-5']) }}>
    @if ($points === [])
        <p class="text-ink-70">Belum ada data</p>
    @else
        <div role="img" aria-label="{{ $ariaLabel }}" class="flex flex-col gap-3">
            {{-- The plot: twelve equal columns sharing one baseline. --}}
            <div aria-hidden="true" class="flex h-32 items-end justify-between gap-1 border-b border-hairline">
                @foreach ($points as $point)
                    @php
                        $height = $peak > 0 ? $point['value'] / $peak * 100 : 0.0;
                    @endphp

                    <span class="flex h-full w-full items-end justify-center">
                        @if ($point['value'] === 0)
                            {{-- The zero month: a tick on the baseline, not a floating dash. --}}
                            <span class="block w-full" style="height: 2px; background: var(--color-hairline)"></span>
                        @else
                            <span
                                class="block w-full"
                                style="height: max(2px, {{ number_format($height, 2, '.', '') }}%); background: var(--color-ink)"
                            ></span>
                        @endif
                    </span>
                @endforeach
            </div>

            {{-- The month axis, under its own column. --}}
            <div aria-hidden="true" class="flex justify-between gap-1 text-[13px] text-ink-70">
                @foreach ($points as $point)
                    <span class="w-full text-center">{{ $point['label'] }}</span>
                @endforeach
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
                    <th scope="col" class="py-2 pr-4 text-left font-normal">Bulan</th>
                    <th scope="col" class="py-2 text-right font-normal">Belanja</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($points as $point)
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">
                            {{ $point['label'] }} {{ $point['year'] }}
                        </th>
                        <td class="py-2 text-right">{{ $money($point['value']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
