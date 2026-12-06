# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Documentation-only today: Markdown concept specs in `concept/` — no code, no
build step, no dependencies in this repo.

Target implementation (decided 25 Oct 2026): **Laravel (PHP) + MySQL/MariaDB**,
Blade templates with Tailwind CSS, server-rendered. `Report.md` names exactly
this (`PHP/Laravel`, MySQL, XAMPP for local development), so the choice carries
no fidelity cost; it also satisfies three spec requirements directly —
DB-layer `INSERT`-only audit immutability, authorization policies for the
six-role matrix (`concept/02`), and clean server-rendered HTML for the SEO plan
(`concept/12`). Filament is an optional, internal-only admin layer.

## Users

- **Guest** — a prospective customer browsing the public site; job: understand services, see past-work proof, submit a booking inquiry.
- **Client** — a customer with an account; job: track their own bookings/events and see the budget summary for their event.
- **Staff** (sub-classes: Admin Event, Keuangan, Vendor, Marketing) — internal employees; job: keep their assigned module's data current (events, budgets, vendors, public content).
- **Manager** — operational lead; job: run operations, create/revoke staff accounts, set staff module permissions.
- **Owner** — business owner; job: review everything read-only, approve budgets and vendor cooperation, export reports, oversee Manager accounts.
- **Web Manager** — hired developer or maintenance contractor; job: keep the site healthy — content, media, user accounts, configuration, backups — without touching business data or the audit trail.

## Product Purpose

The concept specification for the PT Tenda Roder Indonesia event-organizer
website: one system tying event management, vendor management, and per-event
budgeting to a single event record, with role-based access and a tamper-evident
approval trail for the Owner. Success: a build team can implement every role,
module, screen, and the locked visual direction from the docs alone — no open
design or behaviour decisions left.

## Positioning

One system that ties event planning, vendor selection, and budget tracking to
one event record, with a visible, tamper-evident approval trail for the owner —
based on PT Tenda Roder Indonesia's actual operations (`Report.md`).

## Operating Context

- The deliverable is the spec. There is no prototype and no application code in
  this repository; `concept/` is the single source of truth.
- Source of business truth: `Report.md` (internship report) for the domain, org
  roles, data model, and budget example; `Pamphlet.md` for the real service
  catalogue, contact WhatsApp, and event types.
- Three modules: Event Management, Vendor Management, Budgeting Event, plus
  public content, SEO content (areas/blog, `concept/12`), and reports/audit
  (`concept/04`–`concept/08`).
- Secondary source (current live state): `sewatendaindonesia.com`, scraped
  24 Oct 2026 — decor models, fabric colours, additional event types, area
  coverage, long-term rental, contact confirmation.
- Bilingual: Indonesian primary, English secondary, ID/EN toggle site-wide.
- Visual direction is locked in `concept/11-ui-visual-direction.md`
  ("Sailcloth") and governs every page spec.

## Capabilities and Constraints

- Five operational roles: Guest, Client, Staff, Manager, Owner; staff has four
  fixed sub-classes with per-module read/write toggles set by the Manager.
- One technical role: **Web Manager** — full platform access (content, media,
  accounts including Manager, configuration, backups), operational data
  read-only, created/revoked only by the Owner, max one active.
- No vendor logins — vendors are records, not users (user decision).
- No payment gateway and no company-wide finance — only per-event budgeting
  (per `Report.md` limitations).
- Approval flow: Owner approves budgets, vendor cooperation, and content
  changes; each approval writes an `Approval_Snapshot`. The `Audit_Log` and
  snapshots are append-only at the database layer — immutable for every role,
  including the Web Manager (`concept/07`, `08`, `09`).
- Reports split: staff (per permission) and Manager read live operational
  reports; snapshot reports, variance, and the audit log are Owner-only.
- Budget example fixed: E001 Seminar Teknologi — Rp10.000.000 budget,
  Rp8.500.000 realized, Rp1.500.000 remaining, 85%.
- Visual system: achromatic ivory/ink UI, photography carries colour, full-bleed
  dusk hero, quote rail, photographic scrim only, didone display + wide
  grotesque labels, tabular numerals.
- SEO strategy: service-area pages (`/areas/:slug`), a governed blog
  (`/blog`), technical SEO (schema, hreflang, sitemap), and a migration plan
  from the old WordPress site — keywords stay out of the main navigation
  (`concept/12`).

## Brand Commitments

- Name: Tenda Roder Indonesia (PT Tenda Roder Indonesia, event support).
- Not established: no official logo, colour assets, or photography. The visual
  direction is a documented project decision (`concept/11`), not a supplied
  brand guideline; logo and final typeface licensing remain open.
- Company profile, vision, and mission text come from `Report.md`.

## Evidence on Hand

- `Report.md` — full internship report (business domain, org structure, data
  model, test data, budget example).
- `Pamphlet.md` — real service catalogue, event types, contact WhatsApp.
- `concept/` — the approved spec: 13 top-level files plus `pages/` (29 files).
- `sewatendaindonesia.com` (live site, scraped 24 Oct 2026) — inventory of the
  current WordPress site and its weaknesses; the evidence behind `concept/12`.
- No real company photos, testimonials, or campaign assets. Stock photography
  is used as a labeled "contoh" placeholder and replaced later through the Web
  Manager's Media Library.

## Product Principles

1. Role truth: every screen enforces the `concept/02` permission matrix; no
   data leaks across roles.
2. One source of truth for domain data: every figure traces to `Report.md`;
   derived numbers are computed, never hardcoded.
3. Approval integrity: Owner reports always read from approval snapshot +
   variance and an immutable audit log — never from warm mutable data.
4. Bilingual and concise: Indonesian-first, English-second; short, purposeful
   UI text.
5. Placeholder honesty: stock imagery and sample copy are visibly labeled
   "contoh" and never claim to be real assets or real clients.
6. Visual restraint: `concept/11` is the only authority on looks — no new
   palettes, gradients, shadows, or type families outside it.

## Accessibility & Inclusion

- WCAG AA baseline: text contrast ≥ 4.5:1, labeled inputs, keyboard
  operability, visible focus (2px outline), semantic structure.
- Every image has `alt`; placeholders state they are placeholders.
- The testimonial quote rail pauses on focus, is keyboard-operable, and never
  moves focus automatically; `prefers-reduced-motion` is honoured.
- No information is conveyed by colour alone — status always pairs colour with
  text.
