@extends('public.layout')

@section('content')
    {{-- 1. The hero — Studio split (design/studio-grid): image 55% left,
         copy 45% right on the sand ground, so the headline and the CTA read
         clearly instead of sitting on a photograph. Primary CTA is a filled
         button; the secondary is a quiet ghost. No slider, no autoplay. --}}
    <section data-section="hero" class="grid lg:grid-cols-[55fr_45fr]">
        <div class="relative min-h-[320px] overflow-hidden bg-paper lg:min-h-[72vh]">
            @if ($hero)
                <img
                    src="{{ $hero->url() }}"
                    alt="{{ $hero->alt_text ?? tval(['id' => 'Foto tenda roder', 'en' => 'A Tenda Roder tent']) }}"
                    fetchpriority="high"
                    class="absolute inset-0 h-full w-full object-cover media-settle"
                >
            @else
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                        {{ tval(['id' => 'Belum ada foto', 'en' => 'No photo yet']) }}
                    </span>
                </div>
            @endif
        </div>

        <div class="flex min-w-0 flex-col justify-center bg-ivory px-6 py-14 md:py-20 lg:px-14">
            <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                {{ tval($english['hero.eyebrow']) }}
            </p>

            <h1 class="hero-rise font-display mt-5 max-w-[18ch] text-balance text-[38px] leading-[1.05] tracking-[-0.02em] text-ink md:text-[52px]">
                {{ tval($english['hero.title']) }}
            </h1>

            <div class="hero-rise hero-rise-late mt-9 flex flex-wrap items-center gap-4">
                <x-button href="{{ route('booking') }}" variant="primary" icon class="!px-8 !py-4 !min-h-[56px] !text-base">
                    {{ tval($english['booking.cta']) }}
                </x-button>

                <x-button href="{{ route('catalogue.index') }}" variant="secondary">
                    {{ tval($english['hero.services']) }}
                </x-button>
            </div>

            <p class="mt-6 max-w-[46ch] text-base leading-relaxed text-ink-70">
                {{ tval($english['hero.bookingNote']) }}
            </p>

            @if ($site['whatsapp'])
                <p class="mt-8 text-[13px] uppercase tracking-[0.14em] text-ink">
                    {{ tval($english['hero.contact']) }} — {{ $site['whatsapp'] }}
                </p>
            @endif
        </div>
    </section>

    {{-- 2. The promotion band — an editorial band without a badge. The whole
         band is left out when no promotion runs. --}}
    @if ($promotions->isNotEmpty())
        <section data-section="promotions" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                {{ tval($english['promotions.title']) }}
            </h2>

            <div class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-3">
                @foreach ($promotions as $promotion)
                    <article class="border-t border-hairline pt-6">
                        <h3 class="text-title leading-[1.1]">{{ $promotion->judul }}</h3>
                        <p class="mt-3 text-[13px] uppercase tracking-[0.14em]">{{ $promotion->potongan }}</p>
                        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
                            {{ $tanggal($promotion->mulai) }} — {{ $tanggal($promotion->selesai) }}
                        </p>
                    </article>
                @endforeach
            </div>

            <p class="mt-10">
                <x-button href="{{ route('promotions.index') }}" variant="text" icon>
                    {{ tval($english['promotions.more']) }}
                </x-button>
            </p>
        </section>
    @endif

    {{-- 3. The catalogue preview — spec plates, not photo cards with a
         floating price (concept/11-ui-visual-direction.md:209-221). --}}
    <section data-section="catalogue" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
        <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['catalogue.title']) }}
        </h2>

        @if ($items->isEmpty())
            <p class="mt-10 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['catalogue.empty']) }}
            </p>
        @else
            <div class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-3">
                @foreach ($items as $item)
                    <article class="border-t border-hairline pt-6">
                        @include('public.components.media-frame', ['media' => $item->media, 'ratio' => '4/5'])

                        <h3 class="mt-5 text-title leading-[1.1]">
                            {{ $item->nama }}
                        </h3>
                        <p class="mt-2 text-base text-ink-70">{{ $item->kapasitas }}</p>

                        <dl class="mt-5">
                            @foreach ($item->packages as $package)
                                <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                                    <dt class="text-[13px] uppercase tracking-[0.14em]">{{ $package->tier }}</dt>
                                    <dd class="text-[15px] tabular-nums">
                                        {{ $rupiah($package->harga) }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
            </div>
        @endif

        <p class="mt-10">
            <x-button href="{{ route('catalogue.index') }}" variant="text" icon>
                {{ tval($english['catalogue.more']) }}
            </x-button>
        </p>
    </section>

    {{-- 4. The tent calculator — the same form and result panel as
         /kalkulator, embedded as a section (public.components.calculator). --}}
    @include('public.components.calculator', [
        'english' => $english,
        'tents' => $tents,
        'headcount' => $headcount,
        'layout' => $layout,
        'selectedTent' => $selectedTent,
        'estimate' => $estimate,
        'bookingUrl' => $bookingUrl,
        'headingLevel' => 'h2',
        'headingTitle' => ['id' => 'Kalkulator', 'en' => 'Calculator'],
        'sectionClass' => 'mx-auto w-full max-w-7xl px-6 py-20 md:py-32',
        'sectionAttrs' => 'data-section="calculator"',
    ])

    {{-- 5. The simplified about band — the intro paragraph and a service tag
          row (concept/pages/home.md:22). --}}
    <section data-section="about" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
        <div class="grid items-center gap-12 lg:grid-cols-2">
            <div>
                <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                    {{ tval($english['about.title']) }}
                </h2>

                <p class="mt-6 max-w-[68ch] text-lead leading-[1.6]">
                    {{ tval($english['about.body']) }}
                </p>

                <ul class="mt-8 flex flex-wrap gap-x-8 gap-y-3">
                    @foreach (['roder', 'sound', 'stage', 'equipment'] as $tag)
                        <li class="text-[13px] uppercase tracking-[0.14em]">{{ tval($english['about.service.'.$tag]) }}</li>
                    @endforeach
                </ul>

                <p class="mt-10">
                    <x-button href="{{ route('about') }}" variant="text" icon>
                        {{ tval($english['about.more']) }}
                    </x-button>
                </p>
            </div>

            <div>
                <span class="brand-logo-lg block" aria-hidden="true">
                    {!! preg_replace('/<svg/', '<svg id="brand-logo-about"', file_get_contents(public_path('img/logo.svg')), 1) !!}
                </span>
            </div>
        </div>
    </section>

    {{-- 5. The trust band — verifiable facts only (Report.md company profile,
          Pamphlet.md service area): never invented logos, never unearned
          social proof (concept/11-ui-visual-direction.md:311-319). --}}
    <section data-section="trusted-by" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
        <div class="border border-hairline p-8">
            <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                {{ tval($english['trusted.title']) }}
            </h2>

            <p class="mt-6 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['trusted.body']) }}
            </p>
        </div>

        <p class="mt-10">
            <x-button href="{{ route('about') }}" variant="text" icon>
                {{ tval($english['trusted.more']) }}
            </x-button>
        </p>
    </section>

    {{-- 6. The capabilities — four columns split by hairlines, no icons and
         no colour (concept/pages/home.md:26). --}}
    <section data-section="capabilities" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
        <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['capabilities.title']) }}
        </h2>

        <div class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-4">
            @foreach (['event', 'vendor', 'budget', 'consultation'] as $capability)
                <div class="border-t border-hairline pt-6">
                    <h3 class="text-[20px] leading-[1.1]">{{ tval($english['capabilities.'.$capability]) }}</h3>
                    <p class="mt-4 text-base leading-[1.6] text-ink-70">
                        {{ tval($english['capabilities.'.$capability.'.body']) }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 7. The quote rail — one quote per view, with the counter and the two
         hairline links. The band is left out when no quote is approved. --}}
    @if ($testimonials->isNotEmpty())
        <section data-section="testimonials" class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                {{ tval($english['testimonials.title']) }}
            </h2>

            <div class="mt-10">
                @include('public.components.quote-rail', ['testimonials' => $testimonials, 'quoteIndex' => $quoteIndex])
            </div>

            <p class="mt-10">
                <x-button href="{{ route('testimonials.index') }}" variant="text" icon>
                    {{ tval($english['testimonials.more']) }}
                </x-button>
            </p>
        </section>
    @endif

    {{-- 8. The booking call — the page's one tonal wash, on `--paper`
         (concept/11-ui-visual-direction.md:173-193). --}}
    <section data-section="booking-cta" class="bg-paper">
        <div class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            <p class="font-display max-w-[24ch] text-section-sm leading-[1.05] tracking-[-0.02em] md:text-statement">
                {{ tval($english['booking.title']) }}
            </p>
            <p class="mt-6 max-w-[68ch] text-lead leading-[1.6]">
                {{ tval($english['booking.body']) }}
            </p>

            <p class="mt-10">
                <x-button href="{{ route('booking') }}" variant="primary" icon>
                    {{ tval($english['booking.cta']) }}
                </x-button>
            </p>
        </div>
    </section>
@endsection
