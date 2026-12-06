<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>
            {{ $mode === 'edit'
                ? ($locale === 'en' ? 'Edit redirect' : 'Ubah Pengalihan')
                : ($locale === 'en' ? 'Add redirect' : 'Tambah Pengalihan') }} — {{ config('app.name') }}
        </title>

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
        <main id="konten" class="mx-auto w-full max-w-3xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">
                    {{ $mode === 'edit' ? ($locale === 'en' ? 'Edit the redirect' : 'Ubah Pengalihan') : ($locale === 'en' ? 'Add the redirect' : 'Tambah Pengalihan') }}
                </h1>
            </header>

            @include('partials.form-errors')

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- The map is a set of keys, so the entry being edited travels
                 with the form: the old source and the new one. --}}
            <form
                method="POST"
                action="{{ $mode === 'edit' ? route('admin.seo.redirects.update') : route('admin.seo.redirects.store') }}"
                class="mt-8"
            >
                @csrf

                @if ($mode === 'edit')
                    <input type="hidden" name="dari_lama" value="{{ old('dari_lama', $dari) }}">
                @endif

                <div>
                    <label for="dari" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The old path' : 'Path lama' }}</label>
                    <input
                        id="dari"
                        type="text"
                        name="dari"
                        aria-invalid="{{ $errors->has('dari') ? 'true' : 'false' }}"
                        aria-describedby="dari-error"
                        value="{{ old('dari', $dari) }}"
                        maxlength="2048"
                        required
                        placeholder="/sewa-tenda-jakarta"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('dari'))
                        @foreach ($errors->get('dari') as $message)
                            <p @if ($loop->first) id="dari-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['dari'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-8">
                    <label for="ke" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The new path' : 'Path baru' }}</label>
                    <input
                        id="ke"
                        type="text"
                        name="ke"
                        aria-invalid="{{ $errors->has('ke') ? 'true' : 'false' }}"
                        aria-describedby="ke-error"
                        value="{{ old('ke', $ke) }}"
                        maxlength="2048"
                        required
                        placeholder="/areas/jakarta-selatan"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('ke'))
                        @foreach ($errors->get('ke') as $message)
                            <p @if ($loop->first) id="ke-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['ke'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                {{-- The guidance: both sides are site-relative paths, and the
                     old path may not begin with one of the site's own. --}}
                <div class="mt-8 border-t border-hairline pt-6">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The site\'s own paths' : 'Path internal situs' }}</p>

                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? 'The old path may not begin with:' : 'Path lama tidak boleh diawali:' }}
                        {{ implode(', ', \App\Support\RedirectMap::RESERVED_PREFIXES) }}.
                    </p>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-4 border-t border-hairline pt-6">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                    </button>

                    <a href="{{ route('admin.seo.redirects.index') }}" class="border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] transition-colors hover:bg-ink hover:text-ivory focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </div>
            </form>
        </main>
    </body>
</html>
