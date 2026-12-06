<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Edit the media' : 'Ubah Media' }} — {{ config('app.name') }}</title>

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
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Edit the media' : 'Ubah Media' }}</h1>
            </header>

            @include('partials.form-errors')

            <p class="mt-6 text-base">{{ $media->nama }}</p>
            <p class="mt-1 text-base text-ink-70">{{ $locale === 'en' ? 'The file itself is not changed here — the picture is replaced on its own screen.' : 'Berkas itu sendiri tidak diubah di sini — gambar diganti di layarnya sendiri.' }}</p>

            <form method="POST" action="{{ route('admin.media.update', $media) }}" class="mt-8">
                @csrf

                <div>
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
                            <option
                                value="{{ $option->value }}"
                                @selected(old('folder', $media->folder->value) === $option->value)
                            >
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
                            @checked(old('label_contoh', $media->label_contoh ? '1' : '0') === '1')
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

                    <a
                        href="{{ route('admin.media.replace', $media) }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] transition-colors hover:bg-ink hover:text-ivory focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ $locale === 'en' ? 'Replace file' : 'Ganti berkas' }}
                    </a>

                    <a href="{{ route('admin.media.show', $media) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                </div>
            </form>
        </main>
    </body>
</html>
