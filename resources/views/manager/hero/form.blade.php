{{-- The Manager's hero-photo editor (owner decision 2026-11-09). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ tval($copy['title']) }} — {{ config('app.name') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval(['id' => 'Lewati ke konten', 'en' => 'Skip to content']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                <p class="mt-2 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
            </header>

            @if (session('notice'))
                <div role="status" class="fragment-in mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('manager.hero.update') }}" class="mt-8">
                @csrf

                <div>
                    <label for="hero_media_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['label']) }}</label>
                    <select
                        id="hero_media_id"
                        name="hero_media_id"
                        aria-invalid="{{ $errors->has('hero_media_id') ? 'true' : 'false' }}"
                        aria-describedby="hero_media_id-error"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ tval(['id' => 'Kosongkan (pakai foto pertama)', 'en' => 'None (use first photo)']) }}</option>
                        @foreach ($mediaOptions as $media)
                            <option
                                value="{{ $media->id }}"
                                data-url="{{ $media->url() }}"
                                data-alt="{{ $media->alt_text }}"
                                @selected((string) old('hero_media_id', $current ?? '') === (string) $media->id)
                            >
                                {{ $media->nama }}
                            </option>
                        @endforeach
                    </select>

                    @if ($errors->has('hero_media_id'))
                        @foreach ($errors->get('hero_media_id') as $message)
                            <p @if ($loop->first) id="hero_media_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif

                    @php
                        $currentMedia = $current
                            ? $mediaOptions->firstWhere('id', (int) $current)
                            : null;
                    @endphp

                    <figure class="mt-3 relative flex h-44 w-full items-center justify-center overflow-hidden border border-hairline bg-paper">
                        @if ($currentMedia)
                            <img
                                id="hero-preview"
                                src="{{ $currentMedia->url() }}"
                                alt="{{ $currentMedia->alt_text ?? tval($copy['label']) }}"
                                class="absolute inset-0 h-full w-full object-cover"
                            >
                            <span id="hero-preview-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                {{ tval(['id' => 'Belum ada foto', 'en' => 'No photo yet']) }}
                            </span>
                        @else
                            <span id="hero-preview-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                {{ tval(['id' => 'Belum ada foto', 'en' => 'No photo yet']) }}
                            </span>
                        @endif
                    </figure>

                    <p aria-live="polite" class="mt-2 text-sm text-ink-70">
                        @if ($currentMedia)
                            {{ tval($copy['current']) }}: <span class="text-ink">{{ $currentMedia->nama }}</span>
                        @else
                            {{ tval($copy['none']) }}
                        @endif
                    </p>

                    @if ($mediaOptions->isEmpty())
                        <p class="mt-2 text-sm text-ink-70">{{ tval(['id' => 'Belum ada media untuk dipilih.', 'en' => 'No media to choose from yet.']) }}</p>
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['save']) }}
                    </button>
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['back']) }}
                    </a>
                </div>
            </form>
        </main>

        <script>
            (function () {
                var select = document.getElementById('hero_media_id');
                var empty = document.getElementById('hero-preview-empty');
                var figure = empty ? empty.parentNode : null;
                var img = document.getElementById('hero-preview');

                if (!select) {
                    return;
                }

                function sync() {
                    var opt = select.options[select.selectedIndex];
                    var url = opt ? opt.getAttribute('data-url') : '';

                    if (url) {
                        if (!img && figure) {
                            img = document.createElement('img');
                            img.id = 'hero-preview';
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
            })();

            document.querySelector('form')?.addEventListener('submit', function () {
                var btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                }
            });
        </script>
    </body>
</html>
