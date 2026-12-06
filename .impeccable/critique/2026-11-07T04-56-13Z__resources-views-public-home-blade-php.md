---
target: resources/views/public/home.blade.php
total_score: 24
max_score: 32
na_heuristics: 7,10
p0_count: 1
p1_count: 1
p2_count: 1
p3_count: 1
target_identity: "file:/run/media/ahmadprames/Data/Project/Tendaroder/resources/views/public/home.blade.php"
target_fingerprint: "sha256:c6ec27aec4996899b842c0e26b28abe9de14829e2458ea9f1d9060697d6350d3"
target_path: /run/media/ahmadprames/Data/Project/Tendaroder/resources/views/public/home.blade.php
timestamp: 2026-11-07T04-56-13Z
slug: resources-views-public-home-blade-php
---
# Design Critique — PT Tenda Roder Indonesia, public homepage

**Target:** `resources/views/public/home.blade.php` (rendered at the local preview, `http://127.0.0.1:8001/`, Indonesian locale)
**Method:** dual-agent (A: Nemotron VL — design review · B: Mercury 3 — detector + browser evidence), two isolated sub-agents; neither saw the other's output. The dispatch was split across two calls after a transport error interrupted a joint dispatch.

## Design Health Score

| # | Heuristic | Score | Key Issue |
|---|-----------|-------|-----------|
| 1 | Visibility of System Status | 3 | Native `<details>` dropdowns show state, `aria-current` marks active nav; no feedback beyond the static page. |
| 2 | Match System / Real World | 3 | ID copy, WhatsApp, rupiah, honest "contoh" labels; "PESAN SEKARANG" leads to an opaque booking gate. |
| 3 | User Control and Freedom | 3 | Locale/theme toggles, closable dropdowns, back works; no cancel path to abandon (no form on the page). |
| 4 | Consistency and Standards | 4 | Tokens, button variants, hairlines, uppercase 13px labels, 44px targets, 2px focus outlines uniform; dark mode tokenized. |
| 5 | Error Prevention | 2 | No forms to guard; the primary CTA sets no expectations about the booking gate. |
| 6 | Recognition Rather Than Recall | 3 | Labeled links and tabular figures; three unlabeled dropdown groups force reading every link. |
| 7 | Flexibility and Efficiency | n/a | Persuade marketing surface — no frequent-user accelerators by design. |
| 8 | Aesthetic and Minimalist Design | 4 | Locked Warm Sand direction honored: hairlines, no gradients beyond the hero scrim, generous whitespace. |
| 9 | Error Recovery | 2 | No error copy on the surface; labeled Unsplash stand-ins are good but no recovery copy. |
| 10 | Help and Documentation | n/a | Assistance is the human channel (WhatsApp/email), not self-help docs. |
| **Total** | | **24/32** | **Good (75%) — held back by the opaque booking gate and flat hierarchy** |

Cognitive load: 6 of 8 checklist items fail (single focus, grouping, visual hierarchy, one thing at a time, minimal choices, progressive disclosure) — high extraneous load for a marketing page.

## Design Specificity Verdict

**LLM assessment (A):** partially specific. Copy and hero image are unmistakably tent-rental (Indonesian WhatsApp strip, service tags roder/sound/stage/equipment, rupiah pricing) and the Warm Sand tokens are applied with strict discipline — but the shell is generic editorial scaffolding (sticky header with three unlabeled dropdown groups, a "trusted by" band, a quote rail, a four-column capabilities grid) that an unrelated product could reuse unchanged. The direction is a style laid over the product, not a product language derived from tent rental.

**Deterministic scan (B):** Blade sources scan completely clean (exit 0, 0 findings across home, layout, partials, components). The rendered page shows:
- `flat-type-hierarchy` (warning) — "body 16px, h1 16px, h2 16px, h3 16px, largest adjacent step 1.00:1 (target 1.25:1)" — partly corroborates A's hierarchy finding, though it reads Tailwind's reset base sizes for unstyled h1–h3 (the real headings use `font-display` clamps); treat as partly artifact.
- `overused-font` (warning) — Instrument Sans at 91% of text. **False positive against the locked direction**: body copy is meant to be Instrument Sans; Libre Bodoni is display-only.
- `cream-palette` (warning) — cream background rgb(237,229,217) = Warm Sand ground `#EDE5D9`. **False positive against the locked visual direction** (`concept/11` is the sole authority on looks; this is the approved palette).

**Visual overlays:** script injection succeeded and the detector ran in the live page (the 2 findings above) via headless Chromium on the preview — no user-visible `[Human]` tab exists in this headless harness, so none is claimed.

## Overall Impression

The page is built with rare discipline — tokens, accessibility primitives, placeholder honesty — and the hero moment genuinely lands. But that discipline is applied to a generic editorial shell, and the single most consequential click on the page (PESAN SEKARANG) opens a gate with zero expectation-setting. Biggest opportunity: make the first-contact path trustworthy instead of opaque, and give one entry point clear dominance.

## What's Working

1. **Token discipline and accessibility foundation** — Warm Sand palette + Libre Bodoni/Instrument Sans applied uniformly, dark mode fully tokenized, skip link, 2px focus outlines, 44px targets, native `<details>` menus, reduced-motion gates.
2. **Placeholder honesty as a product principle** — every demo image/price carries "contoh" labels and `data-placeholder`; stand-ins are never passed off as real client work.
3. **Consistency of edge-case handling** — catalogue empty state, conditional testimonials, and promotion band all handled by data, correctly shown/hidden.

## Priority Issues

- **[P0] Opaque booking gate with zero reassurance at first contact** — what: hero CTA "PESAN SEKARANG" → `booking.gate` with no statement of account requirement, form length, steps, or cost. Why: the primary conversion path meets an unexplained threshold — a first-time prospect has no reason to trust the click. Fix: one reassurance line under the hero CTA ("Tanpa akun — mulai dari pertanyaan Anda") and label the button's outcome. *Suggested: `/impeccable clarify`.*
- **[P1] No single focus in the hero** — what: two same-weight buttons (PESAN SEKARANG, LIHAT LAYANAN) plus a WhatsApp strip compete; eight stacked sections all carry equal h2 weight. Why: dilutes the primary conversion path; 6/8 cognitive-load failures trace here. Fix: one dominant filled CTA, demote the rest, vary section heading weight. *Suggested: `/impeccable layout`.*
- **[P2] "Trusted by" band is an explicit placeholder that reads as absence of clients** — what: the band shows placeholder copy and an empty bordered box (`data-placeholder="contoh"`). Why: intended as social proof, it actively signals "no clients yet" at the exact moment the user seeks proof. Fix: remove until real approvals exist, or replace with a genuine non-faked statement. *Suggested: `/impeccable distill` or `/impeccable clarify`.*
- **[P3] Navigation overload (~12 equal-weight targets)** — what: three unlabeled dropdown groups + Masuk/Daftar/EN/theme, all equal prominence; the mobile drawer lists everything flat. Why: a Guest must read every link to find a service; account actions compete with primary navigation. Fix: sub-headers inside dropdowns, deprioritize Masuk/Daftar for logged-out Guests, push theme/locale into the drawer on desktop too. *Suggested: `/impeccable layout`.*

## Persona Red Flags (primary action: find a service → reach booking/contact)

- **Jordan (first-timer):** clicks PESAN SEKARANG expecting to start booking and hits `booking.gate` with no explanation — account required? what's on the form? is there a cost? No reassurance, no step indicator. Abandons at the first contact.
- **Casey (distracted mobile user):** on 375px the hero stacks headline + two full-width CTAs + WhatsApp; the page is one long scroll of eight sections with no sticky booking anchor — once the CTA leaves the viewport there is no persistent path to the primary action.
- **Sam (accessibility-dependent):** ink-70 metadata (4.9:1 at ≥16px only) is used at 13px for labels in places — a possible WCAG AA miss; the quote rail changes via full page reload with no `aria-live`, so screen readers won't announce the change.

## Minor Observations

- Media frames pull Unsplash placeholders at render — a third-party dependency and external reliability risk for hero/catalogue images.
- The theme toggle uses View Transitions with a plain-flip fallback — non-essential sophistication for a once-visit marketing audience.
- The quote rail reloads the page on `?quote=N` (per spec, no JS) — functional, but the reload is a perceptible hitch on a marketing page.

## Questions to Consider

1. If every demo image and price must carry "contoh," at what point does the homepage stop looking honest and start looking like a business with no real work — and does the empty "trusted by" band cost clients before they reach the booking gate?
2. The hero offers three equal entry points (book, catalogue, WhatsApp). Which one actually converts, and have you measured whether the secondary actions steal the primary?
3. Dark mode and View Transitions are built for a once-visit audience — is that sophistication proportionate to the customer's goal, or design for the team's portfolio?
