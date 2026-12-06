{{-- The review-mode banner — the Web Manager's one notice, at the top of
     every redacted screen.

     Bilingual on purpose: Indonesian first, English beneath, both always
     rendered (never swapped by the locale) so the notice cannot be missed by a
     reviewer reading the other language.

     Passed as `$banner`, the `['id' => …, 'en' => …]` pair from the screen's
     own COPY map, so no string lives here. Rendered only when `$review` is
     true — the banner is the page's statement of the mode, the redaction
     itself is already in the data. --}}

<div data-review-banner role="note" class="mt-8 flex flex-col gap-1 border border-hairline px-4 py-3">
    <p lang="id" class="text-[13px] uppercase tracking-[0.14em]">{{ $banner['id'] }}</p>
    <p lang="en" class="text-[13px] text-ink-70">{{ $banner['en'] }}</p>
</div>
