<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Manage manager accounts' : 'Kelola Manager' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Manage manager accounts' : 'Kelola Manager' }}</h1>
                </div>

                <a
                    href="{{ route('owner.managers.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ $locale === 'en' ? 'Add manager' : 'Tambah Manager' }}
                </a>
            </header>

            @if ($managers->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ $locale === 'en' ? 'No managers yet.' : 'Belum ada manager.' }}</p>
            @else
                <div class="overflow-x-auto">
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Manager list' : 'Daftar manager' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">ID</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Email</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Phone' : 'Telepon' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Status</th>
                            <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($managers as $manager)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $manager->id }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $manager->nama }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $manager->email }}</td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $manager->telepon }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($manager->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                        <span class="border border-hairline px-2 py-1 text-forest">{{ $locale === 'en' ? 'Active' : 'Aktif' }}</span>
                                    @else
                                        <span class="border border-hairline px-2 py-1 text-rust">{{ $locale === 'en' ? 'Inactive' : 'Nonaktif' }}</span>
                                    @endif
                                </td>
                                <td class="relative py-3">
                                    @if ($manager->accountStatus() === \App\Enums\AccountStatus::Aktif)
                                        <form method="POST" action="{{ route('owner.managers.revoke', $manager->id) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                            >
                                                {{ $locale === 'en' ? 'Deactivate' : 'Nonaktifkan' }}<span class="sr-only"> — {{ $manager->nama }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('owner.managers.reactivate', $manager->id) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                            >
                                                {{ $locale === 'en' ? 'Reactivate' : 'Aktifkan kembali' }}<span class="sr-only"> — {{ $manager->nama }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </main>
    </body>
</html>
