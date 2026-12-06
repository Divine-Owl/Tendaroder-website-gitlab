<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Delete the media' : 'Hapus Media' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Delete the media' : 'Hapus Media' }}</h1>
            </header>

            @if ($notice)
                <p class="mt-6 border border-rust px-4 py-3 text-base text-rust">{{ tval($notice) }}</p>
            @endif

            <p class="mt-6 text-base">{{ $media->nama }}</p>

            @if ($usageCount > 0)
                {{-- A row that is in use is not deleted: the screen names the
                     places, so the visitor can clear them first. The delete
                     button is not rendered at all — the refusal is the
                     screen, not a disabled control (ruling R8). --}}
                <p class="mt-6 text-base">{{ $locale === 'en' ? 'The media is used in '.$usageCount.' places' : 'Media dipakai di '.$usageCount.' tempat' }}</p>

                <ul class="mt-4">
                    @foreach ($references as $reference)
                        <li class="text-[13px]">
                            <a href="{{ $reference['url'] }}" class="underline">{{ $reference['tempat'] }}</a>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-6 text-base">
                    {{ $locale === 'en' ? 'Replace the file or clear the reference first, then delete it.' : 'Ganti berkas atau lepaskan referensinya terlebih dahulu, lalu hapus.' }}
                </p>

                <p class="mt-8">
                    <a href="{{ route('admin.media.show', $media) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </p>
            @else
                <p class="mt-6 text-base">
                    {{ $locale === 'en' ? 'Delete this media? Its row is deleted, the file stays on the disk and can be restored.' : 'Hapus media ini? Baris datanya dihapus, berkas di disk tetap ada dan dapat dikembalikan.' }}
                </p>

                <form method="POST" action="{{ route('admin.media.destroy', $media) }}" class="mt-8">
                    @csrf

                    <div class="flex flex-wrap items-center gap-4">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                        >
                            {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                        </button>

                        <a href="{{ route('admin.media.show', $media) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                        </a>
                    </div>
                </form>
            @endif
        </main>
    </body>
</html>
