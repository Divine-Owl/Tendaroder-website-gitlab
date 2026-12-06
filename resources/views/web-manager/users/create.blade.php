<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Add an account' : 'Tambah Akun' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Add an account' : 'Tambah Akun' }}</h1>
            </header>

            @include('partials.form-errors')

            {{-- The role the form is for. The staff block follows it: it is
                 rendered for every role, but it is only part of a Staff
                 account's payload. --}}
            @php($peran = old('peran', \App\Enums\Role::Client->value))
            @php($staffBlock = $peran === \App\Enums\Role::Staff->value)

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-8">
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
                    <label for="email" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Email' : 'Email' }}</label>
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
                    <label for="peran" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Role' : 'Peran' }}</label>
                    <select
                        id="peran"
                        name="peran"
                        aria-invalid="{{ $errors->has('peran') ? 'true' : 'false' }}"
                        aria-describedby="peran-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($roleLabels as $value => $label)
                            <option value="{{ $value }}" @selected($peran === $value)>{{ $label }}</option>
                        @endforeach
                    </select>


                    @if ($errors->has('peran'))
                        @foreach ($errors->get('peran') as $message)
                            <p @if ($loop->first) id="peran-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['peran'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                {{-- The staff block. It is always rendered — the rules refuse
                     a Staff payload without it — and it is hidden and
                     disabled unless the form is for a Staff account, so a
                     Client or a Manager never carries a sub-class or a
                     toggle. --}}
                <div class="mt-8 border-t border-hairline pt-6" @if (! $staffBlock) hidden @endif>
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Staff account' : 'Akun Staff' }}</p>
                    <p class="mt-1 text-base text-ink-70">
                        {{ $locale === 'en' ? 'The sub-class and the module access belong to a Staff account only.' : 'Sub-kelas dan izin modul hanya untuk akun Staff.' }}
                    </p>

                    <div class="mt-4">
                        <label for="sub_kelas_staff" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Staff sub-class' : 'Sub-kelas' }}</label>
                        <select
                            id="sub_kelas_staff"
                            name="sub_kelas_staff"
                            aria-invalid="{{ $errors->has('sub_kelas_staff') ? 'true' : 'false' }}"
                            aria-describedby="sub_kelas_staff-error"
                            @disabled(! $staffBlock)
                            class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            @foreach ($subclassLabels as $value => $label)
                                <option value="{{ $value }}" @selected(old('sub_kelas_staff') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>


                        @if ($errors->has('sub_kelas_staff'))
                            @foreach ($errors->get('sub_kelas_staff') as $message)
                                <p @if ($loop->first) id="sub_kelas_staff-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['sub_kelas_staff'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-4">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Module access' : 'Izin modul' }}</span>

                        <div id="izin_modul" role="group" aria-describedby="izin_modul-error" class="mt-4 border border-hairline">
                            @foreach ($moduleLabels as $value => $label)
                                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline px-3 py-2 last:border-b-0">
                                    <span class="text-[13px]">{{ $label }}</span>

                                    <span class="flex gap-6">
                                        {{-- Every module posts both abilities: the hidden
                                             `0` pairs with the `1` checkbox, so an
                                             unchecked ability arrives as `0`, not as a
                                             missing key. --}}
                                        <label class="flex items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                                            <input
                                                type="hidden"
                                                name="izin_modul[{{ $value }}][read]"
                                                value="0"
                                                @disabled(! $staffBlock)
                                            />
                                            <input
                                                type="checkbox"
                                                name="izin_modul[{{ $value }}][read]"
                                                value="1"
                                                @disabled(! $staffBlock)
                                                class="accent-ink disabled:cursor-not-allowed disabled:opacity-50"
                                                @checked(old("izin_modul.{$value}.read") === '1')
                                            />
                                            {{ $locale === 'en' ? 'Read' : 'Baca' }}
                                        </label>

                                        <label class="flex items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                                            <input
                                                type="hidden"
                                                name="izin_modul[{{ $value }}][write]"
                                                value="0"
                                                @disabled(! $staffBlock)
                                            />
                                            <input
                                                type="checkbox"
                                                name="izin_modul[{{ $value }}][write]"
                                                value="1"
                                                @disabled(! $staffBlock)
                                                class="accent-ink disabled:cursor-not-allowed disabled:opacity-50"
                                                @checked(old("izin_modul.{$value}.write") === '1')
                                            />
                                            {{ $locale === 'en' ? 'Write' : 'Tulis' }}
                                        </label>
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        @if ($errors->has('izin_modul') || $errors->has('izin_modul.*'))
                            {{-- Group errors: one container for the permission toggles, so
                                 each toggle's aria-describedby has a single target. --}}
                            <div id="izin_modul-error">
                                @foreach ($errors->getMessages() as $key => $messages)
                                    @if (str_starts_with($key, 'izin_modul'))
                                        @foreach ($messages as $message)
                                            <p class="mt-2 text-sm text-rust">{{ $message }}</p>
                                        @endforeach
                                        @foreach ($english[$key] ?? [] as $line)
                                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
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
                    <p class="mt-1 text-base text-ink-70">
                        {{ $locale === 'en' ? 'Initial password — the account must change it at its first sign-in.' : 'Password awal — akun harus menggantinya saat masuk pertama.' }}
                    </p>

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
