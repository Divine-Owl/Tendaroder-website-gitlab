@extends('public.layout')

@section('content')
    {{-- Header: title and subline (concept/pages/contact.md:6-8). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
    </section>

    {{-- WhatsApp is the primary action: one button, the number beside it, the
         24-hour note in small caps (concept/pages/contact.md:12-13,
         concept/11-ui-visual-direction.md:249). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-6">
            <p class="text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['whatsapp.label']) }}
            </p>

            @if ($whatsappUrl)
                <p class="mt-4">
                    <x-button href="{{ $whatsappUrl }}" variant="primary" icon>
                        {{ tval($english['whatsapp.label']) }}
                    </x-button>
                </p>

                {{-- The number is a fact in the contact block; it never sits in
                     a heading, a title or the meta block
                     (concept/12-seo-content.md:176). --}}
                <p class="mt-4 text-[17px] tabular-nums">{{ $site['whatsapp'] }}</p>
            @endif

            <p class="mt-3 text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['whatsapp.hours']) }}
            </p>
        </div>
    </section>

    {{-- The email: the second channel, quiet and linked. --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-6">
            <p class="text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['email.label']) }}
            </p>
            <p class="mt-4 text-[17px]">
                <a href="mailto:{{ $site['email'] }}" class="underline">{{ $site['email'] }}</a>
            </p>
        </div>
    </section>

    {{-- The social channels: an honest "coming soon" placeholder, never a fake
         link (concept/pages/contact.md:15, :36). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-6">
            <p class="text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['social.label']) }}
            </p>

            <dl class="mt-4">
                @foreach (['instagram.label', 'tiktok.label'] as $channel)
                    <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                        <dt class="text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($english[$channel]) }}
                        </dt>
                        <dd class="text-[15px] uppercase tracking-[0.14em]">
                            {{ tval($english['social.coming_soon']) }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- The address in a calm block (concept/pages/contact.md:16-20,
         concept/11-ui-visual-direction.md:249). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <div class="border-t border-hairline pt-6">
            <p class="text-[13px] uppercase tracking-[0.14em]">
                {{ tval($english['address.label']) }}
            </p>
            <p class="mt-4 max-w-[68ch] text-[17px] leading-[1.6]">{{ $site['alamat'] }}</p>
        </div>
    </section>
@endsection
