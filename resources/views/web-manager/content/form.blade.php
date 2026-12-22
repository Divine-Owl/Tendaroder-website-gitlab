<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $mode === 'edit' ? ($locale === 'en' ? 'Edit the content' : 'Ubah Konten') : ($locale === 'en' ? 'Add the content' : 'Tambah Konten') }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-3xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $mode === 'edit' ? ($locale === 'en' ? 'Edit the content' : 'Ubah Konten') : ($locale === 'en' ? 'Add the content' : 'Tambah Konten') }}</h1>
            </header>

            @if ($mode === 'edit')
                <p class="mt-6 text-base">{{ $konten->judul }}</p>
                <p class="mt-1 text-base text-ink-70">{{ $locale === 'en' ? 'The content goes live as it is saved — there is no pending state for this account.' : 'Konten langsung tayang saat disimpan — tidak ada status menunggu untuk akun ini.' }}</p>
            @endif

            <form
                method="POST"
                action="{{ $mode === 'edit' ? route('admin.content.update', $konten) : route('admin.content.store') }}"
                class="mt-8"
            >
                @csrf

                {{-- The main section: what the page is. --}}
                <section>
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Main' : 'Utama' }}</h2>

                    <div class="mt-6">
                        <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Kind' : 'Jenis' }}</label>
                        <select
                            id="jenis"
                            name="jenis"
                            aria-invalid="{{ $errors->has('jenis') ? 'true' : 'false' }}"
                            aria-describedby="jenis-error"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            @foreach ($jenisOptions as $option)
                                <option
                                    value="{{ $option->value }}"
                                    @selected(old('jenis', $konten->jenis?->value) === $option->value)
                                >
                                    {{ tval($option->label()) }}
                                </option>
                            @endforeach
                        </select>

                        @if ($errors->has('jenis'))
                            @foreach ($errors->get('jenis') as $message)
                                <p @if ($loop->first) id="jenis-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['jenis'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="slug" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Slug' : 'Slug' }}</label>
                        <input
                            id="slug"
                            type="text"
                            name="slug"
                            aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
                            aria-describedby="slug-error"
                            value="{{ old('slug', $konten->slug) }}"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('slug'))
                            @foreach ($errors->get('slug') as $message)
                                <p @if ($loop->first) id="slug-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['slug'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="judul" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Title' : 'Judul' }}</label>
                        <input
                            id="judul"
                            type="text"
                            name="judul"
                            aria-invalid="{{ $errors->has('judul') ? 'true' : 'false' }}"
                            aria-describedby="judul-error"
                            value="{{ old('judul', $konten->judul) }}"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('judul'))
                            @foreach ($errors->get('judul') as $message)
                                <p @if ($loop->first) id="judul-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['judul'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="ringkasan" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Summary' : 'Ringkasan' }}</label>
                        <textarea
                            id="ringkasan"
                            name="ringkasan"
                            aria-invalid="{{ $errors->has('ringkasan') ? 'true' : 'false' }}"
                            aria-describedby="ringkasan-error"
                            rows="3"
                            maxlength="1000"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('ringkasan', $konten->ringkasan) }}</textarea>

                        @if ($errors->has('ringkasan'))
                            @foreach ($errors->get('ringkasan') as $message)
                                <p @if ($loop->first) id="ringkasan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['ringkasan'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="isi" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Body' : 'Isi' }}</label>
                        <textarea
                            id="isi"
                            name="isi"
                            aria-invalid="{{ $errors->has('isi') ? 'true' : 'false' }}"
                            aria-describedby="isi-error"
                            rows="12"
                            maxlength="100000"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('isi', $konten->isi) }}</textarea>

                        @if ($errors->has('isi'))
                            @foreach ($errors->get('isi') as $message)
                                <p @if ($loop->first) id="isi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['isi'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="jenis_artikel" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Article type' : 'Jenis artikel' }}</label>
                        <select
                            id="jenis_artikel"
                            name="jenis_artikel"
                            aria-invalid="{{ $errors->has('jenis_artikel') ? 'true' : 'false' }}"
                            aria-describedby="jenis_artikel-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">—</option>
                            @foreach ($jenisArtikelOptions as $option)
                                <option
                                    value="{{ $option->value }}"
                                    @selected(old('jenis_artikel', $konten->jenis_artikel?->value) === $option->value)
                                >
                                    {{ tval($option->label()) }}
                                </option>
                            @endforeach
                        </select>

                        @if ($errors->has('jenis_artikel'))
                            @foreach ($errors->get('jenis_artikel') as $message)
                                <p @if ($loop->first) id="jenis_artikel-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['jenis_artikel'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="event_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Linked event' : 'Event terkait' }}</label>
                        <select
                            id="event_id"
                            name="event_id"
                            aria-invalid="{{ $errors->has('event_id') ? 'true' : 'false' }}"
                            aria-describedby="event_id-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">—</option>
                            @foreach ($eventOptions as $event)
                                <option value="{{ $event->id }}" @selected((string) old('event_id', $konten->event_id) === (string) $event->id)>
                                    {{ $event->nama_event }} — {{ \Illuminate\Support\Carbon::parse($event->tanggal_event)->format('d/m/Y') }}
                                </option>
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

                    <div class="mt-6">
                        <label for="parent_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Parent page' : 'Halaman induk' }}</label>
                        <select
                            id="parent_id"
                            name="parent_id"
                            aria-invalid="{{ $errors->has('parent_id') ? 'true' : 'false' }}"
                            aria-describedby="parent_id-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">—</option>
                            @foreach ($parentOptions as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $konten->parent_id) === (string) $parent->id)>
                                    {{ $parent->judul }} — {{ $parent->slug }}
                                </option>
                            @endforeach
                        </select>

                        @if ($errors->has('parent_id'))
                            @foreach ($errors->get('parent_id') as $message)
                                <p @if ($loop->first) id="parent_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['parent_id'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Hero image' : 'Gambar utama' }}</label>
                        <select
                            id="media_id"
                            name="media_id"
                            aria-invalid="{{ $errors->has('media_id') ? 'true' : 'false' }}"
                            aria-describedby="media_id-error"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">—</option>
                            @foreach ($mediaOptions as $media)
                                <option
                                    value="{{ $media->id }}"
                                    data-url="{{ $media->url() }}"
                                    data-alt="{{ $media->alt_text }}"
                                    @selected((string) old('media_id', $konten->media_id) === (string) $media->id)
                                >
                                    {{ $media->nama }}
                                </option>
                            @endforeach
                        </select>

                        @php
                            $selectedHeroMedia = $mediaOptions->firstWhere('id', (int) old('media_id', $konten->media_id ?? 0));
                        @endphp
                        <figure class="mt-3 relative flex h-44 w-full max-w-md items-center justify-center overflow-hidden border border-hairline bg-paper">
                            @if ($selectedHeroMedia)
                                <img id="admin-media-preview" src="{{ $selectedHeroMedia->url() }}" alt="{{ $selectedHeroMedia->alt_text ?? '' }}" class="absolute inset-0 h-full w-full object-cover" />
                                <span id="admin-media-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'No image selected' : 'Belum ada gambar dipilih' }}</span>
                            @else
                                <span id="admin-media-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'No image selected' : 'Belum ada gambar dipilih' }}</span>
                            @endif
                        </figure>
                        <p class="mt-2 text-sm text-ink-70">
                            <a href="{{ route('admin.media.create') }}" target="_blank" rel="noopener" class="underline decoration-hairline underline-offset-2 hover:text-ink">
                                {{ $locale === 'en' ? '+ Upload new image to Media Library' : '+ Unggah gambar baru ke Pustaka Media' }}
                            </a>
                        </p>

                        @if ($errors->has('media_id'))
                            @foreach ($errors->get('media_id') as $message)
                                <p @if ($loop->first) id="media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['media_id'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                </section>

                {{-- The SEO section: what the search engines read. --}}
                <section class="mt-12">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">SEO</h2>

                    <div class="mt-6">
                        <label for="meta_title" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Meta title' : 'Judul meta' }}</label>
                        <input
                            id="meta_title"
                            type="text"
                            name="meta_title"
                            aria-invalid="{{ $errors->has('meta_title') ? 'true' : 'false' }}"
                            aria-describedby="meta_title-error"
                            value="{{ old('meta_title', $konten->meta_title) }}"
                            maxlength="255"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('meta_title'))
                            @foreach ($errors->get('meta_title') as $message)
                                <p @if ($loop->first) id="meta_title-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['meta_title'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="meta_description" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Meta description' : 'Deskripsi meta' }}</label>
                        <textarea
                            id="meta_description"
                            name="meta_description"
                            aria-invalid="{{ $errors->has('meta_description') ? 'true' : 'false' }}"
                            aria-describedby="meta_description-error"
                            rows="3"
                            maxlength="320"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('meta_description', $konten->meta_description) }}</textarea>

                        @if ($errors->has('meta_description'))
                            @foreach ($errors->get('meta_description') as $message)
                                <p @if ($loop->first) id="meta_description-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['meta_description'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                </section>

                {{-- The English half: the second language of the same page. --}}
                <section class="mt-12">
                    <h2 class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'English' : 'Inggris' }}</h2>
                    <p class="mt-2 text-base text-ink-70">
                        {{ $locale === 'en' ? 'Leave empty while the translation is missing.' : 'Kosongkan bila terjemahan belum ada.' }}
                    </p>

                    <div class="mt-6">
                        <label for="judul_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Title (EN)' : 'Judul (EN)' }}</label>
                        <input
                            id="judul_en"
                            type="text"
                            name="judul_en"
                            aria-invalid="{{ $errors->has('judul_en') ? 'true' : 'false' }}"
                            aria-describedby="judul_en-error"
                            value="{{ old('judul_en', $konten->judul_en) }}"
                            maxlength="255"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('judul_en'))
                            @foreach ($errors->get('judul_en') as $message)
                                <p @if ($loop->first) id="judul_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['judul_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="ringkasan_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Summary (EN)' : 'Ringkasan (EN)' }}</label>
                        <textarea
                            id="ringkasan_en"
                            name="ringkasan_en"
                            aria-invalid="{{ $errors->has('ringkasan_en') ? 'true' : 'false' }}"
                            aria-describedby="ringkasan_en-error"
                            rows="3"
                            maxlength="1000"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('ringkasan_en', $konten->ringkasan_en) }}</textarea>

                        @if ($errors->has('ringkasan_en'))
                            @foreach ($errors->get('ringkasan_en') as $message)
                                <p @if ($loop->first) id="ringkasan_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['ringkasan_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="isi_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Body (EN)' : 'Isi (EN)' }}</label>
                        <textarea
                            id="isi_en"
                            name="isi_en"
                            aria-invalid="{{ $errors->has('isi_en') ? 'true' : 'false' }}"
                            aria-describedby="isi_en-error"
                            rows="12"
                            maxlength="100000"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('isi_en', $konten->isi_en) }}</textarea>

                        @if ($errors->has('isi_en'))
                            @foreach ($errors->get('isi_en') as $message)
                                <p @if ($loop->first) id="isi_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['isi_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="meta_title_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Meta title (EN)' : 'Judul meta (EN)' }}</label>
                        <input
                            id="meta_title_en"
                            type="text"
                            name="meta_title_en"
                            aria-invalid="{{ $errors->has('meta_title_en') ? 'true' : 'false' }}"
                            aria-describedby="meta_title_en-error"
                            value="{{ old('meta_title_en', $konten->meta_title_en) }}"
                            maxlength="255"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('meta_title_en'))
                            @foreach ($errors->get('meta_title_en') as $message)
                                <p @if ($loop->first) id="meta_title_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['meta_title_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="meta_description_en" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Meta description (EN)' : 'Deskripsi meta (EN)' }}</label>
                        <textarea
                            id="meta_description_en"
                            name="meta_description_en"
                            aria-invalid="{{ $errors->has('meta_description_en') ? 'true' : 'false' }}"
                            aria-describedby="meta_description_en-error"
                            rows="3"
                            maxlength="320"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >{{ old('meta_description_en', $konten->meta_description_en) }}</textarea>

                        @if ($errors->has('meta_description_en'))
                            @foreach ($errors->get('meta_description_en') as $message)
                                <p @if ($loop->first) id="meta_description_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['meta_description_en'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                </section>

                <div class="mt-12 flex flex-wrap items-center gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                    </button>

                    <a
                        href="{{ $mode === 'edit' ? route('admin.content.show', $konten) : route('admin.content.index') }}"
                        class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </div>
            </form>
        </main>
        <script>
            (function () {
                var select = document.getElementById('media_id');
                var empty = document.getElementById('admin-media-empty');
                var figure = empty ? empty.parentNode : null;
                var img = document.getElementById('admin-media-preview');
                if (select && figure) {
                    select.addEventListener('change', function () {
                        var opt = select.options[select.selectedIndex];
                        var url = opt ? opt.getAttribute('data-url') : '';
                        if (url) {
                            if (!img) {
                                img = document.createElement('img');
                                img.id = 'admin-media-preview';
                                img.className = 'absolute inset-0 h-full w-full object-cover';
                                figure.appendChild(img);
                            }
                            img.src = url;
                            img.alt = opt.getAttribute('data-alt') || '';
                            img.classList.remove('hidden');
                            if (empty) empty.classList.add('hidden');
                        } else {
                            if (img) img.classList.add('hidden');
                            if (empty) empty.classList.remove('hidden');
                        }
                    });
                }

                var slugInput = document.getElementById('slug');
                var titleInput = document.getElementById('judul');
                if (slugInput && titleInput && !slugInput.value.trim()) {
                    var slugEdited = false;
                    slugInput.addEventListener('input', function () { slugEdited = slugInput.value.trim() !== ''; });
                    titleInput.addEventListener('input', function () {
                        if (slugEdited) return;
                        slugInput.value = titleInput.value.toLowerCase().trim()
                            .replace(/[^a-z0-9\s-]/g, '')
                            .replace(/\s+/g, '-')
                            .replace(/-+/g, '-')
                            .replace(/^-|-$/g, '');
                    });
                }
            })();
        </script>
    </body>
</html>
