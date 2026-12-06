{{-- The help-center index: one role's guide. --}}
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
        <main id="konten" class="mx-auto w-full max-w-3xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                <p class="mt-2 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
                <p class="mt-3 text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    {{ tval(['id' => 'Panduan untuk', 'en' => 'Guide for']) }} · {{ tval($copy['roles'][$audience]) }}
                </p>
            </header>

            @if ($articles->isEmpty())
                <p class="mt-8 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
            @else
                <ul class="mt-8">
                    @foreach ($articles as $article)
                        <li class="border-t border-hairline py-5">
                            <a href="{{ route('help.show', $article) }}"
                               class="text-lg font-medium underline decoration-hairline underline-offset-2 transition-colors hover:text-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ tval(['id' => $article->title_id, 'en' => $article->title_en]) }}
                            </a>
                            @if (filled($article->body_id) || filled($article->body_en))
                                <p class="mt-1 max-w-2xl text-base text-ink-70">
                                    {{ \Illuminate\Support\Str::limit(tval(['id' => $article->body_id, 'en' => $article->body_en]), 180) }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </main>
    </body>
</html>
