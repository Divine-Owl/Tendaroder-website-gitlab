@php
    // The same form serves the create and the edit: an unsaved model is the
    // create, a persisted one the edit.
    $isEdit = $category->exists;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($copy[$isEdit ? 'editTitle' : 'createTitle']) }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval($copy['skip']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($copy[$isEdit ? 'editHeading' : 'createHeading']) }}</h1>
            </header>

            @include('partials.form-errors')

            <form
                method="POST"
                action="{{ $isEdit ? route('manager.categories.update', $category) : route('manager.categories.create') }}"
                class="mt-8"
            >
                @csrf

                <div>
                    <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldName']) }}</label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                        aria-describedby="nama-error"
                        value="{{ old('nama', $category->nama) }}"
                        required
                        maxlength="255"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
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

                <div class="mt-4">
                    <label for="nama_en" class="block text-[13px] uppercase tracking-[0.14em]">
                        {{ tval($copy['fieldNameEn']) }} <span class="text-ink-70">({{ tval($copy['optional']) }})</span>
                    </label>
                    <input
                        id="nama_en"
                        type="text"
                        name="nama_en"
                        aria-invalid="{{ $errors->has('nama_en') ? 'true' : 'false' }}"
                        aria-describedby="nama_en-error"
                        value="{{ old('nama_en', $category->nama_en) }}"
                        maxlength="255"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />

                    @if ($errors->has('nama_en'))
                        @foreach ($errors->get('nama_en') as $message)
                            <p @if ($loop->first) id="nama_en-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['nama_en'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="urutan" class="block text-[13px] uppercase tracking-[0.14em]">
                        {{ tval($copy['fieldOrder']) }} <span class="text-ink-70">({{ tval($copy['optional']) }})</span>
                    </label>
                    <input
                        id="urutan"
                        type="number"
                        name="urutan"
                        aria-invalid="{{ $errors->has('urutan') ? 'true' : 'false' }}"
                        aria-describedby="urutan-error"
                        value="{{ old('urutan', $category->urutan ?? 0) }}"
                        min="0"
                        max="65535"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base tabular-nums focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    <p class="mt-1 text-sm text-ink-70">{{ tval($copy['orderHint']) }}</p>

                    @if ($errors->has('urutan'))
                        @foreach ($errors->get('urutan') as $message)
                            <p @if ($loop->first) id="urutan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                        @foreach ($english['urutan'] ?? [] as $line)
                            <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                        @endforeach
                    @endif
                </div>

                @if ($isEdit)
                    {{-- The slug is the category's public address: it is shown,
                         never edited, and it does not follow a rename. --}}
                    <div class="mt-6 border border-hairline px-3 py-3">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['colSlug']) }}</span>
                        <p class="mt-1 text-base tabular-nums">{{ $category->slug }}</p>
                        <p class="mt-1 text-sm text-ink-70">{{ tval($copy['slugNote']) }}</p>
                    </div>
                @endif

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center mt-8 bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['save']) }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('manager.categories.index') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ tval($copy['back']) }}</a>
            </p>
        </main>
    </body>
</html>
