# Phase 4 — Budgeting & Approval — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/2026-10-27-phase-4-budgeting-approval/`, written from this plan.

**Goal:** Deliver Phase 4 of the specification — `Budget_Event` and `Pengeluaran` CRUD, the calculations (total, remaining, percentage, limit status), the approval workflow with its **immutable snapshot**, and the Owner's budget queue in the approval center Phase 3 built — with the Manager/Staff/Owner permission split and the append-only audit trail the specification requires.

**Architecture:** Two new tables (`budget_events`, `pengeluaran`) with a model each and a `BudgetEventStatus` enum; the `approval_snapshots` table, model and recorder are **Phase 3's** (the ratified seam — see **The premises**), and this phase writes budget snapshots through that recorder; two screens for the module (`/budgets` — the register and its add/edit form) and one screen it fills (the event detail's **Anggaran** tab, whose placeholder Phase 2 left); one extension of an existing screen (the Owner's approval center at `/owner/approvals`, whose budget queue sits beside Phase 3's vendor queue). `realisasi` is **derived** from the expense rows, never stored; the arithmetic lives in one class (`App\Budget\BudgetSummary`) so the register, the tab and Phase 6's report cannot disagree. Authorisation reuses the existing `Module::Budgeting` capability, the existing `approve` gate, and the audit vocabulary already in place.

**Tech Stack:** Laravel 13.38.0, PHP 8.5.12, MariaDB 13.0.2, Blade + Tailwind v4, PHPUnit.

**Spec:** `concept/07-budgeting.md` (the module's concepts, calculations, screens and the snapshot mechanism); `concept/pages/budgeting.md` (the screens' contract, the fields); `concept/pages/owner-approvals.md` (the approval center, three queues); `concept/09-data-model.md:56-77` (the `Budget_Event` and `Pengeluaran` tables), `:184-204` (the `Approval_Snapshot` table), `:206-228` (the relations); `concept/05-event-management.md:57-83` (the event detail's Anggaran tab); `concept/06-vendor-management.md:56-70` (the cooperation approval that shares the center); `concept/02-roles-permissions.md:84`, `:88`, `:92-105` (the permission rows and the key rules); `concept/08-reports-audit.md:58-70`, `:72-94`, `:96-114` (the report the numbers must feed, the approval center, the closed vocabulary); `concept/pages/reports.md:38-44`, `:71-82` (the figures and the one-decimal percentage); `concept/11-ui-visual-direction.md:255-279` (the locked visual direction, including the budget trailer).

**Master plan of the house:** `.opencode/plans/2026-10-27-phase-2-event-management.md` — the shape this plan follows. **Orchestration:** `.opencode/plans/2026-10-27-phases-3-8-orchestration.md` — the rulings that bind this lane.

## The premises this phase stands on

Phase 3 (Vendor Management) lands before this phase starts — the orchestrator's serial edge
(`.opencode/plans/2026-10-27-phases-3-8-orchestration.md:52-58`). These are its facts, not this plan's choices:

- `event_vendors` exists, with `id_event_vendor`, `id_event`, `id_vendor`, `id_kebutuhan` and a `status_vendor` holding `Menunggu Persetujuan` / `Disetujui` / `Ditolak`.
- The Owner approval center exists at `GET /owner/approvals` (`owner.approvals.index`), in `app/Http/Controllers/Owner/ApprovalController.php` and `resources/views/owner/approvals.blade.php`, with `owner.approvals.vendor.approve` and `owner.approvals.vendor.reject` beside it.
- **`approval_snapshots` exists** — migration `0001_01_01_000011`, `App\Models\ApprovalSnapshot` (immutable at the model layer), `database/factories/ApprovalSnapshotFactory.php` and the single write path `App\Approvals\ApprovalSnapshotRecorder::record()` — because Phase 3 performs the first approvals and a snapshot frozen at approval cannot be reconstructed later. The orchestrator ratified the move to Phase 3 (`.opencode/plans/2026-10-27-phases-3-8-orchestration.md`'s migration table: "Phase 4 **reads and writes** it through Phase 3's `App\Approvals\ApprovalSnapshotRecorder`; it never creates it"). **This phase creates none of those four files.** Phase 3's `ApprovalController::approveVendor()` already writes one `event_vendor` snapshot; this phase adds the `budget` queue beside it and writes budget snapshots through the same recorder ✓.
- The event detail's tabs are server-rendered `?tab=` links; the `vendor` branch is real and **the `anggaran` branch is still Phase 2's placeholder** (`resources/views/event/show.blade.php:207-216`) ✓.
- The event delete already deactivates the event's `Event_Vendor` rows.

**This plan extends those files; it creates no second approval screen and renames nothing of Phase 3's.**

## Scope

**In scope:** the `budget_events` and `pengeluaran` tables; the `BudgetEventStatus` enum and the derived `BudgetLimitStatus`; the `BudgetEvent` and `Pengeluaran` models and their factories; `/budgets` (register, search, event filter, header summary, pagination at 25); the budget add/edit form; the event detail's **Anggaran** tab (the summary ledger and the per-line expenses); the expenditure CRUD (record, edit, deactivate); the Owner's budget queue with approve/reject, the required reason on a rejection, and the **approval snapshot** written through Phase 3's recorder; the audit rows for every mutation and every decision; the event delete's budget obligation; the phase's closing "every link resolves" sweep.

**Out of scope (deliberately):** the **Client's** read-only budget summary (`concept/02-roles-permissions.md:84` marks Budgeting 👁 for Client) — it is a screen on `/client`, which does not exist yet, and Phase 5 owns it (`concept/10-build-phases.md:62-79`); the **Owner's snapshot report and its variance column** (`concept/08-reports-audit.md:58-70`, `concept/pages/reports.md:38-44`) — Phase 6 reads what this phase freezes; the **content** queue of the approval center (`concept/pages/owner-approvals.md:18-22`) — Phase 5's proposals feed it; the Web Manager's read-only view of the two screens (the capability already allows it; no separate screen is specified); the **exports** (Phase 6) and the **database-level `INSERT`-only grant** on the append-only tables (Phase 7, `concept/10-build-phases.md`).

**The obligation this phase hands back.** The specification makes the delete mark the related data — "kebutuhan, vendor, **anggaran**" (`concept/05-event-management.md:73-76`, `concept/pages/event-management.md:36-38`). Phase 2 discharged the event and its needs and recorded the rest as debt (`.opencode/plans/2026-10-27-phase-2-event-management.md:19-26`); Phase 3 discharged the vendor half. **This phase discharges the budget half in Task 28, in the commit that adds the relation** — see the ruling below on why the relation waits until then.

## The permission model

From `concept/02-roles-permissions.md:84` — `| Budgeting | ❌ | 👁 (ringkasan) | per sub-kelas | ✅ | 👁 |` — and `:88` — `| Persetujuan anggaran/kerja sama/konten | ❌ | ❌ | ❌ | ❌ | ✅ |`:

| Role | Budget module | The approval decision | How it is enforced |
|---|---|---|---|
| Client | ❌ none in this phase | ❌ | `moduleCapability(Module::Budgeting, …)` is `false` for a Client ✓; its 👁 summary is Phase 5's screen, not this module's |
| Staff | per sub-class, per their toggles | ❌ | `izin_modul['budgeting']['read' / 'write']` ✓ — the toggles the permissions screen sets ✓ |
| Manager | ✅ full | ❌ | `moduleCapability()` answers `true` for both abilities ✓ |
| Owner | 👁 read-only | ✅ | `read` is `true`; `write` is `false` ✓ — and the decision is the **`approve`** gate (`app/Providers/AppServiceProvider.php:34` → `UserPolicy::approve()`, Owner only ✓) |
| Web Manager | 👁 read-only | ❌ | `true` for `read`, `false` for `write` ✓; `approve` refuses it ✓ |

The **Keuangan** sub-class "mengelola anggaran & pengeluaran" (`concept/02-roles-permissions.md:62`) — that is what the toggles express, not a second rule.

**The rule:** read is `moduleCapability(Module::Budgeting, 'read')`; write is `moduleCapability(Module::Budgeting, 'write')`; a decision is `Gate::authorize('approve')`. **Never** hardcode a role check where a capability or the policy answers ✓. The Owner's approve/reject routes therefore **do not** require `write-module` — the Owner holds no write capability by design, and its one verb is the decision (`02:96-97`).

## The audit vocabulary is closed

`concept/08-reports-audit.md:98-101` and `concept/09-data-model.md:145-165` name the closed lists. This phase uses:

- **entities:** `budget` for a budget line **and** for its expenditure ✓ (Ruling 2 of the orchestrator's plan: "a budget and its expenditure use `budget`"); `vendor` stays Phase 3's for a vendor relation ✓.
- **actions:** `buat`, `ubah`, `hapus`, `setujui`, `tolak` ✓ — all already in `AuditLog::ACTIONS` ✓.

**The `entity_id` of each row, decided once:**

| The mutation | Action | Entity | `entity_id` | Payload |
|---|---|---|---|---|
| create a budget line | `buat` | `budget` | the budget's id | the line's fields |
| edit a budget line | `ubah` | `budget` | the budget's id | before / after |
| deactivate a budget line | `hapus` | `budget` | the budget's id | before / null |
| record an expense | `buat` | `budget` | the **budget's** id | the expense named in the payload (`id_pengeluaran`) |
| edit an expense | `ubah` | `budget` | the **budget's** id | before / after, expense payload |
| deactivate an expense | `hapus` | `budget` | the **budget's** id | before / null, expense payload |
| approve a budget | `setujui` | `budget` | the budget's id | `['status_budget' => 'Menunggu Persetujuan', 'catatan_penolakan' => …]` → `['status_budget' => 'Disetujui', 'catatan_penolakan' => null]` |
| reject a budget | `tolak` | `budget` | the budget's id | the same before → `['status_budget' => 'Ditolak', 'catatan_penolakan' => <the reason>]` |

**There is no `pengeluaran` entity**, so an expense's row is keyed by its **budget line**, exactly as a need's row is keyed by its **event** (`.../phase-2-event-management.md:44-54`). A budget row and its expense rows are told apart by the payload's keys (`id_budget` vs `id_pengeluaran`) — the shape `EventDeleteTest` already uses to separate an event row from a need row ✓.

**The snapshot is not an audited mutation of a second kind.** The approval's `setujui` row and the snapshot commit in the same transaction ✓; the snapshot carries its own `approved_by`/`approved_at` and is immutable ✓ (`09:198-204`).

## The money is integer rupiah, and it is computed in one place

The specification's own worked example — Rp10.000.000 budget, Rp8.500.000 spent, Rp1.500.000 remaining, **85%**, **Dalam Batas** (`concept/07-budgeting.md:96-113`) — is the acceptance figure of this phase, and every screen must render it unchanged.

- **`anggaran` and `jumlah` are integer rupiah** (unsigned big integers), never a float, never a decimal ✓ — the Phase 2 ruling, carried.
- **`realisasi` is derived, never stored.** The specification's own formula is `Total Pengeluaran = Σ pengeluaran` and says the system "secara otomatis menjumlahkan dan memperbarui sisa & persentase" (`07:15-17`, `:51`). A stored copy would be a second truth that drifts the moment an expense is edited or deactivated ✓ — so `Budget_Event` carries **no** `realisasi` column (spec amendment A1) and `BudgetEvent::realisasi()` sums its live expenses ✓.
- **One home for the aggregate arithmetic: `App\Budget\BudgetSummary`** — `anggaran`, `realisasi`, `sisa()`, `usagePercentTenths()`, `statusBatas()`. The register's header, the tab's ledger and Phase 6's report read it; no screen adds money by hand ✓.
- **The percentage is integer tenths of a percent** (`usagePercentTenths(): ?int`), never a float in a payload or a column: `round(realisasi / anggaran * 1000)`. A null total yields **null**, rendered as an em dash — never `0%`, which would be a lie ✓. Rendering: a whole value drops the fraction (`85%`, the specification's own figure) and a fraction keeps one decimal with the Indonesian comma (`85,3%`), which is also the reports' one-decimal rule (`concept/pages/reports.md:74`) ✓.
- **The limit status is derived:** `Melebihi` when `realisasi > anggaran`, `Dalam Batas` otherwise (`07:113-115`). At a zero budget: `0 > 0` is false → `Dalam Batas`; any spend → `Melebihi`. No division, no special case ✓.
- **A rejected line is outside the totals.** Its money was refused; counting it would inflate the Owner's plan. It still renders with its `Ditolak` chip, so nothing is hidden, and one bilingual line states the exclusion ✓. A line that is **pending** stays inside the totals — staff work against it, and hiding work in progress from the register would be the worse lie ✓.

## Rulings

- **Ruling: `Event::budgets()` and the delete's budget obligation are one commit — Task 28.** The orchestrator's Ruling 4 requires the delete's obligation to be paid "in the same commit that creates the relation" (`.opencode/plans/…-orchestration.md:175-180`). Task 24 therefore creates the tables and the models **without** adding a `budgets()` relation to `Event`; Tasks 24–27 read `BudgetEvent::query()->where('event_id', …)`, and Task 28 adds the relation and the delete extension together, with a test proving both ✓. The alternative — relation in Task 24, extension in Task 28 — would leave four commits in which a deleted event's budget rows float, unwritten-off, which is exactly the defect the ruling exists to prevent ✓.
- **Ruling: the surrogate keys map to Laravel's conventions.** `id_budget` → `id`, `id_event` → `event_id`, `id_budget` on `pengeluaran` → `budget_event_id` (the `BudgetEvent` model's convention), `id_pengeluaran` → `id`, `id_snapshot` → `id`, `approved_by` → **`approved_by`** (kept verbatim: it names the fact, not a second key) with `belongsTo(User::class, 'approved_by')` ✓.
- **Ruling: the approval status is `BudgetEventStatus`** — `Menunggu Persetujuan`, `Disetujui`, `Ditolak` — the specification's Indonesian words as the stored values, `label()` returning them, `tone()` returning `--forest` for `Disetujui` and `--rust` for `Ditolak` (the `EventStatus` shape ✓). The **limit** status is a second, derived vocabulary: `BudgetLimitStatus` with `Dalam Batas` / `Melebihi`, `Melebihi` carrying `--rust` ✓.
- **Ruling: an approval decision is recorded once and never re-decided.** A decision on a line whose `status_budget` is not `Menunggu Persetujuan` **redirects with a bilingual flash notice and writes nothing** — a stale second tab cannot mint a second snapshot ✓. **This is one rule for all three queues**: the vendor, the budget and the content queues answer a stale click the same way (the orchestrator's ruling, 27 Oct 2026) — a redirect carrying the house's `SessionNotice` rule `keputusan_sudah_diambil` (`Keputusan atas baris ini sudah diambil.` / `This row has already been decided.`), and no write ✓. A decision on an id that does not exist is a **404** ✓.
- **Ruling: every write lands the line in `Menunggu Persetujuan`.** A creation is forced to it server-side (`07:59`, `pages/budgeting.md:30`) — a crafted `status_budget` cannot start a line approved ✓. An **edit** resets it to `Menunggu Persetujuan` and clears `catatan_penolakan`, whatever it was (`07:59`: "Anggaran baru/**diubah** … masuk status Menunggu Persetujuan") — one uniform rule, no branch, and re-submitting a rejected line is the same act as re-submitting an approved one ✓.
- **Ruling: the rejection reason is required on a budget.** `07:60` and `08:78-79` both say a rejection "kembali dengan alasan"; `pages/owner-approvals.md:15` calls it optional. Two of three are requirements, and a rejection nobody can act on is the failure the reason exists to prevent → the budget queue requires it (`required|string|min:3|max:500`), and amendment A3 scopes `owner-approvals.md`'s "optional" to the **vendor** queue ✓.
- **Ruling: the snapshot freezes money as integers and carries no float.** `data_frozen` = `id_budget`, `id_event`, `nama_event`, `tanggal_event`, `nama_anggaran`, `kategori_biaya`, `anggaran`, `realisasi`, `sisa`, `status_batas` — the percentage is **not** stored, because it is exactly derivable from two integers already in the payload ✓. The payload is **self-describing**: the ids **and** the names, so Phase 6's report renders a snapshot row without a join that could later resolve to a different name (`concept/09-data-model.md:191`) — and Phase 6's cross-lane request for `event_id` / `nama_event` is satisfied by this list ✓. A second approval of changed numbers writes a **second** row; the latest snapshot is the operative one for Phase 6 ✓ ("dibuat sekali saat persetujuan" means once per decision, not once per line, `09:198`) ✓.
- **Ruling: the snapshot table, its model and its recorder are Phase 3's, and this phase writes through them.** Migration `0001_01_01_000011`, `App\Models\ApprovalSnapshot`, its factory and `App\Approvals\ApprovalSnapshotRecorder` land in Phase 3's Task 23 (the orchestrator ratified the move: Phase 3 performs the first approvals and a snapshot frozen at approval cannot be reconstructed later). This phase **creates none of them** and **never writes the model directly**: Task 27 calls `ApprovalSnapshotRecorder::record()` for the budget approval, exactly as Phase 3's vendor approval already does. Phase 3's vendor snapshot is therefore a **regression lock** in Task 27 — a test asserting that a vendor approval still writes exactly one `event_vendor` row — not a new write ✓ (`concept/06-vendor-management.md:62`, `:69`).
- **Ruling: the snapshot is immutable at the model layer, and this phase adds no guard of its own.** `09:198-204` says no one may alter a snapshot, including the Web Manager ✓; Phase 3's `ApprovalSnapshot` carries the `AuditLog`-shaped guards (`update()`, `save()`'s update path, `delete()`, `forceDelete()` all throw) ✓. Task 27 pins that a budget snapshot cannot be rewritten either, so the seam is tested from this side; builder-level bulk writes escape PHP exactly as `AuditLog`'s docblock says, and the `INSERT`-only grant is Phase 7's ✓.
- **Ruling: the Anggaran tab is a budgeting screen, so it is gated by `read-module` on `Module::Budgeting`.** `EventController::show()` keeps its event gate for the page; when the resolved tab is `anggaran` it additionally authorises the budgeting read, and the tab link renders only for an account that may read the module — no visitor is invited to a 403, and a crafted `?tab=anggaran` still fails closed ✓. The tab's write controls use `write-module` on `Module::Budgeting`, never the event's capability ✓.
- **Ruling: an expense is a resource of one budget line, and a budget line of one event.** The routes nest the expense under its budget, so a crafted `{pengeluaran}` of another budget is **404** ✓ (the need's rule, `resources/views/event/show.blade.php`'s sibling tests). The event's tab reads only `event_id = the event's id`, so another event's line never appears on it ✓.
- **Ruling: the expense's date may not be in the future** (`pages/budgeting.md:37`: "wajib, valid (tidak di masa depan)") — `date|before_or_equal:today` ✓, refused server-side.
- **Ruling: both money fields are non-negative integers.** `anggaran` and an expense's `jumlah`: `required|integer|min:0` ✓ (`07:42`, `pages/budgeting.md:27`, `:38`). Zero is legitimate — a sponsored line — but a decimal or a negative is not a rupiah amount ✓.
- **Ruling: the register paginates at 25 and its header summary covers the whole filtered set, not the page.** A summary that changed between page 1 and page 2 would be worse than none ✓. The approval center's budget queue paginates at 25 with its **own page name** (`budget_page`), because it shares a screen with Phase 3's vendor queue ✓.
- **Ruling: a budget decision carries no confirmation screen.** The specification asks for a confirmation on the **event** delete only ✓; approve and reject are plain POST buttons with the reason field on the reject form, the staff screen's Revoke pattern ✓.
- **Ruling: the expense form's Anggaran field is carried by the screen, not a select.** The line you came from is the line you record against; a select could move an expense onto another event's line and would need a second authorisation path. The form names the budget line in a fixed field ✓ (spec amendment A4).

## Spec amendments this phase needs (for the human to ratify)

Four. Each is a consequence of the specification's own rules; none invents a module.

1. **`concept/09-data-model.md:56-67` — the `Budget_Event` table.** Remove `realisasi` (it is the sum of `pengeluaran`, computed, never stored); add `catatan_penolakan` (nullable — the reason a rejection returns with, `07:60`, `pages/budgeting.md:47`); add `deleted_at` (the soft delete the event delete deactivates, `05:75-76`, and the budget delete itself).
2. **`concept/09-data-model.md:69-77` — the `Pengeluaran` table.** Add `deleted_at` — an expense is deactivated, never destroyed, so the ledger and the audit trail keep their referent ✓.
3. **`concept/pages/owner-approvals.md:15`** — "Tolak → status ditolak (+ alasan opsional)" becomes "Tolak → status ditolak (**alasan wajib** untuk antrean anggaran; opsional untuk antrean kerja sama vendor)", reconciling it with `07:60` and `08:78-79` ✓.
4. **`concept/pages/budgeting.md:36` and `concept/07-budgeting.md:28-29`.** Three sentences: "Pengeluaran dicatat dari tab Anggaran event, di bawah baris anggarannya; field Anggaran ditampilkan sebagai baris yang tetap, bukan pilihan."; "Kolom **Nama Anggaran** ditambahkan setelah Nama Event, agar dua baris satu kategori dapat dibedakan."; "Kolom **Status Anggaran** menampilkan dua status: persetujuan (Menunggu Persetujuan/Disetujui/Ditolak) dan batas (Dalam Batas/Melebihi)." The register therefore has eight columns, not the seven `07:28-29` lists ✓.

## Tasks

Each task is implemented by its own implementer, reviewed by a fresh reviewer, and committed separately. The order is sequential — the later tasks consume the earlier ones. Task numbers 24–28 are reserved by the orchestrator's Ruling 3 ✓.

### Task 24 — The schema, the models

- Two migrations, at the pre-assigned numbers ✓: `0001_01_01_000009_create_budget_events_table.php`, `…_000010_create_pengeluaran_table.php` ✓. `…_000011_create_approval_snapshots_table.php` is **Phase 3's** — this phase neither creates nor edits it ✓. Never an edit of an existing migration ✓.
- `budget_events`: `id`, `event_id` FK → `events` (cascade on delete — the row is soft-deleted, so the FK is a safety net, not the mechanism), `nama_anggaran`, `kategori_biaya`, `anggaran` (unsigned big integer), `keterangan` (nullable text), `status_budget` (enum over `BudgetEventStatus`, default `Menunggu Persetujuan`, indexed), `catatan_penolakan` (nullable text), `deleted_at`, timestamps ✓.
- `pengeluaran`: `id`, `budget_event_id` FK → `budget_events` (cascade on delete), `tanggal_pengeluaran` (date, indexed), `jumlah` (unsigned big integer), `keterangan` (nullable text), `deleted_at`, timestamps ✓.
- `BudgetEventStatus` and `BudgetLimitStatus` enums, with the `EventStatus` shape ✓.
- `BudgetEvent` and `Pengeluaran` (declare `$table = 'pengeluaran'` — the model name does not pluralise to the specification's table name ✓) models, their `#[Fillable]` attributes, casts, relations (`BudgetEvent::event()`, `BudgetEvent::expenses()`, `Pengeluaran::budgetEvent()`), factories ✓. **No `ApprovalSnapshot` model or factory** — Phase 3's ✓.
- `App\Budget\BudgetSummary` — the one home of the aggregate arithmetic ✓, with `ofEvent(Event $event)`, `ofQuery(Builder $query)` (two aggregates: the sum of `anggaran` over the non-rejected matching rows, and the sum of `jumlah` over the expenses of those rows) and the per-line constructor; plus `sisa()`, `usagePercentTenths()`, `statusBatas()`, and the percentage formatter ✓.
- **The tests:** the two tables carry exactly the spec's columns (plus the ratified additions) ✓; the enum holds exactly the three specification values ✓; the relations resolve ✓; the factories create valid rows ✓; a line's `realisasi()` is the sum of its **live** expenses and a soft-deleted expense leaves it ✓; the specification's worked example reproduces exactly (10.000.000 / 8.500.000 / 1.500.000 / 850 tenths / `Dalam Batas`) ✓; over-budget is `Melebihi` ✓; a zero budget yields a null percentage and never a division error ✓; a rejected line is outside the totals ✓; `ofQuery` and `ofEvent` agree over the same rows ✓.

### Task 25 — The budget register and the budget form

- `/budgets` — the columns the specification names: Nama Event, Kategori Biaya, Anggaran, Realisasi, Sisa, Status Anggaran, Aksi ✓ (`07:28-29`), plus the header summary (total anggaran, total realisasi, sisa, percentage, limit) over the filtered set ✓ (`pages/budgeting.md:18`).
- The search (event name, budget name, category) and the event filter, both GET parameters, both server-side ✓ (`07:30-31`).
- The **Status Anggaran** column renders both chips — the approval status and the limit status — each carrying its text ✓ (amendment A4).
- The row actions follow the permission: **Lihat** (to the event's Anggaran tab) for every reader, **Ubah** and **Hapus** with write access ✓ — Lihat is a read action, so the column belongs to every reader ✓ (the Phase 2 refinement, `.../task-17-brief.md:48-57`).
- `budgets.create` / `budgets.store` / `budgets.edit` / `budgets.update` / `budgets.destroy` — the fields `07:40-42` names ✓: Event (select, required, a **live** event), Nama Anggaran (required, max 255), Kategori Biaya (required, max 255), Jumlah Anggaran (required, integer ≥ 0), Keterangan (optional, max 1000) ✓.
- The creation is forced to `Menunggu Persetujuan` server-side ✓; an edit resets to it and clears the rejection reason ✓; the delete is a soft delete with its `hapus` row ✓.
- The bilingual `COPY` map in the shared trait, one per unit, `id` + `en` ✓; no view compares a message string ✓.
- **The tests:** the register's columns, header summary, search, event filter, empty and filtered-empty states, 25-row pagination ✓; a Staff member without read access 403 ✓; a Client 403 ✓; the Owner sees the register and no write action ✓; a budget is created into `Menunggu Persetujuan` with one `buat` row ✓; the event is required and must be live ✓; the name and category are required ✓; the amount must be a non-negative integer ✓; an edit returns the line to `Menunggu Persetujuan` and clears the reason ✓; the delete soft-deletes and writes one `hapus` row ✓; a read-only role is refused on every mutation ✓; the creation rolls back when the audit write fails ✓.

### Task 26 — The event's Anggaran tab and the expenditure CRUD

- The `anggaran` branch of `resources/views/event/show.blade.php` — Phase 2's placeholder is replaced ✓; the other two branches and the history are untouched ✓.
- `tests/Feature/Event/EventDetailTest.php` is **modified in this task**: the Phase 2 test `test_the_vendor_and_budget_tabs_explain_what_belongs_to_them` asserts the **budget placeholder's** copy, and this task replaces that placeholder with the real ledger — so the budget half of the test changes with it: the two language checks move to the real ledger's headings, and the vendor half is left alone ✓ (the file is L1's in Wave 1; after Phase 3 merges, L3 may add its branch to it — the orchestrator's ownership clause).
- The tab's **ledger** (`11:266-267`, `pages/reports.md:75-76`): the event's lines with Nama anggaran, Kategori, Anggaran, Realisasi, Sisa, Status chips, and beneath each line its expenses (tanggal, jumlah, keterangan) ✓; then the event's **trailer** — total anggaran, total realisasi, sisa, percentage, limit status — with the double rule above the total ✓.
- The empty state (bilingual) and the **Tambah Anggaran** CTA with write access, carrying the event into the form ✓.
- The **Catat Pengeluaran** control per line with write access, and per-expense **Ubah** / **Hapus** ✓; the `pengeluaran` form view (create and edit) ✓.
- The routes nest the expense under its budget: `budgets.pengeluaran.create|store|edit|update|destroy` ✓ — the `events.kebutuhan.*` shape ✓.
- The expenses' mutations are audited as `budget` rows keyed by the **budget's** id ✓ (the table above) ✓.
- **The tests:** the tab renders the ledger and the specification's own figures exactly (Rp10.000.000 / Rp8.500.000 / Rp1.500.000 / 85% / Dalam Batas) ✓; a rejected line renders but is outside the trailer ✓; the empty tab in both languages ✓; a read-only role sees the ledger and no write control ✓; another event's line never appears ✓; an expense is recorded and the remaining and percentage move ✓; the date may not be in the future ✓; the amount is a non-negative integer ✓; an expense can be edited and deactivated ✓; another budget's expense is 404 ✓; the mutations write the `budget`-entity rows with the right `entity_id` ✓; a read-only role cannot mutate ✓; the rollback holds ✓.

### Task 27 — The Owner's approval center, the budget queue

- `ApprovalController::index()` gains the budget queue beside Phase 3's vendor queue ✓; `resources/views/owner/approvals.blade.php` renders it as a second list — event, nama, kategori, jumlah ✓ (`pages/owner-approvals.md:13`) — with its own empty state ✓ (`:34`) and its own 25-row pagination (`budget_page`) ✓.
- `owner.approvals.budget.approve` and `owner.approvals.budget.reject` beside Phase 3's names ✓ — appended in this lane's own group at the end of `routes/web.php`, never inside Phase 3's group, so two lanes' appends merge cleanly ✓.
- Approve: `Disetujui`, one `budget` snapshot freezing the figures at that moment through Phase 3's `ApprovalSnapshotRecorder`, one `setujui` row — one transaction ✓. Reject: the required reason, `Ditolak`, the reason stored, one `tolak` row ✓.
- **No vendor write.** Phase 3's approval already writes one `event_vendor` snapshot; this task pins that fact with a regression test and does not touch the vendor branch ✓ (the ruling above).
- `Gate::authorize('approve')` on both POSTs and on the screen ✓; a non-Owner is 403 ✓; a non-pending line redirects with the bilingual notice and writes nothing ✓; an unknown id is 404 ✓.
- **The tests:** the queue lists the pending budgets with their event, name, category and amount ✓; approve → `Disetujui` + one snapshot + one `setujui` row ✓; the snapshot carries the figures **at that moment** and a later expense does not move it ✓; the budget snapshot cannot be rewritten (the model's guards, from this side of the seam) ✓; reject without a reason is refused and nothing changes ✓; reject with a reason stores it and writes one `tolak` row ✓; a vendor approval still writes exactly one `event_vendor` snapshot (regression lock) ✓; a non-Owner cannot decide ✓; a stale decision redirects with the bilingual notice and writes nothing — no second snapshot ✓; an unknown id is 404 ✓; the decision rolls back when the audit write fails ✓; the empty queue says so in both languages ✓.

### Task 28 — The event delete's extension, and the phase's closing sweep

- **First act, one commit:** `Event::budgets()` **and** the delete's budget obligation together ✓ — the event delete deactivates the event's live budget lines and their live expenses, each with its own `hapus` row on the `budget` entity ✓, and the confirmation screen states the budget consequence with its count ✓ (`pages/event-management.md:36-38`).
- An already-deactivated line is left alone (its deletion time does not move) and is not audited again ✓ — the need's rule ✓.
- **The closing sweep:** every link the phase's screens render resolves ✓ — the register, the form, the tab with its expenses, both expense forms, the approval center — as the Manager and as the Owner ✓ (the `EventDeleteTest::test_every_link_on_the_event_screens_resolves` crawl, extended) ✓.
- **The tests:** the delete deactivates the lines and the expenses ✓; the already-deactivated line is untouched ✓; one `hapus` row per line and per expense, keyed by the right budget ✓; the confirmation screen states the count ✓; the delete's restated payloads are identical to the ones the creating screens wrote (the drift guard) ✓; a Staff account without budgeting write can still delete the event ✓ (the cascade is a consequence, not a second permission); the whole phase's suite is green and Pint is clean ✓; the link crawl resolves ✓, as the Manager and as the Owner ✓.

## Constraints that bind every task

- **The link rule.** A Blade view can only call `route()` for a route that exists — an unregistered name raises `RouteNotFoundException` and the screen 500s. Each screen's links appear with the task that creates their route: Task 25 delivers the register's **Lihat**, **Ubah**, **Hapus** and the empty-state CTA (their routes exist at that commit; **Lihat** points at the Anggaran tab Phase 2 already renders ✓); Task 26 adds the tab's ledger, **Catat Pengeluaran**, the per-expense **Ubah**/**Hapus** and the **Tambah Anggaran** CTA (whose route Task 25 created ✓); Task 27 adds the approval center's two budget actions; Task 28 adds the delete's confirmation copy and runs the final "every link resolves" crawl. No placeholder column, no disabled button, no `#` href, no route-existence sniffing ✓.
- **The bilingual copy map** — a stable rule key plus a `COPY` entry carrying both an `id` (Indonesian) and an `en` (English) line ✓, resolved through the request's remembered failure keys ✓; **no view compares a message string** ✓. One `COPY` map per unit ✓. The stale-decision notice is the house's `SessionNotice` **rule**, not a second copy map — one map, one rule, one pair ✓.
- **The locked visual direction** (`concept/11-ui-visual-direction.md:255-279`) — the label role `block text-[13px] uppercase tracking-[0.14em]` ✓; 11 px caps table headers, 12–14 px cells, horizontal hairlines only, **no shadows, no radii on tables, 2 px on inputs** ✓; figures right-aligned and `tabular-nums` ✓; status chips always carry text, `--forest` approved, `--rust` rejected/over-limit ✓; palette tokens only — never a colour outside `resources/css/app.css:13-19` ✓; `--ink-70` only for text ≥ 16 px ✓; the budget trailer is a ledger block with a double rule above the total ✓.
- **Atomicity** — every mutation and every audit row, and every decision with its snapshot and its audit row, commit in **one** `DB::transaction()` ✓.
- **The audit payload carries only non-secret facts** ✓ — no password, no TOTP secret, no session token ✓.
- **Fail closed** — every route checks its capability or its gate server-side ✓; the UI hiding a button is never the authority ✓.
- **Money is an integer** — no float in a column, a payload or a cast ✓; the percentage is integer tenths ✓.
- **Stage only the files you touch** — never `git add -A` ✓; `.opencode/seed.md`, `.opencode/plans/…` and `.superpowers/sdd/…` are the controller's ✓.
- **Do not edit `concept/`** ✓ — an amendment is the human's ✓.
- **Do not edit** `app/Enums/Module.php`, `app/Models/AuditLog.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`, `phpunit.xml`, `composer.json`, `package.json` ✓.
- **Never** print, echo, log or commit a password (plaintext or hashed) or a TOTP secret ✓.
- **The suite is the gate** — `DB_DATABASE=test_p4 php artisan test` green and `./vendor/bin/pint --test` clean before a task is reviewable ✓.

## Self-review of this plan

- **Spec coverage:** Phase 4's four bullets (`concept/10-build-phases.md:50-60`) — `Budget_Event` & `Pengeluaran` CRUD ✓ (Tasks 25, 26), the calculations ✓ (Task 24's summary, rendered by 25 and 26), the approval snapshots for budget **and** vendor cooperation ✓ (Phase 3 writes the vendor one; Task 27 writes the budget one through the same recorder and locks the vendor fact), the Owner's approval center ✓ (Task 19–23 build it, Task 27 extends it) ✓. Every requirement in `concept/07-budgeting.md` and `concept/pages/budgeting.md` is implemented here or deferred with its phase named ✓. `concept/pages/owner-approvals.md`'s budget list and its empty state ✓. The event detail's Anggaran tab (`05:63`, `:70`) ✓. The event delete's budget obligation (`05:75-76`) ✓ (Task 28).
- **Task scan:** each task names its files, its routes, its fields with their exact rules, its audit rows, its tests and its commit ✓; no step says "add appropriate validation" ✓; no step decides nothing ✓.
- **Type consistency:** the two models, the two enums and `BudgetSummary` are introduced in Task 24 and consumed by 25–28 ✓; `BudgetEvent::realisasi()` is defined once and every later task reads it ✓; `BudgetSummary::usagePercentTenths()` is the only percentage ✓; the snapshot recorder is Phase 3's and consumed by name in Task 27, never re-created ✓; the route names used by a later view are created by an earlier task ✓ (the link rule) ✓.
- **Review Focus** — the seven ways this phase can go wrong, each pinned to a named test:
  1. **The specification's own figures drift** (Rp10.000.000 / Rp8.500.000 / Rp1.500.000 / 85%) — pinned in Task 24 (`test_the_summary_arithmetic_matches_the_spec_example`) and rendered again in Task 26 ✓.
  2. **A zero budget divides by zero or prints a false `0%`** — pinned in Task 24 (`test_the_summary_is_undefined_at_a_zero_budget`) ✓.
  3. **A second approval writes a second snapshot for the same decision** — pinned in Task 27 (`test_a_decision_on_a_budget_that_is_no_longer_pending_writes_nothing`) ✓.
  4. **A snapshot moves after the fact** — pinned in Task 27 (`test_the_snapshot_does_not_move_when_a_later_expense_is_recorded`) and by the immutability test asserted from this side of the seam ✓.
  5. **A rejected line silently inflates or silently vanishes from the trailer** — pinned in Tasks 24 and 26 (`test_a_rejected_line_is_outside_the_totals_but_still_rendered`) ✓.
  6. **A crafted URL edits another event's or another budget's row** — pinned in Task 26 (`test_an_expense_of_another_budget_is_refused_with_404`) and Task 28's delete guard ✓.
  7. **The event delete deactivates the line but leaves its expenses live, or re-dates an already-deactivated one** — pinned in Task 28 (`test_the_delete_deactivates_the_event_s_budget_lines_and_their_expenses`, `test_the_delete_leaves_an_already_deactivated_line_and_its_expenses_untouched`) ✓.
- **Proportion:** five tasks across the schema and the arithmetic, the register and the form, the tab and the expenses, the approval center and its snapshot, the delete and the sweep ✓ — each independently testable, each a coherent screen or contract ✓.

## What this plan could not resolve from the spec (reported, not guessed)

- **The Client's budget summary.** `02:84` grants a Client a 👁 summary of its own events' budgets; the Client screen does not exist and `User::moduleCapability()` refuses a Client the Budgeting module. Resolved by deferral to Phase 5, not by opening the module to Clients ✓ — recorded here so the deferral is a decision, not an oversight ✓.
- **How much of the vendor queue Task 27 may touch — now resolved.** Phase 3's plan exists and the orchestrator ratified that Phase 3 creates `0001_01_01_000011`, `ApprovalSnapshot`, its factory and `App\Approvals\ApprovalSnapshotRecorder`, and that its Task 23 already writes one `event_vendor` snapshot per approval. Task 27 therefore **consumes the recorder and adds no vendor write**; its vendor test is a regression lock ✓.
- **The stale-decision response — now resolved.** Phase 3's approval center treats a decision on an already-decided **vendor** relation as a redirect with no write (the `ManagerController` pattern); this plan answered **409** for a stale **budget** decision, because it mints a snapshot and the race should be visible. The orchestrator settled it on 27 Oct 2026: **one rule for all three queues** — a redirect with a bilingual flash notice and no write, the house's `SessionNotice` rule `keputusan_sudah_diambil` ✓. The ruling above carries it, and Phase 4's Task 27 brief is amended to match ✓.
- **The rejection reason's optionality.** Two specification lines require it, one calls it optional; the amendment (A3) proposes the resolution and the human ratifies it ✓.
