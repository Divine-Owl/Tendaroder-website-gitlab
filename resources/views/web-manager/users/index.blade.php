<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Manage the accounts' : 'Akun' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Manage the accounts' : 'Akun' }}</h1>
                </div>

                <a
                    href="{{ route('admin.users.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ $locale === 'en' ? 'Add an account' : 'Tambah Akun' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            @if ($accounts->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ $locale === 'en' ? 'No accounts yet.' : 'Belum ada akun.' }}</p>

                <a href="{{ route('admin.users.create') }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Add an account' : 'Tambah Akun' }}</a>
            @else
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'User list' : 'Daftar pengguna' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Email' : 'Email' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Role' : 'Peran' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Last sign-in' : 'Terakhir masuk' }}</th>
                            <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            @php($lastSignIn = $lastSignIns->get($account->id))
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-[13px]">{{ $account->nama }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $account->email }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $roleLabels[$account->role()->value] }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($account->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                        <span class="border border-hairline px-2 py-1 text-forest">{{ $locale === 'en' ? 'Active' : 'Aktif' }}</span>
                                    @else
                                        <span class="border border-hairline px-2 py-1 text-rust">{{ $locale === 'en' ? 'Inactive' : 'Nonaktif' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-[13px] tabular-nums">
                                    @if ($lastSignIn)
                                        {{ $lastSignIn->format('d/m/Y H:i') }}
                                    @else
                                        {{ $locale === 'en' ? 'Never signed in' : 'Belum pernah masuk' }}
                                    @endif
                                </td>
                                <td class="py-3">
                                    {{-- The actions follow the account's kind: the
                                         toggles belong to a Staff account only. --}}
                                    <span class="flex flex-wrap items-center gap-4">
                                        @if ($account->role() === \App\Enums\Role::Staff)
                                            <a
                                                href="{{ route('admin.users.permissions.edit', $account->id) }}"
                                                class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                            >
                                                {{ $locale === 'en' ? 'Edit permissions' : 'Ubah Izin' }}
                                            </a>
                                        @endif

                                        <a
                                            href="{{ route('admin.users.password.edit', $account->id) }}"
                                            class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                        >
                                            {{ $locale === 'en' ? 'Reset' : 'Reset' }}
                                        </a>

                                        @if ($account->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                            <form method="POST" action="{{ route('admin.users.revoke', $account->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] text-rust underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                                >
                                                    {{ $locale === 'en' ? 'Revoke' : 'Cabut' }}
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.reactivate', $account->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                >
                                                    {{ $locale === 'en' ? 'Activate' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="mt-8 text-base text-ink-70">
                {{ $locale === 'en' ? 'Owner accounts and other Web Manager accounts are outside this screen.' : 'Akun Owner dan akun Web Manager lain berada di luar layar ini.' }}
            </p>
        </main>
    </body>
</html>
