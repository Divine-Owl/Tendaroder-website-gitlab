# Phase 3 — Vendor Management — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/2026-10-27-phase-3-vendor-management/`, written from this plan.

**Goal:** Deliver Phase 3 of the specification — vendor CRUD, the `Event_Vendor` relation that links an event and one of its needs to a vendor, the relation's approval workflow (**Menunggu Persetujuan** → **Disetujui** / **Ditolak**), the event detail's **Vendor** tab, and the Owner's approval center with its vendor cooperation queue and approval snapshots — with the Staff/Manager/Owner/Web Manager permission split and the audit trail the specification requires.

**Architecture:** Two new tables (`vendors`, `event_vendors`) plus the `approval_snapshots` security table, two enums (`VendorStatus`, `EventVendorStatus`), three models, and four screens: `/vendors` (list), the vendor form, the vendor detail, and `/owner/approvals`. The relation is created and edited from the event detail's **Vendor** tab, which this phase replaces the Phase 2 placeholder for. Authorisation reuses the existing `Module::Vendor` capability and the Owner-only `approve` gate; the audit vocabulary, the `Module` enum and the gates are untouched.

**Tech Stack:** Laravel 13.38.0, PHP 8.5.12, MariaDB 13.0.2, Blade + Tailwind v4, PHPUnit.

**Spec:** `concept/06-vendor-management.md` (the vendor module: the list, the form, the linking, the cooperation approval, the behaviours); `concept/pages/vendor-management.md` (the vendor screens' contract); `concept/pages/owner-approvals.md` (the Owner's decision center); `concept/09-data-model.md:24-33`, `:46-54` (the `Vendor` and `Event_Vendor` tables), `:35-44` (`Kebutuhan_Event`, which the relation points at), `:143-204` (the audit log and `Approval_Snapshot`); `concept/05-event-management.md:57-83` (the detail's tabs and the delete's obligations); `concept/02-roles-permissions.md:78-107` (the permission matrix, the sub-classes, the key rules); `concept/08-reports-audit.md:72-115` (the approval center and the closed audit vocabulary); `concept/11-ui-visual-direction.md:255-279` (the internal register's visual rules); `concept/10-build-phases.md:40-48` (Phase 3's four bullets).

## Scope

**In scope:** the `vendors` and `event_vendors` tables; the `VendorStatus` and `EventVendorStatus` enums; the `Vendor` and `EventVendor` models and factories; the `approval_snapshots` table and the `ApprovalSnapshot` model with its single write path; `/vendors` (list, search by name/type, status filter, 25-row pagination); the vendor add/edit form and its status field; the vendor detail screen (the target of the list's **Lihat** action, and where a vendor's event links surface); the vendor delete; the relation's create/edit/deactivate from the event detail's **Vendor** tab; the relation's status workflow; the event delete's extension to the relation rows and the need delete's extension to them; `/owner/approvals` with the pending vendor cooperation queue and the Owner's **Setujui** / **Tolak**; the approval snapshot; the audit rows for every mutation and every decision; the permission split.

**Out of scope (deliberately):** the budget queue on `/owner/approvals` and the budget tab (Phase 4 — it extends the same controller and view); the rule that a rejected relation is excluded from budget calculations (`concept/06-vendor-management.md:63`, `70`) — the relation's status is what Phase 4's calculation reads, so Phase 3 delivers the fact and Phase 4 the arithmetic; the content queue on the approval center (Phase 5); the vendor report and the relation's place in it (Phase 6 — `concept/08-reports-audit.md:48-56`); the Owner's dashboard cards, including "jumlah vendor" and the pending count (`concept/08-reports-audit.md:16-24`); navigation between the modules (the app has no shared layout and no module nav — Phase 1 and Phase 2 shipped without one, and a nav is not this phase's business).

**The obligations this phase hands to the later ones.** Two tables this phase creates are read by later phases, and three behaviours are their contract:

| What Phase 3 creates | Who extends it | What they must do |
|---|---|---|
| `approval_snapshots` and `App\Models\ApprovalSnapshot` | **Phase 4** — Budgeting & Approval | Phase 4 **writes** `entity_type = 'budget'` rows through the same recorder. It must **not** create the table or the model (see **The migration number this phase borrows**, below). |
| `app/Http/Controllers/Owner/ApprovalController.php` + `resources/views/owner/approvals.blade.php` | **Phase 4** | Phase 4 adds the budget queue and its two routes (`owner.approvals.budget.approve` / `.reject`) **into the same controller and the same view**. It never creates a second approval screen. |
| `app/Http/Controllers/Event/EventController.php`'s `destroy()` | **Phase 4** | Phase 4 extends the same delete to the budget rows, the way Phase 3 extends it to the relation rows. |
| `resources/views/event/show.blade.php`'s `anggaran` branch | **Phase 4** | Phase 4 replaces that placeholder branch; Phase 3 leaves it exactly as Phase 2 wrote it. |

## The permission model

From `concept/02-roles-permissions.md:83` — `| Vendor | ❌ | ❌ | per sub-kelas | ✅ | 👁 |` — and `:42` — the Web Manager holds "Data operasional (Event, Vendor, Budget, Pengeluaran) — 👁 baca saja":

| Role | Vendor module | How it is enforced |
|---|---|---|
| Guest | ❌ none | Every vendor route sits inside the `auth` group, so a guest is redirected to `route('login')`, not served |
| Client | ❌ none | `User::moduleCapability(Module::Vendor, …)` is `false` for a Client ✓ (Phase 1's matrix) |
| Staff | per sub-class, per their toggles | `izin_modul['vendor']['read' / 'write']` ✓ — the toggle the `Ubah Izin Staff` screen sets ✓ |
| Manager | ✅ full | `moduleCapability()` is `true` for every module ✓ |
| Owner | 👁 read-only | `true` for `read`, `false` for `write` ✓ |
| Web Manager | 👁 read-only | `true` for `read`, `false` for `write` ✓ (`:42`, key rule 6) |

The **Vendor** sub-class "Kelola data vendor & kaitan event" (`concept/02-roles-permissions.md:63`) — that is what the toggles express, not a second rule. The approval decision is **not** a module capability: it is the Owner-only `approve` gate already defined (`app/Providers/AppServiceProvider.php:34`, `app/Policies/UserPolicy.php:67-70`), which is the same authority the matrix gives the Owner at `:88`.

**The rule:** read access is `moduleCapability(Module::Vendor, 'read')`; write access is `moduleCapability(Module::Vendor, 'write')`. Never hardcode a role check where the capability answers ✓ — and **write implies read** for a Staff account (Phase 2's ruling; the implication lives in `User::moduleCapability()`, the stored toggles are untouched ✓).

**The relation's capability, and why it is the Vendor module's.** The `Event_Vendor` row is vendor data — the sub-class that owns it is **Vendor** (`:63`, "kaitan event"), not Admin Event. So: writing, editing and deactivating a relation is `write-module` on `Module::Vendor`; reading the Vendor tab's content is `read-module` on `Module::Vendor`. The **event** is the relation's referent, not data being written, so an event-write check is not required — and requiring it would make the Vendor sub-class unable to do the one job the sub-class names.

**The one screen where two modules meet.** The event detail is read-gated on `Module::Event` (Phase 2). Its **Vendor** tab shows vendor data, so its content is additionally gated on `Module::Vendor` read. A visitor with Event read but no Vendor read still gets the event detail (they may read the event) and the tab renders an honest, bilingual **no-access notice** rather than a 403 — the event detail is not the vendor module's screen, and hiding the whole page from someone allowed to read it would be the wrong refusal.

## The audit vocabulary is closed

`concept/08-reports-audit.md:96-115` and `concept/09-data-model.md:145-182` fix the vocabulary. The entity list is `event/vendor/budget/konten/media/akun/konfigurasi`, the action list is `buat/ubah/hapus/setujui/tolak/revoke/daftar/masuk/keluar/impor/ekspor/backup`. **Phase 3 adds no entity, no action and no `Module` case** — `Module::Vendor` and `vendor` have existed since Phase 1.

- **A vendor record** is `vendor`: `buat` on creation, `ubah` on an edit (including the `Aktif`/`Nonaktif` status change — the vocabulary has no separate action for it), `hapus` on the delete.
- **An `Event_Vendor` relation** is also `vendor` (the orchestrator's Ruling 2 — there is no `relasi` entity). The relation is told apart from a vendor record by its payload, the way Phase 2 tells a need from an event:

  | Row | `entity_id` | payload keys |
  |---|---|---|
  | a vendor record | the **vendor's** id | `id_vendor`, `nama_vendor`, `jenis_vendor`, `alamat`, `kontak`, `status_vendor` |
  | a relation | the **relation's** id | `id_event_vendor`, `id_event`, `id_vendor`, `id_kebutuhan`, `status_vendor` |

  A reader distinguishes them by `nama_vendor` (a vendor row) versus `id_event_vendor` (a relation row). This is a discrimination the closed vocabulary forces, and it is recorded here so no two documents disagree about what `entity_id` means under `vendor`.
- **An approval decision** is `setujui` / `tolak` on `vendor`, `entity_id` = the relation's id, with the relation's `status_vendor` moving in the before/after payload — and, on a rejection, `alasan_penolakan` in the after payload.

The actor is the signed-in account ✓. The payload carries only non-secret facts ✓ — nothing here is a credential.

## Rulings

- **Ruling: the vendor's own status is its own enum — `VendorStatus` (`Aktif` / `Nonaktif`).** The relation's three-state status is a second, different vocabulary (`concept/09-data-model.md:33` vs `:54`), so `EventVendorStatus` is a separate enum. Both columns are named `status_vendor` because the specification names them so (`:33`, `:54`); the enums keep them apart in code, and no reader ever casts one to the other.
- **Ruling: the enum's stored values are the specification's own words.** `VendorStatus::Aktif = 'Aktif'`, `EventVendorStatus::MenungguPersetujuan = 'Menunggu Persetujuan'` — the same convention `EventStatus` follows (`app/Enums/EventStatus.php:12-18`), so the database enum, the chip's text and the specification agree without a translation table. `AccountStatus` is not reused: it is the account vocabulary with lowercase values (`'aktif'`), a different fact about a different table.
- **Ruling: a vendor is soft-deleted.** `concept/09-data-model.md:24-33` lists no `deleted_at`, but a hard delete would (a) dangle every `event_vendors.vendor_id` and every audit row's `entity_id`, and (b) contradict the spirit of `concept/06-vendor-management.md:74` — an inactive vendor "tetap ada di data lama". The event and the need already soft-delete (Phase 2's ruling and its ratified amendment), so the vendor follows them: the row and the audit trail keep their referent, the vendor leaves the register, and the **relations are not touched** — the spec says old records keep the vendor, so the tab resolves a deleted vendor through `withTrashed()`.
- **Ruling: `Hapus` on a vendor is a plain POST with no confirmation screen.** The specification asks for a confirmation on the **event** delete (`concept/05-event-management.md:30`, `:35`) and on nothing else; the need delete set the precedent for a plain POST (`resources/views/event/show.blade.php:174-183`). A vendor delete is not the destructive outlier the event is.
- **Ruling: a relation always names one of the event's needs — `kebutuhan_event_id` is NOT NULL.** The specification's relation is event ↔ need ↔ vendor (`concept/06-vendor-management.md:44-46`, `concept/09-data-model.md:46-54` lists `id_kebutuhan` without "opsional"), and the budget module's arithmetic reads it (`:63`). The consequence, and the screen must say it: **an event with no needs cannot receive a vendor link until it has one.**
- **Ruling: deleting a need deactivates the relations that point at it, in the same transaction.** Nothing in the specification says what happens to a relation whose need is deleted. Leaving it live would point a live relation at a dead need and feed a phantom line to Phase 4's calculation; refusing the delete would change a Phase 2 behaviour with no spec basis. So the need's delete does what the event's delete does (`concept/05-event-management.md:75-76`): it marks the related data. One `hapus` row per deactivated relation on the `vendor` entity, alongside the need's existing `event` row.
- **Ruling: every create and every edit of a relation forces `Menunggu Persetujuan` server-side.** `concept/06-vendor-management.md:58-59` — "Saat relasi vendor dibuat/**diubah** oleh staff/Manager, relasi masuk status **Menunggu Persetujuan**". The payload can never carry a status: the form has no status field and the request ignores one. Editing an **approved** relation therefore re-opens it — and the approved snapshot stays frozen (`concept/09-data-model.md:195-196`: a post-approval edit "only shows as variance").
- **Ruling: a relation can be deactivated, and deactivating it does not withdraw the approval record.** The specification gives no removal action; a mistaken link must be removable or it is permanent. `hapus` on `vendor`, the row soft-deleted, the snapshot and every audit row untouched. No confirmation screen — the same reasoning as the vendor delete.
- **Ruling: no database unique index on the relation's triple; the validation refuses a duplicate live relation.** MySQL has no partial index, and a unique index over `(event_id, kebutuhan_event_id, vendor_id)` would block a legitimate re-link after a deactivation. So the guard is `Rule::unique(...)->where(...)->whereNull('deleted_at')`, which is also what carries the bilingual message. **The cost, stated plainly:** two simultaneous POSTs can still create two live relations for the same triple. They are visible in the tab and removable, so the failure is cosmetic rather than silent corruption — and a duplicate does not double a budget line until Phase 4 sums by need, which it must do from distinct relations anyway.
- **Ruling: the relation's write capability is `Module::Vendor` write only (see The permission model).** Stated again here because it is the decision a reviewer is most likely to challenge.
- **Ruling: the rejection reason is optional.** `concept/06-vendor-management.md:61` says "(dengan alasan opsional)", `concept/pages/owner-approvals.md:16` says "(+ alasan opsional)"; `concept/08-reports-audit.md:79` says "Tolak → kembali dengan alasan", which reads as "the rejection returns with its reason", not as a mandate. Two of the three say optional, so the field is optional, capped at 500 characters, stored in `alasan_penolakan`, and carried in the audit payload when present. **A rejection with no reason is honest; a required-reason screen would be a rule no spec sentence states.**
- **Ruling: only a pending relation may be decided.** The approve and reject routes refuse a relation whose status is already `Disetujui` or `Ditolak` by **redirecting with a bilingual flash notice and no write** — the house's own pattern for an already-revoked account (`app/Http/Controllers/Owner/ManagerController.php:127-131`). No second snapshot, no second audit row, and no 403: the Owner's click is not an error, it is a no-op. **This is one rule for all three queues** — the vendor, the budget and the content queues answer a stale click the same way (the orchestrator's ruling, 27 Oct 2026).
- **Ruling: the snapshot is written only on approval, in the transaction that approves.** `concept/06-vendor-management.md:62`, `concept/09-data-model.md:184-204`. A rejection freezes nothing (there is nothing to freeze — the record is refused), and the reason lives in the relation and the audit row.
- **Ruling: the snapshot has exactly one write path — `App\Approvals\ApprovalSnapshotRecorder::record()`.** The model refuses `update`, `performUpdate`, `delete` and `forceDelete` with a `LogicException`, mirroring `app/Models/AuditLog.php:98-126`, because `concept/09-data-model.md:198` says it is "written once at approval; no update/delete afterwards — including by the Web Manager". The recorder accepts any entity type from the spec's list (`budget` / `event_vendor` / `content`), so Phase 4 and Phase 5 call it instead of writing a second inserter.
- **Ruling: the frozen payload is self-describing.** `data_frozen` carries the names as well as the ids — vendor, service type, event, need, status — so the Owner's report (Phase 6) renders a snapshot row without a join that could later resolve to a different name. `concept/09-data-model.md:191`: "Salinan data/angka saat disetujui".
- **Ruling: the approval center's lists paginate at 25 rows and read oldest-first.** The house paginates every register at 25 (Phase 2's ruling); a queue is read first-in-first-out, so the longest-waiting relation is first (`orderBy('updated_at')`, then `id`), unlike the vendor register which reads as a directory.
- **Ruling: the vendor register is ordered by name, then id.** A vendor register is a directory, not a calendar; the event register's date ordering (Phase 2) does not transfer. The order is stable across pages, and the index on `nama_vendor` is not required for the size this register will reach.
- **Ruling: the vendor detail screen exists, and it is where a vendor's event links surface.** `concept/06-vendor-management.md:14` and `:20` give every row a **Lihat** action, and `concept/pages/vendor-management.md` defines no detail page — but a link must land somewhere. The detail shows the vendor's six facts and the events the vendor is linked to, which is exactly the relation `concept/08-reports-audit.md:50-52` makes the vendor report's second half; Phase 6 reads it, Phase 3 gives it a home.
- **Ruling: the default tab stays `Kebutuhan`, and linking returns to `?tab=vendor`.** Phase 2 fixed the tab mechanism and the default (`app/Http/Controllers/Event/EventController.php:61-69`). A relation mutation lands the visitor back on the tab that shows the row they changed — the same rule the need mutations follow (`:536-539`).
- **Ruling: the delete-confirmation screen states the relation count too.** The event delete deactivates relations, so the screen that announces the delete must say so (`concept/05-event-management.md:75-76` states the obligation; a screen that hid it would be the dishonesty Phase 2 refused). One bilingual line carrying the count, in the shape of the needs line.
- **Ruling: money does not appear in this phase.** The relation carries no amount — the quantification is the budget module's (Phase 4). The integer-rupiah rule therefore has nothing to bind here, and no figure is rendered, formatted or stored in Phase 3. Saying so is cheaper than a reviewer looking for the rule.
- **Ruling: navigation is out of scope.** No module links to another: the app still has no shared layout, and `/vendors` and `/owner/approvals` are reached the way `/events` and `/owner/managers` are. A nav is a later, cross-lane change.

## The migration number this phase borrows

**The move is ratified by the orchestrator on 27 Oct 2026.** `0001_01_01_000011_create_approval_snapshots_table` is **L1's** number in the orchestration plan's migration table (`.opencode/plans/2026-10-27-phases-3-8-orchestration.md:147`), and **Phase 3 creates it**, for three reasons that do not bend:

1. `concept/09-data-model.md:198` freezes the snapshot **at the moment of approval**. Phase 3 performs the first approvals (Ruling 5 of the orchestration: this phase builds the vendor queue); an approval that freezes nothing cannot be repaired later — a Phase 4 backfill would have to invent the state that was true at approval time.
2. Phase 3 **lands before Phase 4** (the orchestration's serial edge, `:52-58`), so the table exists before Phase 4's first line of code runs. Nothing depends on the order in the other direction: `approval_snapshots` holds `entity_type` and `entity_id` as plain values, with no foreign key to `budget_events` or `event_vendors`, so it can be created before them on a fresh database.
3. One snapshot mechanism, one model, one recorder. The alternative — Phase 3 freezing the relation into the audit row only, Phase 4 introducing the table — leaves the Owner's vendor approvals outside the snapshot the reports read, and gives the project two answers to "what is a frozen approval".

**So Phase 3 creates `database/migrations/0001_01_01_000011_create_approval_snapshots_table.php`, `app/Models/ApprovalSnapshot.php`, `database/factories/ApprovalSnapshotFactory.php` and `app/Approvals/ApprovalSnapshotRecorder.php`** (Task 23). **Phase 4 must delete that file from its Task 24 scope** and keep only `000009` and `000010` — its master plan and its Task 27 brief already say so ✓.

## The contract with Phase 4

Fixed by the orchestrator and by this plan. **The real column names**, so no later lane writes a query against a spec-era name:

| Spec (`concept/09-data-model.md`) | Column in `event_vendors` |
|---|---|
| `id_event_vendor` | `id` |
| `id_event` | `event_id` |
| `id_vendor` | `vendor_id` |
| `id_kebutuhan` | `kebutuhan_event_id` |
| `status_vendor` (three-state) | `status_vendor`, cast to `App\Enums\EventVendorStatus` |

A relation is soft-deleted (`deleted_at`) and timestamped. `event_vendors` is read by Phase 4 for the vendor queue's data and for the rejected-relation exclusion rule; Phase 4 **reads** it and never writes it.

## Spec amendments this phase needs (for the human to ratify)

Three additions the implementation needs and the specification's tables do not carry. Each is the same class of addition Phase 2's ratified amendment was — a column the specification's own behaviour requires. **`concept/` is not edited by this phase.**

1. **`deleted_at` on `Vendor`.** `concept/09-data-model.md:24-33` lists the vendor's six fields and no deletion marker, but the vendor is soft-deleted (the ruling above). Add, after the `status_vendor` row:

   ```
   | deleted_at | Waktu penghapusan (soft delete) — kosong jika vendor masih aktif |
   ```

   and the English companion row `| deleted_at | Deletion time (soft delete) — empty while the vendor is active |`. Add one sentence to `concept/06-vendor-management.md`'s **Perilaku / Behaviors** section: "Menghapus vendor bersifat soft delete: data lama tetap menunjuk vendor itu." / "Deleting a vendor is a soft delete: old records keep pointing at it."

2. **`alasan_penolakan` and `deleted_at` on `Event_Vendor`.** `concept/09-data-model.md:46-54` lists five fields: no home for the Owner's rejection reason (`concept/06-vendor-management.md:61`) and no marker for a deactivated relation. Add, after the `status_vendor` row:

   ```
   | alasan_penolakan | Alasan penolakan (opsional) — diisi saat Owner menolak |
   | deleted_at | Waktu penghapusan relasi (soft delete) |
   ```

   with their English companions (`| alasan_penolakan | Rejection reason (optional) — set when the Owner rejects |`, `| deleted_at | Deactivation time (soft delete) |`).

3. **The need delete's consequence for vendor relations.** `concept/05-event-management.md:73-83` states what the **event** delete does to related data and says nothing about the **need** delete. Add one sentence to that section, after the event-delete bullet:

   ```
   - Menghapus kebutuhan menonaktifkan relasi vendor yang menunjuk kebutuhan itu.
   ```

   / "- Deleting a need deactivates the vendor relations that point at it."

**Nothing else needs amending.** The `Vendor` and `Event_Vendor` tables' other columns, the two statuses, the linking rule (event ↔ need ↔ vendor), the approval flow, the optional rejection reason and the snapshot's shape are all implementable exactly as written.

## Tasks

Each task is implemented by its own implementer, reviewed, and committed separately. The order is sequential — the later tasks consume the earlier ones. The numbering is the orchestrator's (Ruling 3: Phase 3 = 19–23).

### Task 19 — The schema, the enums, the models

- Two new migrations: `database/migrations/0001_01_01_000007_create_vendors_table.php` and `…_000008_create_event_vendors_table.php` ✓ — the pre-assigned names, never renamed ✓, and never an edit of an existing migration ✓.
- `VendorStatus` (`Aktif` / `Nonaktif`) and `EventVendorStatus` (`Menunggu Persetujuan` / `Disetujui` / `Ditolak`), each with `label()` and `tone()` in the shape of `EventStatus` ✓.
- `Vendor` and `EventVendor` models with their casts, relationships and factories ✓. `Vendor` soft-deletes; `EventVendor` soft-deletes and its `vendor()` / `need()` relations resolve **through** `withTrashed()` so a deactivated vendor or need still names itself in a relation row ✓.
- `Event::eventVendors()` and `KebutuhanEvent::eventVendors()` — the two halves the delete obligations and the tab need ✓.
- **The tests:** the migrations apply on a clean database ✓; both tables carry exactly the columns this plan names ✓; the factories create valid rows ✓; the relationships resolve ✓; the enums' values are exactly the two and the three the specification names ✓; a soft-deleted vendor keeps its row and its relations ✓.

### Task 20 — The vendor list (`/vendors`)

- `/vendors` — the five data columns plus the status: ID Vendor, Nama Vendor, Jenis Layanan, Alamat, Kontak, Status ✓ (`concept/06-vendor-management.md:11`). The **Aksi** column arrives with Task 21, the first action ✓ (the link rule).
- The search by name/type and the filter by status ✓ (GET parameters, server-side, 255-character cap, a non-string value is unknown) ✓.
- 25-row pagination with the query string carried, the paginator's page window, and the three empty states (empty register, filtered-empty, out-of-range page) ✓ — the register's rules, reused from `resources/views/event/index.blade.php` ✓.
- **The tests:** the list shows the vendors ✓; the search narrows by name and by type, case-insensitively ✓; the status filter narrows it ✓; the two narrow together ✓; an unknown status is ignored ✓; 25 rows a page ✓; the out-of-range page says the page does not exist ✓; ordering by name then id ✓; a Staff member with Vendor read sees it ✓; a Staff member without Vendor read gets 403 ✓; a Client gets 403 ✓; a guest is sent to the sign-in screen ✓; the Owner and the Web Manager see it read-only ✓; the two empty states ✓.

### Task 21 — The vendor form, the detail, the status change, the delete

- `/vendors/create` and `/vendors/{vendor}/edit` — Nama Vendor (required), Jenis Layanan (required), Alamat (optional), Kontak (optional), Status (Aktif/Nonaktif, default **Aktif**) ✓ (`concept/06-vendor-management.md:24-30`, `concept/pages/vendor-management.md:14-20`).
- The bilingual `COPY` map in one home, the shared field rules, the two requests, the validation for every field ✓.
- The **status change** is the same form's field ✓ — an `ubah` row, no separate action ✓.
- The **delete**: a plain POST, soft delete, `hapus` row, the vendor leaves the register ✓.
- The **detail** (`/vendors/{vendor}`) — the facts, the status chip, the **Edit** link with write access ✓; the event-link section arrives with Task 22 ✓.
- The list's **Aksi** column with **Lihat**, **Edit**, **Hapus**; the **Tambah Vendor** button and the empty state's CTA ✓.
- **The tests:** create stores the vendor and writes one `buat` row with its five facts ✓; edit writes one `ubah` row with before and after ✓; the name and the type are required ✓; the status must be a known value ✓; the address and the contact are optional ✓; a read-only role is refused on all four write routes and the delete ✓; the delete soft-deletes and writes `hapus` ✓; the row actions follow the permission ✓; the rollback when the audit write fails ✓; a crafted id is 404 ✓; the detail shows the facts ✓.

### Task 22 — The relation and the Vendor tab

- `/events/{event}/vendor/create`, `store`, `{eventVendor}/edit`, `update`, `delete` — the relation's five routes ✓, nested under the event ✓, and **a relation of another event is 404** ✓.
- Linking: choose one of **this event's live needs** and one **active vendor**; the payload can never set the status ✓; every create and edit forces **Menunggu Persetujuan** ✓.
- The event detail's **Vendor** tab — the relation table (vendor, service type, need, status chip), the **Hubungkan Vendor** control with write access, the per-row **Ubah** / **Hapus**, the bilingual empty state, and the no-vendor-access notice ✓. The `vendor` branch of `resources/views/event/show.blade.php` replaces Phase 2's placeholder ✓.
- **The event delete's extension to the relation rows — in this same task's commit** (the orchestrator's Ruling 4, the Phase 2 carry-forward debt) ✓, and the delete-confirmation screen's relation count ✓.
- **The need delete's extension to the relations that point at it** ✓ (the ruling above).
- The vendor detail's event-link section ✓.
- **The tests:** a relation can be linked and enters pending ✓; the vendor select excludes inactive and deleted vendors ✓; the need select lists only this event's live needs ✓; another event's need is refused ✓; a duplicate live relation is refused with its bilingual message ✓; the status is forced even when the payload carries one ✓; an edit re-opens an approved relation ✓; a relation can be deactivated ✓; the tab lists the relations with the status text in both languages ✓; the empty state ✓; a read-only role sees no controls ✓; the no-vendor-access notice (not a 403) ✓; the event delete deactivates the relations with one row each ✓; the need delete deactivates its relations ✓; the rollback when the audit write fails ✓.

### Task 23 — The Owner's approval center, vendor queue

- The `approval_snapshots` migration, the `ApprovalSnapshot` model, its factory and the recorder (the borrowed number) ✓.
- `GET /owner/approvals` — the pending vendor cooperation queue (vendor, event, need), paginated at 25, oldest first ✓, and the bilingual empty state ✓.
- **Setujui** and **Tolak** — the status change, the snapshot on approval, the optional reason on rejection, the audit row, one transaction ✓.
- The existing `approve` gate ✓ (Owner only).
- **The phase's final "every link resolves" check** ✓ — a crawl over every Phase 3 screen.
- **The tests:** the queue lists pending relations only ✓; the empty state ✓; approve sets **Disetujui** and writes one snapshot and one `setujui` row ✓; reject sets **Ditolak** with its reason and writes one `tolak` row and **no** snapshot ✓; the reason is optional ✓; an already-decided relation is not decided twice ✓; a non-Owner is refused (Manager, Staff, Web Manager) on the screen and both POSTs ✓; pagination ✓; the snapshot is immutable ✓; the rollback when the snapshot write fails ✓; the crawl ✓.

## Constraints that bind every task

- **The link rule.** A Blade view may only call `route()` for a route that exists — an unregistered name raises `RouteNotFoundException` and the screen 500s. Phase 3's routes land across the tasks, and **each screen's links appear with the task that creates their route**: Task 20 delivers the register's six data columns and no action; Task 21 adds **Tambah Vendor**, the empty state's CTA, the **Aksi** column and its **Lihat** / **Edit** / **Hapus**, the detail's **Edit**, and the form's **Batal**; Task 22 adds the Vendor tab's **Hubungkan Vendor** / **Ubah** / **Hapus**, the tab's cross-link to the needs form, and the vendor detail's event links; Task 23 adds the approval center's links and runs the final crawl. No placeholder column, no disabled button, no `#` href, no route-existence sniffing — the absence is deliberate and temporary, so every commit renders a coherent screen.
- **The bilingual copy.** Every string the reader sees is Indonesian first with its English line beneath ✓ — the house's paired-line shape in the views (`resources/views/event/show.blade.php:142-146`). Every **validation** message comes from **one `COPY` map per unit** with `id` and `en` keys, resolved through the shared trait exactly as `app/Http/Requests/Concerns/HandlesKebutuhanFields.php` does ✓. **A view never compares a message string** ✓; it renders the Indonesian `$message` and the resolved English companion beneath it.
- **The locked visual direction** (`concept/11-ui-visual-direction.md:255-279`) — the label role `block text-[13px] uppercase tracking-[0.14em]` ✓; Internal Register tables (11 px caps headers, 12–14 px cells, horizontal hairlines only, figures right-aligned and tabular ✓); a status chip carries text and `--forest` / `--rust` come from the enum's `tone()` ✓ (colour is never the only signal ✓); palette tokens only ✓; no shadows ✓; 0 px radius on tables, 2 px on inputs ✓; `--ink-70` only for text ≥ 16 px ✓.
- **Atomicity** — every mutation and its audit row (and, at approval, its snapshot) commit inside **one** `DB::transaction()` ✓.
- **Fail closed** — every route authorises server-side before it acts ✓; the UI hiding a control is never the authority ✓. A route that receives a record which does not belong to its parent answers **404**, never a silent edit of the wrong row ✓.
- **Pagination at 25 rows** on every register and every queue ✓.
- **Stage only the files you touch.** `git add <file>…`, never `git add -A`, never `git add .` ✓ — `.opencode/seed.md`, `.opencode/plans/…` and `.superpowers/…` are the controller's ✓.
- **Do not touch** `concept/` ✓, `app/Enums/Module.php`, `app/Models/AuditLog.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`, `phpunit.xml`, `composer.json`, `package.json` ✓.
- **The lane's gate** — `DB_DATABASE=test_p3 php artisan test` green and `./vendor/bin/pint --test` clean ✓ before a task is reviewable.

## Self-review of this plan

- **Spec coverage:** Phase 3's four bullets (`concept/10-build-phases.md:40-48`) — vendor CRUD ✓ (Tasks 20, 21), the `Event_Vendor` relation linking event ↔ need ↔ vendor ✓ (Task 22), the relation status with the Owner's approval flow ✓ (Tasks 22, 23), and the approval center's vendor queue ✓ (Task 23). Every sentence of `concept/06-vendor-management.md` and `concept/pages/vendor-management.md` is implemented or explicitly deferred with its phase named ✓ — the deferred ones being the budget's use of the rejected relation (Phase 4), the vendor report (Phase 6) and the content queue (Phase 5).
- **Task scan:** each task names its files, its behaviour, its routes and its tests ✓; no task says "add appropriate validation" or "handle edge cases" ✓. The three pieces of work the task split did not name — the vendor detail screen, the vendor delete, and the need delete's relation obligation — are placed with a stated reason, not left floating ✓.
- **Type consistency:** `VendorStatus` and `EventVendorStatus` are introduced in Task 19 and consumed by Tasks 20–23 ✓; `Vendor`, `EventVendor` and their relationships in Task 19, consumed by Tasks 20–23 ✓; `ApprovalSnapshot` and its recorder in Task 23 only ✓. No task consumes something a later task produces, except the vendor detail's event-link section, which Task 21 leaves empty and Task 22 fills — an empty state, not a missing route ✓.
- **The Phase 4 seam:** the controller, the view, the route names and the table are named exactly as the orchestrator fixed them ✓, and the snapshot table's number is **ratified** in the orchestrator's migration table (27 Oct 2026) ✓ — stated and reasoned here rather than assumed silently ✓.
- **What this plan might have got wrong:** (a) the snapshot's migration move was the one place it contradicted the orchestrator's table; it is now **ratified** (27 Oct 2026), so the residual risk is Phase 4's Task 24 brief, which must drop `000011` from its scope and lives in another lane's documents; (b) requiring a need on every relation is a strict reading of a table that does not say "required", and if the human wants a link without a need, `kebutuhan_event_id` becomes nullable and Task 22's need select gains an empty option; (c) the "no unique index, duplicate refused by validation" ruling accepts a narrow race — a unique index would close it and block re-linking after a deactivation, which is the trade I chose; (d) the relation's write capability under `Module::Vendor` alone is a judgement: the alternative (Vendor **and** Event write) is defensible and would make the Vendor sub-class unable to link without an Admin Event toggle.
- **What is deliberately left out:** navigation, the vendor report, the Owner dashboard's vendor cards, the budget's arithmetic, the content queue, exports, and any styling beyond the locked register rules. Each is another phase's file or another phase's screen, and naming them here is cheaper than a later reader wondering whether they were forgotten.
