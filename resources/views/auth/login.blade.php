<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Sign in' : 'Masuk' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink flex flex-col">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        {{-- Header only: the wordmark (link home), the language switch and the
             theme toggle. No nav, no account buttons, no footer. --}}
        @include('public.components.auth-header')

        <div class="flex flex-1 items-center justify-center px-6 py-12">
        <main id="konten" class="w-full max-w-sm">
            <h1 class="text-title font-medium">{{ $locale === 'en' ? 'Sign in' : 'Masuk' }}</h1>

            @if ($sessionNotice)
                <div class="mt-6 border border-hairline px-4 py-3">
                    <p class="text-base">{{ tval($sessionNotice) }}</p>
                </div>
            @endif

            @include('partials.form-errors')

            <form method="POST" action="{{ url('/signin') }}" class="mt-8">
                @csrf

                <div>
                    <label for="email" class="block text-[13px] uppercase tracking-[0.14em]">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        aria-describedby="email-error"
                        value="{{ old('email') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />

                    @error('email')
                        <p id="email-error" class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @foreach ($english['email'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @enderror
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-[13px] uppercase tracking-[0.14em]">Password</label>
                        <button type="button"
                            data-show-password="password"
                            data-show="{{ $locale === 'en' ? 'Show' : 'Tampilkan' }}"
                            data-hide="{{ $locale === 'en' ? 'Hide' : 'Sembunyikan' }}"
                            class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] hover:underline focus-visible:underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                            {{ $locale === 'en' ? 'Show' : 'Tampilkan' }}
                        </button>
                    </div>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        aria-describedby="password-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />

                    @error('password')
                        <p id="password-error" class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @enderror
                </div>

                @error('code')
                    <p id="code-error" class="mt-4 text-sm text-rust">{{ $message }}</p>
                    @foreach ($english['code'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @enderror

                <x-button type="submit" variant="primary" class="mt-8 w-full">{{ $locale === 'en' ? 'Sign in' : 'Masuk' }}</x-button>

                <p class="mt-5 text-center text-[14px] text-ink-70">
                    {{ $locale === 'en' ? 'Forgot your password?' : 'Lupa kata sandi?' }}
                    <a href="{{ route('contact') }}" class="underline">{{ $locale === 'en' ? 'Contact the web manager' : 'Hubungi web manager' }}</a>
                </p>
            </form>
        </main>
        </div>
    </body>
</html>
