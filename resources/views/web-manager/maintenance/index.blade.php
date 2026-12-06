<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Maintenance' : 'Pemeliharaan' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Maintenance' : 'Pemeliharaan' }}</h1>
                </div>

                <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Back to the dashboard' : 'Kembali ke dasbor' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- 1. The cache: the public cache and the compiled views are
                 cleared together, and the action writes its own audit row. --}}
            <section class="mt-12">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Cache' : 'Cache' }}</h2>

                <p class="mt-4 text-base">
                    {{ $locale === 'en' ? 'The public cache and the compiled views are cleared together.' : 'Cache publik dan tampilan terkompilasi dibersihkan bersama-sama.' }}
                </p>

                <form method="POST" action="{{ route('admin.maintenance.cache') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em]">
                        {{ $locale === 'en' ? 'Clear the cache' : 'Bersihkan cache' }}
                    </button>
                </form>
            </section>

            {{-- 2. The backup: the manual run and its history. The history is
                 the `backup` audit rows, newest first. --}}
            <section class="mt-12">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-6">
                    <div>
                        <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Backup' : 'Backup' }}</h2>
                    </div>

                    <form method="POST" action="{{ route('admin.maintenance.backup') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Run the backup' : 'Jalankan backup' }}
                        </button>
                    </form>
                </div>

                @if ($riwayat->isEmpty())
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No backups yet.' : 'Belum ada backup.' }}</p>
                    </div>
                @else
                    <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Backup history' : 'Riwayat backup' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Time' : 'Waktu' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'File' : 'Berkas' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Size' : 'Ukuran' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Reason' : 'Alasan' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayat as $row)
                                @php
                                    // The backup's own facts: the row is the
                                    // history, so the screen reads them from
                                    // the audit payload.
                                    $status = $row->after_value['status'] ?? null;
                                    $ukuran = $row->after_value['ukuran'] ?? null;
                                @endphp
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px] tabular-nums">
                                        {{ $row->timestamp->format('d/m/Y H:i') }}
                                    </td>

                                    <td class="py-3 pr-4 text-[13px]">
                                        {{ $row->after_value['berkas'] ?? '—' }}
                                    </td>

                                    <td class="py-3 pr-4 text-[13px] tabular-nums text-right">
                                        {{ $ukuran === null ? '—' : \App\Models\Media::formatUkuran((int) $ukuran) }}
                                    </td>

                                    <td class="py-3 pr-4 text-[13px]">
                                        {{-- The chip always carries its text:
                                             colour is never the only signal. --}}
                                        @if ($status === 'berhasil')
                                            <span class="inline-flex items-center rounded-full border border-hairline px-3 py-1 text-[12px] uppercase tracking-[0.08em] text-forest">{{ $locale === 'en' ? 'Succeeded' : 'Berhasil' }}</span>
                                        @elseif ($status === 'gagal')
                                            <span class="inline-flex items-center rounded-full border border-hairline px-3 py-1 text-[12px] uppercase tracking-[0.08em] text-rust">{{ $locale === 'en' ? 'Failed' : 'Gagal' }}</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-hairline px-3 py-1 text-[12px] uppercase tracking-[0.08em]">—</span>
                                        @endif
                                    </td>

                                    <td class="py-3 text-[13px]">
                                        {{ $row->after_value['alasan'] ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if ($backupTerakhir)
                        <p class="mt-4 text-base text-ink-70">
                            {{ $locale === 'en' ? 'Last successful backup:' : 'Backup terakhir yang berhasil:' }}
                            {{ $backupTerakhir->timestamp->format('d/m/Y H:i') }}
                        </p>
                    @endif
                @endif
            </section>

            {{-- 3. The three integrity checks. Each block carries its count,
                 up to ten rows, and a link to the screen that fixes the row. --}}
            <section class="mt-12">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Integrity' : 'Integritas' }}</h2>

                @if ($tanpaAlt['jumlah'] === 0 && $tautanRusak['jumlah'] === 0 && $tanpaTerjemahan['jumlah'] === 0)
                    <p class="mt-6 text-base text-ink-70">{{ $locale === 'en' ? 'No issues found.' : 'Tidak ada masalah.' }}</p>
                @endif

                {{-- The media without alt text. --}}
                <div class="mt-8 border-t border-hairline pt-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Media without alt text' : 'Media tanpa alt text' }}</p>
                        </div>

                        <p class="text-[28px] leading-none tabular-nums text-right">{{ $tanpaAlt['jumlah'] }}</p>
                    </div>

                    @if ($tanpaAlt['jumlah'] === 0)
                        <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'No media is missing alt text.' : 'Belum ada media tanpa alt text.' }}</p>
                    @else
                        <ul class="mt-4 border-t border-hairline">
                            @foreach ($tanpaAlt['baris'] as $row)
                                <li class="border-b border-hairline py-3 text-[13px]">
                                    <a href="{{ route('admin.media.show', $row) }}" class="underline">{{ $row->nama }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- The broken internal links. --}}
                <div class="mt-8 border-t border-hairline pt-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Broken links' : 'Tautan rusak' }}</p>
                        </div>

                        <p class="text-[28px] leading-none tabular-nums text-right">{{ $tautanRusak['jumlah'] }}</p>
                    </div>

                    @if ($tautanRusak['jumlah'] === 0)
                        <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'No broken links.' : 'Tidak ada tautan rusak.' }}</p>
                    @else
                        <ul class="mt-4 border-t border-hairline">
                            @foreach ($tautanRusak['baris'] as $row)
                                <li class="border-b border-hairline py-3 text-[13px]">
                                    <a href="{{ route('admin.content.show', $row['konten_id']) }}" class="underline">
                                        {{ $row['judul'] }}
                                    </a>
                                    <span class="block">{{ $row['tautan'] }}</span>
                                    <span class="block text-rust">{{ $row['sebab'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- The pages missing a translation. --}}
                <div class="mt-8 border-t border-hairline pt-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Pages without a translation' : 'Halaman tanpa terjemahan' }}</p>
                        </div>

                        <p class="text-[28px] leading-none tabular-nums text-right">{{ $tanpaTerjemahan['jumlah'] }}</p>
                    </div>

                    @if ($tanpaTerjemahan['jumlah'] === 0)
                        <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'Every page is translated.' : 'Semua halaman sudah diterjemahkan.' }}</p>
                    @else
                        <ul class="mt-4 border-t border-hairline">
                            @foreach ($tanpaTerjemahan['baris'] as $row)
                                <li class="border-b border-hairline py-3 text-[13px]">
                                    <a href="{{ route('admin.content.show', $row) }}" class="underline">{{ $row->judul }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            {{-- 4. The export: the platform's own data, and nothing else. --}}
            <section class="mt-12">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Data export' : 'Ekspor data' }}</h2>

                <p class="mt-4 text-base">
                    {{ $locale === 'en' ? 'The export carries four sections: settings, content, media and redirects. Account data is not included.' : 'Ekspor memuat empat bagian: pengaturan, konten, media, dan pengalihan. Data akun tidak disertakan.' }}
                </p>

                <form method="POST" action="{{ route('admin.maintenance.export') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em]">
                        {{ $locale === 'en' ? 'Export data (JSON)' : 'Ekspor data (JSON)' }}
                    </button>
                </form>
            </section>

            {{-- 5. The maintenance mode. It is a setting, never
                 `artisan down`: a `.down` file would outlive a crashed
                 process and poison every later request. --}}
            <section class="mt-12 border-t border-hairline pt-6">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Maintenance mode' : 'Mode pemeliharaan' }}</h2>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    @if ($mode)
                        <span class="border border-hairline px-2 py-1 text-rust">{{ $locale === 'en' ? 'active' : 'aktif' }}</span>
                        <span class="text-[13px]">{{ $locale === 'en' ? 'Visitors see the maintenance page.' : 'Pengunjung melihat halaman pemeliharaan.' }}</span>
                    @else
                        <span class="border border-hairline px-2 py-1 text-forest">{{ $locale === 'en' ? 'inactive' : 'nonaktif' }}</span>
                        <span class="text-[13px]">{{ $locale === 'en' ? 'The site is open to visitors.' : 'Situs terbuka untuk pengunjung.' }}</span>
                    @endif
                </div>

                <p class="mt-4 text-base">
                    {{ $locale === 'en' ? 'While the mode is on, public visitors see the maintenance page and internal access stays open.' : 'Saat mode aktif, pengunjung publik melihat halaman pemeliharaan, sementara akses internal tetap terbuka.' }}
                </p>

                <form method="POST" action="{{ route('admin.maintenance.mode') }}" class="mt-4">
                    @csrf

                    {{-- The hidden `0` sits beside the checkbox, so an
                         unchecked box posts an explicit "off" instead of
                         nothing at all. --}}
                    <input type="hidden" name="aktif" value="0">

                    <label for="aktif" class="flex items-center gap-3 text-[13px]">
                        <input
                            id="aktif"
                            type="checkbox"
                            name="aktif"
                            value="1"
                            @checked($mode)
                            class="rounded-none border border-hairline"
                        >
                        <span>{{ $locale === 'en' ? 'Enable maintenance mode' : 'Aktifkan mode pemeliharaan' }}</span>
                    </label>

                    <button type="submit" class="mt-4 border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em]">
                        {{ $locale === 'en' ? 'Save the mode' : 'Simpan mode' }}
                    </button>
                </form>
            </section>
        </main>
    </body>
</html>
