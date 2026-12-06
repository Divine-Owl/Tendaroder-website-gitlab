@extends('public.layout')

@section('content')
    {{-- Header: title, subline and the placeholder label
         (concept/pages/testimonials.md:12). The quotes are placeholders until
         the real ones are approved, so the label says so. --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
            {{ tval($english['placeholder']) }}
        </p>
    </section>

    {{-- The single-column list — not a card grid: the quote in the display
         role, the name and the context in small caps, a hairline between the
         quotes (concept/pages/testimonials.md:27-28,
         concept/11-ui-visual-direction.md:230). No decorative quote marks, no
         coloured stars, no avatars. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        @if ($testimonials->isEmpty())
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval($english['empty']) }}
            </p>
        @else
            <div>
                @foreach ($testimonials as $testimonial)
                    <figure class="border-t border-hairline py-10 first:border-t-0 first:pt-0">
                        <blockquote class="font-display max-w-[68ch] text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                            {{ $testimonial->kutipan }}
                        </blockquote>
                        <figcaption class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                            {{ $testimonial->pemberi }}@if ($testimonial->konteks), {{ $testimonial->konteks }}@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </section>

    {{-- A small, calm invitation below the list: visitors who read the
         reviews are the ones most likely to leave one of their own. The link
         is the business's Google Maps listing, opened in a new tab. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-10">
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval(['id' => 'Punya pengalaman dengan kami? Tulis ulasan di Google.', 'en' => 'Worked with us? Leave a review on Google.']) }}
            </p>
            <a
                href="https://www.google.com/maps/place/PT+TENDA+RODER+INDONESIA"
                target="_blank"
                rel="noopener"
                class="mt-4 inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >
                {{ tval(['id' => 'Tulis ulasan', 'en' => 'Leave a review']) }}
            </a>
        </div>
    </section>
@endsection
