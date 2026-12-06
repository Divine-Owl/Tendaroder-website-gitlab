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
                    {{-- The line's identity is context only: the screen edits
                         its fields, never its id. --}}
                    <p class="mt-1 text-base text-ink-70">Anggaran #{{ $budget->id }}</p>
                @endif
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="event_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event' : 'Event' }}</label>
                    @php
                        // The selected event: the visitor's own choice when
                        // there is one, the line's own event on the edit
                        // screen, the event the screen was opened for on the
                        // creation screen. A crafted payload may put an array
                        // in the field, and an array has nothing to select.
                        $oldEventId = old('event_id');
                        $selectedEventId = is_scalar($oldEventId)
                            ? (string) $oldEventId
                            : (string) ($budget->event_id ?? $seedEventId);
                    @endphp
                    <select
                        id="event_id"
                        name="event_id"
                        aria-invalid="{{ $errors->has('event_id') ? 'true' : 'false' }}"
                        aria-describedby="event_id-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages: the
                             visitor must choose the event the budget belongs
                             to. --}}
                        <option value="">Pilih event / Select an event</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected($selectedEventId === (string) $event->id)>{{ $event->nama_event }}</option>
                        @endforeach
                    </select>


                    @if ($errors->has('event_id'))
                        @foreach ($errors->get('event_id') as $message)
                            <p @if ($loop->first) id="event_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['event_id'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="nama_anggaran" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget name' : 'Nama anggaran' }}</label>
                    <input
                        id="nama_anggaran"
                        type="text"
                        name="nama_anggaran"
                        aria-invalid="{{ $errors->has('nama_anggaran') ? 'true' : 'false' }}"
                        aria-describedby="nama_anggaran-error"
                        value="{{ old('nama_anggaran', $budget->nama_anggaran) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('nama_anggaran'))
                        @foreach ($errors->get('nama_anggaran') as $message)
                            <p @if ($loop->first) id="nama_anggaran-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama_anggaran'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="kategori_biaya" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Cost category' : 'Kategori biaya' }}</label>
                    <input
                        id="kategori_biaya"
                        type="text"
                        name="kategori_biaya"
                        aria-invalid="{{ $errors->has('kategori_biaya') ? 'true' : 'false' }}"
                        aria-describedby="kategori_biaya-error"
                        value="{{ old('kategori_biaya', $budget->kategori_biaya) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('kategori_biaya'))
                        @foreach ($errors->get('kategori_biaya') as $message)
                            <p @if ($loop->first) id="kategori_biaya-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['kategori_biaya'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="anggaran" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget amount' : 'Jumlah anggaran' }}</label>
                    <input
                        id="anggaran"
                        type="number"
                        name="anggaran"
                        aria-invalid="{{ $errors->has('anggaran') ? 'true' : 'false' }}"
                        aria-describedby="anggaran-error"
                        min="0"
                        step="1"
                        value="{{ old('anggaran', $budget->anggaran) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    <p class="mt-1 text-base text-ink-70">{{ $locale === 'en' ? 'Budget is the maximum value for this line.' : 'Anggaran adalah nilai maksimum untuk pos ini.' }}</p>

                    @if ($errors->has('anggaran'))
                        @foreach ($errors->get('anggaran') as $message)
                            <p @if ($loop->first) id="anggaran-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['anggaran'] ?? [] as $line)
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
                    >{{ old('keterangan', $budget->keterangan) }}</textarea>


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
                <a href="{{ route('budgets.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
