---
target: Staff/Manager dashboard
total_score: 21
max_score: 40
na_heuristics: 
p0_count: 4
p1_count: 3
target_identity: "file:/run/media/ahmadprames/Data/Project/Tendaroder/resources/views/dashboard.blade.php"
target_fingerprint: "sha256:6f2fe58b21301149e6d3c0760b8acce84eed239efae12db9f11d1da6d43730d9"
target_path: /run/media/ahmadprames/Data/Project/Tendaroder/resources/views/dashboard.blade.php
timestamp: 2026-11-08T20-41-16Z
slug: resources-views-dashboard-blade-php
---
# Critique — Staff/Manager dashboard (`resources/views/dashboard.blade.php`)

## Heuristic scores (current state, after the fixes made during this pass)

| # | Heuristic | Score | Key issue |
|---|---|---|---|
| 1 | Visibility of system status | 2 | No date or "as of" time; the same zero prints as a live `0` and as "Tidak ada yang menunggu." |
| 2 | Match system / real world | 2 | "Denyut vendor", "Sub-kelas", "Lihat angka"; a status noun where a verb belongs |
| 3 | User control and freedom | 3 | Nothing mutates; every entry is a one-way hop to an unfiltered index |
| 4 | Consistency and standards | 3 | A figure is rendered three ways; a zero is a link in one block and a sentence in another |
| 5 | Error prevention | 3 | A zero-count figure is still a live link into an empty register |
| 6 | Recognition rather than recall | 1 | Two `0`s and three `5`s with no way to tell them apart; the queue names nothing |
| 7 | Flexibility and efficiency | 1 | No deep link into a pre-filtered queue, no inline triage, no sorting by age or value |
| 8 | Aesthetic and minimalist design | 2 | Duplicate figures; one section holds a single number that already appeared twice |
| 9 | Error recovery | 3 | Nothing user-facing can fail; no designed read-failure state |
| 10 | Help and documentation | 1 | Labels need a glossary and provide none |
| **Total** | | **21/40** | **Acceptable** |

## Design specificity

Skin specific, information architecture generic. Rupiah, Indonesian labels and event names are this product; swap the three queue names and any approvals SaaS ships this page. What makes event support different — the per-event budget, tents and crew going out, deliveries due today — is absent.

## Findings fixed during this pass (found by the review, verified by me)

- P0 the second wide-screen pair was written inside a Blade comment, so it never rendered and left an orphan `</div>`; the page was 2437px instead of 2049px.
- P0 the sign-out row had no gutter: at 1440 the button ended at x=1440 and at 390 it was clipped. Now 1408 / 370.
- P0 the three ledger money figures needed 217px in a 192px box and overflowed by 25px (the detector measured the same 25px).
- P0 **no `@font-face` loaded on any internal page**: `Vite::fonts()` was called only by the public layout, so 62 internal views — every dashboard, form and report — rendered in system fallback fonts. Instrument Sans and Libre Bodoni now load.

## Remaining priority issues

- P1 three figures are printed twice and one three times.
- P1 the action queue withholds age, customer and value; the clickable target is the numeral (12×32) and it links to an unfiltered index.
- P1 every heading and every data label share one 13px caps style, so there is no hierarchy step.
- P2 hairlines at 1.30:1 are the only grouping device between KPI columns and event rows.
- P2 the meter's `aria-label` swallows the value: a screen reader hears "Pemakaian anggaran" and not the 60%.

## Deterministic evidence

- CLI: exit 0, 0 findings — but the tool states it ran regex-only on a `.php` file, so element rules did not run; this is an undercount, not a clean bill.
- Browser overlay: 5 anti-patterns at 1440, 3 at 390. Rules: `text-overflow` ×3 (the 25px fixed above), `overused-font`, `em-dash-overuse` (8), `cream-palette`, `kicker-above-heading`, `straggler`.
- False positives: `kicker-above-heading` (it is the sign-out button, not a kicker) and the header counts (grouped elements, not rules).
- Computed contrast: hairline 1.30:1 against the ground; `.dash-eyebrow` 5.19:1.

## Personas

- **Alex**: no filtered deep link into the queue; the obvious click target (the row label) is not a link; `5` appears three times with no shared anchor; no date to judge staleness.
- **Sam**: the meter announces its label but not its value; 1.30:1 dividers carry all grouping; 13px letter-spaced caps are the only label for every figure; queue numerals are 12×32.
