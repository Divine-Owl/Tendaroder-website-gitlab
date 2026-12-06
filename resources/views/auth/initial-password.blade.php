<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Change Initial Password' : 'Ganti Kata Sandi Awal' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-title font-medium">{{ $locale === 'en' ? 'Change initial password' : 'Ganti kata sandi awal' }}</h1>
            </header>

            {{-- This screen is the only way past the forced change: the
                 middleware sends the account here before anything else, so
                 the screen offers no way into the rest of the application. --}}
            <p class="mt-8 text-base text-ink-70">
                {{ $locale === 'en' ? 'The initial password must be changed before the account is used. The new password must differ from the current password.' : 'Password awal harus diganti sebelum akun digunakan. Password baru harus berbeda dari password sekarang.' }}
            </p>

            <form method="POST" action="{{ route('password.awal.update') }}" class="mt-8">
                @csrf

                <div>
                    <label for="password_awal" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'New password' : 'Password baru' }}</label>
                    <input
                        id="password_awal"
                        type="password"
                        name="password_awal"
                        aria-invalid="{{ $errors->has('password_awal') ? 'true' : 'false' }}"
                        aria-describedby="password_awal-error"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />
                    @if ($errors->has('password_awal'))
                        @foreach ($errors->get('password_awal') as $message)
                            <p @if ($loop->first) id="password_awal-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['password_awal'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="password_awal_confirmation" class="block text-[13px] uppercase tracking-[0.14em]">
                        {{ $locale === 'en' ? 'Confirm new password' : 'Konfirmasi password baru' }}
                    </label>
                    <input
                        id="password_awal_confirmation"
                        type="password"
                        name="password_awal_confirmation"
                        aria-invalid="{{ $errors->has('password_awal_confirmation') ? 'true' : 'false' }}"
                        aria-describedby="password_awal_confirmation-error"
                        required
                        autocomplete="new-password"
                        class="mt-1 w-full border border-hairline rounded-[2px] px-3 py-3 text-base"
                    />
                    @if ($errors->has('password_awal_confirmation'))
                        @foreach ($errors->get('password_awal_confirmation') as $message)
                            <p @if ($loop->first) id="password_awal_confirmation-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['password_awal_confirmation'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <x-button type="submit" variant="primary" class="mt-8">{{ $locale === 'en' ? 'Save' : 'Simpan' }}</x-button>
            </form>

            {{-- The exit is a form of its own: the sign-out is a POST, and a
                 form may not nest another form. --}}
            <form method="POST" action="{{ route('logout') }}" class="mt-8">
                @csrf
                <button type="submit" class="text-[13px] uppercase tracking-[0.14em] underline">
                    {{ $locale === 'en' ? 'Sign out' : 'Keluar' }}
                </button>
            </form>
        </main>
    </body>
</html>
