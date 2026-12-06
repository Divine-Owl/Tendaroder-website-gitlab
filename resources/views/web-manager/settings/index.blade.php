<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Site configuration' : 'Konfigurasi Situs' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Site configuration' : 'Konfigurasi Situs' }}</h1>
            </header>

            @if ($notice)
                <div role="status" class="fragment-in mt-6 border border-hairline px-4 py-3">
                    <p class="text-base">{{ tval($notice) }}</p>
                </div>
            @endif

            @php
                // The two menus are ordered lists of label/path pairs. The
                // form always offers the same number of rows, and a blank
                // row is dropped when the form is saved.
                $menuUtama = is_array($values['navigasi.utama'] ?? null) ? $values['navigasi.utama'] : [];
                $menuFooter = is_array($values['navigasi.footer'] ?? null) ? $values['navigasi.footer'] : [];
                $tagline = is_array($values['identitas.tagline'] ?? null) ? $values['identitas.tagline'] : [];
                $sosial = is_array($values['kontak.sosial'] ?? null) ? $values['kontak.sosial'] : [];
            @endphp

            <form method="POST" action="{{ route('admin.site.update') }}" class="mt-8">
                @csrf

                {{-- The identity: the name the site answers to and the two
                     marks it shows. --}}
                <section class="border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Identity' : 'Identitas' }}</h2>

                    <div class="mt-6">
                        <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</label>
                        <input
                            id="nama"
                            type="text"
                            name="nama"
                            aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                            aria-describedby="nama-error"
                            value="{{ old('nama', $values['identitas.nama'] ?? '') }}"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('nama'))
                            @foreach ($errors->get('nama') as $message)
                                <p @if ($loop->first) id="nama-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['nama'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="tagline_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Tagline (ID)' : 'Tagline (ID)' }}</label>
                            <input
                                id="tagline_id"
                                type="text"
                                name="tagline_id"
                                aria-invalid="{{ $errors->has('tagline_id') ? 'true' : 'false' }}"
                                aria-describedby="tagline_id-error"
                                value="{{ old('tagline_id', $tagline['id'] ?? '') }}"
                                maxlength="255"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            />

                            @if ($errors->has('tagline_id'))
                                @foreach ($errors->get('tagline_id') as $message)
                                    <p @if ($loop->first) id="tagline_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['tagline_id'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif
                        </div>

                        <div>
                            <label for="tagline_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Tagline (EN)' : 'Tagline (EN)' }}</label>
                            <input
                                id="tagline_en"
                                type="text"
                                name="tagline_en"
                                aria-invalid="{{ $errors->has('tagline_en') ? 'true' : 'false' }}"
                                aria-describedby="tagline_en-error"
                                value="{{ old('tagline_en', $tagline['en'] ?? '') }}"
                                maxlength="255"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            />

                            @if ($errors->has('tagline_en'))
                                @foreach ($errors->get('tagline_en') as $message)
                                    <p @if ($loop->first) id="tagline_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['tagline_en'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="logo_media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Logo' : 'Logo' }}</label>
                            <select
                                id="logo_media_id"
                                name="logo_media_id"
                                data-media-picker
                                data-preview-img="preview-logo"
                                data-preview-empty="preview-logo-empty"
                                aria-invalid="{{ $errors->has('logo_media_id') ? 'true' : 'false' }}"
                                aria-describedby="logo_media_id-error"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                <option value="">{{ tval(['id' => 'Kosongkan (tanpa logo)', 'en' => 'None (no logo)']) }}</option>
                                @foreach ($mediaOptions as $media)
                                    <option
                                        value="{{ $media->id }}"
                                        data-url="{{ $media->url() }}"
                                        data-alt="{{ $media->alt_text }}"
                                        @selected((string) old('logo_media_id', $values['identitas.logo_media_id'] ?? '') === (string) $media->id)
                                    >
                                        {{ $media->nama }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($errors->has('logo_media_id'))
                                @foreach ($errors->get('logo_media_id') as $message)
                                    <p @if ($loop->first) id="logo_media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['logo_media_id'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif

                            @php
                                $logoValue = old('logo_media_id', $values['identitas.logo_media_id'] ?? '');
                                $logoMedia = ($logoValue !== '' && $logoValue !== null)
                                    ? $mediaOptions->firstWhere('id', (int) $logoValue)
                                    : null;
                            @endphp

                            <figure class="mt-2 relative flex h-24 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                                @if ($logoMedia)
                                    <img
                                        id="preview-logo"
                                        src="{{ $logoMedia->url() }}"
                                        alt="{{ $logoMedia->alt_text ?? tval(['id' => 'Logo', 'en' => 'Logo']) }}"
                                        class="absolute inset-0 h-full w-full object-cover"
                                    >
                                    <span id="preview-logo-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @else
                                    <span id="preview-logo-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @endif
                            </figure>

                            @if ($mediaOptions->isEmpty())
                                <p class="mt-2 text-sm text-ink-70">{{ tval(['id' => 'Belum ada media untuk dipilih.', 'en' => 'No media to choose from yet.']) }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="favicon_media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Favicon' : 'Favicon' }}</label>
                            <select
                                id="favicon_media_id"
                                name="favicon_media_id"
                                data-media-picker
                                data-preview-img="preview-favicon"
                                data-preview-empty="preview-favicon-empty"
                                aria-invalid="{{ $errors->has('favicon_media_id') ? 'true' : 'false' }}"
                                aria-describedby="favicon_media_id-error"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                <option value="">{{ tval(['id' => 'Kosongkan (tanpa favicon)', 'en' => 'None (no favicon)']) }}</option>
                                @foreach ($mediaOptions as $media)
                                    <option
                                        value="{{ $media->id }}"
                                        data-url="{{ $media->url() }}"
                                        data-alt="{{ $media->alt_text }}"
                                        @selected((string) old('favicon_media_id', $values['identitas.favicon_media_id'] ?? '') === (string) $media->id)
                                    >
                                        {{ $media->nama }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($errors->has('favicon_media_id'))
                                @foreach ($errors->get('favicon_media_id') as $message)
                                    <p @if ($loop->first) id="favicon_media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['favicon_media_id'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif

                            @php
                                $faviconValue = old('favicon_media_id', $values['identitas.favicon_media_id'] ?? '');
                                $faviconMedia = ($faviconValue !== '' && $faviconValue !== null)
                                    ? $mediaOptions->firstWhere('id', (int) $faviconValue)
                                    : null;
                            @endphp

                            <figure class="mt-2 relative flex h-24 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                                @if ($faviconMedia)
                                    <img
                                        id="preview-favicon"
                                        src="{{ $faviconMedia->url() }}"
                                        alt="{{ $faviconMedia->alt_text ?? tval(['id' => 'Favicon', 'en' => 'Favicon']) }}"
                                        class="absolute inset-0 h-full w-full object-cover"
                                    >
                                    <span id="preview-favicon-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @else
                                    <span id="preview-favicon-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @endif
                            </figure>

                            @if ($mediaOptions->isEmpty())
                                <p class="mt-2 text-sm text-ink-70">{{ tval(['id' => 'Belum ada media untuk dipilih.', 'en' => 'No media to choose from yet.']) }}</p>
                            @endif
                        </div>
                    </div>

                    {{-- The hero photo: the homepage's split-hero image. A
                         chosen media wins; empty falls back to the first
                         hero-folder media. --}}
                    <div class="mt-6">
                        <label for="hero_media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Hero photo' : 'Foto hero' }}</label>
                        <select
                            id="hero_media_id"
                            name="hero_media_id"
                            data-media-picker
                            data-preview-img="preview-hero"
                            data-preview-empty="preview-hero-empty"
                            aria-invalid="{{ $errors->has('hero_media_id') ? 'true' : 'false' }}"
                            aria-describedby="hero_media_id-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">{{ tval(['id' => 'Kosongkan (pakai foto pertama)', 'en' => 'None (use first photo)']) }}</option>
                            @foreach ($mediaOptions as $media)
                                <option
                                    value="{{ $media->id }}"
                                    data-url="{{ $media->url() }}"
                                    data-alt="{{ $media->alt_text }}"
                                    @selected((string) old('hero_media_id', $values['identitas.hero_media_id'] ?? '') === (string) $media->id)
                                >
                                    {{ $media->nama }}
                                </option>
                            @endforeach
                        </select>

                        @if ($errors->has('hero_media_id'))
                            @foreach ($errors->get('hero_media_id') as $message)
                                <p @if ($loop->first) id="hero_media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['hero_media_id'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif

                        @php
                            $heroValue = old('hero_media_id', $values['identitas.hero_media_id'] ?? '');
                            $heroMedia = ($heroValue !== '' && $heroValue !== null)
                                ? $mediaOptions->firstWhere('id', (int) $heroValue)
                                : null;
                        @endphp

                        <figure class="mt-2 relative flex h-44 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                            @if ($heroMedia)
                                <img
                                    id="preview-hero"
                                    src="{{ $heroMedia->url() }}"
                                    alt="{{ $heroMedia->alt_text ?? tval(['id' => 'Foto hero', 'en' => 'Hero photo']) }}"
                                    class="absolute inset-0 h-full w-full object-cover"
                                >
                                <span id="preview-hero-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                    {{ tval(['id' => 'Belum ada foto', 'en' => 'No photo yet']) }}
                                </span>
                            @else
                                <span id="preview-hero-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                    {{ tval(['id' => 'Belum ada foto', 'en' => 'No photo yet']) }}
                                </span>
                            @endif
                        </figure>

                        @if ($mediaOptions->isEmpty())
                            <p class="mt-2 text-sm text-ink-70">{{ tval(['id' => 'Belum ada media untuk dipilih.', 'en' => 'No media to choose from yet.']) }}</p>
                        @endif
                    </div>
                </section>

                {{-- The contact details: the number the visitors write to and
                     where the company is. --}}
                <section class="mt-12 border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Contact' : 'Kontak' }}</h2>

                    <div class="mt-6">
                        <label for="whatsapp" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'WhatsApp' : 'WhatsApp' }}</label>
                        <input
                            id="whatsapp"
                            type="text"
                            name="whatsapp"
                            aria-invalid="{{ $errors->has('whatsapp') ? 'true' : 'false' }}"
                            aria-describedby="whatsapp-error"
                            value="{{ old('whatsapp', $values['kontak.whatsapp'] ?? '') }}"
                            maxlength="20"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('whatsapp'))
                            @foreach ($errors->get('whatsapp') as $message)
                                <p @if ($loop->first) id="whatsapp-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['whatsapp'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="email" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Email' : 'Email' }}</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            aria-describedby="email-error"
                            value="{{ old('email', $values['kontak.email'] ?? '') }}"
                            maxlength="255"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('email'))
                            @foreach ($errors->get('email') as $message)
                                <p @if ($loop->first) id="email-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['email'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="alamat" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Address' : 'Alamat' }}</label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            aria-invalid="{{ $errors->has('alamat') ? 'true' : 'false' }}"
                            aria-describedby="alamat-error"
                            rows="3"
                            maxlength="500"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('alamat', $values['kontak.alamat'] ?? '') }}</textarea>

                        @if ($errors->has('alamat'))
                            @foreach ($errors->get('alamat') as $message)
                                <p @if ($loop->first) id="alamat-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['alamat'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6 grid gap-6 sm:grid-cols-3">
                        @foreach (['instagram' => ($locale === 'en' ? 'Instagram' : 'Instagram'), 'facebook' => ($locale === 'en' ? 'Facebook' : 'Facebook'), 'youtube' => ($locale === 'en' ? 'YouTube' : 'YouTube')] as $network => $label)
                            <div>
                                <label for="sosial_{{ $network }}" class="block text-[13px] uppercase tracking-[0.14em]">{{ $label }}</label>
                                <input
                                    id="sosial_{{ $network }}"
                                    type="url"
                                    name="sosial[{{ $network }}]"
                                    aria-invalid="{{ $errors->has('sosial.'.$network) ? 'true' : 'false' }}"
                                    aria-describedby="sosial-{{ $network }}-error"
                                    value="{{ old('sosial.'.$network, $sosial[$network] ?? '') }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />

                                @if ($errors->has('sosial.'.$network))
                                    @foreach ($errors->get('sosial.'.$network) as $message)
                                        <p @if ($loop->first) id="sosial-{{ $network }}-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                    @endforeach
                                    @foreach ($english['sosial.'.$network] ?? [] as $line)
                                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- The navigation: the main menu and the footer, each an
                     ordered list of label/path pairs. --}}
                <section class="mt-12 border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Navigation' : 'Navigasi' }}</h2>

                    <h3 class="mt-6 block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Main menu' : 'Menu utama' }}</h3>

                    @for ($row = 0; $row < 5; $row++)
                        @php
                            $entry = $menuUtama[$row] ?? ['label_id' => '', 'label_en' => '', 'path' => ''];
                        @endphp

                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="menu_utama_{{ $row }}_label_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label (ID)' : 'Label (ID)' }}</label>
                                <input
                                    id="menu_utama_{{ $row }}_label_id"
                                    type="text"
                                    name="menu_utama[{{ $row }}][label_id]"
                                    value="{{ old('menu_utama.'.$row.'.label_id', $entry['label_id']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>

                            <div>
                                <label for="menu_utama_{{ $row }}_label_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label (EN)' : 'Label (EN)' }}</label>
                                <input
                                    id="menu_utama_{{ $row }}_label_en"
                                    type="text"
                                    name="menu_utama[{{ $row }}][label_en]"
                                    value="{{ old('menu_utama.'.$row.'.label_en', $entry['label_en']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>

                            <div>
                                <label for="menu_utama_{{ $row }}_path" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Path' : 'Path' }}</label>
                                <input
                                    id="menu_utama_{{ $row }}_path"
                                    type="text"
                                    name="menu_utama[{{ $row }}][path]"
                                    value="{{ old('menu_utama.'.$row.'.path', $entry['path']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>
                        </div>
                    @endfor

                    @if ($errors->has('menu_utama'))
                        @foreach ($errors->get('menu_utama') as $message)
                            <p @if ($loop->first) id="menu_utama-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['menu_utama'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif

                    <h3 class="mt-10 block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Footer menu' : 'Menu footer' }}</h3>

                    @for ($row = 0; $row < 3; $row++)
                        @php
                            $entry = $menuFooter[$row] ?? ['label_id' => '', 'label_en' => '', 'path' => ''];
                        @endphp

                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="menu_footer_{{ $row }}_label_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label (ID)' : 'Label (ID)' }}</label>
                                <input
                                    id="menu_footer_{{ $row }}_label_id"
                                    type="text"
                                    name="menu_footer[{{ $row }}][label_id]"
                                    value="{{ old('menu_footer.'.$row.'.label_id', $entry['label_id']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>

                            <div>
                                <label for="menu_footer_{{ $row }}_label_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Label (EN)' : 'Label (EN)' }}</label>
                                <input
                                    id="menu_footer_{{ $row }}_label_en"
                                    type="text"
                                    name="menu_footer[{{ $row }}][label_en]"
                                    value="{{ old('menu_footer.'.$row.'.label_en', $entry['label_en']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>

                            <div>
                                <label for="menu_footer_{{ $row }}_path" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Path' : 'Path' }}</label>
                                <input
                                    id="menu_footer_{{ $row }}_path"
                                    type="text"
                                    name="menu_footer[{{ $row }}][path]"
                                    value="{{ old('menu_footer.'.$row.'.path', $entry['path']) }}"
                                    maxlength="255"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                />
                            </div>
                        </div>
                    @endfor

                    @if ($errors->has('menu_footer'))
                        @foreach ($errors->get('menu_footer') as $message)
                            <p @if ($loop->first) id="menu_footer-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['menu_footer'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </section>

                {{-- The language: Indonesian is the primary one, and the
                     English toggle decides whether the second language is
                     offered at all. --}}
                <section class="mt-12 border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Language' : 'Bahasa' }}</h2>

                    <div class="mt-6">
                        <label for="bahasa_default" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Primary language' : 'Bahasa utama' }}</label>
                        <select
                            id="bahasa_default"
                            name="bahasa_default"
                            aria-invalid="{{ $errors->has('bahasa_default') ? 'true' : 'false' }}"
                            aria-describedby="bahasa_default-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="id" @selected(old('bahasa_default', $values['bahasa.default'] ?? 'id') === 'id')>
                                {{ $locale === 'en' ? 'Indonesian' : 'Bahasa Indonesia' }}
                            </option>
                        </select>

                        @if ($errors->has('bahasa_default'))
                            @foreach ($errors->get('bahasa_default') as $message)
                                <p @if ($loop->first) id="bahasa_default-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['bahasa_default'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'English toggle' : 'Pilihan bahasa Inggris' }}</span>

                        {{-- The hidden `0` sits beside the checkbox, so an
                             unchecked box posts an explicit `0` and an
                             absent field never means "cleared" by accident. --}}
                        <label class="mt-2 flex items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                            <input type="hidden" name="toggle_en" value="0" />
                            <input
                                type="checkbox"
                                name="toggle_en"
                                aria-invalid="{{ $errors->has('toggle_en') ? 'true' : 'false' }}"
                                aria-describedby="toggle_en-error"
                                value="1"
                                class="accent-ink"
                                @checked(old('toggle_en', ($values['bahasa.toggle_en'] ?? true) ? '1' : '0') === '1')
                            />
                            {{ $locale === 'en' ? 'Show English' : 'Tampilkan bahasa Inggris' }}
                        </label>

                        @if ($errors->has('toggle_en'))
                            @foreach ($errors->get('toggle_en') as $message)
                                <p @if ($loop->first) id="toggle_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['toggle_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                </section>

                {{-- The SEO block: what the search engines read. --}}
                <section class="mt-12 border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'SEO' : 'SEO' }}</h2>

                    <div class="mt-6">
                        <label for="seo_judul" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Title' : 'Judul' }}</label>
                        <input
                            id="seo_judul"
                            type="text"
                            name="seo_judul"
                            aria-invalid="{{ $errors->has('seo_judul') ? 'true' : 'false' }}"
                            aria-describedby="seo_judul-error"
                            value="{{ old('seo_judul', $values['seo.judul'] ?? '') }}"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('seo_judul'))
                            @foreach ($errors->get('seo_judul') as $message)
                                <p @if ($loop->first) id="seo_judul-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['seo_judul'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="seo_deskripsi" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Description' : 'Deskripsi' }}</label>
                        <textarea
                            id="seo_deskripsi"
                            name="seo_deskripsi"
                            aria-invalid="{{ $errors->has('seo_deskripsi') ? 'true' : 'false' }}"
                            aria-describedby="seo_deskripsi-error"
                            rows="3"
                            maxlength="320"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('seo_deskripsi', $values['seo.deskripsi'] ?? '') }}</textarea>

                        @if ($errors->has('seo_deskripsi'))
                            @foreach ($errors->get('seo_deskripsi') as $message)
                                <p @if ($loop->first) id="seo_deskripsi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['seo_deskripsi'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="seo_gambar_media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Share image' : 'Gambar berbagi' }}</label>
                            <select
                                id="seo_gambar_media_id"
                                name="seo_gambar_media_id"
                                data-media-picker
                                data-preview-img="preview-share"
                                data-preview-empty="preview-share-empty"
                                aria-invalid="{{ $errors->has('seo_gambar_media_id') ? 'true' : 'false' }}"
                                aria-describedby="seo_gambar_media_id-error"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                <option value="">{{ tval(['id' => 'Kosongkan (tanpa gambar)', 'en' => 'None (no image)']) }}</option>
                                @foreach ($mediaOptions as $media)
                                    <option
                                        value="{{ $media->id }}"
                                        data-url="{{ $media->url() }}"
                                        data-alt="{{ $media->alt_text }}"
                                        @selected((string) old('seo_gambar_media_id', $values['seo.gambar_media_id'] ?? '') === (string) $media->id)
                                    >
                                        {{ $media->nama }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($errors->has('seo_gambar_media_id'))
                                @foreach ($errors->get('seo_gambar_media_id') as $message)
                                    <p @if ($loop->first) id="seo_gambar_media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['seo_gambar_media_id'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif

                            @php
                                $shareValue = old('seo_gambar_media_id', $values['seo.gambar_media_id'] ?? '');
                                $shareMedia = ($shareValue !== '' && $shareValue !== null)
                                    ? $mediaOptions->firstWhere('id', (int) $shareValue)
                                    : null;
                            @endphp

                            <figure class="mt-2 relative flex h-24 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                                @if ($shareMedia)
                                    <img
                                        id="preview-share"
                                        src="{{ $shareMedia->url() }}"
                                        alt="{{ $shareMedia->alt_text ?? tval(['id' => 'Gambar berbagi', 'en' => 'Share image']) }}"
                                        class="absolute inset-0 h-full w-full object-cover"
                                    >
                                    <span id="preview-share-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @else
                                    <span id="preview-share-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                        {{ tval(['id' => 'Belum ada', 'en' => 'None']) }}
                                    </span>
                                @endif
                            </figure>

                            @if ($mediaOptions->isEmpty())
                                <p class="mt-2 text-sm text-ink-70">{{ tval(['id' => 'Belum ada media untuk dipilih.', 'en' => 'No media to choose from yet.']) }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="canonical_dasar" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Base canonical' : 'Canonical dasar' }}</label>
                            <input
                                id="canonical_dasar"
                                type="url"
                                name="canonical_dasar"
                                aria-invalid="{{ $errors->has('canonical_dasar') ? 'true' : 'false' }}"
                                aria-describedby="canonical_dasar-error"
                                value="{{ old('canonical_dasar', $values['seo.canonical_dasar'] ?? '') }}"
                                maxlength="255"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            />

                            @if ($errors->has('canonical_dasar'))
                                @foreach ($errors->get('canonical_dasar') as $message)
                                    <p @if ($loop->first) id="canonical_dasar-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                @endforeach
                                @foreach ($english['canonical_dasar'] ?? [] as $line)
                                    <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </section>

                {{-- The appearance: the locked direction's own values,
                     displayed and never edited (ruling R16). --}}
                <section class="mt-12 border-t border-hairline pt-6">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Appearance' : 'Tampilan' }}</h2>
                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? 'The colour tokens and the type scale come from the visual direction. They are shown, never edited.' : 'Nilai warna dan skala tipografi diambil dari arah visual. Nilai ini ditampilkan, tidak dapat diubah.' }}
                    </p>

                    <h3 class="mt-8 block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Colour tokens' : 'Token warna' }}</h3>

                    <div class="overflow-x-auto">
                    <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Colour tokens' : 'Token warna' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Token' : 'Token' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Value' : 'Nilai' }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Example' : 'Contoh' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tokens as $token => $value)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px]">{{ $token }}</td>
                                    <td class="py-3 pr-4 text-[13px] tabular-nums">{{ $value }}</td>
                                    <td class="py-3 text-[13px]">
                                        {{-- The swatch is the token's own
                                             value: a block with no radius and
                                             a hairline border, never an input. --}}
                                        <span class="block h-6 w-16 border border-hairline" style="background-color: {{ $value }}"></span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    <h3 class="mt-10 block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type roles' : 'Peran tipografi' }}</h3>

                    <div class="overflow-x-auto">
                    <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Type roles' : 'Peran tipografi' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Role' : 'Peran' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Family' : 'Keluarga' }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Scale' : 'Skala' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($typeRoles as $role)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px]">{{ $role['peran'] }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $role['keluarga'] }}</td>
                                    <td class="py-3 text-[13px]">{{ $role['skala'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </section>

                {{-- The save covers the whole page: one save writes every
                     group and audits the keys that changed. --}}
                <div class="mt-12 flex flex-wrap items-center gap-4 border-t border-hairline pt-6">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </main>

        <script>
            document.querySelectorAll('[data-media-picker]').forEach(function (select) {
                var empty = document.getElementById(select.getAttribute('data-preview-empty'));
                var figure = empty ? empty.parentNode : null;
                var img = document.getElementById(select.getAttribute('data-preview-img'));

                function sync() {
                    var opt = select.options[select.selectedIndex];
                    var url = opt ? opt.getAttribute('data-url') : '';

                    if (url) {
                        if (!img && figure) {
                            img = document.createElement('img');
                            img.id = select.getAttribute('data-preview-img');
                            img.className = 'absolute inset-0 h-full w-full object-cover';
                            figure.appendChild(img);
                        }
                        if (img) {
                            img.src = url;
                            img.alt = opt.getAttribute('data-alt') || '';
                            img.classList.remove('hidden');
                        }
                        if (empty) {
                            empty.classList.add('hidden');
                        }
                    } else {
                        if (img) {
                            img.classList.add('hidden');
                        }
                        if (empty) {
                            empty.classList.remove('hidden');
                        }
                    }
                }

                select.addEventListener('change', sync);
            });

            document.querySelector('form')?.addEventListener('submit', function () {
                var btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                }
            });
        </script>
    </body>
</html>
