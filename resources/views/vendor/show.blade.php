<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Vendor detail' : 'Detail Vendor' }} — {{ config('app.name') }}</title>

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

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    {{-- The screen's name is the bilingual pair; the vendor's
                         name is data in the information block below. --}}
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Vendor detail' : 'Detail Vendor' }}</h1>
                </div>

                @if ($canWrite)
                    <a href="{{ route('vendors.edit', $vendor) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Edit
                    </a>
                @endif
            </header>

            <dl class="mt-8 grid gap-x-8 gap-y-6 border-b border-hairline pb-8 sm:grid-cols-2">
                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor ID' : 'ID Vendor' }}</span>
                    </dt>
                    <dd class="mt-2 text-base tabular-nums">{{ $vendor->id }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor name' : 'Nama vendor' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $vendor->nama_vendor }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis layanan' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $vendor->jenis_vendor }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Address' : 'Alamat' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $vendor->alamat ?: '—' }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Contact' : 'Kontak' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $vendor->kontak ?: '—' }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor status' : 'Status' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">
                        {{-- The chip always carries its text: colour is never
                             the only signal. --}}
                        <span @class([
                            'border border-hairline px-2 py-1',
                            $vendor->status_vendor->tone(),
                        ])>{{ tval($vendor->status_vendor->label()) }}</span>
                    </dd>
                </div>
            </dl>

            {{-- Event terkait / Related events: the second half of the vendor
                 report (concept/08-reports-audit.md:50-52), rendered here on
                 the detail for convenience.  The event name is plain text,
                 never a link: the vendor detail is reachable without Event
                 read, and `events.show` would answer 403 for a Vendor-only
                 reader — a link that refuses is a control that lies. --}}
            <section class="mt-8 border-b border-hairline pb-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Related events' : 'Event terkait' }}</h2>

                @if ($eventVendors->isEmpty())
                    <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'This vendor is not linked to any event yet.' : 'Vendor ini belum terhubung ke event mana pun.' }}</p>
                @else
                    <div class="overflow-x-auto">
                    <table class="mt-4 w-full" aria-label="{{ $locale === 'en' ? 'Related events' : 'Event terkait' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">Event</th>
                                <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need' : 'Kebutuhan' }}</th>
                                <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($eventVendors as $ev)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px]">{{ $ev->event?->nama_event ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $ev->need?->nama_kebutuhan ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span @class(['border border-hairline px-2 py-1', $ev->status_vendor->tone()])>
                                            {{ tval($ev->status_vendor->label()) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                @endif
            </section>

            {{-- Akun vendor / Vendor account: vendors are records *and* accounts
                 (owner decision 2026-11-09), so the assignment appears in the
                 vendor's own dashboard instead of staff notifying it by
                 WhatsApp or email. Creating, revoking and reactivating is
                 staff administration, so the controls are governed by
                 `manage-staff` — a Manager's ability — and the information is
                 readable by anyone who may read the vendor. --}}
            <section class="mt-8 border-b border-hairline pb-8" aria-labelledby="akun-heading">
                <h2 id="akun-heading" class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor account' : 'Akun vendor' }}</h2>

                @if ($akun === null)
                    <p class="mt-4 text-base text-ink-70">
                        {{ $locale === 'en' ? 'This vendor has no account yet.' : 'Vendor ini belum punya akun.' }}
                    </p>

                    @if ($canManageAccount)
                        <form method="POST" action="{{ route('vendor.akun.store', $vendor) }}" class="mt-6 max-w-xl">
                            @csrf

                            <p class="text-base text-ink-70">
                                {{ $locale === 'en'
                                    ? 'The account signs in with this email, confirms and declines its assignments in its own dashboard, and must replace the initial password at its first sign-in.'
                                    : 'Akun ini masuk dengan email ini, mengonfirmasi dan menolak penugasannya di dasbornya sendiri, dan wajib mengganti password awal saat pertama masuk.' }}
                            </p>

                            <div class="mt-4">
                                <label for="akun-email" class="block text-[13px] uppercase tracking-[0.14em]">Email</label>
                                <input
                                    id="akun-email"
                                    type="email"
                                    name="email"
                                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                    aria-describedby="akun-email-error"
                                    value="{{ old('email') }}"
                                    required
                                    class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />

                                @if ($errors->has('email'))
                                    @foreach ($errors->get('email') as $message)
                                        <p @if ($loop->first) id="akun-email-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                    @endforeach
                                    @foreach ($english['email'] ?? [] as $line)
                                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                    @endforeach
                                @endif
                            </div>

                            <div class="mt-4">
                                <label for="akun-telepon" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Phone number' : 'Nomor telepon' }}</label>
                                <input
                                    id="akun-telepon"
                                    type="tel"
                                    name="telepon"
                                    aria-invalid="{{ $errors->has('telepon') ? 'true' : 'false' }}"
                                    aria-describedby="akun-telepon-error"
                                    value="{{ old('telepon') }}"
                                    required
                                    class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />

                                @if ($errors->has('telepon'))
                                    @foreach ($errors->get('telepon') as $message)
                                        <p @if ($loop->first) id="akun-telepon-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                    @endforeach
                                    @foreach ($english['telepon'] ?? [] as $line)
                                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                    @endforeach
                                @endif
                            </div>

                            <div class="mt-4">
                                <label for="akun-password" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Initial password' : 'Password awal' }}</label>
                                <input
                                    id="akun-password"
                                    type="password"
                                    name="password_awal"
                                    aria-invalid="{{ $errors->has('password_awal') ? 'true' : 'false' }}"
                                    aria-describedby="akun-password-error"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />

                                @if ($errors->has('password_awal'))
                                    @foreach ($errors->get('password_awal') as $message)
                                        <p @if ($loop->first) id="akun-password-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                    @endforeach
                                    @foreach ($english['password_awal'] ?? [] as $line)
                                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                    @endforeach
                                @endif
                            </div>

                            <button
                                type="submit"
                                class="mt-4 inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                {{ $locale === 'en' ? 'Create the account' : 'Buat akun' }}
                            </button>
                        </form>
                    @endif
                @else
                    <dl class="mt-4 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt>
                                <span class="block text-[13px] uppercase tracking-[0.14em]">Email</span>
                            </dt>
                            <dd class="mt-2 text-base">{{ $akun->email }}</dd>
                        </div>

                        <div>
                            <dt>
                                <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Account status' : 'Status akun' }}</span>
                            </dt>
                            <dd class="mt-2 text-base">
                                {{-- The chip always carries its text: colour is
                                     never the only signal. --}}
                                <span @class([
                                    'border border-hairline px-2 py-1',
                                    $akun->accountStatus() === \App\Enums\AccountStatus::Aktif ? 'text-forest' : 'text-rust',
                                ])>{{ $akun->accountStatus()->value }}</span>
                            </dd>
                        </div>
                    </dl>

                    @if ($canManageAccount)
                        <div class="mt-6">
                            @if ($akun->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                <form method="POST" action="{{ route('vendor.akun.revoke', $vendor) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                    >
                                        {{ $locale === 'en' ? 'Revoke the account' : 'Cabut akun' }}
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('vendor.akun.reactivate', $vendor) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >
                                        {{ $locale === 'en' ? 'Reactivate the account' : 'Aktifkan akun kembali' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                @endif
            </section>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('vendors.index') }}" class="underline">{{ $locale === 'en' ? 'Back to the list' : 'Kembali ke daftar' }}</a>
            </p>
        </main>
    </body>
</html>
