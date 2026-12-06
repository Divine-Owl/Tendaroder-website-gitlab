<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Register' : 'Daftar' }} — {{ config('app.name') }}</title>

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
            <h1 class="text-title font-medium">{{ $locale === 'en' ? 'Register' : 'Daftar' }}</h1>

            @include('partials.form-errors')

            <form method="POST" action="{{ route('register') }}" class="mt-8">
                @csrf

                <div>
                    <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        autocomplete="name"
                        aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                        aria-describedby="nama-error"
                        value="{{ old('nama') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />
                    @if ($errors->has('nama'))
                        @foreach ($errors->get('nama') as $message)
                            <p @if ($loop->first) id="nama-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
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

                    @if ($errors->has('email'))
                        @foreach ($errors->get('email') as $message)
                            <p @if ($loop->first) id="email-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['email'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="telepon" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Phone number' : 'Nomor telepon' }}</label>
                    <input
                        id="telepon"
                        type="tel"
                        name="telepon"
                        autocomplete="tel"
                        aria-invalid="{{ $errors->has('telepon') ? 'true' : 'false' }}"
                        aria-describedby="telepon-error"
                        value="{{ old('telepon') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />
                    @if ($errors->has('telepon'))
                        @foreach ($errors->get('telepon') as $message)
                            <p @if ($loop->first) id="telepon-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['telepon'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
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
                        autocomplete="new-password"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        aria-describedby="password-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />

                    @if ($errors->has('password'))
                        @foreach ($errors->get('password') as $message)
                            <p @if ($loop->first) id="password-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['password'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <label for="password_confirmation" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Confirm password' : 'Konfirmasi password' }}</label>
                        <button type="button"
                            data-show-password="password_confirmation"
                            data-show="{{ $locale === 'en' ? 'Show' : 'Tampilkan' }}"
                            data-hide="{{ $locale === 'en' ? 'Hide' : 'Sembunyikan' }}"
                            class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] hover:underline focus-visible:underline focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                            {{ $locale === 'en' ? 'Show' : 'Tampilkan' }}
                        </button>
                    </div>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        required
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />
                </div>

                <div class="mt-5 flex items-start gap-3">
                    <input
                        type="checkbox"
                        id="terms"
                        name="terms"
                        aria-invalid="{{ $errors->has('terms') ? 'true' : 'false' }}"
                        aria-describedby="terms-error"
                        value="1"
                        required
                        class="mt-0.5 h-5 w-5 shrink-0 border border-hairline rounded-[2px]"
                    />
                    <label for="terms" class="text-[14px] leading-[1.5] text-ink-70">
                        {{ $locale === 'en' ? 'I agree to the' : 'Saya menyetujui' }}
                        <a href="{{ route('terms') }}" class="underline">{{ $locale === 'en' ? 'Terms & Conditions' : 'Syarat & Ketentuan' }}</a>
                        {{ $locale === 'en' ? 'and the' : 'dan' }}
                        <a href="{{ route('privacy') }}" class="underline">{{ $locale === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi' }}</a>.
                    </label>
                </div>

                @error('terms')
                    <p id="terms-error" class="mt-2 text-sm text-rust">{{ $message }}</p>
                @enderror

                <x-button type="submit" variant="primary" class="mt-8 w-full">{{ $locale === 'en' ? 'Register' : 'Daftar' }}</x-button>
            </form>

            <p class="mt-8 text-center text-base text-ink-70">
                {{ $locale === 'en' ? 'Already have an account?' : 'Sudah punya akun?' }} <a href="{{ route('login') }}" class="underline">{{ $locale === 'en' ? 'Sign in' : 'Masuk' }}</a>
            </p>
        </main>
        </div>
    </body>
</html>
