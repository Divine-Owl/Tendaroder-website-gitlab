{{-- The quote rail (concept/11-ui-visual-direction.md:152-171, amendment A4).

     One quote per view, chosen by `?quote=`, with two hairline links and a
     zero-padded counter. The rail is a URL state, not a script: there is no
     auto-advance, no crossfade, and no client-side behaviour to keep in
     step with the markup.

     The labels come from the including page's copy map, so the house's
     bilingual discipline holds for the rail as well — the rail is included
     from the home page and reads the same `$english` array. --}}
@if ($testimonials->isNotEmpty())
    @php
        $total = $testimonials->count();
        $active = $quoteIndex;
        $quote = $testimonials->get($active - 1);
        $previous = max(1, $active - 1);
        $next = min($total, $active + 1);
    @endphp

    <div class="quote-rail mx-auto w-full max-w-7xl px-6">
        <blockquote>
            <p class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-statement">
                {{ $quote->kutipan }}
            </p>
            <footer class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                {{ $quote->pemberi }} — {{ $quote->konteks }}
            </footer>
        </blockquote>

        <div class="mt-10 flex flex-wrap items-center gap-8 border-t border-hairline pt-6">
            <x-button href="{{ route('home', ['quote' => $previous]) }}" variant="text" icon>
                {{ $english['quote.previous']['id'] }} / {{ $english['quote.previous']['en'] }}
            </x-button>

            <span class="text-[13px] tabular-nums">{{ sprintf('%02d / %02d', $active, $total) }}</span>

            <x-button href="{{ route('home', ['quote' => $next]) }}" variant="text" icon>
                {{ $english['quote.next']['id'] }} / {{ $english['quote.next']['en'] }}
            </x-button>
        </div>
    </div>

    {{-- A soft 600ms settle when the quote changes (?quote=N is a URL state,
         server-rendered, so this is a fade-in on each render, not a JS
         crossfade). Reduced-motion disables it. --}}
    <style>
        @keyframes quote-in {
            from { opacity: 0; }
        }

        .quote-rail blockquote {
            animation: quote-in 600ms ease-out;
        }

        @media (prefers-reduced-motion: reduce) {
            .quote-rail blockquote {
                animation: none;
            }
        }
    </style>
@endif
