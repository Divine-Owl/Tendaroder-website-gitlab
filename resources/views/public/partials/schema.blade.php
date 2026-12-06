{{-- The structured data of a public page (concept/12-seo-content.md:100).

     Phase 5's public layout includes this partial at the end of its body:
     the page hands over one node or a graph of them. The JSON is encoded
     once, by the framework's own encoder — no screen concatenates JSON by
     hand — and an empty schema renders no script at all. --}}
@if (! empty($schema ?? null))
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
