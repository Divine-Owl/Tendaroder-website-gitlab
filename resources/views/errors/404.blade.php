@php
    // Mirror the public layout's theme preference: the cookie decides the
    // `.dark` class, so the 404 honours the same dark mode as the rest of
    // the public register.
    $themeDark = (string) request()->cookie('tendaroder-theme') === 'dark';

    // The brand name comes from APP_NAME; fall back gracefully when it is
    // unset (Laravel's built-in default) or empty.
    $siteName = config('app.name');
    if (! is_string($siteName) || trim($siteName) === '' || $siteName === 'Laravel') {
        $siteName = 'PT Tenda Roder Indonesia';
    }
@endphp
<!DOCTYPE html>
<html lang="id" @class(['dark' => $themeDark])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Halaman tidak ditemukan — {{ $siteName }}</title>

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
        <main id="konten" class="w-full max-w-sm text-center">
            <p class="font-display text-[96px] leading-none tracking-[-0.02em]" aria-hidden="true">404</p>
            <h1 class="mt-6 text-2xl font-medium">Halaman tidak ditemukan.</h1>
            <p class="mt-1 text-base text-ink-70">The page you are looking for does not exist.</p>

            <p class="mt-10 border-t border-hairline pt-6">
                <a href="{{ route('home') }}"
                   class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] hover:underline focus-visible:underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                    Kembali ke beranda / Back to home
                </a>
            </p>
        </main>
    </body>
</html>
