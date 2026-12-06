{{-- One horizontal meter: how much of a plan is used.

     Server-rendered, no JavaScript, no entrance animation — motion is
     therefore trivially reduced-motion compliant. The bar is exposed as a
     single `role="img"` with its own label, and the exact figures live in the
     `Lihat angka` disclosure beneath it, so nothing is conveyed by the length
     of a coloured bar alone (concept/11-ui-visual-direction.md:263-265).

     A `null` percent is the honest empty state — "no plan" is a different
     sentence from "0% used", so the meter renders the sentence, never a
     zero-length bar that would read as a real figure.

     Props:
       - `percent`  float|int|null — the share of the plan used
       - `value`    int|null — the realised amount
       - `total`    int|null — the planned amount
       - `over`     bool — the spend passed the plan (clamped bar, `Melebihi`)
       - `format`   `rupiah` (default) | `raw` | `masked` — how `value`/`total`
                    print. `masked` is the review mode's form (`Rp ••••••`): the
                    amounts still set nothing on the bar — the percentage does —
                    so the chart keeps its shape with no figure in the markup
       - `label`    the accessible name; `aria-label` passed as an attribute
                    wins, so two meters on one screen stay distinguishable

     Colours come from the locked tokens through `var(--color-*)`: ink for the
     bar, rust for the overrun, paper for the empty track. --}}

@props([
    'percent' => null,
    'value' => null,
    'total' => null,
    'over' => false,
    'format' => 'rupiah',
    'label' => 'Pemakaian anggaran',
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

    $share = $percent === null ? null : (float) $percent;

    // The bar is clamped: a 140% overrun may not paint outside its track. The
    // overrun is carried by the words and the tone, never by a longer bar.
    $width = $share === null ? 0.0 : max(0.0, min(100.0, $share));

    // `85%` for a whole value, `85,3%` otherwise — the house's percentage.
    $printed = $share === null
        ? null
        : rtrim(rtrim(number_format($share, 1, ',', ''), '0'), ',').'%';

    $over = (bool) $over || ($share !== null && $share > 100);
    $barColor = $over ? 'var(--color-rust)' : 'var(--color-ink)';
@endphp

<figure {{ $rest->merge(['class' => 'flex flex-col gap-3']) }}>
    @if ($share === null)
        <div role="img" aria-label="{{ $ariaLabel }}" class="flex flex-col gap-2">
            <span class="dash-eyebrow">{{ $ariaLabel }}</span>
            <p class="text-ink-70">Belum ada rencana</p>
            <span aria-hidden="true" class="block h-px w-full bg-hairline"></span>
        </div>
    @else
        <div role="img" aria-label="{{ $ariaLabel }}" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                <span class="dash-eyebrow">{{ $ariaLabel }}</span>
                <span class="font-display text-[28px] leading-none tabular-nums" style="color: {{ $barColor }}">
                    {{ $printed }}
                </span>
            </div>

            <span aria-hidden="true" class="block h-3 w-full" style="background: var(--color-paper)">
                <span
                    aria-hidden="true"
                    class="block h-full"
                    style="width: {{ number_format($width, 2, '.', '') }}%; background: {{ $barColor }}"
                ></span>
            </span>

            {{-- The shared axis: the three marks the reader can anchor to. --}}
            <span aria-hidden="true" class="flex justify-between text-[13px] text-ink-70 tabular-nums">
                <span>0%</span>
                <span>50%</span>
                <span>100%</span>
            </span>

            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 text-[13px] text-ink-70">
                @if ($value !== null || $total !== null)
                    <span class="tabular-nums">{{ $money($value) }} dari {{ $money($total) }}</span>
                @endif

                @if ($over)
                    {{-- Colour is never the only signal: the overrun always reads. --}}
                    <span class="uppercase tracking-[0.14em]" style="color: var(--color-rust)">Melebihi</span>
                @endif
            </div>
        </div>
    @endif

    <details class="text-ink-70">
        <summary class="inline-flex min-h-[44px] cursor-pointer items-center text-[13px] uppercase tracking-[0.14em]">
            Lihat angka
        </summary>

        <table class="mt-2 w-full border-collapse text-left text-sm tabular-nums">
            <caption class="sr-only">{{ $ariaLabel }}</caption>
            <tbody>
                <tr class="border-t border-hairline">
                    <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Realisasi</th>
                    <td class="py-2 text-right">{{ $money($value) }}</td>
                </tr>
                <tr class="border-t border-hairline">
                    <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Anggaran</th>
                    <td class="py-2 text-right">{{ $money($total) }}</td>
                </tr>
                <tr class="border-t border-hairline">
                    <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Terpakai</th>
                    <td class="py-2 text-right">{{ $printed ?? 'Belum ada rencana' }}</td>
                </tr>
                @if ($over)
                    <tr class="border-t border-hairline">
                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">Keadaan</th>
                        <td class="py-2 text-right">Melebihi</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </details>
</figure>
