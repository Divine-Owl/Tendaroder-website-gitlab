<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Redirect map' : 'Peta Pengalihan' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Redirect map' : 'Peta Pengalihan' }}</h1>
                </div>

                <a href="{{ route('admin.seo.redirects.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Add a redirect' : 'Tambah Pengalihan' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            @php
                // The search term is the list's state, so it lives in the URL
                // and survives a page change as well as a reload. It is
                // carried into the pagination links below.
                $kueri = $cari === null ? [] : ['cari' => $cari];
            @endphp

            {{-- The whole filter bar is one GET form. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-48">
                    <label for="cari" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Search' : 'Cari' }}</label>
                    <input
                        id="cari"
                        type="search"
                        name="cari"
                        value="{{ old('cari', $cari) }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    <a href="{{ route('admin.seo.redirects.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                    </a>
                </div>
            </form>

            @if ($entries === [])
                @if ($cari !== null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No redirect matches.' : 'Tidak ada pengalihan yang cocok.' }}</p>

                        <p class="mt-4">
                            <a href="{{ route('admin.seo.redirects.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                            </a>
                        </p>
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No redirects yet.' : 'Belum ada pengalihan.' }}</p>

                        <p class="mt-4 text-base text-ink-70">
                            {{ $locale === 'en' ? 'The old site\'s redirect map is imported as a file, one line per old path.' : 'Peta pengalihan situs lama diimpor sebagai berkas, satu baris per path lama.' }}
                        </p>

                        <p class="mt-4">
                            <a href="{{ route('admin.seo.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Import the map' : 'Impor peta' }}
                            </a>
                        </p>
                    </div>
                @endif
            @else
                {{-- The count of the list: a figure of its own, right-aligned
                     and tabular, above the table it belongs to. --}}
                <div class="mt-8 flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entries' : 'Entri' }}</p>
                    <p class="text-[28px] leading-none tabular-nums text-right">{{ $total }}</p>
                </div>

                <table class="mt-0 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Redirect map' : 'Peta pengalihan' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'From' : 'Dari' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'To' : 'Ke' }}</th>
                            <th scope="col" class="py-3 pl-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $dari => $ke)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-[13px]">{{ $dari }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $ke }}</td>
                                <td class="py-3 pl-4 text-[13px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.seo.redirects.edit', ['dari' => $dari]) }}" class="underline">{{ $locale === 'en' ? 'Edit' : 'Ubah' }}</a>

                                        {{-- The delete is a POST of the entry's own
                                             source: a name to write is never a
                                             resource of this screen. --}}
                                        <form method="POST" action="{{ route('admin.seo.redirects.destroy') }}">
                                            @csrf
                                            <input type="hidden" name="dari" value="{{ $dari }}">
                                            <button type="submit" class="underline">{{ $locale === 'en' ? 'Delete' : 'Hapus' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($lastPage > 1)
                    {{-- Hand-written on purpose: Laravel's default pagination
                         views are rounded and shadowed, which the locked
                         visual direction forbids. --}}
                    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                        @if ($page > 1)
                            <a href="{{ route('admin.seo.redirects.index', array_merge(['page' => $page - 1], $kueri)) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                            </a>
                        @else
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
                        @endif

                        @for ($nomor = 1; $nomor <= $lastPage; $nomor++)
                            @if ($nomor === $page)
                                {{-- The current page is text, not a link: the
                                     absence of the action is the signal, and
                                     `aria-current` names it for assistive
                                     technology. --}}
                                <span aria-current="page" class="border border-hairline px-3 py-2 text-[13px] tabular-nums">
                                    {{ $nomor }}
                                </span>
                            @else
                                <a href="{{ route('admin.seo.redirects.index', array_merge(['page' => $nomor], $kueri)) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $nomor }}
                                </a>
                            @endif
                        @endfor

                        @if ($page < $lastPage)
                            <a href="{{ route('admin.seo.redirects.index', array_merge(['page' => $page + 1], $kueri)) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                            </a>
                        @else
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
                        @endif
                    </nav>

                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? "Page {$page} of {$lastPage}" : "Halaman {$page} dari {$lastPage}" }}
                    </p>
                @endif
            @endif
        </main>
    </body>
</html>
