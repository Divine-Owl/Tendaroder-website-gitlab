<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Manage the Web Manager account' : 'Kelola Web Manager' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Manage the Web Manager account' : 'Kelola Web Manager' }}</h1>
                </div>

                <a
                    href="{{ route('owner.web-manager.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ $locale === 'en' ? 'Create web manager account' : 'Buat Akun Web Manager' }}
                </a>
            </header>

            @if ($notice = session('web_manager_notice'))
                <p class="mt-6 border border-rust px-4 py-3 text-base text-rust">{{ tval($notice) }}</p>
            @endif

            @if ($webManagers->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ $locale === 'en' ? 'No Web Manager account yet.' : 'Belum ada akun Web Manager.' }}</p>
            @else
                <div class="overflow-x-auto">
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Web Manager account list' : 'Daftar akun Web Manager' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">ID</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Email</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Phone' : 'Telepon' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Status</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Last signed in' : 'Terakhir masuk' }}</th>
                            <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($webManagers as $webManager)
                            @php($lastSignIn = $lastSignIns->get($webManager->id))
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $webManager->id }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $webManager->nama }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $webManager->email }}</td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $webManager->telepon }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($webManager->accountStatus() === \App\Enums\AccountStatus::Aktif)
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
                                <td class="relative py-3">
                                    @if ($webManager->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('owner.web-manager.reset-two-factor', $webManager->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                >
                                                    {{ $locale === 'en' ? 'Reset 2FA' : 'Reset 2FA' }}<span class="sr-only"> — {{ $webManager->nama }}</span>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('owner.web-manager.revoke', $webManager->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                                >
                                                    {{ $locale === 'en' ? 'Deactivate' : 'Nonaktifkan' }}<span class="sr-only"> — {{ $webManager->nama }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[13px] text-ink">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif

            <p class="mt-8 text-base text-ink-70">
                @if ($locale === 'en')
                    At most one active Web Manager account. Creating a new one revokes the old one.
                @else
                    Maksimal satu akun Web Manager aktif. Membuat yang baru berarti mencabut yang lama.
                @endif
            </p>
        </main>
    </body>
</html>
