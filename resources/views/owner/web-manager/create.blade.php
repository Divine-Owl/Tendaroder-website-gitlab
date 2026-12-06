<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Create a Web Manager account' : 'Buat Akun Web Manager' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Create a Web Manager account' : 'Buat Akun Web Manager' }}</h1>
            </header>

            @include('partials.form-errors')

            <p class="mt-6 text-base text-ink-70">
                @if ($locale === 'en')
                    The Web Manager account requires two-factor authentication. Its QR code and secret appear on the
                    Web Manager's own first sign-in, not on this screen.
                @else
                    Web Manager wajib memakai autentikasi dua faktor. Kode QR dan kunci rahasianya muncul di halaman
                    masuk pertama Web Manager, bukan di layar ini.
                @endif
            </p>

            <form method="POST" action="{{ route('owner.web-manager.create') }}" class="mt-8">
                @csrf

                <div>
                    <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                        aria-describedby="nama-error"
                        value="{{ old('nama') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        aria-describedby="email-error"
                        value="{{ old('email') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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
                        aria-invalid="{{ $errors->has('telepon') ? 'true' : 'false' }}"
                        aria-describedby="telepon-error"
                        value="{{ old('telepon') }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('owner.web-manager.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Back to the Web Manager list' : 'Kembali ke daftar Web Manager' }}</a>
            </p>
        </main>
    </body>
</html>
