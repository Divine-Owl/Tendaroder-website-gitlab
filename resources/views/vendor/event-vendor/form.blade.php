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

                {{-- The event and the relation are context only: the screen edits
                     a relation's fields, never its id or its parent. --}}
                <p class="mt-1 text-base text-ink-70">
                    Event #{{ $event->id }} · {{ $event->nama_event }}
                    @if ($mode === 'edit')
                        · {{ $locale === 'en' ? 'Relation' : 'Relasi' }} #{{ $relation->id }}
                    @endif
                </p>
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="vendor_id" class="block text-[13px] uppercase tracking-[0.14em]">Vendor</label>
                    <select
                        id="vendor_id"
                        name="vendor_id"
                        aria-invalid="{{ $errors->has('vendor_id') ? 'true' : 'false' }}"
                        aria-describedby="vendor_id-error"
                        required
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">Pilih vendor / Select a vendor</option>
                        @foreach ($vendors as $option)
                            <option
                                value="{{ $option->id }}"
                                @selected(old('vendor_id', $relation->vendor_id) == $option->id)
                            >
                                {{ $option->nama_vendor }}
                                @if ($option->status_vendor->value !== 'Aktif' || $option->trashed())
                                    — {{ $locale === 'en' ? 'Inactive' : 'Nonaktif' }}
                                @endif
                            </option>
                        @endforeach
                    </select>


                    @if ($errors->has('vendor_id'))
                        @foreach ($errors->get('vendor_id') as $message)
                            <p @if ($loop->first) id="vendor_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['vendor_id'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="kebutuhan_event_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event need' : 'Kebutuhan event' }}</label>
                    <select
                        id="kebutuhan_event_id"
                        name="kebutuhan_event_id"
                        aria-invalid="{{ $errors->has('kebutuhan_event_id') ? 'true' : 'false' }}"
                        aria-describedby="kebutuhan_event_id-error"
                        required
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">Pilih kebutuhan / Select a need</option>
                        @foreach ($needs as $option)
                            <option
                                value="{{ $option->id }}"
                                @selected(old('kebutuhan_event_id', $relation->kebutuhan_event_id) == $option->id)
                            >
                                {{ $option->nama_kebutuhan }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-base text-ink-70">{{ $locale === 'en' ? 'Select the event need this vendor will fulfil.' : 'Pilih kebutuhan yang akan dipenuhi vendor ini.' }}</p>

                    @if ($errors->has('kebutuhan_event_id'))
                        @foreach ($errors->get('kebutuhan_event_id') as $message)
                            <p @if ($loop->first) id="kebutuhan_event_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['kebutuhan_event_id'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-6 border border-hairline px-4 py-3">
                    <p class="text-base text-ink-70">
                        {{ $locale === 'en' ? 'This link will be Pending Approval until the Owner decides.' : 'Relasi ini akan berstatus Menunggu Persetujuan sampai Owner memutuskan.' }}
                    </p>
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $submitLabel }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ $cancelUrl }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
