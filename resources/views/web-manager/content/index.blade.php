<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Site content' : 'Konten Situs' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Site content' : 'Konten Situs' }}</h1>
                </div>

                <a href="{{ route('admin.content.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Add content' : 'Tambah Konten' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- The whole filter bar is one GET form: the kind is the
                 list's state, so it lives in the URL and survives a page
                 change as well as a reload. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-48">
                    <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Kind' : 'Jenis' }}</label>
                    <select
                        id="jenis"
                        name="jenis"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="all">{{ $locale === 'en' ? 'All kinds' : 'Semua jenis' }}</option>
                        @foreach ($jenisOptions as $option)
                            <option value="{{ $option->value }}" @selected($jenis === $option->value)>
                                {{ tval($option->label()) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    <a href="{{ route('admin.content.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                    </a>
                </div>
            </form>

            @if ($konten->isEmpty())
                @if ($konten->currentPage() > $konten->lastPage() && $konten->total() > 0)
                    {{-- Laravel does not clamp `?page=`: a page past the last
                         yields an empty page although the list still holds
                         content. Saying "no content" there would be a lie,
                         so the screen names the real condition. --}}
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                        <p class="mt-4">
                            <a href="{{ $konten->url($konten->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Last page' : 'Halaman terakhir' }}
                            </a>
                        </p>
                    </div>
                @elseif ($jenis === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No content yet.' : 'Belum ada konten.' }}</p>

                        <p class="mt-4">
                            <a href="{{ route('admin.content.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Add content' : 'Tambah Konten' }}
                            </a>
                        </p>
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No content of this kind.' : 'Tidak ada konten dengan jenis ini.' }}</p>
                        <p class="mt-4">
                            <a href="{{ route('admin.content.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                            </a>
                        </p>
                    </div>
                @endif
            @else
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Content list' : 'Daftar konten' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'ID' : 'ID' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Title' : 'Judul' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Slug' : 'Slug' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Updated' : 'Diperbarui' }}</th>
                            <th scope="col" class="py-3 pl-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($konten as $row)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $row->id }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    {{ tval($row->jenis->label()) }}
                                </td>
                                <td class="py-3 pr-4 text-[13px]">{{ $row->judul }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $row->slug }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    {{-- The chip always carries its text: colour is
                                         never the only signal. --}}
                                    <span @class([
                                        'border border-hairline px-2 py-1',
                                        $statusTones[$row->status->value] ?? null,
                                    ])>{{ tval($row->status->label()) }}</span>
                                </td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $row->updated_at->format('d/m/Y') }}</td>
                                <td class="py-3 pl-4 text-[13px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.content.show', $row) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'View' : 'Lihat' }}</a>
                                        <a href="{{ route('admin.content.edit', $row) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Edit' : 'Ubah' }}</a>
                                        <a href="{{ route('admin.content.delete', $row) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Delete' : 'Hapus' }}</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($konten->hasPages())
                    {{-- Hand-written on purpose: Laravel's default pagination
                         views are rounded and shadowed, which the locked
                         visual direction forbids. --}}
                    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                        @if ($konten->onFirstPage())
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
                        @else
                            <a href="{{ $konten->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                            </a>
                        @endif

                        @php
                            // The window: the first and last page always, the
                            // current page with its two neighbours. A long
                            // list must not paint a wall of numbers, and the
                            // same rule is the one the other registers
                            // inherit.
                            $currentPage = $konten->currentPage();
                            $lastPage = $konten->lastPage();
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
                                <a href="{{ $konten->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if ($konten->hasMorePages())
                            <a href="{{ $konten->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                            </a>
                        @else
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
                        @endif
                    </nav>

                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? "Page {$konten->currentPage()} of {$konten->lastPage()}" : "Halaman {$konten->currentPage()} dari {$konten->lastPage()}" }}
                    </p>
                @endif
            @endif
        </main>
    </body>
</html>
