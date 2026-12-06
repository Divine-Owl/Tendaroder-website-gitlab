@extends('public.layout')

@section('content')
    {{-- Header: the title in the display role and the subline
         (concept/pages/areas.md:21). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['index.title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['index.subline']) }}
        </p>
        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
            {{ tval($english['index.placeholder']) }}
        </p>
    </section>

    {{-- The region map: the approved areas under their region heading. An
         approved area whose own region is not published is still an area, so
         it joins the map under the neutral heading rather than disappearing
         (concept/pages/areas.md:21-27). --}}
    @php
        $sections = $groups->all();

        if ($orphans->isNotEmpty()) {
            $sections[] = ['title' => tval($english['index.ungrouped']), 'areas' => $orphans];
        }
    @endphp

    @if (count($sections) === 0)
        {{-- The empty state: the bilingual sentence, and nothing else. The
             contact path below it is the way out
             (concept/pages/areas.md:109-110). --}}
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval($english['index.empty']) }}
            </p>
        </section>
    @else
        {{-- The area list: a two-column hairline table — the area name in
             small caps and one line of context. No per-area photo card
             (concept/pages/areas.md:119-120,
             concept/11-ui-visual-direction.md:250). --}}
        @foreach ($sections as $section)
            <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
                <h2 class="text-title leading-[1.1]">{{ $section['title'] }}</h2>

                <div class="mt-6">
                    @foreach ($section['areas'] as $area)
                        <div class="grid gap-2 border-t border-hairline py-6 md:grid-cols-2 md:gap-8">
                            <p class="text-[13px] uppercase tracking-[0.14em]">
                                <a href="{{ route('areas.show', $area->slug) }}" class="underline">{{ $area->judul }}</a>
                            </p>
                            <p class="max-w-[68ch] text-base leading-[1.6] text-ink-70">
                                {{ $area->ringkasan }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    {{-- The contact band: "Area Anda tidak tercantum? Tanyakan ketersediaan"
         -> /contact (concept/pages/areas.md:28-29). This is the page's only
         tonal wash (concept/11-ui-visual-direction.md:173-193). --}}
    <section class="bg-paper">
        <div class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            <p class="max-w-[20ch] text-section-sm leading-[1.05] tracking-[-0.02em] md:text-statement">
                {{ tval($english['index.cta.title']) }}
            </p>
            <p class="mt-3 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['index.cta.body']) }}
            </p>

            <p class="mt-8">
                <a href="{{ route('contact') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                    {{ tval($english['index.cta.link']) }}
                </a>
            </p>
        </div>
    </section>
@endsection
