@extends('public.layout')

@section('content')
    {{-- Header: calm title, the 68ch subline carrying the "contoh harga" note,
         and the placeholder label (concept/pages/catalogue.md:101-104). --}}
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

    {{-- The category tab bar (owner decision 2026-11-09): the catalogue's own
         navigation, read from the active categories in their editorial order.
         "Semua" comes first and is the default, so a retired or unknown slug
         falls back to it rather than 404. Each tab swaps the grid in place;
         the active tab carries `aria-current="page"` and the same treatment as
         the register's other filters (caps text, underline, no pills). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-8">
        <nav aria-label="Kategori katalog / Catalogue category" class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ route('catalogue.index') }}"
               data-fragment-link
               data-fragment-target="#catalogue-grid"
               @if ($activeCategory === null) aria-current="page" @endif
               @class([
                   'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em]',
                   'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                   $activeCategory === null ? 'font-semibold underline decoration-2 underline-offset-4' : 'hover:underline focus-visible:underline',
               ])>
                {{ tval($english['tab.all']) }}
            </a>
            @foreach ($categories as $category)
                @php $tabActive = $activeCategory?->slug === $category->slug; @endphp
                <a href="{{ route('catalogue.index', ['kategori' => $category->slug]) }}"
                   data-fragment-link
                   data-fragment-target="#catalogue-grid"
                   @if ($tabActive) aria-current="page" @endif
                   @class([
                       'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em]',
                       'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                       $tabActive ? 'font-semibold underline decoration-2 underline-offset-4' : 'hover:underline focus-visible:underline',
                   ])>
                    {{ tval($category->label()) }}
                </a>
            @endforeach
        </nav>
    </section>

    {{-- The spec-plate grid region — a fragment (CatalogueController@index)
         swaps this in place, so the container id is the fragment target. --}}
    <div id="catalogue-grid">
        @include('public.catalogue._grid', [
            'items' => $items,
            'english' => $english,
            'activeCategory' => $activeCategory,
            'locale' => app()->getLocale(),
            'rupiah' => $rupiah,
            'tanggal' => $tanggal,
        ])
    </div>

    {{-- The roder sub-specification block: the ten decor models as a
         two-column hairline table, and the sixteen fabric colours as
         caps labels with a small swatch (concept/pages/catalogue.md:38-91). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-16">
            <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                {{ tval($english['roder.title']) }}
            </h2>
            <p class="mt-2 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['roder.subtitle']) }}
            </p>

            {{-- The ten decor models as a two-column hairline table. --}}
            <div class="mt-10 grid gap-x-6 gap-y-0 divide-y divide-hairline md:grid-cols-2 md:divide-y-0">
                @foreach ($roderModels as $model)
                    <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-3">
                        <span class="text-[13px] uppercase tracking-[0.14em]">{{ tval($english['roder.model']) }}</span>
                        <span class="text-base">{{ $model }}</span>
                    </div>
                @endforeach
            </div>

            {{-- The sixteen fabric colours as caps labels with small swatches. --}}
            <div class="mt-10">
                <p class="text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['roder.colour']) }}
                </p>
                <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-3">
                    @foreach ($fabricColours as $colour)
                        <li class="flex items-center gap-2">
                            <span class="h-4 w-4 border border-hairline bg-paper"></span>
                            <span class="text-[13px] uppercase tracking-[0.14em]">{{ $colour }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- The long-term rental row (concept/pages/catalogue.md:73-91). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-16">
            <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                {{ tval($english['longTerm.title']) }}
            </h2>
            <p class="mt-4 max-w-[68ch] text-lead leading-[1.6]">
                {{ tval($english['longTerm.body']) }}
            </p>
        </div>
    </section>
@endsection
