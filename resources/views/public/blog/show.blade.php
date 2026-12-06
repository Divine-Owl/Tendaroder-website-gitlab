@extends('public.layout')

@section('content')
    {{-- The magazine header: the title in the display role at 48px, the type,
         the date, the author and the approval label
         (concept/pages/blog.md:29-33, concept/11-ui-visual-direction.md:238). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display max-w-[20ch] text-section leading-[1.02] tracking-[-0.02em] md:text-statement">
            {{ $article->judul }}
        </h1>

        <p class="mt-4 text-[13px] uppercase tracking-[0.14em]">
            {{ tval($article->jenis_artikel?->label()) }}
            — {{ $tanggal($article->disetujui_pada ?? $article->created_at) }}
        </p>

        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
            {{ tval($english['show.author']) }}: {{ $article->penulis?->nama ?? '—' }}
            — {{ tval($article->status->label()) }}
        </p>
    </section>

    {{-- The hero image with its own alt (concept/pages/blog.md:33). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="aspect-[3/2] w-full overflow-hidden bg-paper">
            @include('public.components.media-frame', ['media' => $article->media, 'ratio' => '3/2', 'alt' => $article->judul])
        </div>
    </section>

    {{-- The body at 68ch, Indonesian first and the English line below
         (concept/11-ui-visual-direction.md:238). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="max-w-[68ch]">
            @if ($article->ringkasan)
                <p class="text-lead leading-[1.6]">{{ $article->ringkasan }}</p>
            @endif

            @if ($article->isi)
                <div class="mt-6 space-y-4 text-base leading-[1.7]">
                    @foreach (preg_split('/\n\s*\n/', $article->isi) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- A case study carries the recorded event: its facts, its items and its
         album (concept/pages/blog.md:35-37, concept/12-seo-content.md:75). --}}
    @if ($event)
        <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
            <div class="max-w-[68ch]">
                <h2 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
                    {{ tval($english['show.case_study.title']) }}
                </h2>

                <dl class="mt-6">
                    <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                        <dt class="text-[13px] uppercase tracking-[0.14em]">{{ tval($english['show.facts.name']) }}</dt>
                        <dd class="text-[17px]">{{ $event->nama_event }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                        <dt class="text-[13px] uppercase tracking-[0.14em]">{{ tval($english['show.facts.location']) }}</dt>
                        <dd class="text-[17px]">{{ $event->lokasi }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                        <dt class="text-[13px] uppercase tracking-[0.14em]">{{ tval($english['show.facts.date']) }}</dt>
                        <dd class="text-[17px] tabular-nums">{{ $tanggal($event->tanggal_event) }}</dd>
                    </div>
                </dl>

                @if ($items !== null && $items->isNotEmpty())
                    <h3 class="mt-10 text-title leading-[1.1]">
                        {{ tval($english['show.case_study.items']) }}
                    </h3>
                    <ul class="mt-4">
                        @foreach ($items as $item)
                            <li class="border-t border-hairline py-2 text-base">
                                {{ $item['nama'] }}
                                @if ($item['jumlah'] > 0)
                                    — {{ $item['jumlah'] }} {{ tval($english['show.unit']) }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($album)
                    <p class="mt-8">
                        <a href="{{ route('gallery.show', $album->id) }}"
                           class="text-[13px] uppercase tracking-[0.14em] underline">
                            {{ tval($english['show.case_study.album']) }} →
                        </a>
                    </p>
                @endif
            </div>
        </section>
    @endif

    {{-- The end call: the booking route and the WhatsApp line — the two ways
         a reader turns an article into an inquiry
         (concept/pages/blog.md:38-40). --}}
    <section class="bg-paper">
        <div class="mx-auto w-full max-w-7xl px-6 py-20 md:py-32">
            <p class="max-w-[20ch] text-section-sm leading-[1.05] tracking-[-0.02em] md:text-statement">
                {{ tval($english['show.cta.title']) }}
            </p>
            <p class="mt-3 max-w-[68ch] text-base text-ink-70">
                {{ tval($english['show.cta.body']) }}
            </p>

            <div class="mt-10 flex flex-wrap items-center gap-4">
                <a href="{{ route('booking') }}" class="bg-ink inline-flex items-center min-h-[44px] px-6 py-3 text-[13px] uppercase tracking-[0.14em] text-ivory">
                    {{ tval($english['show.cta.booking']) }}
                </a>

                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" class="border border-ink inline-flex items-center min-h-[44px] px-6 py-3 text-[13px] uppercase tracking-[0.14em] text-ink">
                        {{ tval($english['show.cta.whatsapp']) }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Two or three related articles. --}}
    @if ($related->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
            <h2 class="text-title leading-[1.1]">{{ tval($english['show.related']) }}</h2>

            <div class="mt-6">
                @foreach ($related as $item)
                    <article class="border-t border-hairline py-4">
                        <a href="{{ route('blog.show', $item->slug) }}" class="text-[17px] underline">
                            {{ $item->judul }}
                        </a>
                        <p class="mt-1 text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($item->jenis_artikel?->label()) }}
                        </p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
