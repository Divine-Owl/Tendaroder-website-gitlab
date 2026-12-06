@php
    // The theme is a server-side preference (no inline script): the toggle
    // form posts to `theme.set`, the controller sets the cookie, and this
    // template renders the `.dark` class from it. The JS asset mirrors the
    // preference into localStorage for first paint on the internal register.
    $themeDark = (string) request()->cookie('tendaroder-theme') === 'dark';

    // The Open Graph share image, when one is set (concept/12-seo-content.md).
    // It is a media-library row named by the `seo.gambar_media_id` setting;
    // unset means no og:image meta is rendered.
    $ogMediaId = App\Models\SiteSetting::get('seo.gambar_media_id');
    $ogMedia = $ogMediaId !== null && $ogMediaId !== ''
        ? App\Models\Media::query()->find((int) $ogMediaId)
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => $themeDark])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <meta name="theme-color" content="#EDE5D9" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#171512" media="(prefers-color-scheme: dark)">

        <link rel="icon" type="image/svg+xml" href="/img/logo_no-text.svg">

        {{-- The display role is scale, weight and tracking on the house stack:
             the final family names wait on licensing
             (concept/11-ui-visual-direction.md:83-96). --}}

        {{-- The meta block and the structured data are Phase 7's partials.
             They are included when they exist and skipped when they do not,
             so the public register renders before the technical-SEO lane
             lands — and Phase 7's files are never edited from here. --}}
        @if (View::exists('public.partials.seo-meta'))
            {{-- Phase 7's partial names its inputs in Indonesian: `judul`,
                 `deskripsi`, `canonical`, `hreflang`. The layout hands the
                 page's own values over under those names, so the meta block
                 and the page cannot disagree about what the page is called. --}}
            @include('public.partials.seo-meta', [
                'judul' => $title,
                'deskripsi' => $description,
                'canonical' => $canonical,
                'hreflang' => [],
                'gambar' => $ogMedia,
            ])
        @else
            <title>{{ $title }}</title>
            <meta name="description" content="{{ $description }}">
            <link rel="canonical" href="{{ $canonical }}">
        @endif

        {{-- The language switch serves the same URL in both locales (the
             preference is a cookie, not a distinct path), so both alternates
             point at the current absolute URL. --}}
        <link rel="alternate" hreflang="id" href="{{ request()->url() }}">
        <link rel="alternate" hreflang="en" href="{{ request()->url() }}">

        @if (View::exists('public.partials.schema'))
            @include('public.partials.schema', [
                'schema' => $schema,
                'url' => $canonical,
            ])
        @endif

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink">
        {{-- Skip link: hidden until focused, per the focus contract
             (outline 2px ink, 2px offset). --}}
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        {{-- The one header: the compact, always-visible bar (wordmark, full
             menu, email, account control, theme toggle — see
             public/components/header.blade.php). --}}
        @include('public.components.header')

        <main id="konten">
            @yield('content')
        </main>

        @include('public.components.footer')
    </body>
</html>
