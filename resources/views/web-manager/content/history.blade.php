<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Content history' : 'Riwayat Konten' }} — {{ config('app.name') }}</title>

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
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Content history' : 'Riwayat Konten' }}</h1>
                <p class="mt-2 text-base">{{ $konten->judul }}</p>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            @php
                // The audit payload holds the stored values: a string, a
                // number or nothing at all. The screen shows them as they
                // are, never as a serialised blob.
                $readable = function (mixed $value): string {
                    if ($value === null || $value === '') {
                        return '—';
                    }

                    return is_scalar($value) ? (string) $value : (string) json_encode($value);
                };
            @endphp

            @if ($history->isEmpty())
                <p class="mt-8 text-base text-ink-70">{{ $locale === 'en' ? 'No changes yet.' : 'Belum ada perubahan.' }}</p>
            @else
                <div class="mt-8 border-t border-hairline">
                    @foreach ($history as $row)
                        @php
                            // The changed fields are the ones the audit row
                            // names on either side of the change.
                            $fields = array_values(array_unique(array_merge(
                                array_keys($row->before_value ?? []),
                                array_keys($row->after_value ?? []),
                            )));
                        @endphp

                        <div class="border-b border-hairline py-6">
                            <div class="flex flex-wrap items-baseline justify-between gap-4">
                                <div>
                                    <p class="text-[13px] tabular-nums">{{ $row->timestamp->format('d/m/Y H:i') }}</p>
                                    <p class="mt-1 text-[13px]">{{ $actorNames[$row->actor_id] ?? '—' }}</p>
                                </div>

                                {{-- Restoring is a change of its own: it writes a new
                                     audit row, so the log is never rewritten. It is
                                     destructive enough to wear the rust tone. --}}
                                <form method="POST" action="{{ route('admin.content.restore', [$konten, $row->id]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                        {{ $locale === 'en' ? 'Restore this version' : 'Kembalikan versi ini' }}
                                    </button>
                                </form>
                            </div>

                            @foreach ($fields as $field)
                                <div class="mt-4">
                                    <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $field }}</p>

                                    <p class="mt-2 text-[13px]">
                                        <span class="text-base text-ink-70">{{ $locale === 'en' ? 'Before:' : 'Sebelum:' }}</span>
                                        {{ \Illuminate\Support\Str::limit($readable($row->before_value[$field] ?? null), 120) }}
                                    </p>

                                    <p class="mt-1 text-[13px]">
                                        <span class="text-base text-ink-70">{{ $locale === 'en' ? 'After:' : 'Sesudah:' }}</span>
                                        {{ \Illuminate\Support\Str::limit($readable($row->after_value[$field] ?? null), 120) }}
                                    </p>

                                    {{-- The full text stays one click away: a
                                         truncated line is a summary, not the
                                         record. --}}
                                    <details class="mt-2">
                                        <summary class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'See the full text' : 'Lihat penuh' }}</summary>
                                        <p class="mt-2 text-[13px]">{{ $readable($row->before_value[$field] ?? null) }}</p>
                                        <p class="mt-1 text-[13px]">{{ $readable($row->after_value[$field] ?? null) }}</p>
                                    </details>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif

            <p class="mt-8">
                <a href="{{ route('admin.content.show', $konten) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Back to the content' : 'Kembali ke konten' }}
                </a>
            </p>
        </main>
    </body>
</html>
