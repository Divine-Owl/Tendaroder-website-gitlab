# Dashboard UI options — 2026-11-08

Four role dashboards, two options each, plus the shared chart strategy. Produced
from four review lanes: a vision critique of the current screens, a data
inventory, and two option passes.

**Nothing is implemented yet.** This document is for choosing.

## Constraints every option obeys

- Locked visual language: sand `#EDE5D9`, paper `#E1D7C6`, ink `#4A443C`,
  secondary `#655D51`, hairline `#D5CAB8`, slate `#536973`, navy `#0D4C93`.
  Serif figures, 13px uppercase tracked labels, **no shadows, 0–2px radius, no
  gradients**, hairlines for separation, status never colour-only.
- **No chart library.** Server-rendered inline SVG or CSS bars, readable
  without JS, `aria-label` on every chart, a data-table fallback.
- Bilingual (Indonesian first) through each controller's `COPY` map.
- No payment, invoice, or revenue content: the schema has none.

## What the four screens do today

| Screen | Today |
|---|---|
| `/dashboard` staff + manager | Greeting, event/vendor counts, budget summary (anggaran, realisasi, sisa, %), two queue counts, five nearest events |
| `/client` | Greeting, orders with line items and estimate per event, then one budget block per event (several read "Belum ada rencana anggaran") |
| `/owner` | Five static figures (events, vendors, total anggaran, total pengeluaran, pending approvals) and three tab links — ~60% of the viewport empty |
| `/admin` | Seven tab buttons wrapping to two rows, media KPIs, account counts, a backup card, and a bare list of broken-image link texts |

---

## Staff / Manager — `/dashboard`

### Option A — "Action desk" (triage first) · **recommended**
Intent: *what must I act on right now, and what lands next?*

```
Header · module nav
TODAY STRIP    3 figures: events live today | orders submitted | budgets pending
ACTION QUEUE   the two waiting counts as links into their registers
BUDGET METER   4 figures + one 16px progress meter, % printed beside it
NEAREST EVENTS 5 rows: date · name · location | status chip | view
VENDOR PULSE   event vendors awaiting approval + link
```

Charts: **budget meter only**. The two queue counts have no denominator — a bar
would invent an axis. Effort **S–M**. Cost: top of the page gets dense;
"nearest events" falls below the fold on a 768px laptop.

### Option B — "Portfolio pulse" (composition + trend)
Intent: *how is the whole portfolio tracking, and where is it stuck?*

Adds a status stacked bar (events by `status_event`, 5 segments, text legend) and
a 12-month `pengeluaran` bar chart. Effort **L**. Cost: duplicates the Laporan
module, which already owns trends — two screens can then disagree — and 12 bars
plus a legend is cramped under 400px.

**Recommendation:** A. Laporan owns trend; A reuses three queries the controller
already runs. Move B's charts into Laporan if the trend question needs a home.

---

## Client — `/client`

### Option A — "Per-event ledger"
One section per event bundling its orders, line items and budget, plus a health
strip (event count, events with no plan). Intent: *for each event, what did I ask
for and what is left?* Effort **M**. Risk: `Event` has no `orders()` relation and
`Order.event_id` is nullable; an unbounded page.

### Option B — "Budget health overview" · **recommended**
Intent: *across my events, which budgets are healthy, empty or over?*

```
Header
HEALTH STRIP   4 figures: total anggaran | realisasi | sisa | n without a plan
USAGE CHART    one 0–100% axis, a bar per event; over-100% clipped with an
               "Melebihi" marker; no-plan events get a labelled row, never 0%
ORDERS TABLE   existing table + an "Estimasi" column
EVENT BUDGETS  compact table — also the chart's data fallback
```

The chart reuses `$eventSummaries` that the controller already computes, and the
table beside it is the accessible fallback. Effort **M–L** (the over-100% and
no-plan cases take the time). Cost: chart and table show the same figures (by
design — same data, two readings); mobile needs abbreviated event names.

---

## Owner — `/owner`

### Option A1 — "Papan keputusan" (decision board) · **recommended**
Two columns above the fold: a **pending-decisions queue** (approvals, vendor
cooperation, content — each a count linking into `/owner/approvals`) beside a
**plan-vs-actual meter** with an over-budget marker, then ranked bars per
`kategori_biaya`, then the five existing figures demoted to a ledger row.
Effort **M**. Everything actionable is a link: the page keeps its no-form,
no-POST contract.

### Option A2 — "Surat pernyataan" (statement page)
Single column, a computed display statement, per-event paired bars (top 6), a
decisions line, an exceptions list, a status stack and 12-month spend bars.
Effort **L**. Cost: competes with `/owner/reports` and adds a trend the reports
already own.

**Recommendation:** A1. It answers both owner questions — what needs my decision,
and is spending tracking the plan — without leaving the page.

---

## Web Manager — `/admin`

### B1 — "Ruang kendali" (control room) · **recommended**
Health ledger → backup band (last 14 runs as a run-strip) → **repair queue as the
page's largest object** → storage-by-folder bars. Effort **M**.

### B2 — "Antrean dahulu" (queue first)
The repair queue full-width and first; everything else a strip. Effort **S–M**.

Shared by both: **organise the seven tabs into two labelled rows** in a new
partial `resources/views/web-manager/partials/admin-nav.blade.php`
(`KONTEN: Media · Konten Situs · Pengguna` / `PLATFORM: Konfigurasi · SEO &
Migrasi · Pemeliharaan · Audit`), used by all eight `/admin` screens — the wrap
disappears.

And **turn the broken-media list into a work queue**: one `masalah` vocabulary
(`rusak` / `tanpa-alt` / `contoh`), a cached scan in `app/Dashboard/MediaHealth.php`,
a real table (problem chip, file, folder, size, date, action), and link-based
filter counts into `admin.media.index?masalah=`.

---

## Chart strategy (shared)

- **Inline SVG in Blade**: fixed `viewBox`, widths computed in PHP, one
  `<title>`, `role="img"`, unique `aria-labelledby`, fills from `var(--color-*)`,
  and a hidden `<table>` equivalent (`<details>` when the chart is the only
  source of the data). No entrance animation.
- **Aggregation SQL lives in `app/Dashboard/`** — `Metrics`, `OwnerBoard`,
  `WebManagerBoard`, `MediaHealth` — following the existing
  `app/Budget/BudgetSummary.php` precedent. Today the pending count and the
  no-alt media count are duplicated between controllers.
- **Zero data**: `0 of 0 ≠ 0%`. A required `$empty` prop; the percentage helper
  returns null and the UI prints "Belum ada rencana".
- **Over budget**: clamp the bar at 100%, print the amount, mark it with an
  off-scale chevron plus the word "Melebihi".
- Shared partials: `meter`, `bars`, `runs`, `chart-fallback` — about 2½ days.

## Mockups

Eight static pages in `mockups/dashboards/` (untracked; see `mockups/index.html`).
Open `dashboards/dashboards.html` from a local static server, or the file directly.

| Role | Option | File |
|---|---|---|
| Staff | A · Action desk (recommended) | `dash-staff-a.html` |
| Staff | B · Portfolio pulse | `dash-staff-b.html` |
| Client | A · Per-event ledger | `dash-client-a.html` |
| Client | B · Budget health (recommended) | `dash-client-b.html` |
| Owner | A1 · Papan keputusan (recommended) | `dash-owner-a1.html` |
| Owner | A2 · Surat pernyataan | `dash-owner-a2.html` |
| Web Manager | B1 · Ruang kendali (recommended) | `dash-admin-b1.html` |
| Web Manager | B2 · Antrean dahulu | `dash-admin-b2.html` |

All eight share `dash.css`, which copies the real tokens and loads the
self-hosted Libre Bodoni / Instrument Sans, so a chosen layout transfers to
Blade without re-styling.

## Shipping order (roughly 5–6 days)

1. Shared partials + `app/Dashboard/Metrics.php`.
2. Staff A, Client B.
3. Owner A1, Web Manager B1 + the `/admin` nav partial.

---

## Findings from the review lanes

**Verified and fixed in this pass:** the Owner's "Total anggaran" card summed
`budget_events.anggaran` directly, including rejected lines — it read
**Rp90.000.000** while every report and the staff dashboard read **Rp80.000.000**
(one rejected row, Rp10.000.000 apart). It now uses the same `BudgetSummary`
basis as the reports; a regression test pins it.

**Checked and rejected:** a lane claimed the Owner card and the reports both
include rejected lines (they do not — only the Owner did), and the vision lane
reported a "SISA label with no value" and an orphaned Rp80.000.000 on the staff
dashboard. The page renders all four figures with their labels; that was a
misread.

**Genuine observations worth acting on:**

- No screen has a date range; every figure is "all time".
- The Owner page is mostly empty space and its five figures carry no context.
- The `/admin` tab row wraps with a single orphaned tab on row two.
- `Order.event_id` is nullable and `Event` has no `orders()` relation, so the
  Client page cannot group orders under their event without new plumbing.
