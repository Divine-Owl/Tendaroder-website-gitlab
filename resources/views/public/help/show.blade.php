{{-- One help-center article, with inline step-by-step screenshots. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ tval(['id' => $article->title_id, 'en' => $article->title_en]) }} — {{ config('app.name') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{ Vite::fonts() }}
        @endif
        <style>
            @media (prefers-reduced-motion: no-preference) {
                .step-reveal {
                    animation: step-rise 480ms cubic-bezier(0.16, 1, 0.3, 1) both;
                }
                @keyframes step-rise {
                    from { opacity: 0; transform: translateY(10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
            }
        </style>
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval(['id' => 'Lewati ke konten', 'en' => 'Skip to content']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-3xl">
            <header class="border-b border-hairline pb-6">
                <a href="{{ route('help.index') }}" class="text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 hover:text-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['back']) }}
                </a>
                <h1 class="mt-4 text-2xl font-medium">{{ tval(['id' => $article->title_id, 'en' => $article->title_en]) }}</h1>
            </header>

            {{-- The article's intro. --}}
            @if (filled($article->body_id) || filled($article->body_en))
                <div class="mt-8 text-base leading-[1.6]">
                    <p>{{ tval(['id' => $article->body_id, 'en' => $article->body_en]) }}</p>
                </div>
            @endif

            {{-- The step-by-step body, each step optionally illustrated by a
                 real screenshot of the UI. --}}
            @if ($article->steps->isNotEmpty())
                <ol class="mt-8">
                    @foreach ($article->steps as $step)
                        @if ($step->text_id || $step->text_en || $step->media)
                            <li class="border-t border-hairline py-8 step-reveal"
                                style="animation-delay: {{ $loop->index * 60 }}ms">
                                <div class="flex gap-4">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center border border-hairline text-[13px] tabular-nums"
                                          aria-hidden="true">
                                        {{ $loop->iteration }}
                                    </span>
                                    <div class="min-w-0">
                                        @if ($step->text_id || $step->text_en)
                                            <p class="text-base leading-[1.6]">{{ tval(['id' => $step->text_id, 'en' => $step->text_en]) }}</p>
                                        @endif

                                        @if ($step->media)
                                            <figure class="mt-4">
                                                <img
                                                    src="{{ $step->media->url() }}"
                                                    alt="{{ $step->media->alt_text ?? tval(['id' => 'Tangkapan layar', 'en' => 'Screenshot']) }}"
                                                    loading="lazy"
                                                    @if ($step->media->lebar && $step->media->tinggi)
                                                        width="{{ $step->media->lebar }}"
                                                        height="{{ $step->media->tinggi }}"
                                                    @endif
                                                    class="w-full border border-hairline"
                                                >
                                            </figure>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ol>
            @endif
        </main>
    </body>
</html>
