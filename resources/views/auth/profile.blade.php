<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $locale = app()->getLocale() === 'en' ? 'en' : 'id' }}{{ false }}</title>
        @php $locale = app()->getLocale() === 'en' ? 'en' : 'id'; @endphp
        <title>{{ $locale === 'en' ? 'Profile Settings' : 'Pengaturan Profil' }} — {{ config('app.name') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="bg-ivory text-ink">
        @include('public.components.auth-header')

        <main id="isi-utama" class="mx-auto max-w-2xl px-6 py-16 md:py-24">
            <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                {{ $locale === 'en' ? 'Account' : 'Akun' }}
            </p>
            <h1 class="mt-4 text-4xl font-medium">{{ $locale === 'en' ? 'Profile settings' : 'Pengaturan profil' }}</h1>
            <p class="mt-4 text-[15px] leading-[1.7] text-ink-70">
                {{ $locale === 'en' ? 'Update your name, email, phone number, or password. Your role and permissions cannot be changed here.' : 'Perbarui nama, email, nomor telepon, atau kata sandi Anda. Peran dan izin tidak dapat diubah di sini.' }}
            </p>

            @if ($status === 'saved')
                <p role="status" class="mt-8 border border-sage/30 bg-sage/5 px-4 py-3 text-sm text-sage">
                    {{ $locale === 'en' ? 'Profile saved.' : 'Profil disimpan.' }}
                </p>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="mt-10 space-y-6">
                @csrf

                <div>
                    <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $account->nama) }}" required maxlength="255"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                    @error('nama') <p class="mt-2 text-sm text-rust">{{ $message }}</p> @enderror
                    @foreach (($english['nama'] ?? []) as $msg) <p class="mt-1 text-sm text-rust/80">{{ $msg }}</p> @endforeach
                </div>

                <div>
                    <label for="email" class="block text-[13px] uppercase tracking-[0.14em]">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required maxlength="255"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                    @error('email') <p class="mt-2 text-sm text-rust">{{ $message }}</p> @enderror
                    @foreach (($english['email'] ?? []) as $msg) <p class="mt-1 text-sm text-rust/80">{{ $msg }}</p> @endforeach
                </div>

                <div>
                    <label for="telepon" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Phone number (optional)' : 'Nomor telepon (opsional)' }}</label>
                    <input id="telepon" name="telepon" type="text" value="{{ old('telepon', $account->telepon) }}" maxlength="255"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                    @error('telepon') <p class="mt-2 text-sm text-rust">{{ $message }}</p> @enderror
                    @foreach (($english['telepon'] ?? []) as $msg) <p class="mt-1 text-sm text-rust/80">{{ $msg }}</p> @endforeach
                </div>

                <hr class="border-hairline">

                <p class="text-[15px] leading-[1.7] text-ink-70">
                    {{ $locale === 'en' ? 'Leave the password fields empty to keep your current password.' : 'Kosongkan kolom kata sandi jika tidak ingin mengubahnya.' }}
                </p>

                <div>
                    <label for="current_password" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Current password' : 'Kata sandi saat ini' }}</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                    @error('current_password') <p class="mt-2 text-sm text-rust">{{ $message }}</p> @enderror
                    @foreach (($english['current_password'] ?? []) as $msg) <p class="mt-1 text-sm text-rust/80">{{ $msg }}</p> @endforeach
                </div>

                <div>
                    <label for="password" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'New password' : 'Kata sandi baru' }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                    @error('password') <p class="mt-2 text-sm text-rust">{{ $message }}</p> @enderror
                    @foreach (($english['password'] ?? []) as $msg) <p class="mt-1 text-sm text-rust/80">{{ $msg }}</p> @endforeach
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Confirm new password' : 'Konfirmasi kata sandi baru' }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                        class="mt-2 w-full border border-hairline bg-transparent px-4 py-3 text-[15px] outline-none focus:border-ink" />
                </div>

                <div class="flex items-center gap-6 pt-2">
                    <button type="submit" class="inline-flex items-center border border-ink bg-ink px-6 py-3 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-transparent hover:text-ink">
                        {{ $locale === 'en' ? 'Save changes' : 'Simpan perubahan' }}
                    </button>
                </div>
            </form>

            <p class="mt-10 text-sm text-ink-70">
                {{ $locale === 'en' ? 'Role' : 'Peran' }}: <span class="text-ink">{{ $account->role()->value }}</span>
            </p>
        </main>

        
        
    </body>
</html>
