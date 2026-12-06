@extends('public.layout')

@section('content')
    {{-- Header: title and subline (concept/pages/how-faq.md:14-16). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
    </section>

    {{-- The three questions, one question and one short answer each, a
         hairline between them, the question in small caps
         (concept/pages/how-faq.md:16-20, concept/11-ui-visual-direction.md:251). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="max-w-[68ch]">
            @foreach ($english['questions'] as $index => $entry)
                <x-accordion :title="tval($entry['question'])" :open="$index === 0">
                    <p class="text-[17px] leading-[1.6]">{{ tval($entry['answer']) }}</p>
                </x-accordion>
            @endforeach
        </div>
    </section>
@endsection
