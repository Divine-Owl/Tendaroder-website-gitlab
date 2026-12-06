{{-- The Manager's testimonial list (`/manager/testimonials`).

     Every review the site shows and the ones still in draft. The Manager
     curates this part of the public face (owner decision 2026-11-09): it adds
     a review (e.g. from Google), edits it, posts it to the website, pulls it
     back, or archives it. The gate is the controller's, so this screen is
     only ever rendered to a Manager with the Content module's write. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($copy['title']) }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval(['id' => 'Lewati ke konten', 'en' => 'Skip to content']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-6xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                    <p class="mt-3 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
                </div>

                <a
                    href="{{ route('manager.testimonials.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ tval($copy['add']) }}
                </a>
            </header>

            @if (session('notice'))
                <div role="status" class="notice-anim mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            @if ($testimonials->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="mt-8 w-full min-w-[760px] border-collapse text-left" aria-label="{{ tval($copy['title']) }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colQuote']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colBy']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colContext']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSource']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colStatus']) }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colActions']) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($testimonials as $testimonial)
                                @php
                                    $approved = $testimonial->status->value === \App\Enums\KontenStatus::Disetujui->value;
                                @endphp
                                <tr class="border-b border-hairline">
                                    <td class="max-w-[260px] py-3 pr-4 text-[13px]" title="{{ $testimonial->kutipan }}">
                                        {{ \Illuminate\Support\Str::limit($testimonial->kutipan, 90) }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $testimonial->pemberi }}</td>
                                    <td class="max-w-[160px] truncate py-3 pr-4 text-[13px] text-ink-70" title="{{ $testimonial->konteks }}">
                                        {{ $testimonial->konteks ?: '—' }}
                                    </td>
                                    <td class="max-w-[180px] truncate py-3 pr-4 text-[13px] text-ink-70" title="{{ $testimonial->sumber }}">
                                        {{ $testimonial->sumber ?: '—' }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span @class(['border px-2 py-1', $approved ? 'border-forest text-forest' : 'border-hairline text-ink-70'])>
                                            {{ tval($testimonial->status->label()) }}
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                href="{{ route('manager.testimonials.edit', $testimonial->getKey()) }}"
                                                class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                            >
                                                {{ tval($copy['edit']) }}<span class="sr-only"> — {{ $testimonial->pemberi }}</span>
                                            </a>

                                            @if ($approved)
                                                <form method="POST" action="{{ route('manager.testimonials.unpost', $testimonial->getKey()) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                    >
                                                        {{ tval($copy['unpost']) }}<span class="sr-only"> — {{ $testimonial->pemberi }}</span>
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('manager.testimonials.post', $testimonial->getKey()) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[44px] items-center justify-center border border-forest px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-forest transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest hover:bg-forest hover:text-ivory"
                                                    >
                                                        {{ tval($copy['post']) }}<span class="sr-only"> — {{ $testimonial->pemberi }}</span>
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('manager.testimonials.archive', $testimonial->getKey()) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust hover:bg-rust hover:text-ivory"
                                                >
                                                    {{ tval($copy['archive']) }}<span class="sr-only"> — {{ $testimonial->pemberi }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </main>

        <style>
            /* Post-action confirmation: the flashed notice rises in so the
               result of the last decision is legible. Gated behind
               reduced-motion. */
            @keyframes notice-in {
                from { opacity: 0; transform: translateY(-4px); }
            }

            .notice-anim {
                animation: notice-in 240ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            @media (prefers-reduced-motion: reduce) {
                .notice-anim {
                    animation: none;
                }
            }
        </style>

        <script>
            // Guard against double-submission: disable the submitting button.
            (function () {
                document.querySelectorAll('form').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        var btn = form.querySelector('button[type="submit"]');
                        if (btn && !btn.disabled) {
                            btn.disabled = true;
                            btn.classList.add('opacity-60');
                        }
                    });
                });
            })();
        </script>
    </body>
</html>
