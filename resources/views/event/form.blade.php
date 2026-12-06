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
                    {{-- The event's identity is context only: the screen edits
                         its fields, never its id. --}}
                    <p class="mt-1 text-base text-ink-70">Event #{{ $event->id }}</p>
                @endif
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="nama_event" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event name' : 'Nama event' }}</label>
                    <input
                        id="nama_event"
                        type="text"
                        name="nama_event"
                        aria-invalid="{{ $errors->has('nama_event') ? 'true' : 'false' }}"
                        aria-describedby="nama_event-error"
                        value="{{ old('nama_event', $event->nama_event) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('nama_event'))
                        @foreach ($errors->get('nama_event') as $message)
                            <p @if ($loop->first) id="nama_event-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama_event'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="tanggal_event" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Date' : 'Tanggal' }}</label>
                    <input
                        id="tanggal_event"
                        type="date"
                        name="tanggal_event"
                        aria-invalid="{{ $errors->has('tanggal_event') ? 'true' : 'false' }}"
                        aria-describedby="tanggal_event-error"
                        value="{{ old('tanggal_event', $event->tanggal_event?->toDateString()) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('tanggal_event'))
                        @foreach ($errors->get('tanggal_event') as $message)
                            <p @if ($loop->first) id="tanggal_event-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['tanggal_event'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="lokasi" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Location' : 'Lokasi' }}</label>
                    <input
                        id="lokasi"
                        type="text"
                        name="lokasi"
                        aria-invalid="{{ $errors->has('lokasi') ? 'true' : 'false' }}"
                        aria-describedby="lokasi-error"
                        value="{{ old('lokasi', $event->lokasi) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('lokasi'))
                        @foreach ($errors->get('lokasi') as $message)
                            <p @if ($loop->first) id="lokasi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['lokasi'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="alamat" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Address' : 'Alamat' }}</label>
                    <input
                        id="alamat"
                        type="text"
                        name="alamat"
                        aria-invalid="{{ $errors->has('alamat') ? 'true' : 'false' }}"
                        aria-describedby="alamat-error"
                        value="{{ old('alamat', $event->alamat) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('alamat'))
                        @foreach ($errors->get('alamat') as $message)
                            <p @if ($loop->first) id="alamat-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['alamat'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="jam_mulai" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Start time' : 'Jam mulai' }}</label>
                    <input
                        id="jam_mulai"
                        type="time"
                        name="jam_mulai"
                        aria-invalid="{{ $errors->has('jam_mulai') ? 'true' : 'false' }}"
                        aria-describedby="jam_mulai-error"
                        value="{{ old('jam_mulai', $event->jam_mulai) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('jam_mulai'))
                        @foreach ($errors->get('jam_mulai') as $message)
                            <p @if ($loop->first) id="jam_mulai-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['jam_mulai'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="deskripsi" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Description' : 'Deskripsi' }}</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        aria-invalid="{{ $errors->has('deskripsi') ? 'true' : 'false' }}"
                        aria-describedby="deskripsi-error"
                        rows="5"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('deskripsi', $event->deskripsi) }}</textarea>


                    @if ($errors->has('deskripsi'))
                        @foreach ($errors->get('deskripsi') as $message)
                            <p @if ($loop->first) id="deskripsi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['deskripsi'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="status_event" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event status' : 'Status' }}</label>
                    <select
                        id="status_event"
                        name="status_event"
                        aria-invalid="{{ $errors->has('status_event') ? 'true' : 'false' }}"
                        aria-describedby="status_event-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- The options are the controller's list, so the legal
                             transitions live in the enum and never in a second
                             copy here. A new event is always planned: the
                             creation screen renders the one state it can
                             hold. --}}
                        @php
                            $selectedStatus = old('status_event', $event->status_event?->value ?? $statusOptions[0]->value);
                        @endphp
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option->value }}" @selected((string) $selectedStatus === $option->value)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>


                    @if ($errors->has('status_event'))
                        @foreach ($errors->get('status_event') as $message)
                            <p @if ($loop->first) id="status_event-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['status_event'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="client_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Linked client' : 'Pelanggan terkait' }}</label>
                    <select
                        id="client_id"
                        name="client_id"
                        aria-invalid="{{ $errors->has('client_id') ? 'true' : 'false' }}"
                        aria-describedby="client_id-error"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages, and it is
                             the default: an event may be recorded before a
                             Client account is linked. --}}
                        <option value="">Tanpa pelanggan / No client</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('client_id', $event->client_id) === (string) $client->id)>{{ $client->nama }} — {{ $client->email }}</option>
                        @endforeach
                    </select>


                    @if ($errors->has('client_id'))
                        @foreach ($errors->get('client_id') as $message)
                            <p @if ($loop->first) id="client_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['client_id'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $submitLabel }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('events.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
