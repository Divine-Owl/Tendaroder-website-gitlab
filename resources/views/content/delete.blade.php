<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Delete' : 'Hapus' }} {{ $label['id'] }} — {{ config('app.name') }}</title>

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
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($copy['delete']) }} {{ $label['id'] }}</h1>
                <p class="mt-1 text-base text-ink-70">Delete the row</p>
            </header>

            @if ($notice)
                {{-- The screen's own notice: the pair the notice map carries. --}}
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ $notice['id'] }}</p>
                    <p class="mt-1 text-base text-ink-70">{{ $notice['en'] }}</p>
                </div>
            @endif

            <div class="mt-8 flex flex-col gap-6 border-b border-hairline pb-6">
                <p class="text-base text-ink-70">
                    {{ tval($copy['thisRow']) }} {{ $label['id'] }} — {{ $row?->id }}
                </p>
                <p class="text-base text-ink-70">
                    {{ $row?->{$titleColumn} ?? '—' }}
                </p>
                <p class="text-base text-ink-70">
                    {{ tval($copy['deleteBody']) }}
                </p>
                <p class="mt-1 text-base text-ink-70">
                    The row leaves the public pages when deleted — no restore path; an audit row writes the `hapus` and keeps the referent.
                </p>
            </div>

            <div class="mt-8 flex flex-wrap gap-6">
                <form method="POST" action="{{ route('content.destroy', [$type, $row->id]) }}">
                    @csrf
                    <button type="submit" class="border border-rust px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-rust">
                        {{ tval($copy['delete']) }}
                    </button>
                    <p class="mt-1 text-[13px] text-ink-70">
                        Delete the row — it leaves no restore path
                    </p>
                </form>

                <a href="{{ route('content.delete', [$type, $row->id]) }}" class="border border-hairline px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    Batal / Back
                </a>
            </div>
        </main>
    </body>
</html>
