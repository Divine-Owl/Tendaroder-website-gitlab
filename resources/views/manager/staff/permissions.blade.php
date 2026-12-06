<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Change a staff member\'s permissions' : 'Ubah Izin Staff' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Change a staff member\'s permissions' : 'Ubah Izin Staff' }}</h1>
            </header>

            @include('partials.form-errors')

            {{-- The account's identity is context only: this screen edits the
                 sub-class and the module toggles, never the name or email. --}}
            <div class="mt-8">
                <p class="text-[13px]">{{ $staff->nama }}</p>
                <p class="mt-1 text-base text-ink-70">{{ $staff->email }}</p>
            </div>

            <form method="POST" action="{{ route('manager.staff.permissions.update', $staff->id) }}" class="mt-8">
                @csrf

                <div>
                    <label for="sub_kelas_staff" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Staff sub-class' : 'Sub-kelas' }}</label>
                    <select
                        id="sub_kelas_staff"
                        name="sub_kelas_staff"
                        aria-invalid="{{ $errors->has('sub_kelas_staff') ? 'true' : 'false' }}"
                        aria-describedby="sub_kelas_staff-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($subclassLabels as $value => $label)
                            {{-- The current sub-class is the selected option, so
                                 saving the form unchanged keeps it. --}}
                            <option value="{{ $value }}" @selected(old('sub_kelas_staff', $subclass) === $value)>{{ $label }}</option>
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
                                <div>
                                    <span class="text-[13px]">{{ $label }}</span>

                                    @if (isset($moduleNotes[$value]))
                                        {{-- The toggle of the reports surface: the toggle may read,
                                             the table offers no write. --}}
                                        <p class="mt-1 text-sm text-ink-70">{{ tval($moduleNotes[$value]) }}</p>
                                    @endif
                                </div>

                                <span class="flex gap-6">
                                    {{-- Every module posts both abilities: the hidden
                                         `0` pairs with the `1` checkbox, so an
                                         unchecked ability arrives as `0`, not as a
                                         missing key. A toggle starts checked when the
                                         account currently holds that ability. --}}
                                    <label class="flex min-h-[44px] items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                                        <input
                                            type="hidden"
                                            name="izin_modul[{{ $value }}][read]"
                                            value="0"
                                        />
                                        <input
                                            type="checkbox"
                                            name="izin_modul[{{ $value }}][read]"
                                            value="1"
                                            class="accent-ink"
                                            @checked(old("izin_modul.{$value}.read", ($permissions[$value]['read'] ?? false) ? '1' : '0') === '1')
                                        />
                                        {{ $locale === 'en' ? 'Read' : 'Baca' }}
                                    </label>

                                    @if ($value !== 'laporan')
                                    <label class="flex min-h-[44px] items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                                        <input
                                            type="hidden"
                                            name="izin_modul[{{ $value }}][write]"
                                            value="0"
                                        />
                                        <input
                                            type="checkbox"
                                            name="izin_modul[{{ $value }}][write]"
                                            value="1"
                                            class="accent-ink"
                                            @checked(old("izin_modul.{$value}.write", ($permissions[$value]['write'] ?? false) ? '1' : '0') === '1')
                                        />
                                        {{ $locale === 'en' ? 'Write' : 'Tulis' }}
                                    </label>
                                    @endif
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

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('manager.staff.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Back to the staff list' : 'Kembali ke daftar staff' }}</a>
            </p>
        </main>
    </body>
</html>
