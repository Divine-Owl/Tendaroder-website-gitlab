@extends('public.layout')

@section('content')
    {{-- Header: title, subline and the placeholder label
         (concept/pages/blog.md:13, concept/12-seo-content.md:67-84). --}}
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

    {{-- The type filter: a row of caps text with an underline on the active
         item — not pills (concept/pages/gallery.md:60-61, applied here too).
         It filters the list in place, so the state is `aria-pressed` rather
         than `aria-current="page"`: no page is being named. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-10">
        <nav aria-label="Jenis artikel / Article type">
            <ul class="flex flex-wrap gap-x-8 gap-y-2">
                <li>
                    <a href="{{ route('blog.index') }}"
                       aria-pressed="{{ $activeJenis === null ? 'true' : 'false' }}"
                       class="text-[13px] uppercase tracking-[0.14em] {{ $activeJenis === null ? 'underline' : '' }}">
                        {{ tval($english['index.filter.all']) }}
                    </a>
                </li>
                @foreach ($jenisOptions as $option)
                    <li>
                        <a href="{{ route('blog.index', ['jenis_artikel' => $option->value]) }}"
                           aria-pressed="{{ $activeJenis === $option->value ? 'true' : 'false' }}"
                           class="text-[13px] uppercase tracking-[0.14em] {{ $activeJenis === $option->value ? 'underline' : '' }}">
                            {{ tval($option->label()) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </section>

    @if ($articles->isEmpty())
        {{-- The empty state points at the gallery: the documentation is the
             proof when there is no article yet
             (concept/pages/blog.md:92-93). --}}
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval($english['index.empty']) }}
            </p>
            <p class="mt-6">
                <a href="{{ route('gallery.index') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                    {{ tval($english['index.empty.cta']) }}
                </a>
            </p>
        </section>
    @else
        {{-- The featured article: a full-bleed band with the 4:5 photograph
             (concept/11-ui-visual-direction.md:237). --}}
        @if ($featured)
            <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
                <p class="text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['index.featured']) }}
                </p>

                <article class="mt-6 grid gap-8 md:grid-cols-2">
                    <div class="aspect-[4/5] w-full overflow-hidden bg-paper">
                        @include('public.components.media-frame', ['media' => $featured->media, 'ratio' => '4/5', 'alt' => $featured->judul])
                    </div>

                    <div>
                        <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                            <a href="{{ route('blog.show', $featured->slug) }}" class="underline">
                                {{ $featured->judul }}
                            </a>
                        </h2>

                        <p class="mt-3 text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($featured->jenis_artikel?->label()) }}
                            — {{ $tanggal($featured->disetujui_pada ?? $featured->created_at) }}
                        </p>

                        <p class="mt-4 max-w-[68ch] text-base leading-[1.6] text-ink-70">
                            {{ $featured->ringkasan }}
                        </p>
                    </div>
                </article>
            </section>
        @endif

        {{-- The row list: a hairline row with a 4:5 thumbnail, the title, the
             summary, the type and the date — no card grid, no sidebar, no
             archive (concept/12-seo-content.md:178). --}}
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <div>
                @foreach ($list as $article)
                    <article class="grid gap-4 border-t border-hairline py-8 md:grid-cols-[160px_1fr] md:gap-8">
                        <div class="aspect-[4/5] w-full overflow-hidden bg-paper">
                            @include('public.components.media-frame', ['media' => $article->media, 'ratio' => '4/5', 'alt' => $article->judul])
                        </div>

                        <div>
                            <h2 class="text-title leading-[1.1]">
                                <a href="{{ route('blog.show', $article->slug) }}" class="underline">
                                    {{ $article->judul }}
                                </a>
                            </h2>

                            <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
                                {{ tval($article->jenis_artikel?->label()) }}
                                — {{ $tanggal($article->disetujui_pada ?? $article->created_at) }}
                            </p>

                            <p class="mt-3 max-w-[68ch] text-base leading-[1.6] text-ink-70">
                                {{ $article->ringkasan }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($articles->hasPages())
                <nav aria-label="Navigasi halaman / Pagination" class="mt-12 flex justify-center gap-4">
                    @if ($articles->onFirstPage())
                        <span class="text-[13px] uppercase tracking-[0.14em]">←</span>
                    @else
                        <a href="{{ $articles->previousPageUrl() }}"
                           aria-label="Halaman sebelumnya / Previous page"
                           class="text-[13px] uppercase tracking-[0.14em] underline">←</a>
                    @endif

                    <span class="text-[13px] uppercase tracking-[0.14em] tabular-nums">
                        {{ $articles->currentPage() }} / {{ $articles->lastPage() }}
                    </span>

                    @if ($articles->hasMorePages())
                        <a href="{{ $articles->nextPageUrl() }}"
                           aria-label="Halaman berikutnya / Next page"
                           class="text-[13px] uppercase tracking-[0.14em] underline">→</a>
                    @else
                        <span class="text-[13px] uppercase tracking-[0.14em]">→</span>
                    @endif
                </nav>
            @endif
        </section>
    @endif
@endsection
