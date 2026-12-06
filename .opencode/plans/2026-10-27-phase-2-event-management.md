# Phase 2 — Event Management — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/`, written from this plan.

**Goal:** Deliver Phase 2 of the specification — event CRUD, the event status workflow, `Kebutuhan_Event`, and the event list + detail screens — with the Staff/Manager/Owner permission split and the audit trail the specification requires.

**Architecture:** Two new tables (`events`, `kebutuhan_events`) with a Laravel model each, an `EventStatus` enum, and three screens under `/events`: the list, the add/edit form, and the detail (whose **Kebutuhan** tab is Phase 2's second CRUD; the **Vendor** and **Anggaran** tabs render placeholders, because those modules are Phases 3 and 4). Authorisation reuses the existing `Module::Event` capability and the audit vocabulary already in place.

**Tech Stack:** Laravel 13.38.0, PHP 8.5.12, MariaDB 13.0.2, Blade + Tailwind v4, PHPUnit.

**Spec:** `concept/05-event-management.md` (the status workflow, the list, the form, the detail); `concept/pages/event-management.md` (the page contract); `concept/09-data-model.md:13-43` (the `Event` and `Kebutuhan_Event` tables); `concept/02-roles-permissions.md:42`, `:61`, `:82` (the permission rows); `concept/08-reports-audit.md:95-99` (the closed audit vocabulary); `concept/11-ui-visual-direction.md` (the locked visual direction).

## Scope

**In scope:** the `events` and `kebutuhan_events` tables; the `EventStatus` enum; the `Event` and `KebutuhanEvent` models and factories; `/events` (list, search, status filter); the event add/edit form; the event detail with the Kebutuhan tab and the status history; the soft delete; the audit rows for every mutation; the permission split.

**Out of scope (deliberately):** the Vendor tab's real content (Phase 3), the Anggaran tab's real content (Phase 4), the Client dashboard's "my event" view (Phase 5), the public catalogue's event listing (Phase 5), the Owner snapshot reports (Phase 6), and the Web Manager's content screens (Phase 7). The two placeholder tabs must say so plainly — an empty state that explains what is coming, not a broken screen.

**The obligations this phase hands to the later ones.** The specification says the delete "marks the related data — needs, vendors, budget — per policy" (`concept/05-event-management.md:75-76`, `concept/pages/event-management.md:37-38`). Phase 2 can only discharge the part that exists: the event and its **needs** are deactivated with it (Task 18). The other two relations do not exist yet, so the obligation is **carried forward, not dropped**:

| The obligation | The phase that owns it | What it must do when the relation lands |
|---|---|---|
| The delete deactivates the event's linked **vendors** (`Event_Vendor`) | **Phase 3** — Vendor Management | The delete must deactivate the event's `Event_Vendor` rows with the event, and the audit must record it — the same shape as the needs ✓ |
| The delete deactivates the event's **budget** (`Budget_Event`) and its expenses (`Pengeluaran`) | **Phase 4** — Budgeting & Approval | The delete must deactivate the event's budget rows with the event, and the audit must record it — the same shape as the needs ✓ |

A later phase that adds one of those relations **without** extending the delete leaves a broken screen behind: the event is gone and its vendor or budget rows still float, unwritten-off. Whoever builds Phase 3 or Phase 4 must extend the delete in the same commit that adds the relation ✓ — the delete's own test file (`tests/Feature/Event/EventDeleteTest.php`) is where that extension belongs ✓.

## The permission model

From `concept/02-roles-permissions.md:82` — `| Event | ❌ | ❌ | per sub-kelas | ✅ | 👁 |`:

| Role | Event module | How it is enforced |
|---|---|---|
| Client | ❌ none | `User::moduleCapability(Module::Event, …)` is `false` for a Client ✓ (Task 6's matrix) |
| Staff | per sub-class, per their toggles | `izin_modul['event']['read' / 'write']` ✓ — the same toggle the staff screen sets ✓ |
| Manager | ✅ full | `moduleCapability()` is `true` for every module ✓ |
| Owner | 👁 read-only | `true` for `read`, `false` for `write` ✓ |
| Web Manager | 👁 read-only | `true` for `read`, `false` for `write` ✓ |

The **Admin Event** sub-class "mengelola data event & kebutuhan" (`concept/02-roles-permissions.md:61`) — that is what the toggles express, not a second rule.

**The rule:** read access is `moduleCapability(Module::Event, 'read')`; write access is `moduleCapability(Module::Event, 'write')`. Never hardcode a role check where the capability answers ✓ — the same ceiling discipline the staff screen uses ✓.

## The audit vocabulary is closed

`concept/08-reports-audit.md:95-99` and `concept/09-data-model.md:152` name the entity list: `event/vendor/budget/konten/media/akun/konfigurasi`. There is **no `kebutuhan` entity** ✓, so a need's audit row uses the entity **`event`** ✓ — the need belongs to the event ✓ — with `entity_id` = the **event's** id and the payload naming the need:

```php
['id_kebutuhan' => $need->id, 'nama_kebutuhan' => …, 'jumlah' => …, 'harga' => …]
```

The actions: `buat` (create), `ubah` (update, including a status change), `hapus` (delete) ✓ — all already in the closed list ✓.

**The status history** is the event's own `ubah` audit rows, read back scoped to that event ✓ — no second table ✓. "Hanya Owner yang dapat membaca penuh" (`08:100`) is about the **full** log at `/owner/audit`; an event-scoped history of that event's own fields is not the full log ✓.

## Rulings

- **Ruling: money is integer rupiah.** `harga` and the budget figures are whole rupiah — no decimal column, no float. The specification's own example (Rp10.000.000 / Rp8.500.000) is whole rupiah ✓, and a float column would make the remaining-percentage arithmetic wrong ✓.
- **Ruling: `jumlah` is a positive integer.** A need of "0 chairs" is not a need.
- **Ruling: the status transition is enforced server-side.** The legal order is Direncanakan → Dalam Persiapan → Berlangsung → Selesai, and `Ditolak` is reachable at any point **before** Berlangsung (`concept/05-event-management.md:11-17`). A crafted request cannot jump Direncanakan → Selesai ✓; the form only offers the legal next states ✓, and the request refuses anything else ✓ — the server, not the UI, is the authority ✓.
- **Ruling: the status change is an `ubah` audit row** on the `event` entity, with the before/after carrying the status ✓ — the same action a field edit uses ✓.
- **Ruling: the event delete is a soft delete.** The specification recommends it (`05:70`) and says the related needs follow (`pages/event-management.md`: "kebutuhan/anggaran terkait ikut dinonaktifkan") ✓. A hard delete would destroy the audit trail's referents ✓. The event keeps its rows; the needs of a deleted event are hidden with it ✓.
- **Ruling: `id_client` is a nullable FK to `users.id`, and only a Client may be linked.** The linked row must actually be a Client ✓ — a crafted payload pointing at a Manager is refused ✓.
- **Ruling: the spec's surrogate keys map to Laravel's conventions** — `id_event` → `id`, `id_kebutuhan` → `id`, `id_client` → `client_id` ✓ (the same convention Phase 1 used for `id_user` → `id` ✓).

## Spec amendments this phase needs (for the human to ratify)

The implementation below adds two things the specification's tables do not list. Both are consequences of the specification's own recommendations, and both need the spec to say so:

1. **`deleted_at` on `events` and `kebutuhan_events`** — the soft delete the specification recommends (`05:70`) needs a column to live in ✓. Amend `concept/09-data-model.md`'s `Event` and `Kebutuhan_Event` tables ✓.
2. **The legal status transitions** — the specification states the order but not that the server refuses an illegal jump ✓. Amend `concept/05-event-management.md`'s status section with one sentence ✓.

## Tasks

Each task is implemented by its own implementer, reviewed, and committed separately. The order is sequential — the later tasks consume the earlier ones.

### Task 14 — The schema, the enum, the models

- A new migration creating `events` and `kebutuhan_events` ✓ (a **new** migration, never an edit of the existing users migration ✓ — the same discipline Phase 1 used for the two-factor columns ✓).
- `EventStatus` enum: `Direncanakan`, `DalamPersiapan`, `Berlangsung`, `Selesai`, `Ditolak` ✓ — the Indonesian values are the database values ✓ (the spec's `status_event` lists them in Indonesian ✓), with the English names in the enum's docblock ✓ and the bilingual label map in the view layer ✓.
- `Event` and `KebutuhanEvent` models with their casts, relationships (`client()`, `needs()` ✓) and factories ✓.
- The `Event` model's `status` accessor returns the enum ✓; the `KebutuhanEvent` model's `total` (jumlah × harga) is a computed accessor ✓ — the detail tab needs it ✓.
- **The tests:** the migration applies on a clean database ✓; the factories create valid rows ✓; the relationships resolve ✓; the enum's values are exactly the five the specification names ✓.

### Task 15 — The event list (`/events`)

- `/events` — the columns the specification names: ID Event, Nama Event, Tanggal, Lokasi, Status, Aksi ✓.
- The search by name/location and the filter by status ✓ (both GET parameters ✓, both server-side ✓).
- The **Tambah Event** button appears only with write access ✓; the row actions (Lihat / Edit / Hapus) follow the permission ✓ — a read-only visitor sees **Lihat** and no mutation ✓.
- The empty state ("Belum ada event" + the CTA) ✓ and the filtered-empty state ✓.
- The list is paginated ✓ — hmm, hmm: **Ruling: paginate at 25 rows** ✓ (the Phase 1 review deferred unpaginated lists as polish ✓ — a list that grows without bound is the same defect Phase 2 would otherwise ship ✓ → paginate from the start ✓).
- **The tests:** the list shows the events ✓; the search narrows it ✓; the filter narrows it ✓; a Staff member with read access sees it ✓; a Staff member without read access gets 403 ✓; a Client gets 403 ✓; the Owner sees it and sees **no** write actions ✓; the write actions appear for a Manager ✓.

### Task 16 — The event form, the status workflow, the audit

- `/events/create` and `/events/{event}/edit` — the fields the specification names ✓: Nama Event (required), Tanggal (required, valid), Lokasi (required), Deskripsi (optional), Status (default **Direncanakan** ✓), Pelanggan terkait (optional, a Client ✓).
- The status field offers only the legal next states ✓ (the current state plus its legal successors ✓ — `Ditolak` while before Berlangsung ✓).
- The bilingual copy map ✓ (a stable rule key + `COPY` + the English companion ✓) ✓; no view compares a message string ✓.
- The atomicity: the event row and its audit row commit in one transaction ✓.
- The audit row: `buat` on creation ✓, `ubah` on an edit ✓, with the before/after carrying the changed fields ✓.
- **The tests:** the create stores the event and writes one `buat` audit row ✓; the edit writes one `ubah` audit row with the before/after ✓; an illegal status jump is refused ✓; a non-Client `client_id` is refused ✓; the date, name and location are required ✓; a read-only role cannot reach the form (403) ✓.

### Task 17 — The event detail and the Kebutuhan tab

- `/events/{event}` — the full event information ✓ and its status ✓.
- The **Kebutuhan** tab: the table (nama kebutuhan, jumlah, harga ✓) plus the total ✓, and the add/edit/delete of a need ✓ under write access ✓.
- The **Vendor** and **Anggaran** tabs render an honest placeholder ✓ — "Phase 3" / "Phase 4" is not a good answer; the placeholder says the data belongs to those modules ✓.
- The **Riwayat status** — the event's `ubah` audit rows scoped to it ✓, with the time and the actor ✓.
- A need's mutation writes an audit row on the `event` entity ✓ with the need's fields in the payload ✓ (per the vocabulary ruling above ✓).
- **The tests:** the detail shows the event ✓; the needs list shows its needs with their totals ✓; a need can be added, edited and deleted under write access ✓; each writes the right audit row ✓; a read-only role sees the needs but no mutation controls ✓; a Client gets 403 ✓.

### Task 18 — The delete

- The delete is confirmed ✓ (a confirmation step on the form — the specification says "konfirmasi" ✓; the sibling screens' confirmation pattern is the reference ✓).
- The event is soft-deleted ✓ and disappears from the list ✓ while its rows and its audit trail remain ✓.
- A `hapus` audit row is written ✓.
- **The tests:** the delete soft-deletes ✓ and the event disappears from the list ✓ but its audit rows remain ✓; a `hapus` audit row exists ✓; a read-only role cannot delete ✓; a crafted delete of a non-event id is refused ✓.

## Constraints that bind every task

- **The link rule.** A Blade view can only call `route()` for a route that exists — an unregistered name raises `RouteNotFoundException` and the screen 500s. The event module's routes therefore land across the tasks, and **each screen's links appear with the task that creates their route**: Task 15 delivers the list's five data columns; Task 16 adds the **Tambah Event** button, the empty-state CTA and the **Edit** action; Task 17 adds **Lihat**; Task 18 adds **Hapus** and the final "every link resolves" check. No placeholder column, no disabled button, no `#` href, no route-existence sniffing — the absence is deliberate and temporary, so every commit renders a coherent screen.
- **The bilingual copy map** — a stable rule key plus a `COPY` entry with both an `id` and an `en` line ✓; **no view compares a message string** ✓.
- **The locked visual direction** (`concept/11-ui-visual-direction.md`) — the label role `block text-[13px] uppercase tracking-[0.14em]` ✓; the Internal Register table rules (11 px caps headers, 12–14 px cells, horizontal hairlines only, figures right-aligned and tabular, a status chip carrying text ✓); palette tokens only ✓; no shadows ✓; 0 px radius on tables and 2 px on inputs ✓; `--ink-70` only for text ≥ 16 px ✓.
- **Atomicity** — every mutation and its audit row commit together ✓.
- **The audit payload carries only non-secret facts** ✓ — no password, no TOTP secret ✓.
- **Fail closed** — every route checks the capability server-side ✓; the UI hiding a button is never the authority ✓.
- **Stage only the files you touch** — never `git add -A` ✓; `.opencode/seed.md` and `.opencode/plans/…` are the controller's ✓.
- **Never** print, echo, log or commit a password or a TOTP secret ✓.

## Self-review of this plan

- **Spec coverage:** Phase 2's four bullets — event CRUD ✓ (Tasks 15, 16, 17, 18), the status workflow ✓ (Task 16), `Kebutuhan_Event` ✓ (Task 17), the list + detail ✓ (Tasks 15, 17) ✓. Every requirement in `concept/05-event-management.md` and `concept/pages/event-management.md` is either implemented or explicitly deferred with its phase named ✓.
- **Task scan:** each task names its files, its behaviour and its tests ✓; no task says "add appropriate validation" ✓.
- **Type consistency:** the `Event` model, the `KebutuhanEvent` model and the `EventStatus` enum are introduced in Task 14 and consumed by Tasks 15–18 ✓ — no task consumes something a later task produces ✓.
- **Proportion:** five tasks across the schema, the list, the form, the detail and the delete ✓ — each independently testable ✓.
