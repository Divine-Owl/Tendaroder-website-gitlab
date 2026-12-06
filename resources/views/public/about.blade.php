@extends('public.layout')

@section('content')
    {{-- The establishing photograph, full-bleed
         (concept/11-ui-visual-direction.md:231). No photograph of the site
         exists yet, so the frame is the labelled placeholder — never a
         picture of an event that was never recorded. --}}
    <section class="bg-ink">
        <div class="aspect-[3/2] w-full overflow-hidden bg-paper">
            @include('public.components.media-frame', ['media' => $establishing, 'ratio' => '3/2'])
        </div>
    </section>

    {{-- Header: title, subline and the placeholder label
         (concept/pages/about.md:13). --}}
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

    {{-- The profile, and the vision and the mission as two numbered columns
         (concept/pages/about.md:14-26, concept/11-ui-visual-direction.md:231). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="grid grid-cols-1 gap-12 md:grid-cols-2">
            <div>
                <h2 class="text-title leading-[1.1]">{{ tval($english['profile.title']) }}</h2>
                <p class="mt-4 max-w-[68ch] text-lead leading-[1.6]">
                    {{ tval($english['profile.body']) }}
                </p>

                {{-- The founding year, written as a quiet fact. --}}
                <p class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['founding']) }}
                </p>

                {{-- Legality and contact: the two links the specification
                     names (concept/pages/about.md:23). --}}
                <div class="mt-8 flex flex-wrap gap-x-8 gap-y-3 border-t border-hairline pt-6">
                    <a href="{{ route('permits') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                        {{ tval($english['legal']) }}
                    </a>
                    <a href="{{ route('contact') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                        {{ tval($english['contact.link']) }}
                    </a>
                    <a href="{{ route('gallery.index') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                        {{ tval($english['gallery.link']) }}
                    </a>
                </div>
            </div>

            <div>
                {{-- The vision and the mission, numbered. --}}
                <div class="grid gap-8">
                    <div class="border-t border-hairline pt-6">
                        <p class="text-[13px] uppercase tracking-[0.14em]">01</p>
                        <h2 class="mt-3 text-title leading-[1.1]">{{ tval($english['vision.title']) }}</h2>
                        <p class="mt-3 max-w-[68ch] text-base leading-[1.6] text-ink-70">
                            {{ tval($english['vision.body']) }}
                        </p>
                    </div>

                    <div class="border-t border-hairline pt-6">
                        <p class="text-[13px] uppercase tracking-[0.14em]">02</p>
                        <h2 class="mt-3 text-title leading-[1.1]">{{ tval($english['mission.title']) }}</h2>
                        <ul class="mt-3 space-y-2">
                            @foreach ($english['mission.items'] as $item)
                                <li class="flex gap-3 text-base leading-[1.6] text-ink-70">
                                    <span aria-hidden="true" class="text-brand-blue">—</span>
                                    <span>{{ tval($item) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- The recent events: the approved albums, six of them
         (concept/pages/about.md:27). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['recent.title']) }}
        </h2>

        @if ($recentAlbums->isEmpty())
            <p class="mt-6 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['recent.empty']) }}
            </p>
        @else
            <div class="mt-8">
                @foreach ($recentAlbums as $album)
                    <a href="{{ route('gallery.show', $album->id) }}"
                       class="flex flex-wrap items-baseline justify-between gap-4 border-t border-hairline py-3">
                        <span class="text-[17px]">{{ $album->namaTampil() }}</span>
                        <span class="text-[13px] uppercase tracking-[0.14em]">
                            {{ $album->jenisTampil() ? tval($album->jenisTampil()->label()) : '' }}
                        </span>
                        <span class="text-[13px] uppercase tracking-[0.14em] tabular-nums">
                            {{ $tanggal($album->tanggalTampil()) }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- The stakeholder block — a labelled band, never an invented logo or
         an invented name (concept/pages/about.md:28, concept/11-ui-visual-direction.md:311-319). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border border-hairline p-8">
            <h2 class="text-title leading-[1.1]">{{ tval($english['trusted.title']) }}</h2>

            <p class="mt-4 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['trusted.body']) }}
            </p>

            <p class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['placeholder']) }}
            </p>
        </div>
    </section>
@endsection
