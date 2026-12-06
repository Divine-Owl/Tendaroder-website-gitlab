@extends('public.layout')

@section('content')
    {{-- Header: the stored title when published, the page title otherwise, and
         the page's subline (owner decision 2026-11-09). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-[32px] leading-[1.05] tracking-[-0.02em] md:text-[40px]">
            {{ $heading }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
    </section>

    {{-- Body: the stored document when published, a neutral state otherwise. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="max-w-[68ch] border-t border-hairline">
            @if ($published)
                <div class="py-8 space-y-4">
                    @foreach (preg_split('/\n{2,}/', trim($body)) as $paragraph)
                        <p class="text-base leading-[1.6] whitespace-pre-line">{{ $paragraph }}</p>
                    @endforeach
                </div>
            @else
                <div class="py-8">
                    <p class="text-base leading-[1.6] text-ink-70">
                        {{ tval(['id' => 'Dokumen belum diterbitkan.', 'en' => 'This document is not yet published.']) }}
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- The contact channel the policy points at. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <p>
            <a href="{{ route('contact') }}" class="border border-ink inline-flex items-center min-h-[44px] px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
                {{ tval(['id' => 'Kontak', 'en' => 'Contact']) }}
            </a>
        </p>
    </section>
@endsection
