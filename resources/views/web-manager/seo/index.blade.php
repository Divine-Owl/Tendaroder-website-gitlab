<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'SEO & migration' : 'SEO & Migrasi' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-4xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'SEO & migration' : 'SEO & Migrasi' }}</h1>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- The robots file: the Web Manager's own text. The `Sitemap:`
                 line is appended when the file is served, so it is never
                 stored and can never name a stale host. --}}
            <section class="mt-12 border-t border-hairline pt-6">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Robots' : 'robots.txt' }}</h2>

                <form method="POST" action="{{ route('admin.seo.robots') }}" class="mt-6">
                    @csrf

                    <label for="robots" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The robots.txt content' : 'Isi robots.txt' }}</label>

                    <textarea
                        id="robots"
                        name="robots"
                        aria-invalid="{{ $errors->has('robots') ? 'true' : 'false' }}"
                        aria-describedby="robots-error"
                        rows="10"
                        maxlength="20000"
                        required
                        placeholder="{{ \App\Models\SiteSetting::DEFAULTS['seo.robots'] }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('robots', $robots) }}</textarea>

                    @if ($errors->has('robots'))
                        @foreach ($errors->get('robots') as $message)
                            <p @if ($loop->first) id="robots-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['robots'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif

                    <div class="mt-6">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </section>

            {{-- The sitemap: the static pages and the approved content. --}}
            <section class="mt-12 border-t border-hairline pt-6">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">Sitemap</h2>

                <p class="mt-6 text-base">
                    <a href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener" class="underline">/sitemap.xml</a>
                </p>

                @if ($kontenCount === 0)
                    <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'No published content yet.' : 'Belum ada konten yang terbit.' }}</p>
                @endif

                <table class="mt-6 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Sitemap summary' : 'Ringkasan sitemap' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entries' : 'Entri' }}</th>
                            <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Count' : 'Jumlah' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-hairline">
                            <td class="py-3 pr-4 text-[13px]">{{ $locale === 'en' ? 'Sitemap entries' : 'Entri sitemap' }}</td>
                            <td class="py-3 text-right text-[13px] tabular-nums">{{ $sitemapCount }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <td class="py-3 pr-4 text-[13px]">{{ $locale === 'en' ? 'Published content' : 'Konten yang terbit' }}</td>
                            <td class="py-3 text-right text-[13px] tabular-nums">{{ $kontenCount }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            {{-- The redirect map: the old site's traffic, carried over. --}}
            <section class="mt-12 border-t border-hairline pt-6">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Redirect map' : 'Peta pengalihan' }}</h2>

                <p class="mt-6 text-base">
                    <a href="{{ route('admin.seo.redirects.index') }}" class="underline">{{ $locale === 'en' ? 'Manage the redirect map' : 'Kelola peta pengalihan' }}</a>
                </p>

                <table class="mt-6 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Redirect map summary' : 'Ringkasan peta pengalihan' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entries' : 'Entri' }}</th>
                            <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Count' : 'Jumlah' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-hairline">
                            <td class="py-3 pr-4 text-[13px]">{{ $locale === 'en' ? 'Map entries' : 'Entri peta' }}</td>
                            <td class="py-3 text-right text-[13px] tabular-nums">{{ $mapCount }}</td>
                        </tr>
                    </tbody>
                </table>

                {{-- The file is the map's interchange format: a CSV of two
                     columns or a JSON object of {old path: new path}. --}}
                <form method="POST" action="{{ route('admin.seo.redirects.import') }}" enctype="multipart/form-data" class="mt-8">
                    @csrf

                    <label for="berkas" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The map file' : 'Berkas peta' }}</label>
                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? 'A CSV with two columns (from, to), or a JSON file with an {old path: new path} object.' : 'Berkas CSV dengan dua kolom (dari, ke), atau berkas JSON dengan objek {path lama: path baru}.' }}
                    </p>

                    <input
                        id="berkas"
                        type="file"
                        name="berkas"
                        aria-invalid="{{ $errors->has('berkas') ? 'true' : 'false' }}"
                        aria-describedby="berkas-error"
                        accept=".csv,.txt,.json"
                        required
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('berkas'))
                        @foreach ($errors->get('berkas') as $message)
                            <p @if ($loop->first) id="berkas-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['berkas'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif

                    <div class="mt-6">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Import' : 'Impor' }}
                        </button>
                    </div>
                </form>

                <p class="mt-6 text-base">
                    <a href="{{ route('admin.seo.redirects.export') }}" class="border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] inline-block">
                        {{ $locale === 'en' ? 'Export' : 'Ekspor' }}
                    </a>
                </p>
            </section>
        </main>
    </body>
</html>
