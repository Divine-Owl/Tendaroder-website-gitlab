<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>
            @if ($mode === 'create')
                {{ $locale === 'en' ? 'Propose' : 'Usulkan' }} {{ $label['id'] }} — {{ config('app.name') }}
            @else
                {{ $label['id'] }} — {{ $row->{$titleColumn} }} — {{ config('app.name') }}
            @endif
        </title>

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
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="border-b border-hairline pb-6">
                @if ($mode === 'create')
                    <h1 class="text-2xl font-medium">{{ tval($copy['propose']) }} {{ tval($label) }}</h1>
                    <p class="mt-1 text-base text-ink-70">{{ tval(['id' => 'Usulkan konten publik baru untuk ditinjau Owner sebelum tayang.', 'en' => 'Propose new public content for Owner review before publishing.']) }}</p>
                @else
                    <h1 class="text-2xl font-medium">{{ tval($label) }} — {{ $row->{$titleColumn} }}</h1>
                    <p class="mt-1 text-base text-ink-70">{{ tval(['id' => 'Perubahan yang disimpan akan kembali ke status menunggu persetujuan Owner.', 'en' => 'Saved changes return this item to pending Owner approval.']) }}</p>
                @endif
            </header>

            @include('partials.form-errors')

            @if ($notice)
                {{-- The screen's own notice: the pair the notice map carries. --}}
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ $notice['id'] }}</p>
                    <p class="mt-1 text-base text-ink-70">{{ $notice['en'] }}</p>
                </div>
            @endif

            <form action="{{ $action }}" method="POST" class="mt-8 flex flex-col gap-8">
                @csrf

                @foreach ($fields as $name => $field)
                    <div>
                        <label for="{{ $name }}" class="block text-[13px] uppercase tracking-[0.14em]">
                            {{ $field['label']['id'] }}
                        </label>
                        <p class="mt-1 text-base text-ink-70">{{ $field['label']['en'] }}</p>

                        @if ($field['input'] === 'textarea')
                            <textarea
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                rows="4"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >{{ old($name, $field['value']) }}</textarea>
                        @elseif ($field['input'] === 'select')
                            <select
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                @foreach ($field['options'] as $option)
                                    <option
                                        value="{{ $option['value'] }}"
                                        @if (!empty($option['url'])) data-url="{{ $option['url'] }}" @endif
                                        @if (isset($option['alt'])) data-alt="{{ $option['alt'] }}" @endif
                                        @selected((string) old($name, $field['value'] ?? '') === (string) $option['value'])
                                    >
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($name === 'media_id')
                                @php
                                    $selectedMediaOpt = collect($field['options'])->first(
                                        fn ($opt) => (string) $opt['value'] !== '' && (string) $opt['value'] === (string) old($name, $field['value'] ?? '')
                                    );
                                @endphp
                                <figure class="mt-3 relative flex h-44 w-full max-w-md items-center justify-center overflow-hidden border border-hairline bg-paper">
                                    @if (!empty($selectedMediaOpt['url']))
                                        <img id="content-media-preview" src="{{ $selectedMediaOpt['url'] }}" alt="{{ $selectedMediaOpt['alt'] ?? '' }}" class="absolute inset-0 h-full w-full object-cover" />
                                        <span id="content-media-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval(['id' => 'Belum ada foto dipilih', 'en' => 'No photo selected']) }}</span>
                                    @else
                                        <span id="content-media-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval(['id' => 'Belum ada foto dipilih', 'en' => 'No photo selected']) }}</span>
                                    @endif
                                </figure>
                            @endif
                        @elseif ($field['input'] === 'date')
                            <input
                                type="date"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @elseif ($field['input'] === 'integer')
                            <input
                                type="number"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @else
                            <input
                                type="text"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @endif

                        @if ($errors->has($name))
                            <p id="{{ $name }}-error" class="mt-2 text-[13px] text-rust">{{ $errors->first($name) }}</p>
                        @endif

                        @if (isset($english[$name]))
                            @foreach ($english[$name] as $line)
                                <p class="mt-2 text-[13px] text-ink-70">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                @endforeach

                {{-- An existing row carries its governance status: the staff's
                     proposal returns to menunggu on save, so the line names the
                     state the visitor is working with. --}}
                @if ($mode === 'edit' && isset($row->status))
                    @php
                        $statusLabel = $row->status->label();
                        $statusTone = match ($row->status) {
                            \App\Enums\KontenStatus::Disetujui => 'text-forest',
                            \App\Enums\KontenStatus::Ditolak => 'text-rust',
                            default => 'text-ink-70',
                        };
                    @endphp
                    <div>
                        <span class="inline-block border border-hairline px-2 py-1 text-[13px] uppercase tracking-[0.14em] {{ $statusTone }}">
                            Status: {{ $statusLabel['id'] }}
                        </span>
                        <p class="mt-1 text-base text-ink-70">{{ $statusLabel['en'] }}</p>
                    </div>
                @endif

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['save']) }}
                </button>
            </form>

            <nav class="mt-8">
                <a href="{{ route('content.index') }}" class="border border-hairline px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ink-70 transition-colors hover:border-ink hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    Kembali / Back
                </a>
            </nav>
        </main>
        <script>
            (function () {
                var mediaSelect = document.getElementById('media_id');
                var empty = document.getElementById('content-media-empty');
                var figure = empty ? empty.parentNode : null;
                var img = document.getElementById('content-media-preview');
                if (mediaSelect && figure) {
                    mediaSelect.addEventListener('change', function () {
                        var opt = mediaSelect.options[mediaSelect.selectedIndex];
                        var url = opt ? opt.getAttribute('data-url') : '';
                        if (url) {
                            if (!img) {
                                img = document.createElement('img');
                                img.id = 'content-media-preview';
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
                var sourceInput = document.getElementById('judul') || document.getElementById('nama');
                if (slugInput && sourceInput && !slugInput.value.trim()) {
                    var slugEdited = false;
                    slugInput.addEventListener('input', function () { slugEdited = slugInput.value.trim() !== ''; });
                    sourceInput.addEventListener('input', function () {
                        if (slugEdited) return;
                        slugInput.value = sourceInput.value.toLowerCase().trim()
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
