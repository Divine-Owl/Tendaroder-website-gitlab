@extends('public.layout')

@section('content')
    {{-- Header (concept/pages/gallery.md:20). --}}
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

    {{-- The event-type filter: a row of caps text with an underline on the
         active item — not pills (concept/pages/gallery.md:60-61). A filter is
         a toggle over the list, not a destination, so the state is
         `aria-pressed`, never `aria-current="page"`. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-8">
        <nav aria-label="Filter jenis acara / Event type filter" class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ route('gallery.index') }}"
               data-fragment-link
               data-fragment-target="#gallery-grid"
               aria-pressed="{{ $activeJenis === null ? 'true' : 'false' }}"
               @class([
                   'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em]',
                   'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                   $activeJenis === null ? 'font-semibold underline decoration-2 underline-offset-4' : 'hover:underline focus-visible:underline',
               ])>
                {{ tval($english['index.filter.all']) }}
            </a>
            @foreach ($jenisOptions as $option)
                <a href="{{ route('gallery.index', ['jenis' => $option->value]) }}"
                   data-fragment-link
                   data-fragment-target="#gallery-grid"
                   aria-pressed="{{ $activeJenis === $option->value ? 'true' : 'false' }}"
                   @class([
                       'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em]',
                       'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                       $activeJenis === $option->value ? 'font-semibold underline decoration-2 underline-offset-4' : 'hover:underline focus-visible:underline',
                   ])>
                    {{ tval($option->label()) }}
                </a>
            @endforeach
        </nav>
    </section>

    {{-- Album grid (concept/pages/gallery.md:67-68, 80). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        {{-- #gallery-grid is the fragment target: the filter links swap only
             this container in place (JS helper in resources/js/app.js). --}}
        <div id="gallery-grid">
            @include('public.gallery._albums', [
                'albums' => $albums,
                'english' => $english,
                'activeJenis' => $activeJenis,
                'locale' => $locale,
            ])
        </div>
    </section>
@endsection
