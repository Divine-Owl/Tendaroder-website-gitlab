# Tendaroder — Project Instructions

Project-wide guidance for AI agents working in this repository.

## What this project is

A website concept specification for PT Tenda Roder Indonesia, an event
organizer. The deliverable is a set of Markdown spec documents (a "full
website concept") — NOT working code. Everything traces back to
`Report.md` (the internship report that defines the business domain).

## Deliverables

- `concept/` — the concept spec, split into self-contained files:
  - `README.md` — index, how the docs fit together, how to navigate
  - `01-overview.md` — purpose, goals, non-goals, scope, terminology
  - `02-roles-permissions.md` — the 5 operational roles + the Web Manager technical role + staff sub-classes + permission matrix
  - `03-account-system.md` — auth, registration, Manager↔Staff, Owner↔Manager, Owner↔Web Manager
  - `04-public-site.md` — public site summary (links to pages/)
  - `05-event-management.md` — event CRUD, needs, status workflow
  - `06-vendor-management.md` — vendor records, event linking, cooperation approval
  - `07-budgeting.md` — budget plan, expenses, remaining/%, approval, snapshots
  - `08-reports-audit.md` — staff/Manager operational reports, Owner snapshot reports, export, append-only audit log
  - `09-data-model.md` — tables from Report.md + audit-log additions
  - `10-build-phases.md` — phased delivery breakdown
  - `11-ui-visual-direction.md` — the locked visual direction (sole authority on looks)
  - `12-seo-content.md` — SEO & content strategy (service-area pages, governed blog, technical SEO, WordPress migration)
  - `pages/` — one spec file per page (see `pages/README.md`)

## Domain rules (source of truth: Report.md)

- Three connected modules: Event Management, Vendor Management, Budgeting Event.
- Five operational roles plus one technical role: Guest, Client, Staff,
  Manager, Owner, Web Manager.
  - Guest: public catalog/gallery, can submit a booking inquiry.
  - Client: sees only their own bookings/events and a budget summary.
  - Staff: sub-classes (Admin Event, Keuangan, Marketing), each with
    per-module read/write toggles set by the Manager.
  - Manager: full operational CRUD; creates/revokes staff accounts; cannot
    touch the Owner account or grant above their own level.
  - Owner: read-only review and tracking; administers Manager accounts;
    approves budgets and cooperation decisions; can export reports.
  - Web Manager: technical maintenance role (hired developer/web-manager),
    created/revoked by the Owner only; manages site content, media, user
    accounts, configuration, and backups. Operational data is read-only and
    the audit log/snapshots are immutable — full platform access, not
    business data access. It reads the operational screens — `/owner`,
    `/dashboard`, `/client`, and the vendor portal `/vendor` — in the
    redacted **review mode** (names become `Event A`/`Vendor A`, money
    becomes `Rp ••••••`; it is on by role, never a toggle) and never writes
    them: every vendor-portal POST answers 403.
- Vendors are records **and** users (owner decision 2026-11-09, reversing
  the earlier no-login rule): a Manager creates an account from the vendor
  record, and the vendor confirms or declines its assignments in its own
  `/vendor` portal. The vendor's answer (`event_vendors.konfirmasi`) sits
  beside the staff/owner approval, never in place of it.
- Data model from Report.md: Event, Kebutuhan_Event, Vendor, Event_Vendor,
  Budget_Event, Pengeluaran; plus an append-only audit log and approval
  snapshots (the enforceable mechanism for Manager non-tampering).

## Conventions

- **Bilingual**: every doc in Indonesian and English (ID first, EN below or
  parallel).
- **Full specs**: every page, per role — contents, fields, actions, empty
  states, validation, permissions.
- Keep spec numbers/facts consistent with Report.md (e.g., the Seminar
  Teknologi example: Rp10.000.000 budget, Rp8.500.000 spent, 85%).
- Minimal, surgical edits; preserve existing structure.
- This is documentation-only — no scaffolding, dependencies, or code.
- **Visual authority**: `concept/11-ui-visual-direction.md` is the single source
  on how the site looks. Do not introduce palettes, gradients, shadows, radii,
  or type families outside it; page specs may only add page-specific notes.

## Don't

- Don't invent modules beyond Event/Vendor/Budgeting.
- Don't write files outside the project root.
- Don't drop the audit-log/snapshot requirement without a recorded decision.
