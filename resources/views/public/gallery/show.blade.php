@extends('public.layout')

@section('content')
    {{-- Back link --}}
    <div class="mx-auto w-full max-w-7xl px-6 py-8">
        <a href="{{ route('gallery.index') }}"
           class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
            {{ tval($english['show.back']) }}
        </a>
    </div>

    {{-- Album plate header: name, type, date, location
         (concept/pages/gallery.md:28). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ $album->namaTampil() }}
        </h1>

        <p class="mt-3 text-[13px] uppercase tracking-[0.14em]">
            {{ $album->jenisTampil() ? tval($album->jenisTampil()->label()) : '' }}
            @if ($album->tanggalTampil())
                — {{ $tanggal($album->tanggalTampil()) }}
            @endif
        </p>

        @if ($album->lokasiTampil())
            <p class="mt-1 text-[13px] uppercase tracking-[0.14em]">
                {{ $album->lokasiTampil() }}
            </p>
        @endif

        {{-- Items list: for a recorded event reads the Kebutuhan_Event names
             and quantities; for a stand-alone album prints its typed caption
             (concept/pages/gallery.md:29-32). --}}
        @if ($items !== null)
            <div class="mt-10 border-t border-hairline pt-8">
                <h2 class="text-title leading-[1.1]">{{ tval($english['show.items.title']) }}</h2>
                <p class="mt-1 text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['show.items.recorded']) }}
                </p>

                <ul class="mt-4 space-y-2">
                    @foreach ($items as $item)
                        <li class="text-base">
                            <p>
                                {{ $item['nama'] }}
                                @if ($item['jumlah'] > 0)
                                    — {{ $item['jumlah'] }} {{ tval($english['show.unit']) }}
                                @endif
                            </p>
                            @if ($item['vendor']->isNotEmpty())
                                <p class="mt-1 text-[13px] text-ink-70">
                                    {{ $item['vendor']->join(', ') }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @elseif ($itemsStandalone)
            <div class="mt-10 border-t border-hairline pt-8">
                <p class="text-base text-ink-70">{{ tval($english['show.items.standalone']) }}</p>
                @if ($album->keterangan)
                    <p class="mt-2 text-base">{{ $album->keterangan }}</p>
                @endif
            </div>
        @endif

        {{-- Case study link when an approved article carries this album's event
             (concept/pages/gallery.md:34). --}}
        @if ($caseStudy)
            <p class="mt-8">
                <a href="{{ route('blog.show', $caseStudy->slug) }}"
                   class="text-[13px] uppercase tracking-[0.14em] underline">
                    {{ tval($english['show.case_study']) }} →
                </a>
            </p>
        @endif
    </section>

    {{-- Media grid (concept/pages/gallery.md:33, 64, 80). Each thumbnail is
         the anchor that opens its own panel: the lightbox is a CSS :target
         overlay, not a script. --}}
    <section id="gallery" class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        @if ($frames->isEmpty())
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval($english['show.empty']) }}
            </p>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($frames as $frame)
                    <figure>
                        @if ($frame->media)
                            {{-- The picture is the whole link, so the anchor
                                 carries the name (the thumbnail's own alt is
                                 the fallback subject: the frame caption). --}}
                            <a href="#media-{{ $frame->id }}" class="block"
                               aria-label="{{ tval(['id' => 'Lihat foto', 'en' => 'View photo']) }} {{ $loop->iteration }}{{ $frame->keterangan ? ' — '.$frame->keterangan : '' }}">
                                @include('public.components.media-frame', [
                                    'media' => $frame->media,
                                    'ratio' => '3/2',
                                    'alt' => $frame->keterangan ?: $album->namaTampil(),
                                ])
                            </a>
                        @else
                            @include('public.components.media-frame', [
                                'media' => null,
                                'ratio' => '3/2',
                            ])
                        @endif
                    </figure>
                @endforeach
            </div>
        @endif
    </section>

    {{-- The CSS :target lightbox: a fixed overlay on `--ink`, close/prev/next
         anchors and a text counter. No script (concept/pages/gallery.md:63-64,
         ruling above). The `target:` variant reveals the panel when its id is
         the URL's fragment. --}}
    @foreach ($frames as $index => $frame)
        @if ($frame->media)
            <div id="media-{{ $frame->id }}"
                 role="dialog"
                 aria-modal="true"
                 aria-label="{{ $frame->keterangan ?? $english['show.lightbox.close']['id'] }}"
                 tabindex="-1"
                 class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/95 target:flex">
                {{-- Close — back to the grid (concept/pages/gallery.md:33). --}}
                <a href="{{ url()->current() }}#gallery"
                   class="absolute left-6 top-6 inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] text-ivory underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                    {{ tval($english['show.lightbox.close']) }}
                </a>

                {{-- Previous --}}
                @if ($index > 0)
                    <a href="#media-{{ $frames[$index - 1]->id }}"
                       class="absolute left-6 top-1/2 inline-flex min-h-[44px] -translate-y-1/2 items-center text-[13px] uppercase tracking-[0.14em] text-ivory underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                        {{ tval($english['show.lightbox.previous']) }}
                    </a>
                @endif

                {{-- Next --}}
                @if ($index < $frames->count() - 1)
                    <a href="#media-{{ $frames[$index + 1]->id }}"
                       class="absolute right-6 top-1/2 inline-flex min-h-[44px] -translate-y-1/2 items-center text-[13px] uppercase tracking-[0.14em] text-ivory underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                        {{ tval($english['show.lightbox.next']) }}
                    </a>
                @endif

                {{-- The media. The panel renders the media a second time. --}}
                <figure class="flex flex-col items-center gap-2">
                    <img
                        src="{{ $frame->media->url() }}"
                        alt="{{ $frame->media->alt_text ?: ($frame->keterangan ?: $album->namaTampil()) }}"
                        class="lightbox-thumb max-h-[80vh] max-w-[90vw] object-contain"
                    >

                    {{-- Full-resolution copy renders only while this lightbox is
                         targeted (:target), so the large asset is not fetched
                         until it is opened. It is a decorative duplicate of the
                         thumb, so it carries an empty alt and is hidden from
                         assistive technology. --}}
                    <img
                        src="{{ $frame->media->url() }}"
                        alt=""
                        loading="lazy"
                        aria-hidden="true"
                        class="lightbox-full hidden max-h-[80vh] max-w-[90vw] object-contain"
                    >

                </figure>

                {{-- Caption and counter --}}
                <div class="absolute bottom-6 left-1/2 -translate-x-1/2 text-center">
                    @if ($frame->keterangan)
                        <p class="text-[13px] uppercase tracking-[0.14em] text-ivory">
                            {{ $frame->keterangan }}
                        </p>
                    @endif
                    <p class="mt-2 text-[13px] tabular-nums text-ivory/80">
                        {{ sprintf('%02d / %02d', $index + 1, $frames->count()) }}
                    </p>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Lightbox chrome: a soft settle on open, the thumbnail→full-resolution
         swap while targeted, and the keyboard-focus contract. This is a pure
         CSS :target dialog, so the focus "trap" is the native fragment
         navigation plus the close link returning to #gallery (see the summary
         above the loop). Reduced-motion keeps the settle but the swap is a
         display swap, not an animation, so it is unaffected. --}}
    <style>
        @keyframes lightbox-in {
            from { opacity: 0; }
        }

        @media (prefers-reduced-motion: no-preference) {
            [id^="media-"]:target {
                animation: lightbox-in 200ms ease-out;
            }
        }

        /* Only while this lightbox is targeted do we swap the thumbnail for the
           full-resolution copy (already rendered, lazily loaded). */
        [id^="media-"]:target .lightbox-thumb { display: none; }
        [id^="media-"]:target .lightbox-full { display: block; }

        /* Focus contract: while the dialog is targeted and carries keyboard
           focus, the container draws a visible inset ring so the focused
           surface is never invisible (WCAG 2.4.7); the prev/next/close links
           are the interactive controls and keep their own focus-visible
           outline. The decorative image copies carry no outline. */
        [id^="media-"]:target:focus-within {
            outline: 2px solid var(--color-ink);
            outline-offset: -2px;
        }
        [id^="media-"]:target:focus-within .lightbox-thumb,
        [id^="media-"]:target:focus-within .lightbox-full {
            outline: none;
        }
    </style>
@endsection
