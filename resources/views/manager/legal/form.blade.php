{{-- The legal document editor (owner/manager). Hairline borders, no rounded
     cards, 44px controls, the locked focus outline — the house form style. --}}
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
                <p class="mt-2 text-base text-ink-70">{{ tval($copy[$docType.'Label'] ?? $copy['title']) }}</p>

                @php
                    // A document is published once it carries a body in either
                    // language; empty both and the public page stays neutral.
                    $published = filled($document->body_id) || filled($document->body_en);
                @endphp

                @if ($published)
                    <span class="mt-4 inline-flex border border-forest px-3 py-1.5 text-[13px] uppercase tracking-[0.14em] text-forest">
                        {{ tval(['id' => 'Diterbitkan', 'en' => 'Published']) }}
                    </span>
                @else
                    <span class="mt-4 inline-flex border border-ink px-3 py-1.5 text-[13px] uppercase tracking-[0.14em] text-ink">
                        {{ tval(['id' => 'Belum diterbitkan', 'en' => 'Unpublished']) }}
                    </span>
                @endif
            </header>

            @include('partials.form-errors')
            @if (session('notice'))
                <div role="status" class="fragment-in mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('manager.legal.update', $docType) }}" class="mt-8">
                @csrf

                <div>
                    <label for="title_id" class="block text-[13px] uppercase tracking-[0.14em]">ID — {{ tval(['id' => 'Judul', 'en' => 'Title']) }}</label>
                    <input
                        id="title_id" name="title_id" type="text"
                        value="{{ old('title_id', $document->title_id) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="mt-4">
                    <label for="title_en" class="block text-[13px] uppercase tracking-[0.14em]">EN — {{ tval(['id' => 'Judul', 'en' => 'Title']) }}</label>
                    <input
                        id="title_en" name="title_en" type="text"
                        value="{{ old('title_en', $document->title_en) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="mt-6">
                    <label for="body_id" class="block text-[13px] uppercase tracking-[0.14em]">ID — {{ tval($copy['bodyLabel']) }}</label>
                    <textarea
                        id="body_id" name="body_id" rows="10"
                        class="mt-1 min-h-[240px] w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('body_id', $document->body_id) }}</textarea>
                </div>

                <div class="mt-4">
                    <label for="body_en" class="block text-[13px] uppercase tracking-[0.14em]">EN — {{ tval($copy['bodyLabel']) }}</label>
                    <textarea
                        id="body_en" name="body_en" rows="10"
                        class="mt-1 min-h-[240px] w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('body_en', $document->body_en) }}</textarea>
                    <p class="mt-1 text-sm text-ink-70">{{ tval($copy['bodyHint']) }}</p>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['save']) }}
                    </button>
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['cancel']) }}
                    </a>
                </div>
            </form>
        </main>

        <script>
            document.querySelector('form')?.addEventListener('submit', function () {
                var btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                }
            });
        </script>
    </body>
</html>
