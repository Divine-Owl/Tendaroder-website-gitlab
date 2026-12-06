<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $konten->judul }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-4xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $konten->judul }}</h1>
                    <p class="mt-1 text-base text-ink-70">{{ tval($konten->jenis->label()) }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('admin.content.edit', $konten) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Edit' : 'Ubah' }}
                    </a>

                    <a href="{{ route('admin.content.history', $konten) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'History' : 'Riwayat' }}
                    </a>

                    <a href="{{ route('admin.content.delete', $konten) }}" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                        {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                    </a>
                </div>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            <section class="mt-8 border-t border-hairline">
                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Slug' : 'Slug' }}</p>
                    <p class="mt-1 text-[13px]">{{ $konten->slug }}</p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Public path' : 'Alamat publik' }}</p>

                    {{-- The path is shown as text: the public routes arrive
                         with Phase 5, and a link to a route that does not
                         exist yet would raise a 500. --}}
                    <p class="mt-2 text-[13px]">{{ $konten->url() }}</p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</p>
                    <p class="mt-2 text-[13px]">
                        {{-- The chip always carries its text: colour is never
                             the only signal. --}}
                        <span @class([
                            'border border-hairline px-2 py-1',
                            $statusTones[$konten->status->value] ?? null,
                        ])>{{ tval($konten->status->label()) }}</span>
                    </p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Article type' : 'Jenis artikel' }}</p>
                    <p class="mt-2 text-[13px]">
                        @if ($konten->jenis_artikel)
                            {{ tval($konten->jenis_artikel->label()) }}
                        @else
                            —
                        @endif
                    </p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Hero image' : 'Gambar utama' }}</p>
                    <p class="mt-2 text-[13px]">
                        @if ($konten->media)
                            {{ $konten->media->nama }}
                        @else
                            —
                        @endif
                    </p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Author' : 'Penulis' }}</p>
                    <p class="mt-2 text-[13px]">{{ $konten->penulis?->nama ?? '—' }}</p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Parent page' : 'Halaman induk' }}</p>
                    <p class="mt-2 text-[13px]">
                        @if ($konten->induk)
                            <a href="{{ route('admin.content.show', $konten->induk) }}" class="underline">{{ $konten->induk->judul }}</a>
                        @else
                            —
                        @endif
                    </p>
                </div>

                <div class="border-b border-hairline py-4">
                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Child pages' : 'Halaman anak' }}</p>

                    @if ($children->isEmpty())
                        <p class="mt-2 text-base text-ink-70">{{ $locale === 'en' ? 'No child pages.' : 'Belum ada halaman anak.' }}</p>
                    @else
                        <ul class="mt-2">
                            @foreach ($children as $child)
                                <li class="text-[13px]">
                                    <a href="{{ route('admin.content.show', $child) }}" class="underline">{{ $child->judul }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if ($konten->event)
                    <div class="border-b border-hairline py-4">
                        <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Linked event' : 'Event terkait' }}</p>
                        <p class="mt-2 text-[13px]">{{ $konten->event->nama_event }}</p>
                    </div>
                @endif
            </section>

            <section class="mt-12">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'The last changes' : 'Perubahan terakhir' }}</h2>
                    </div>

                    <a href="{{ route('admin.content.history', $konten) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Full history' : 'Riwayat lengkap' }}
                    </a>
                </div>

                @if ($history->isEmpty())
                    <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'No changes yet.' : 'Belum ada perubahan.' }}</p>
                @else
                    <div class="mt-4 border-t border-hairline">
                        @foreach ($history as $row)
                            <div class="border-b border-hairline py-4">
                                <p class="text-[13px] tabular-nums">{{ $row->timestamp->format('d/m/Y H:i') }}</p>
                                <p class="mt-1 text-[13px]">{{ $actorNames[$row->actor_id] ?? '—' }}</p>
                                <p class="mt-1 text-[13px]">{{ implode(', ', array_keys($row->after_value ?? [])) }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </main>
    </body>
</html>
