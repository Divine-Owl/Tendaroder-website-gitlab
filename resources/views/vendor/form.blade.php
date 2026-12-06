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
                    <p class="mt-1 text-base text-ink-70">Vendor #{{ $vendor->id }}</p>
                @endif
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $formAction }}" class="mt-8">
                @csrf

                <div>
                    <label for="nama_vendor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor name' : 'Nama vendor' }}</label>
                    <input
                        id="nama_vendor"
                        type="text"
                        name="nama_vendor"
                        aria-invalid="{{ $errors->has('nama_vendor') ? 'true' : 'false' }}"
                        aria-describedby="nama_vendor-error"
                        value="{{ old('nama_vendor', $vendor->nama_vendor) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('nama_vendor'))
                        @foreach ($errors->get('nama_vendor') as $message)
                            <p @if ($loop->first) id="nama_vendor-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama_vendor'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="jenis_vendor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis layanan' }}</label>
                    <input
                        id="jenis_vendor"
                        type="text"
                        name="jenis_vendor"
                        aria-invalid="{{ $errors->has('jenis_vendor') ? 'true' : 'false' }}"
                        aria-describedby="jenis_vendor-error"
                        value="{{ old('jenis_vendor', $vendor->jenis_vendor) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('jenis_vendor'))
                        @foreach ($errors->get('jenis_vendor') as $message)
                            <p @if ($loop->first) id="jenis_vendor-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['jenis_vendor'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="alamat" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Address' : 'Alamat' }}</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        aria-invalid="{{ $errors->has('alamat') ? 'true' : 'false' }}"
                        aria-describedby="alamat-error"
                        rows="3"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('alamat', $vendor->alamat) }}</textarea>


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
                    <label for="kontak" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Contact' : 'Kontak' }}</label>
                    <input
                        id="kontak"
                        type="text"
                        name="kontak"
                        aria-invalid="{{ $errors->has('kontak') ? 'true' : 'false' }}"
                        aria-describedby="kontak-error"
                        value="{{ old('kontak', $vendor->kontak) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />


                    @if ($errors->has('kontak'))
                        @foreach ($errors->get('kontak') as $message)
                            <p @if ($loop->first) id="kontak-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['kontak'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="status_vendor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor status' : 'Status Vendor' }}</label>
                    <select
                        id="status_vendor"
                        name="status_vendor"
                        aria-invalid="{{ $errors->has('status_vendor') ? 'true' : 'false' }}"
                        aria-describedby="status_vendor-error"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @php
                            $selectedStatus = old('status_vendor', $selectedStatus->value);
                        @endphp
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option->value }}" @selected((string) $selectedStatus === $option->value)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>


                    @if ($errors->has('status_vendor'))
                        @foreach ($errors->get('status_vendor') as $message)
                            <p @if ($loop->first) id="status_vendor-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['status_vendor'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $submitLabel }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('vendors.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
