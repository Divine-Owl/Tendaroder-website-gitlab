<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Media Library' : 'Pustaka Media' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ $locale === 'en' ? 'Skip to content' : 'Lewati ke konten' }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-6xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Media Library' : 'Pustaka Media' }}</h1>
                </div>

                <a href="{{ route('admin.media.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Upload media' : 'Unggah Media' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- The whole filter bar is one GET form: the filters are the
                 grid's state, so they live in the URL and survive a page
                 change as well as a reload. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-48">
                    <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</label>
                    <select
                        id="jenis"
                        name="jenis"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages: the house
                             pairs every Indonesian term with its English
                             counterpart. --}}
                        <option value="">{{ $locale === 'en' ? 'All types' : 'Semua jenis' }}</option>
                        @foreach ($jenisOptions as $option)
                            <option value="{{ $option->value }}" @selected($jenis === $option->value)>{{ $option->label()['id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-48">
                    <label for="label" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label' : 'Label' }}</label>
                    <select
                        id="label"
                        name="label"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ $locale === 'en' ? 'All labels' : 'Semua label' }}</option>
                        <option value="contoh" @selected($label === 'contoh')>{{ $locale === 'en' ? 'Placeholder' : 'Contoh' }}</option>
                        <option value="asli" @selected($label === 'asli')>{{ $locale === 'en' ? 'Proven' : 'Asli' }}</option>
                    </select>
                </div>

                <div class="min-w-48">
                    <label for="folder" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Folder' : 'Folder' }}</label>
                    <select
                        id="folder"
                        name="folder"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ $locale === 'en' ? 'All folders' : 'Semua folder' }}</option>
                        @foreach ($folderOptions as $option)
                            <option value="{{ $option->value }}" @selected($folder === $option->value)>{{ $option->label()['id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    {{-- Back to the whole library: the reset is the only way
                         back from a filter that matched nothing. --}}
                    <a href="{{ route('admin.media.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                    </a>
                </div>
            </form>

            @if ($media->isEmpty())
                @if ($media->currentPage() > $media->lastPage() && $media->total() > 0)
                    {{-- Laravel does not clamp `?page=`: a page past the last
                         yields an empty page although the library still holds
                         media. Saying "no media" there would be a lie, so the
                         screen names the real condition. --}}
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                        <p class="mt-4">
                            <a href="{{ $media->url($media->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Last page' : 'Halaman terakhir' }}
                            </a>
                        </p>
                    </div>
                @elseif ($jenis === null && $label === null && $folder === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No media yet.' : 'Belum ada media.' }}</p>

                        <p class="mt-4 text-base text-ink-70">
                            {{ $locale === 'en' ? 'Upload a JPG, PNG or WebP image, at most 10 MB each.' : 'Unggah gambar JPG, PNG, atau WebP, maksimal 10 MB per gambar.' }}
                        </p>

                        <p class="mt-4">
                            <a href="{{ route('admin.media.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Upload media' : 'Unggah Media' }}
                            </a>
                        </p>
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No media matches these filters.' : 'Tidak ada media yang cocok dengan filter ini.' }}</p>
                        <p class="mt-4">
                            <a href="{{ route('admin.media.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                            </a>
                        </p>
                    </div>
                @endif
            @else
                {{-- The grid: one tile per row, the picture on the `--ink`
                     ground so the photo is not washed out by bright chrome. --}}
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($media as $row)
                        <li class="border border-hairline">
                            {{-- The picture is the whole link, so the anchor
                                 names it. The image itself is decorative: its
                                 alt text is printed as visible text below. --}}
                            <a href="{{ route('admin.media.show', $row) }}" class="block bg-ink p-4"
                               aria-label="{{ $locale === 'en' ? 'View' : 'Lihat' }} {{ $row->nama }}">
                                <img
                                    src="{{ $row->url() }}"
                                    alt=""
                                    class="w-full"
                                    @if ($row->label_contoh) data-placeholder="contoh" @endif
                                >
                            </a>

                            <div class="p-4">
                                <p class="text-[13px]">{{ $row->nama }}</p>
                                <p class="mt-1 text-[13px] text-ink-70">{{ $row->folder->label()['id'] }}</p>

                                {{-- The chip always carries its text: colour is
                                     never the only signal. --}}
                                @if ($row->label_contoh)
                                    <span class="mt-2 inline-block border border-hairline px-2 py-1 text-[13px]">{{ $locale === 'en' ? 'placeholder' : 'contoh' }}</span>
                                @endif

                                @if ($row->alt_text)
                                    <p class="mt-2 text-[13px]">{{ $row->alt_text }}</p>
                                @else
                                    <p class="mt-2 text-[13px] text-rust">{{ $locale === 'en' ? 'The alt text is missing' : 'Alt belum diisi' }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($media->hasPages())
                    {{-- Hand-written on purpose: Laravel's default pagination
                         views are rounded and shadowed, which the locked
                         visual direction forbids. --}}
                    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                        @if ($media->onFirstPage())
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
                        @else
                            <a href="{{ $media->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                            </a>
                        @endif

                        @php
                            // The window: the first and last page always, the
                            // current page with its two neighbours. A long
                            // library must not paint a wall of numbers, and
                            // the same rule is the one the other registers
                            // inherit.
                            $currentPage = $media->currentPage();
                            $lastPage = $media->lastPage();
                            $window = [];

                            for ($page = 1; $page <= $lastPage; $page++) {
                                if ($page === 1 || $page === $lastPage || abs($page - $currentPage) <= 2) {
                                    $window[] = $page;
                                }
                            }
                        @endphp

                        @foreach ($window as $index => $page)
                            @if ($index > 0 && $page > $window[$index - 1] + 1)
                                {{-- Pages were skipped: the ellipsis is the
                                     marker, not a link to one of them. --}}
                                <span aria-hidden="true" class="px-3 py-2 text-[13px] tabular-nums">…</span>
                            @endif

                            @if ($page === $currentPage)
                                {{-- The current page is text, not a link: the
                                     absence of the action is the signal, and
                                     `aria-current` names it for assistive
                                     technology. --}}
                                <span aria-current="page" class="border border-hairline px-3 py-2 text-[13px] tabular-nums">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $media->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if ($media->hasMorePages())
                            <a href="{{ $media->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                            </a>
                        @else
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
                        @endif
                    </nav>

                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? "Page {$media->currentPage()} of {$media->lastPage()}" : "Halaman {$media->currentPage()} dari {$media->lastPage()}" }}
                    </p>
                @endif
            @endif
        </main>
    </body>
</html>
