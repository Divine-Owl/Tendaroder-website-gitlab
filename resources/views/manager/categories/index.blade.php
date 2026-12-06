<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($copy['indexTitle']) }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ tval($copy['indexHeading']) }}</h1>
                    <p class="mt-1 text-base text-ink-70">{{ tval($copy['indexSubline']) }}</p>
                </div>

                <a
                    href="{{ route('manager.categories.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ tval($copy['add']) }}
                </a>
            </header>

            @if ($categories->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
            @else
                <div class="overflow-x-auto">
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ tval($copy['listLabel']) }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colOrder']) }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colName']) }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSlug']) }}</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colItems']) }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colStatus']) }}</th>
                            <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colAction']) }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $category->urutan }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    {{ $category->nama }}
                                    @if ($category->nama_en)
                                        <span class="text-ink-70"> / {{ $category->nama_en }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-[13px] text-ink-70">{{ $category->slug }}</td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $category->items_count }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($category->aktif)
                                        <span class="border border-hairline px-2 py-1 text-forest">{{ tval($copy['stateActive']) }}</span>
                                    @else
                                        <span class="border border-hairline px-2 py-1 text-rust">{{ tval($copy['stateInactive']) }}</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    {{-- Every row repeats the same action text, so
                                         each control names its own category
                                         (WCAG 2.4.4). --}}
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('manager.categories.edit', $category) }}"
                                            class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                        >
                                            {{ tval($copy['edit']) }}<span class="sr-only"> — {{ $category->nama }}</span>
                                        </a>

                                        @if ($category->aktif)
                                            <form method="POST" action="{{ route('manager.categories.destroy', $category) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                                >
                                                    {{ tval($copy['deactivate']) }}<span class="sr-only"> — {{ $category->nama }}</span>
                                                </button>
                                            </form>
                                        @else
                                            {{-- The row is retired: there is no second deactivation to offer. --}}
                                            <span class="px-3 py-2 text-[13px] text-ink-70">{{ tval($copy['alreadyInactive']) }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </main>
    </body>
</html>
