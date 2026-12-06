@extends('public.layout')

@section('content')
    {{-- Header: title and subline (concept/pages/how-faq.md:6-8). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
    </section>

    {{-- The four steps as a numbered hairline list
         (concept/pages/how-faq.md:8-12). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <ol class="max-w-[68ch]">
            @foreach ($english['steps'] as $index => $step)
                <li class="grid gap-2 border-t border-hairline py-8 md:grid-cols-[64px_1fr] md:gap-8">
                    <span class="text-[13px] uppercase tracking-[0.14em] tabular-nums">
                        {{ sprintf('%02d', $index + 1) }}
                    </span>
                    <div>
                        <h2 class="text-title leading-[1.1]">{{ tval($step['title']) }}</h2>
                        <p class="mt-3 text-base leading-[1.6]">{{ tval($step['body']) }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endsection
