<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Reset an account\'s initial password' : 'Reset Password Awal' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Reset an account\'s initial password' : 'Reset Password Awal' }}</h1>
            </header>

            @include('partials.form-errors')

            {{-- The account's identity is context only: this screen sets a
                 password, it never edits the name or the email. --}}
            <div class="mt-8">
                <p class="text-[13px]">{{ $account->nama }}</p>
                <p class="mt-1 text-base text-ink-70">{{ $account->email }}</p>
            </div>

            <div class="mt-6 border border-hairline px-4 py-3">
                <p class="text-base">
                    {{ $locale === 'en' ? 'The account must change the new initial password at its first sign-in. Its live sessions end now.' : 'Password awal baru harus diganti akun saat masuk pertama. Sesi aktif akun berakhir sekarang.' }}
                </p>
            </div>

            <form method="POST" action="{{ route('admin.users.password.update', $account->id) }}" class="mt-8">
                @csrf

                <div>
                    <label for="password_awal" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Initial password' : 'Password awal' }}</label>
                    <input
                        id="password_awal"
                        type="password"
                        name="password_awal"
                        aria-invalid="{{ $errors->has('password_awal') ? 'true' : 'false' }}"
                        aria-describedby="password_awal-error"
                        required
                        minlength="8"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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
                        {{ $locale === 'en' ? 'Initial password re-confirmation' : 'Konfirmasi password awal' }}
                    </label>
                    <input
                        id="password_awal_confirmation"
                        type="password"
                        name="password_awal_confirmation"
                        aria-invalid="{{ $errors->has('password_awal_confirmation') ? 'true' : 'false' }}"
                        aria-describedby="password_awal_confirmation-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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

                <div class="mt-8 flex flex-wrap items-center gap-6">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                    </button>

                    <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </div>
            </form>
        </main>
    </body>
</html>
