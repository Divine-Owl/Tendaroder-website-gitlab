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

                @if ($mode === 'edit')
                    {{-- The expenditure's identity is context only: the screen
                         edits its fields, never its id. --}}
                    <p class="mt-1 text-base text-ink-70">Pengeluaran #{{ $pengeluaran->id }}</p>
                @endif
            </header>

            @include('partials.form-errors')

            {{-- The line you came from is the line you record against: the
                 parent is carried by the route and never chosen here (spec
                 amendment A4). --}}
            <dl class="mt-4 grid gap-2 rounded-none border border-hairline p-4 text-[13px]">
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-[11px] uppercase tracking-[0.14em]">Event</dt>
                    <dd>{{ $budget->event->nama_event }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget' : 'Anggaran' }}</dt>
                    <dd>{{ $budget->nama_anggaran }} · {{ $budget->kategori_biaya }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget amount' : 'Jumlah anggaran' }}</dt>
                    <dd class="tabular-nums">{{ $rupiah($budget->anggaran) }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="tanggal_pengeluaran" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Expenditure date' : 'Tanggal pengeluaran' }}</label>
                    <input
                        id="tanggal_pengeluaran"
                        type="date"
                        name="tanggal_pengeluaran"
                        aria-invalid="{{ $errors->has('tanggal_pengeluaran') ? 'true' : 'false' }}"
                        aria-describedby="tanggal_pengeluaran-error"
                        value="{{ old('tanggal_pengeluaran', $pengeluaran->tanggal_pengeluaran?->toDateString() ?? now()->toDateString()) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('tanggal_pengeluaran'))
                        @foreach ($errors->get('tanggal_pengeluaran') as $message)
                            <p @if ($loop->first) id="tanggal_pengeluaran-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['tanggal_pengeluaran'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="jumlah" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Amount' : 'Jumlah' }}</label>
                    <input
                        id="jumlah"
                        type="number"
                        name="jumlah"
                        aria-invalid="{{ $errors->has('jumlah') ? 'true' : 'false' }}"
                        aria-describedby="jumlah-error"
                        min="0"
                        step="1"
                        value="{{ old('jumlah', $pengeluaran->jumlah) }}"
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
                    <label for="keterangan" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Notes' : 'Keterangan' }}</label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}"
                        aria-describedby="keterangan-error"
                        rows="5"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('keterangan', $pengeluaran->keterangan) }}</textarea>


                    @if ($errors->has('keterangan'))
                        @foreach ($errors->get('keterangan') as $message)
                            <p @if ($loop->first) id="keterangan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['keterangan'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $submitLabel }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('events.show', ['event' => $budget->event_id, 'tab' => 'anggaran']) }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
