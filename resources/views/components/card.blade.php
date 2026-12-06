{{-- The summary card: a large Didone figure over a caps label, separated by
     a hairline rule — never a shadow, never a radius
     (concept/11-ui-visual-direction.md). The figure is always tabular so a
     row of cards reads as a column of numbers.

     Props:
       - `figure`  the large figure string (font-display 40px tabular)
       - `labelId` Indonesian caps label
       - `labelEn` English label (secondary)
     Optional default slot content renders after the label as the card body.
     Extra attributes merge onto the hairline-bounded panel. --}}

@props([
    'figure' => null,
    'labelId' => null,
    'labelEn' => null,
])

<div {{ $attributes->merge(['class' => 'border-t border-hairline py-6']) }}>
    @if ($figure !== null)
        <p class="font-display text-[40px] tabular-nums">{{ $figure }}</p>
    @endif

    @if ($labelId !== null)
        <p class="mt-4 border-t border-hairline pt-4 block text-[13px] uppercase tracking-[0.14em]">
            {{ $labelId }}
        </p>
    @endif

    @if ($labelEn !== null)
        <p class="mt-1 text-base text-ink-70">{{ $labelEn }}</p>
    @endif

    {{ $slot }}
</div>
