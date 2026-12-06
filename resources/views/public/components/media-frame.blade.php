{{-- The media frame — the only image markup on the public register
     (concept/11-ui-visual-direction.md:305-319).

     A picture is shown when real media exists; a missing picture is an
     honest, self-contained, labelled placeholder — never a broken image and
     never an unlabelled grey box. No remote or sample stand-in is used. --}}
@php
    $ratios = [
        '4/5' => 'aspect-[4/5]',
        '21/9' => 'aspect-[21/9]',
        '3/2' => 'aspect-[3/2]',
        '1/1' => 'aspect-square',
    ];

    $ratioClass = $ratios[$ratio] ?? $ratios['4/5'];

    // Optional motion hook for the caller (the home hero passes
    // `media-settle` so its photograph participates in the arrival).
    $imgClass = $imgClass ?? '';

    // An optional subject label from the caller. A stored `alt_text` always
    // wins; the caller's `$alt` is the fallback for a photo whose subject the
    // caller knows (the item, album or article name), so a meaningful image
    // is never left unlabelled just because nobody typed alt text.
    $alt = $alt ?? null;

    $storedAlt = filled($media?->alt_text) ? $media->alt_text : null;
    $imgAlt = $storedAlt ?? $alt ?? '';
@endphp
<figure @class(['relative h-full w-full overflow-hidden bg-paper', $ratioClass])>
    @if ($media)
        <img
            src="{{ $media->url() }}"
            alt="{{ $imgAlt }}"
            loading="lazy"
            @class(['absolute inset-0 h-full w-full object-cover', $imgClass])
        >
    @else
        {{-- No real media yet: a clean, labelled, self-contained placeholder.
             No external image — a plain paper surface with a small-caps label. --}}
        <div class="absolute inset-0 flex items-center justify-center px-4">
            <span class="text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">
                Belum ada foto / No photo yet
            </span>
        </div>
    @endif
</figure>
