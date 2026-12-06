<!DOCTYPE html>
<html lang="id" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Sedang dalam pemeliharaan — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink flex items-center justify-center px-6">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>
        <main id="konten" class="w-full max-w-sm">
            <h1 class="text-2xl font-medium">Situs sedang dalam pemeliharaan.</h1>
            <p class="mt-1 text-base text-ink-70">The site is under maintenance.</p>

            @if (is_array($pesan))
                <p class="mt-6 border border-hairline px-4 py-3">
                    <span class="block text-base">{{ $pesan['id'] }}</span>
                    <span class="mt-1 block text-base text-ink-70">{{ $pesan['en'] }}</span>
                </p>
            @elseif (is_string($pesan))
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ $pesan }}</p>
            @endif

            <p class="mt-6 text-base text-ink-70">
                <a href="{{ route('login') }}" class="underline">Masuk untuk melanjutkan</a>
            </p>
            <p class="mt-1 text-base text-ink-70">Sign in to continue</p>
        </main>
    </body>
</html>
