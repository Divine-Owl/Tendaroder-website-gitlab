<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Upload media' : 'Unggah Media' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Upload media' : 'Unggah Media' }}</h1>
            </header>

            @include('partials.form-errors')

            <form
                method="POST"
                action="{{ route('admin.media.store') }}"
                enctype="multipart/form-data"
                class="mt-8"
            >
                @csrf

                <div>
                    <label for="berkas" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'File' : 'Berkas' }}</label>

                    {{-- The drop zone is the native file input itself: a browser
                         accepts a dropped file on it without a line of
                         JavaScript, so the zone is real and not a picture of
                         one. --}}
                    <figure class="mt-2 relative flex h-48 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                        <span id="upload-preview-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ $locale === 'en' ? 'Image preview appears here' : 'Pratinjau gambar tampil di sini' }}</span>
                    </figure>
                    <p id="upload-preview-meta" class="mt-1 text-sm text-ink-70"></p>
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
                        value="{{ old('alt_text') }}"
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

                <div class="mt-6">
                    <label for="folder" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Folder' : 'Folder' }}</label>
                    <select
                        id="folder"
                        name="folder"
                        aria-invalid="{{ $errors->has('folder') ? 'true' : 'false' }}"
                        aria-describedby="folder-error"
                        required
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($folderOptions as $option)
                            <option value="{{ $option->value }}" @selected(old('folder') === $option->value)>
                                {{ $option->label()['id'] }}
                            </option>
                        @endforeach
                    </select>

                    @if ($errors->has('folder'))
                        @foreach ($errors->get('folder') as $message)
                            <p @if ($loop->first) id="folder-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['folder'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-6">
                    <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Placeholder label' : 'Label "contoh"' }}</span>

                    {{-- The hidden `0` sits beside the checkbox, so an
                         unchecked box posts an explicit `0` and an absent
                         field never means "cleared" by accident. --}}
                    <label class="mt-2 flex items-center gap-2 text-[13px] uppercase tracking-[0.14em]">
                        <input type="hidden" name="label_contoh" value="0" />
                        <input
                            type="checkbox"
                            name="label_contoh"
                            aria-invalid="{{ $errors->has('label_contoh') ? 'true' : 'false' }}"
                            aria-describedby="label_contoh-error"
                            value="1"
                            class="accent-ink"
                            @checked(old('label_contoh', '0') === '1')
                        />
                        {{ $locale === 'en' ? 'Mark as placeholder' : 'Tandai sebagai contoh' }}
                    </label>
                    <p class="mt-1 text-base text-ink-70">
                        {{ $locale === 'en' ? 'Licensed stock stays a placeholder until it is proven real.' : 'Stok berlisensi tetap menjadi placeholder sampai terbukti asli.' }}
                    </p>

                    @if ($errors->has('label_contoh'))
                        @foreach ($errors->get('label_contoh') as $message)
                            <p @if ($loop->first) id="label_contoh-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['label_contoh'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Save' : 'Simpan' }}
                    </button>

                    <a href="{{ route('admin.media.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </div>
            </form>
        </main>
        <script>
            (function () {
                var input = document.getElementById('berkas');
                var empty = document.getElementById('upload-preview-empty');
                var meta = document.getElementById('upload-preview-meta');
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
