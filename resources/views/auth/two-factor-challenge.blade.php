<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Two-factor sign in' : 'Masuk dua faktor' }} — {{ config('app.name') }}</title>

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
            <h1 class="text-title font-medium">{{ $locale === 'en' ? 'Two-factor sign in' : 'Masuk dua faktor' }}</h1>

            <p class="mt-6 text-base text-ink-70">
                {{ $locale === 'en' ? 'Enter the code from your authenticator app.' : 'Masukkan kode dari aplikasi autentikator Anda.' }}
            </p>

            <form method="POST" action="{{ route('auth.two-factor.challenge') }}" class="mt-8">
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

                <x-button type="submit" variant="primary" class="mt-8 w-full">{{ $locale === 'en' ? 'Sign in' : 'Masuk' }}</x-button>
            </form>
        </main>
    </body>
</html>
