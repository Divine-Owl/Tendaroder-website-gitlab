<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $media->nama }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $media->nama }}</h1>
                    <p class="mt-1 text-base text-ink-70">{{ $locale === 'en' ? 'Media detail' : 'Detail Media' }}</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a
                        href="{{ route('admin.media.edit', $media) }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ $locale === 'en' ? 'Edit' : 'Ubah' }}
                    </a>

                    <a
                        href="{{ route('admin.media.replace', $media) }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ $locale === 'en' ? 'Replace file' : 'Ganti berkas' }}
                    </a>

                    <a
                        href="{{ route('admin.media.delete', $media) }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                    >
                        {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                    </a>
                </div>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- The preview on the `--ink` ground, so the picture is not
                 washed out by bright chrome. The placeholder marker rides on
                 the image itself, so every screen that shows the file carries
                 it, not only this one (ruling R6). --}}
            <figure class="mt-8 border border-hairline bg-ink p-6">
                {{-- Decorative: the file's name is the page's h1 and any alt
                     text is printed as visible text on this screen, so
                     repeating it here would only double the announcement. --}}
                <img
                    src="{{ $media->url() }}"
                    alt=""
                    class="mx-auto max-h-[480px] w-auto"
                    @if ($media->label_contoh) data-placeholder="contoh" @endif
                />

                @if ($media->label_contoh)
                    <figcaption class="mt-4 border border-hairline px-2 py-1 text-[13px] text-ivory">{{ $locale === 'en' ? 'placeholder' : 'contoh' }}</figcaption>
                @endif
            </figure>

            @if (! $media->alt_text)
                <p class="mt-4 text-base text-rust">{{ $locale === 'en' ? 'The alt text is missing.' : 'Alt belum diisi.' }}</p>
            @endif

            <section class="mt-12">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Details' : 'Detail' }}</h2>

                <table class="mt-6 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Media details' : 'Detail media' }}">
                    <tbody>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                            <td class="py-3 pr-4 text-[13px]">{{ $media->nama }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Folder' : 'Folder' }}</th>
                            <td class="py-3 pr-4 text-[13px]">{{ $media->folder->label()['id'] }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</th>
                            <td class="py-3 pr-4 text-[13px]">{{ $media->jenis->label()['id'] }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Size' : 'Ukuran' }}</th>
                            <td class="py-3 pr-4 text-[13px] tabular-nums">{{ $media->ukuranTeks() }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Dimensions' : 'Dimensi' }}</th>
                            <td class="py-3 pr-4 text-[13px] tabular-nums">
                                @if ($media->lebar && $media->tinggi)
                                    {{ $media->lebar }} × {{ $media->tinggi }} px
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Original file' : 'Berkas asli' }}</th>
                            <td class="py-3 pr-4 text-[13px]">
                                <a
                                    href="{{ $media->originalUrl() }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >
                                    {{ $locale === 'en' ? 'Original file' : 'Berkas asli' }} →
                                </a>
                            </td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Path' : 'Path' }}</th>
                            <td class="py-3 pr-4 break-all text-[13px]">{{ $media->path }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Uploaded by' : 'Diunggah oleh' }}</th>
                            <td class="py-3 pr-4 text-[13px]">{{ $media->diunggahOleh?->nama ?? '—' }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Date' : 'Tanggal' }}</th>
                            <td class="py-3 pr-4 text-[13px] tabular-nums">{{ $media->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        <tr class="border-b border-hairline">
                            <th scope="row" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label' : 'Label' }}</th>
                            <td class="py-3 pr-4 text-[13px]">
                                @if ($media->label_contoh)
                                    {{ $locale === 'en' ? 'placeholder' : 'contoh' }}
                                @else
                                    {{ $locale === 'en' ? 'proven' : 'asli' }}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            {{-- The history is the row's own audit rows: there is no second
                 table, and every replace names the previous version it kept
                 (ruling R5). --}}
            <section class="mt-12">
                <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'History' : 'Riwayat' }}</h2>

                @if ($history->isEmpty())
                    <p class="mt-6 text-base text-ink-70">{{ $locale === 'en' ? 'No changes yet.' : 'Belum ada perubahan.' }}</p>
                @else
                    <table class="mt-6 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Media history' : 'Riwayat media' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Time' : 'Waktu' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Changes' : 'Perubahan' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $row)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px] tabular-nums">{{ $row->timestamp->format('d/m/Y H:i') }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        @switch ($row->action)
                                            @case('buat')
                                                {{ $locale === 'en' ? 'Created' : 'Dibuat' }}
                                                @break
                                            @case('ubah')
                                                {{ $locale === 'en' ? 'Changed' : 'Diubah' }}
                                                @break
                                            @case('hapus')
                                                {{ $locale === 'en' ? 'Deleted' : 'Dihapus' }}
                                                @break
                                            @default
                                                {{ $row->action }}
                                        @endswitch
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $actorNames[$row->actor_id] ?? '—' }}</td>
                                    <td class="py-3 text-[13px]">
                                        @php
                                            // The row's own before/after state: the
                                            // history names what changed, and a
                                            // replace names the file it kept.
                                            $sebelum = $row->before_value ?? [];
                                            $sesudah = $row->after_value ?? [];
                                            $versi = data_get($sebelum, 'path_versi');
                                        @endphp

                                        @if ($versi)
                                            {{-- A replace keeps the previous file
                                                 in the row's history, and the
                                                 audit row names where it went. --}}
                                            <p>{{ $locale === 'en' ? 'Previous version:' : 'Versi sebelumnya:' }} {{ $versi }}</p>
                                            <p class="text-ink-70">
                                                {{ \App\Models\Media::formatUkuran((int) data_get($sebelum, 'ukuran', 0)) }}
                                            </p>
                                        @elseif ($row->action === 'ubah')
                                            <ul>
                                                @foreach (['alt_text' => ($locale === 'en' ? 'Alt text' : 'Teks alt'), 'folder' => ($locale === 'en' ? 'Folder' : 'Folder'), 'label_contoh' => ($locale === 'en' ? 'Placeholder label' : 'Label contoh')] as $field => $label)
                                                    @php
                                                        $sebelumNilai = data_get($sebelum, $field);
                                                        $sesudahNilai = data_get($sesudah, $field);
                                                    @endphp

                                                    @if ($sebelumNilai !== $sesudahNilai)
                                                        <li>
                                                            {{ $label }}:
                                                            @if (is_bool($sebelumNilai))
                                                                {{ $sebelumNilai ? ($locale === 'en' ? 'yes' : 'ya') : ($locale === 'en' ? 'no' : 'tidak') }}
                                                            @else
                                                                {{ $sebelumNilai ?? '—' }}
                                                            @endif
                                                            →
                                                            @if (is_bool($sesudahNilai))
                                                                {{ $sesudahNilai ? ($locale === 'en' ? 'yes' : 'ya') : ($locale === 'en' ? 'no' : 'tidak') }}
                                                            @else
                                                                {{ $sesudahNilai ?? '—' }}
                                                            @endif
                                                        </li>
                                                    @endif
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-ink-70">—</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </main>
    </body>
</html>
