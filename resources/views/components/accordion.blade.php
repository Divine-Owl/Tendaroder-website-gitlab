{{-- Native <details>/<summary> disclosure (concept/11-ui-visual-direction.md:
     keyboard operable by construction, a hairline row, a small-caps label, and
     a +/− indicator drawn from bordered bars that rotates/fades on open).

     Usage:
         <x-accordion :title-id="$entry['question']['id']" :title-en="$entry['question']['en']">
             …panel content…
         </x-accordion>

     Props:
       - title-id: Indonesian label (small caps)
       - title-en: English label, appended after " / " when present
       - title:    optional single label that replaces the title-id/EN pair
       - open:     bool, defaults false — starts the disclosure open
     The wrapper is a native <details>, so it is keyboard-operable by
     construction and every transition is motion-safe: (reduced-motion safe). --}}
@props([
    'titleId' => null,
    'titleEn' => null,
    'title' => null,
    'open' => false,
])

<details {{ $attributes->merge(['class' => 'group border-t border-hairline']) }} @if ($open) open @endif>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-8 text-left [&::-webkit-details-marker]:hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
        <span class="text-[13px] uppercase tracking-[0.14em]">
            {{ $title ?? trim(($titleId ?? '') . ($titleEn !== null ? ' / '.$titleEn : '')) }}
        </span>

        @php $indicatorClass = 'block border-ink motion-safe:transition-transform motion-safe:duration-200 group-open:rotate-90'; @endphp
        <span aria-hidden="true" class="relative block h-4 w-4 shrink-0">
            <span class="absolute inset-x-0 top-1/2 block h-0 border-t-2 {{ $indicatorClass }}"></span>
            <span class="absolute inset-y-0 left-1/2 block w-0 border-l-2 border-ink motion-safe:transition-opacity motion-safe:duration-200 group-open:opacity-0"></span>
        </span>
    </summary>

    <div class="pt-4 pb-8">
        {{ $slot }}
    </div>
</details>
