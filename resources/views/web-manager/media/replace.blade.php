<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Replace the file' : 'Ganti Berkas' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Replace the file' : 'Ganti Berkas' }}</h1>
            </header>

            @include('partials.form-errors')

            <p class="mt-6 text-base">{{ $media->nama }}</p>

            @if ($missingNotice)
                <p class="mt-6 border border-rust px-4 py-3 text-base text-rust">{{ tval($missingNotice) }}</p>
                <p class="mt-2 text-base text-ink-70">
                    {{ $locale === 'en' ? 'The old file is gone, so the previous version cannot be kept.' : 'Berkas lama tidak ada, sehingga versi sebelumnya tidak dapat disimpan.' }}
                </p>
            @else
                {{-- The promise the replace makes: the URL does not move, so
                     every public page that already shows the picture follows
                     the change at once, and the old file is kept in the
                     history (ruling R4, R5). --}}
                <p class="mt-6 border border-hairline px-4 py-3 text-base">
                    {{ $locale === 'en' ? 'The URL does not change. Every public page that already shows this picture follows the change at once.' : 'URL tidak berubah. Halaman publik yang sudah memakai gambar ini langsung ikut berubah.' }}
                </p>
                <p class="mt-2 text-base text-ink-70">
                    {{ $locale === 'en' ? 'The old file is kept in the history as the previous version.' : 'Berkas lama disimpan di riwayat sebagai versi sebelumnya.' }}
                </p>
            @endif

            @if (! $missingNotice)
                <form
                    method="POST"
                    action="{{ route('admin.media.replace', $media) }}"
                    enctype="multipart/form-data"
                    class="mt-8"
                >
                    @csrf

                    <div>
                        <label for="berkas" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'New file' : 'Berkas baru' }}</label>

                        <div class="mt-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[12px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'Current' : 'Saat ini' }}</p>
                                <figure class="mt-1 relative flex h-40 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                                    <img src="{{ $media->url() }}" alt="{{ $media->alt_text ?? '' }}" class="absolute inset-0 h-full w-full object-cover" />
                                </figure>
                            </div>
                            <div>
                                <p class="text-[12px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'New preview' : 'Pratinjau baru' }}</p>
                                <figure class="mt-1 relative flex h-40 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                                    <span id="replace-preview-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'Choose a file' : 'Pilih berkas' }}</span>
                                </figure>
                            </div>
                        </div>
                        <p id="replace-preview-meta" class="mt-1 text-sm text-ink-70"></p>
                        <div class="mt-2 border border-dashed border-hairline p-6">
                            <input
                                id="berkas"
                                type="file"
                                name="berkas"
                                aria-invalid="{{ $errors->has('berkas') ? 'true' : 'false' }}"
                                aria-describedby="berkas-error"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="w-full text-base file:mr-4 file:rounded-none file:border file:border-hairline file:bg-transparent file:px-3 file:py-2 file:text-[13px] file:uppercase file:tracking-[0.14em] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            />
                        </div>

                        <p class="mt-2 text-base text-ink-70">
                            {{ $locale === 'en' ? 'Upload a JPG, PNG or WebP image, at most 10 MB each.' : 'Unggah gambar JPG, PNG, atau WebP, maksimal 10 MB per gambar.' }}
                        </p>

                        @if ($errors->has('berkas'))
                            @foreach ($errors->get('berkas') as $message)
                                <p @if ($loop->first) id="berkas-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['berkas'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-6">
                        <label for="alt_text" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Alt text' : 'Teks alt' }}</label>
                        <input
                            id="alt_text"
                            type="text"
                            name="alt_text"
                            aria-invalid="{{ $errors->has('alt_text') ? 'true' : 'false' }}"
                            aria-describedby="alt_text-error"
                            value="{{ old('alt_text', $media->alt_text) }}"
                            maxlength="255"
                            required
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        />

                        @if ($errors->has('alt_text'))
                            @foreach ($errors->get('alt_text') as $message)
                                <p @if ($loop->first) id="alt_text-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                            @endforeach
                            @foreach ($english['alt_text'] ?? [] as $line)
                                <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                        </button>

                        <a href="{{ route('admin.media.show', $media) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                        </a>
                    </div>
                </form>
            @else
                <p class="mt-8">
                    <a href="{{ route('admin.media.show', $media) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </p>
            @endif
        </main>
        <script>
            (function () {
                var input = document.getElementById('berkas');
                var empty = document.getElementById('replace-preview-empty');
                var meta = document.getElementById('replace-preview-meta');
                var figure = empty ? empty.parentNode : null;
                var img = null;
                if (input && figure) {
                    input.addEventListener('change', function () {
                        var file = input.files && input.files[0];
                        if (!file) return;
                        var url = URL.createObjectURL(file);
                        if (!img) {
                            img = document.createElement('img');
                            img.className = 'absolute inset-0 h-full w-full object-cover';
                            figure.appendChild(img);
                        }
                        img.src = url;
                        img.alt = file.name;
                        if (empty) empty.classList.add('hidden');
                        if (meta) meta.textContent = file.name + ' (' + (file.size / 1048576).toFixed(2) + ' MB)';
                    });
                }
            })();
        </script>
    </body>
</html>
