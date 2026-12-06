{{-- The SEO meta of a public page (concept/12-seo-content.md:95-117).

     Phase 5's public layout includes this partial in its <head>: the page
     hands over its own title, description, canonical URL, share image and
     the hreflang pair. Nothing here is invented — a value the page does not
     have is simply not rendered. --}}
@php
    // The hreflang pair appears only when the English half is there: an
    // `en` alternate that points at Indonesian text is worse than none.
    $pasanganInggris = null;

    foreach ($hreflang ?? [] as $entry) {
        if (($entry['bahasa'] ?? '') === 'en') {
            $pasanganInggris = $entry;
            break;
        }
    }

    $adaTerjemahan = $pasanganInggris !== null && filled($pasanganInggris['judul'] ?? null);
@endphp
<title>{{ $judul }}</title>
<meta name="description" content="{{ $deskripsi }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($adaTerjemahan)
    @foreach ($hreflang ?? [] as $entry)
        <link rel="alternate" hreflang="{{ $entry['bahasa'] }}" href="{{ $entry['url'] }}">
    @endforeach
@endif
<meta property="og:title" content="{{ $judul }}">
<meta property="og:description" content="{{ $deskripsi }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($gambar ?? null)
    <meta property="og:image" content="{{ url($gambar->url()) }}">
    <meta name="twitter:card" content="summary_large_image">
@endif
