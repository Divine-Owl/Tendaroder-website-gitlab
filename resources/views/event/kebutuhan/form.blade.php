<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $heading }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? $headingEnglish : $heading }}</h1>

                {{-- The event and the need are context only: the screen edits a
                     need's fields, never its id or its parent. --}}
                <p class="mt-1 text-base text-ink-70">
                    Event #{{ $event->id }} · {{ $event->nama_event }}
                    @if ($mode === 'edit')
                        · {{ $locale === 'en' ? 'Need' : 'Kebutuhan' }} #{{ $need->id }}
                    @endif
                </p>
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="nama_kebutuhan" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need name' : 'Nama kebutuhan' }}</label>
                    <input
                        id="nama_kebutuhan"
                        type="text"
                        name="nama_kebutuhan"
                        aria-invalid="{{ $errors->has('nama_kebutuhan') ? 'true' : 'false' }}"
                        aria-describedby="nama_kebutuhan-error"
                        value="{{ old('nama_kebutuhan', $need->nama_kebutuhan) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('nama_kebutuhan'))
                        @foreach ($errors->get('nama_kebutuhan') as $message)
                            <p @if ($loop->first) id="nama_kebutuhan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama_kebutuhan'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="jumlah" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Quantity' : 'Jumlah' }}</label>
                    <input
                        id="jumlah"
                        type="number"
                        name="jumlah"
                        aria-invalid="{{ $errors->has('jumlah') ? 'true' : 'false' }}"
                        aria-describedby="jumlah-error"
                        min="1"
                        step="1"
                        value="{{ old('jumlah', $need->jumlah) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('jumlah'))
                        @foreach ($errors->get('jumlah') as $message)
                            <p @if ($loop->first) id="jumlah-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['jumlah'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="harga" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Price' : 'Harga (Rp)' }}</label>
                    <input
                        id="harga"
                        type="number"
                        name="harga"
                        aria-invalid="{{ $errors->has('harga') ? 'true' : 'false' }}"
                        aria-describedby="harga-error"
                        min="0"
                        step="1"
                        value="{{ old('harga', $need->harga) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('harga'))
                        @foreach ($errors->get('harga') as $message)
                            <p @if ($loop->first) id="harga-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['harga'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $submitLabel }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']) }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
