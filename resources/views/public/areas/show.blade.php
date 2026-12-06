@extends('public.layout')

@section('content')
    {{-- The title in the display role: "Sewa Tenda Roder <Area>"
         (concept/pages/areas.md:42, concept/11-ui-visual-direction.md:251).

         The phone number never sits in a heading, a title or the meta block —
         only in the WhatsApp button below
         (concept/pages/areas.md:87-88, concept/12-seo-content.md:176). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display max-w-[20ch] text-section leading-[1.02] tracking-[-0.02em] md:text-statement">
            {{ tval($english['show.title']) }} {{ $area->judul }}
        </h1>
    </section>

    {{-- The intro at 68ch: the local context the approved body carries
         (concept/pages/areas.md:44-45, concept/11-ui-visual-direction.md:251). --}}
    @if ($intro !== '')
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <div class="max-w-[68ch] space-y-4 text-base leading-[1.7]">
                @foreach (preg_split('/\n\s*\n/', $intro) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </section>
    @endif

    {{-- The establishing photograph, when the Media Library carries one. The
         photograph is optional (concept/pages/areas.md:121), so the page does
         not open a frame that would only ever say there is no photograph. --}}
    @if ($area->media)
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <div class="aspect-[3/2] w-full overflow-hidden bg-paper">
                @include('public.components.media-frame', ['media' => $area->media, 'ratio' => '3/2'])
            </div>
        </section>
    @endif

    {{-- The core services: a compact summary of the catalogue, and the two
         internal links every area page carries
         (concept/pages/areas.md:46, concept/12-seo-content.md:56). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <h2 class="text-title leading-[1.1]">{{ tval($english['show.services.title']) }}</h2>

        <ul class="mt-6 max-w-[68ch]">
            @foreach ($services as $service)
                <li class="border-t border-hairline py-3">
                    <p class="text-[17px] leading-[1.6]">{{ tval($service) }}</p>
                </li>
            @endforeach
        </ul>

        <div class="mt-8 flex flex-wrap gap-x-8 gap-y-2">
            <a href="{{ route('catalogue.index') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                {{ tval($english['show.services.link']) }}
            </a>
            <a href="{{ route('gallery.index') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                {{ tval($english['show.gallery.link']) }}
            </a>
        </div>
    </section>

    {{-- The district coverage: the bullet lines of the approved body, in two
         columns of small text (concept/pages/areas.md:47-48,
         concept/11-ui-visual-direction.md:251). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <h2 class="text-title leading-[1.1]">{{ tval($english['show.districts.title']) }}</h2>

        @if ($districts === [])
            <p class="mt-4 max-w-[68ch] text-base text-ink-70">{{ tval($english['show.districts.empty']) }}</p>
        @else
            <ul class="mt-4 grid gap-x-8 gap-y-1 md:grid-cols-2">
                @foreach ($districts as $district)
                    <li class="text-[15px] leading-[1.6]">{{ $district }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- The FAQ: the question in small caps, the answer in body text, a
         hairline between the pairs (concept/pages/areas.md:49-50,
         concept/11-ui-visual-direction.md:251). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <h2 class="text-title leading-[1.1]">{{ tval($english['show.faq.title']) }}</h2>

        <div class="mt-6 max-w-[68ch]">
            @foreach ($faq as $entry)
                <x-accordion :title="tval($entry['question'])">
                    <p class="text-[17px] leading-[1.6]">{{ tval($entry['answer']) }}</p>
                </x-accordion>
            @endforeach
        </div>
    </section>

    {{-- The one WhatsApp call to action: the prefilled message names the
         area and the area travels as the campaign parameter. This is the
         page's only primary button and its only tonal wash
         (concept/pages/areas.md:51, concept/11-ui-visual-direction.md:251). --}}
    <section class="bg-paper">
        <div class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            @if ($whatsappUrl)
                <p>
                    <a href="{{ $whatsappUrl }}" class="bg-ink inline-flex items-center min-h-[44px] px-6 py-3 text-[13px] uppercase tracking-[0.14em] text-ivory">
                        {{ tval($english['show.cta.whatsapp']) }}
                    </a>
                </p>
            @endif
        </div>
    </section>

    {{-- The neighbouring areas: two or three internal links
         (concept/pages/areas.md:52, concept/12-seo-content.md:56). --}}
    @if ($neighbours->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
            <h2 class="text-title leading-[1.1]">{{ tval($english['show.neighbours']) }}</h2>

            <ul class="mt-6">
                @foreach ($neighbours as $neighbour)
                    <li class="border-t border-hairline py-2">
                        <a href="{{ route('areas.show', $neighbour->slug) }}" class="text-[17px] underline">
                            {{ $neighbour->judul }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
