@php $locale = $locale ?? app()->getLocale(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Enable two-factor authentication' : 'Aktifkan dua faktor' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-sm">
            <h1 class="text-title font-medium">{{ $locale === 'en' ? 'Enable two-factor authentication' : 'Aktifkan dua faktor' }}</h1>

            <p class="mt-6 text-base text-ink-70">
                {{ $locale === 'en' ? 'Scan this QR code with your authenticator app, then enter the code shown by that app.' : 'Pindai kode QR ini dengan aplikasi autentikator Anda, lalu masukkan kode yang ditampilkan aplikasi itu.' }}
            </p>

            <div class="mt-6 border border-hairline bg-white p-4 [&>svg]:mx-auto [&>svg]:block [&>svg]:h-auto [&>svg]:w-full [&>svg]:max-w-[280px]">
                {!! $qrCode !!}
            </div>

            @if (!empty($secret))
                <div class="mt-4 border border-hairline bg-paper p-3">
                    <p class="text-[11px] uppercase tracking-[0.14em] text-ink-70">
                        {{ $locale === 'en' ? 'Manual setup key (if QR cannot be scanned)' : 'Kunci manual (jika QR tidak terbaca)' }}
                    </p>
                    <div class="mt-1.5 flex items-center justify-between gap-2">
                        <code id="totp-secret" class="break-all font-mono text-sm font-medium tracking-wider text-ink select-all">{{ $secret }}</code>
                        <button
                            type="button"
                            onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('totp-secret').textContent.trim())"
                            class="shrink-0 border border-ink px-2.5 py-1 text-[11px] uppercase tracking-[0.12em] text-ink hover:bg-ink hover:text-ivory"
                        >
                            {{ $locale === 'en' ? 'Copy' : 'Salin' }}
                        </button>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('auth.two-factor.enrol') }}" class="mt-8">
                @csrf

                <div>
                    <label for="code" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Code' : 'Kode' }}</label>
                    <input
                        id="code"
                        type="text"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        required
                        aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                        aria-describedby="code-error"
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />

                    @if ($errors->has('code'))
                        <p id="code-error" role="alert" class="mt-2 text-sm text-rust">
                            {{ $locale === 'en' ? 'The two-factor code is invalid.' : 'Kode dua faktor tidak valid.' }}
                        </p>
                    @endif
                </div>

                <x-button type="submit" variant="primary" class="mt-8 w-full">{{ $locale === 'en' ? 'Enable' : 'Aktifkan' }}</x-button>
            </form>
        </main>
    </body>
</html>
