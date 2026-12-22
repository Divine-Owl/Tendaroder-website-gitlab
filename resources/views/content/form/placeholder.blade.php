<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Propose' : 'Usulkan' }} {{ $label['id'] }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($copy['propose']) }} {{ tval($label) }}</h1>
                <p class="mt-1 text-base text-ink-70">{{ tval(['id' => 'Bagian konten ini belum diaktifkan untuk pengajuan.', 'en' => 'This content section is not yet enabled for submissions.']) }}</p>
            </header>

            @if ($notice)
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ $notice['id'] }}</p>
                    <p class="mt-1 text-base text-ink-70">{{ $notice['en'] }}</p>
                </div>
            @endif

            <div class="mt-12 flex flex-col gap-4 border-b border-hairline pb-6">
                <p class="text-base text-ink-70">
                    {{ tval($copy['notAvailable']) }} {{ $label['id'] }} / {{ $label['en'] }}
                </p>
                <p class="mt-1 text-base text-ink-70">
                    {{ tval(['id' => 'Formulir untuk kategori ini akan tersedia setelah dokumen resmi diaktifkan oleh pengelola.', 'en' => 'The form for this category will become available once the official documents are enabled by the administrator.']) }}
                </p>
            </div>

            <nav class="mt-8">
                <a href="{{ route('content.index') }}" class="border border-hairline px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ink-70 transition-colors hover:border-ink hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    Kembali / Back
                </a>
            </nav>
        </main>
    </body>
</html>
