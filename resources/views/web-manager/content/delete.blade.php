<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Delete the content' : 'Hapus Konten' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Delete the content' : 'Hapus Konten' }}</h1>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            <p class="mt-8 text-base">{{ $locale === 'en' ? 'This page will be deleted:' : 'Halaman ini akan dihapus:' }}</p>
            <p class="mt-2 text-2xl font-medium">{{ $konten->judul }}</p>
            <p class="mt-1 text-[13px]">{{ $konten->url() }}</p>

            <p class="mt-6 text-base text-ink-70">
                {{ $locale === 'en' ? 'The page\'s text stays in the audit log, so the words do not go with the page.' : 'Isi halaman tetap tersimpan di audit log, sehingga teksnya tidak hilang bersama halamannya.' }}
            </p>

            @if ($children->isNotEmpty())
                {{-- A row with children is not deleted: the screen names them,
                     and the delete is refused until they are moved. --}}
                <section class="mt-8">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Child pages' : 'Halaman anak' }}</h2>

                    <p class="mt-3 text-base text-rust">
                        {{ $locale === 'en' ? 'This page cannot be deleted while it still has child pages.' : 'Halaman ini tidak dapat dihapus selama masih memiliki halaman anak.' }}
                    </p>

                    <ul class="mt-3">
                        @foreach ($children as $child)
                            <li class="text-[13px]">
                                <a href="{{ route('admin.content.show', $child) }}" class="underline">{{ $child->judul }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <form method="POST" action="{{ route('admin.content.destroy', $konten) }}" class="mt-8 flex flex-wrap items-center gap-4">
                @csrf

                <button type="submit" class="border border-rust px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-rust">
                    {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                </button>

                <a href="{{ route('admin.content.show', $konten) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                </a>
            </form>
        </main>
    </body>
</html>
