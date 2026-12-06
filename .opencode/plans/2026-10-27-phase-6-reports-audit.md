# Phase 6 — Reports & Audit — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/2026-10-27-phase-6-reports-audit/`, written from this plan.

**Goal:** Deliver Phase 6 of the specification — the three read-only operational reports over live data for Staff (per module permission) and Manager, the Owner's snapshot reports with their variance column, the print/CSV exports for every reader and the Owner's PDF, and the append-only audit log's filtered view — with no write to business data and exactly one audited action of its own.

**Architecture:** No table, no migration, no model of its own. One route family per role — `/reports` (`?report=event|vendor|budgeting`) and `/owner/reports` (the same three keys, read from `approval_snapshots`) — plus `/owner/audit`. The reading lives in one query builder per report under `app/Http/Controllers/Reports/Data/`, so the screen, the print view and the CSV cannot disagree about what is being shown; the controller only authorises, resolves the requested report, and hands the builder to a view or a streamed response. Authorisation reuses the `read-module` gate for the operational reports and a direct `Role::Owner` guard for `/owner/*` (the capability cannot express "Owner only", and `AppServiceProvider.php` is not this lane's to edit).

**Tech Stack:** Laravel 13.38.0, PHP 8.5.12, MariaDB 13.0.2, Blade + Tailwind v4, PHPUnit.

**Spec:** `concept/10-build-phases.md:83-93` (Phase 6's four bullets); `concept/08-reports-audit.md` (the whole contract: access `:3-14`, the Owner dashboard `:16-24`, the routes and the data source `:26-36`, the three reports `:38-70`, the audit log `:96-115`); `concept/pages/reports.md` (the screens, the exports, the visual notes, the states); `concept/pages/owner-audit.md` (the audit screen); `concept/pages/owner-overview.md` (the Owner's dashboard — **Task 47**); `concept/09-data-model.md:145-182` (the `Audit_Log`), `:184-204` (the `Approval_Snapshot`); `concept/02-roles-permissions.md:41`, `:42`, `:78-90`, `:92-107` (the permission rows and the key rules); `concept/07-budgeting.md:67-115` (the snapshot mechanism and the worked example); `concept/06-vendor-management.md:56-70` (the cooperation approval); `concept/05-event-management.md:57-78` (the data the reports read); `concept/11-ui-visual-direction.md:38`, `:56-62`, `:255-279` (the internal register's locked rules).

**Master plan of the house:** `.opencode/plans/2026-10-27-phase-2-event-management.md` — the shape this plan follows. **Orchestration:** `.opencode/plans/2026-10-27-phases-3-8-orchestration.md` — the rulings that bind this lane.

## The premises this phase stands on

Phase 6 runs in Wave 3, after Phases 3, 4, 5 and 7 (`…-orchestration.md:63-71`). These are its facts, not this plan's choices:

| What | Where it lands | What Phase 6 reads |
|---|---|---|
| `vendors`, `event_vendors`, `Vendor`, `EventVendor`, `VendorStatus`, `EventVendorStatus` | Phase 3, Tasks 19–22 | the vendor register and the vendor↔event relations |
| `approval_snapshots`, `ApprovalSnapshot`, `ApprovalSnapshotRecorder` | Phase 3, Task 23 | every frozen figure this phase reports |
| `budget_events`, `pengeluaran`, `BudgetEvent`, `Pengeluaran`, `BudgetEventStatus`, `BudgetLimitStatus` | Phase 4, Task 24 | the budgeting report's rows |
| `App\Budget\BudgetSummary` — the one home of the aggregates (`anggaran`, `realisasi`, `sisa()`, `usagePercentTenths()`, `statusBatas()`) | Phase 4, Task 24 | every money figure and every percentage |
| `approval_snapshots` rows with `entity_type = 'budget'` and `'event_vendor'` | Phase 3 Task 23, Phase 4 Task 27 | the Owner's snapshot reports |
| the event delete deactivating needs, vendor relations, budget lines and expenses | Phases 2, 3, 4 | the reports' "live" definition: `SoftDeletes` keeps deactivated rows out |

**What Phase 6 adds to that set: nothing.** No migration (the orchestrator's ownership contract gives this lane no migration number, and `…-orchestration.md:118-119` names only the three paths below), no model, no enum, no table, no factory. A report reads what the other phases wrote.

**The files this lane owns and edits** (`…-orchestration.md:118-119`):

- `app/Http/Controllers/Reports/**`
- `resources/views/reports/**`
- `tests/Feature/Reports/**`
- one appended group at the end of `routes/web.php` (shared, appended, never rewritten — `…-orchestration.md:121-128`).

## Scope

**In scope:** `/reports` with the three operational reports (Event, Vendor, Budgeting) over live data, each with the filters the specification names, its summary block and its empty states; `/owner/reports` with the same three report keys read the Owner's way — live for the event report, the frozen cooperation for the vendor report, and the approved snapshot plus the variance column for the budgeting report; the print view, the CSV export for every report, and the Owner's PDF; `/owner/audit` — the append-only log with its actor, entity, action and date-range filters; `/owner` — the Owner's dashboard with its overview cards (Task 47); the `ekspor` audit rows the CSV exports write; the phase's closing "every link resolves" sweep.

**Out of scope (deliberately), each with its owner named:**

- **The Web Manager's read-only audit list at `/admin/audit`** — Phase 7, Task 42 (`concept/pages/owner-audit.md:3-4`; `…-orchestration.md:107-110` gives `app/Http/Controllers/WebManager/*` to L2/L4). Phase 6 builds `/owner/audit` only.
- **A chart or a trend line** — `concept/pages/reports.md:81-82` permits one, it does not require one; the specification's reports are tables and figures.
- **The Client's budget summary** — Phase 5's `/client` screen (`02:84`, Phase 4's plan defers it).
- **Scheduled or emailed reports, and any server-generated PDF file** — see Ruling R11.
- **The database-layer `INSERT`-only grant** — Phase 7 (`09:159-165`).

**The debt this phase carries forward: nothing.** Phase 6 creates no relation, so no later phase inherits an obligation from it.

## The permission model

From `concept/02-roles-permissions.md:78-90`:

| Module | Guest | Client | Staff | Manager | Owner |
|---|---|---|---|---|---|
| Event `:82` | ❌ | ❌ | per sub-kelas | ✅ | 👁 |
| Vendor `:83` | ❌ | ❌ | per sub-kelas | ✅ | 👁 |
| Budgeting `:84` | ❌ | 👁 (ringkasan) | per sub-kelas | ✅ | 👁 |
| Laporan operasional / live reports `:89` | ❌ | ❌ | 👁 (per izin) | 👁 | 👁 |
| Laporan snapshot & audit log `:90` | ❌ | ❌ | ❌ | ❌ | 👁 + ekspor |

and `:41-42` for the technical role — the Web Manager holds 👁 on the operational data and 👁 on the audit log and the snapshots.

| Screen | Route | The authority | Who passes |
|---|---|---|---|
| the event report | `GET /reports?report=event` | `Gate::authorize('read-module', Module::Event)` | a Staff account with the Event read toggle (write implies read), the Manager, the Owner, the Web Manager |
| the vendor report | `GET /reports?report=vendor` | `read-module` on `Module::Vendor` | the same four, per that module |
| the budgeting report | `GET /reports?report=budgeting` | `read-module` on `Module::Budgeting` | the same four, per that module |
| the Owner's reports | `GET /owner/reports` | `Role::Owner` (Ruling R13) | the Owner alone |
| the audit log | `GET /owner/audit` | `Role::Owner` | the Owner alone |
| every export | the same route family, `…/print` and `…/export.csv` | the same gate as the report it exports | the same set |

**The rule:** read access is `moduleCapability(Module::X, 'read')`, never a hardcoded role check, wherever the module capability answers. `/owner/*` is the one place it cannot answer — `moduleCapability()` returns `true` for `read` on the Manager, the Staff, the Owner **and** the Web Manager (`app/Models/User.php:113-122`), so the gate says "may read this module", not "may read the Owner's surface". The Owner-only rule is therefore a role comparison in the controller, which is what `app/Policies/UserPolicy.php:38`, `:57`, `:69` and `app/Http/Controllers/Auth/TwoFactorController.php:297` already do. No gate is added, because `app/Providers/AppServiceProvider.php` is not this lane's file.

**Why the Owner may also open `/reports`.** `:89` grants the Owner 👁 on the live reports and `:82-84` grant 👁 on the three modules. `concept/pages/reports.md:56-61` describes the Owner's **own** report surface (`/owner/reports`); it does not exclude the Owner from `/reports`. So `/reports` admits any account the module gate admits, the Owner included — and `/owner/reports` is where the frozen reading lives.

**The Web Manager and the audit log — the spec's one internal disagreement, resolved.** `concept/08-reports-audit.md:7` says the audit log is readable by "Owner (penuh) dan Web Manager (read-only, untuk diagnosis)"; `concept/02-roles-permissions.md:90` and its key rule 5 say the audit log is Owner-only. Both are true once the route is named: the Web Manager's read-only list is `/admin/audit` (`concept/pages/owner-audit.md:3-4`), Phase 7's screen; `/owner/audit` is the Owner's. Phase 6 refuses the Web Manager at `/owner/audit` and does not build `/admin/audit`. Amendment A4 makes the matrix row say so.

## What a "snapshot report" is, and when it is taken

**A snapshot report freezes nothing. It reads a freeze that already happened.**

`concept/09-data-model.md:184-204`: `Approval_Snapshot` carries `entity_type` (`budget` / `event_vendor` / `content`), `entity_id`, `data_frozen` (JSON), `approved_at`, `approved_by`; it is "written once at approval; no update/delete afterwards — including by the Web Manager". Phase 3 writes the `event_vendor` rows at the Owner's cooperation decision; Phase 4 writes the `budget` rows at the Owner's budget decision. `concept/07-budgeting.md:76-92` is the whole mechanism: "sistem menyimpan salinan angka saat itu. Edit berikutnya tidak menulis ulang snapshot; hanya tampil sebagai selisih".

So, stated once and binding on every brief:

- **When a snapshot is taken:** at the Owner's **approval**, in the same transaction as the decision — never at report time, never on a schedule, never by Phase 6.
- **What the Owner's reports read:** the rows in `approval_snapshots`. A budget line's operative snapshot is the **latest** row for that `entity_id` (`entity_type = 'budget'`) whose `approved_at` is on or before the report's `as_of` date — the rule Phase 4's plan already states ("A second approval of changed numbers writes a second row; the latest snapshot is the operative one for Phase 6"). With no `as_of`, "latest" is simply the newest row.
- **What the frozen figure is:** the money as integers out of `data_frozen` — `anggaran`, `realisasi`, `sisa`, `status_batas`, plus the names (`nama_anggaran`, `kategori_biaya`) and the event (`id_event`, `nama_event`, `tanggal_event`) ✓. The percentage is not stored (Phase 4's ruling); it is derived from the two frozen integers through the same formatter the live side uses.
- **A line that was never approved has no approved figure.** It does not appear in the Owner's snapshot report; one bilingual line states how many lines were excluded and why. Showing live figures inside a snapshot report would defeat the one thing the snapshot exists for.
- **A line deactivated after approval** still appears — with its frozen figures — and carries a bilingual "nonaktif" marker, because the Owner approved money for it and can see that it was later withdrawn.

## The variance column, defined once

`concept/pages/reports.md:58-61` and `:77-78`: the Owner's budgeting report carries a `selisih` column "bila data berubah setelah approval", rendered in `--rust` only when it is not zero and always with a `+` / `-` sign.

**One scalar, defined so no two screens can disagree:**

```
selisih = sisa_live - sisa_snapshot          (whole rupiah, signed)
sisa_live     = anggaran_live - realisasi_live
sisa_snapshot = data_frozen['sisa']
```

Why the remaining figure and not the budget or the spending: the remaining amount is the one number an Owner approves ("this much is left to spend") and it moves when **either** half of the data changes — a re-priced line and a later expense both land on it, which is exactly "the data changed after approval" (`07:90-92`). A budget-only or spending-only variance would each hide half of that. Where the two differ, the row's other columns already show which half moved.

Rendering: zero → `0` in `--ink` with no sign; anything else → `+Rp1.500.000` / `-Rp1.500.000` in `--rust`. The sign is ASCII `+`/`-` so the same string goes into the CSV and stays machine-parseable. A line whose live row was deactivated renders `—` and the "nonaktif" marker instead of a sign, because there is no live figure to subtract from.

**The vendor report's variance is not money.** An `event_vendor` snapshot freezes a *status*; there is no number to subtract. Its variance column is therefore textual: the frozen status, and — when the live relation's status differs — the live status beside it in `--rust` (`Disetujui → Menunggu Persetujuan`). Same principle, different vocabulary; stated here so a reviewer does not read the missing sign as an omission.

## The audit vocabulary is closed — this phase writes exactly one action

`concept/08-reports-audit.md:96-115` and `concept/09-data-model.md:145-182` fix the lists. Phase 6 adds **no** entity and **no** action, and reads every one of them.

**Phase 6 writes no business data.** The reports are read-only by definition (`08:8`, `pages/reports.md:54` — "Tidak ada aksi tulis"). There is no report mutation, no snapshot, no status change, no export table.

**The one write this phase makes: the `ekspor` row a CSV produces.**

| The act | Action | Entity | `entity_id` | `after_value` |
|---|---|---|---|---|
| export the event report as CSV | `ekspor` | `event` | `null` | `['laporan' => 'event', 'format' => 'csv', 'filter' => [...], 'baris' => <count>]` |
| export the vendor report as CSV | `ekspor` | `vendor` | `null` | `['laporan' => 'vendor', 'seksi' => 'vendors'\|'relations', 'format' => 'csv', 'filter' => [...], 'baris' => <count>]` |
| export the budgeting report as CSV | `ekspor` | `budget` | `null` | `['laporan' => 'budgeting', 'format' => 'csv', 'filter' => [...], 'baris' => <count>]` |
| export the Owner's report as CSV | `ekspor` | the report's own entity | `null` | the same shape, plus `'sumber' => 'snapshot'` for the budgeting report and the vendor relations, `'sumber' => 'live'` for the event report and the vendor register, and `'as_of' => <date|null>` |

`entity_id` is `null` because an export is a set, not a row — the payload names what was exported. The row is written **before** the streamed response is returned, in the same request: `response()->streamDownload()` runs its callback while the response is sent (confirmed in the Laravel 13 docs), so an audit row written inside the callback would be missing whenever the stream aborts early. The cost, stated plainly: a stream that dies mid-send leaves an `ekspor` row for an export the reader never received — the attempt happened, and a missing row would be the worse lie.

**Print is not audited, and the PDF is not audited.** `Cetak` renders a screen; a GET that writes to the log on every print preview would flood the immutable record and turn a page view into a mutation. The PDF is the same screen with the browser's own print dialog (Ruling R11), so the server cannot know a file was produced and must not claim one was.

## Rulings

- **R1 — money is integer rupiah, and it is rendered by one formatter.** Every figure is a whole-rupiah integer out of the database; the `Rp10.000.000` rendering is the house's `${Rp}` + dot-separated thousands. **The formatter is `App\Support\Rupiah`** — **Phase 4 creates it** at `app/Support/Rupiah.php` (the orchestrator's ruling, 27 Oct 2026: one money formatter for the whole project), and **this phase consumes it**; it creates no second formatter ✓. What this lane keeps is only the **signed** variant the variance column needs — `Reports\Data\Rupiah::signed(int $amount): string` → `+Rp1.500.000` / `-Rp1.500.000` — sitting beside the shared `format()`, never replacing it ✓. A test in Task 43 pins `Rp10.000.000` (the shared formatter's own output) and the signed form ✓. **Phase 2's private `EventController` formatter is left alone** — Phase 8 may promote it, and the orchestration records that as a Phase 8 item ✓.
- **R2 — one route per role, and the report is a query parameter.** The specification names exactly two routes for the reports (`08:28-32`, `pages/reports.md:3`): `/reports` and `/owner/reports`. So the three reports are `?report=event|vendor|budgeting` on those routes — the event detail's tab mechanism (`?tab=`, Phase 2's ruling), server-rendered, no JavaScript. The default is the first report the visitor may read, in the order Event → Vendor → Budgeting.
- **R3 — an unknown report key falls back; an unreadable one is refused.** `?report=wat` is not a report at all, so the screen renders its default (the event detail's unknown-tab rule). `?report=event` for an account without the Event read toggle is a **403**, never a silent fallback: the module is real, the visitor is refused, and hiding the refusal behind another report would let a crafted URL look like it worked.
- **R4 — a report screen never links to a report the visitor may not read.** The tabs are filtered by `moduleCapability`, which is `pages/reports.md:50-51`'s "tanpa izin modul → laporan tidak muncul di navigasi", implemented in the one place the app can implement it (the screen's own tab list — the app has no shared layout).
- **R5 — nothing new is frozen, and Phase 6 adds no migration.** See "What a snapshot report is". This phase creates no table, no column and no row except the `ekspor` rows R4's table names.
- **R6 — the variance is `sisa_live - sisa_snapshot`, signed, `--rust` when non-zero.** See "The variance column, defined once".
- **R7 — the Owner's event report reads live data, and that is not a contradiction.** `09:189` gives `Approval_Snapshot.entity_type` exactly three values — `budget`, `event_vendor`, `content`. An event is never frozen, so there is no event snapshot to read. The Owner's event report is therefore the live report, read-only, which `02:89` already grants the Owner. The screen says so in one bilingual line, so a reader does not think the snapshot is missing.
- **R8 — the Owner's vendor report is two readings on one screen.** The vendor register (names, types, contacts, status) is read **live** — a contact number does not need freezing — and the cooperation block is read from the `event_vendor` snapshots, with the textual status variance of "The variance column" above. The live relation rows are `EventVendor` (with `withTrashed()` on the vendor and the need, as Phase 3's relations resolve them); the frozen rows are the latest snapshot per relation, on or before `as_of`.
- **R9 — a line without an approved snapshot is excluded from the Owner's budgeting report, with its count stated.** See "What a snapshot report is".
- **R10 — the CSV is semicolon-delimited with a UTF-8 BOM, Indonesian headers only, one table per file.** Indonesian Excel's default list separator is `;`, so a comma-delimited file lands in one column for the reader this report is for; the BOM keeps the `Rp` and the accented characters intact. The header row is the Indonesian column name (`pages/reports.md`'s own column names) — a second English row would corrupt the data for every spreadsheet, and the English companion lives in the print view and the screen. Money is a **bare integer** (`10000000`), not `Rp10.000.000`: the cell must stay numeric for the spreadsheet to sum it. **The cost:** a parser expecting RFC 4180's comma must pass the delimiter; the file is for reading, and nothing in this project re-imports it.
- **R11 — the PDF is the browser's, produced from the print view. No Composer package.** `Cetak` opens the print view; `PDF` opens the same view carrying `?format=pdf`, which changes the heading and adds one bilingual instruction — "Simpan sebagai PDF melalui dialog cetak" / "Save as PDF from the print dialog". Why: the dependency-free route needs no package (`barryvdh/laravel-dompdf` and `spatie/laravel-pdf` both add a Composer dependency `composer.json` forbids this lane to touch), no PHP extension and no external binary; and `pages/reports.md:65-67`'s own rule is that the export is **exactly what is displayed** — which a print stylesheet satisfies by construction, where a second renderer invites a second layout that drifts. **The cost:** the file is not produced on the server, so a scheduled or emailed PDF is out of scope; no specification line asks for one.
- **R12 — the print view carries its own `@media print` style block; `resources/css/app.css` is untouched.** The block holds layout only — `@page { size: A4; margin: 15mm }`, hiding the screen chrome, keeping the hairlines and the tabular figures — and no colour outside the locked palette (`11:56-62`). The print view is a bare Blade layout with no `@vite`, so it renders even where the build is absent, which is what makes it reliable on the machine doing the printing.
- **R13 — `/owner/reports` and `/owner/audit` authorise on `Role::Owner` in the controller.** The `read-module` gate cannot express it (`User::moduleCapability()` grants the Manager, the Staff, the Owner and the Web Manager `read`), `approve` is the wrong verb, and `AppServiceProvider.php` is not this lane's to edit. The guard is one private method on each controller, answering **403** for every other role — the shape `UserPolicy` already uses.
- **R14 — the Web Manager's audit list is Phase 7's `/admin/audit`; `/owner/audit` refuses the Web Manager.** See "The permission model". Amendment A4 records it.
- **R15 — the audit screen paginates at 25, newest first, and filters on actor, entity, action and a date range.** `08:104` and `pages/owner-audit.md:19` name actor/entity/period; the brief adds the action, and `08:104`'s list is illustrative ("mis." / "e.g."), so the filter is an addition to the screen, not a change to the rule. The action select enumerates `AuditLog::ACTIONS` (all twelve, the closed list), not the nine `pages/owner-audit.md:16` happens to spell out. Ordering is `timestamp` descending, then `id` descending, so two rows in the same second still have a stable order.
- **R16 — the before/after values render as key/value rows, not raw JSON.** A `<details>` element (native HTML, no JavaScript) opening a `<dl>`: the payload's keys verbatim, scalars as text, `null` as an em dash, arrays and objects JSON-encoded. The keys are field names — the audit vocabulary's own Indonesian — and translating them would drift from the payloads the other phases write.
- **R17 — the Owner dashboard (`/owner`) is this phase's Task 47.** `concept/08-reports-audit.md:16-24` and `concept/pages/owner-overview.md` describe it, and the orchestrator assigned it to **Phase 6** on 27 Oct 2026 — it is the Owner's read-only reporting surface, and this lane already owns the reports it counts ✓. `/owner` is still a `Route::view` in `routes/web.php:37`, so Task 47 **replaces** it, never appends beside it ✓. The cards read live counts and the Owner's own screens; the dashboard writes nothing ✓.
- **R18 — one query builder per report, shared by the screen, the print view and the CSV.** `pages/reports.md:65-67`: "Isi ekspor = persis data yang sedang tampil". Two independent queries would drift the first time a filter is added; one builder per report makes the export equal the display by construction. The builders live in `app/Http/Controllers/Reports/Data/`, in this lane's own directory.
- **R19 — every filter value is lenient, and invalid input is ignored, never an error page.** A crafted `?status=wat`, `?event[]=1`, `?from=kemarin` or `?page=0` renders the report with that filter unset — the event list's precedent (`EventController::index()`, `?q[]=` handled as no search term). A filter is a view, and a view must render.
- **R20 — the report's rows paginate at 25; the summary block covers the whole filtered set, not the page.** The house's page size, and Phase 4's ruling for the budget register's trailer: a total that changed between page 1 and page 2 would be worse than none.

## Spec amendments this phase needs (for the human to ratify)

Five. Each is a consequence of the specification's own behaviour or an internal disagreement; none invents a screen.

1. **`concept/pages/reports.md:97-104` — the states block.** `Memuat` (a table skeleton) and `Error` (an alert with a retry button) describe a client-side screen; this app is server-rendered, so the loading state has no analogue (the HTML arrives complete) and a failed query is the framework's error page, not an inline alert. Propose replacing those two bullets with one sentence: "Karena halaman dirender di server, tidak ada status memuat; kegagalan mengambil data ditangani halaman galat aplikasi." / "The page is server-rendered, so there is no loading state; a failed query is handled by the application's error page." The **empty** state stays exactly as written and is implemented in both languages, with the unfiltered-empty case ("Belum ada data.") added beside it.
2. **`concept/pages/reports.md:63-67` and `concept/08-reports-audit.md:28-34` — the PDF.** Add one sentence: "PDF dihasilkan dari tampilan cetak melalui dialog cetak peramban (Simpan sebagai PDF); server tidak membuat berkas." / "The PDF comes from the print view through the browser's print dialog (Save as PDF); the server produces no file." Without it, "PDF (Owner)" reads as a server-generated attachment.
3. **`concept/pages/reports.md:63-67` — the vendor report's two CSV targets.** A CSV holds one table, and the vendor report holds two (the register and the vendor↔event relations, `:31-36`). Add: "Laporan Vendor mengekspor dua berkas CSV — pendaftaran vendor dan relasinya — karena satu berkas CSV hanya memuat satu tabel." / "The Vendor report exports two CSV files — the vendor register and its relations — because one CSV file holds one table."
4. **`concept/02-roles-permissions.md:90` — the Web Manager's audit read.** Add to the `Laporan snapshot & audit log` row, or beneath it: "Web Manager membaca audit log (tanpa tulis) melalui `/admin/audit`; `/owner/audit` hanya untuk Owner." / "The Web Manager reads the audit log (no write) through `/admin/audit`; `/owner/audit` is the Owner's." This settles `08:7` against `02:90` without changing either role's authority.
5. **`concept/09-data-model.md:184-204` — `data_frozen` is self-describing.** Add one sentence after the field table: "`data_frozen` menyertakan nama dan id entitas yang dibekukan, sehingga laporan Owner tidak bergantung pada baris yang masih hidup." / "`data_frozen` carries the names and ids of the frozen entities, so the Owner's report does not depend on a row still being live." Phase 3's `event_vendor` payloads already do this, and Phase 4's budget payload carries `id_budget`, `id_event`, `nama_event` and `tanggal_event` beside the money (the orchestrator's ruling, 27 Oct 2026) ✓ — so the reports need no live join ✓.

## The seam with Phase 3 and Phase 4

Phase 6 consumes, by name, and creates none of them. The implementer must **read the class as it landed** before calling it; where a name below differs from the code, the code wins and the brief's intent stands.

| Consumed | Owner | What Phase 6 needs from it |
|---|---|---|
| `App\Models\Vendor`, `App\Models\EventVendor`, `App\Enums\VendorStatus`, `App\Enums\EventVendorStatus` | Phase 3 | the register's rows and the relation's status, `tone()` and `label()` |
| `App\Models\ApprovalSnapshot` | Phase 3 | `entity_type`, `entity_id`, `data_frozen` (array cast), `approved_at`, `approved_by` |
| `App\Models\BudgetEvent`, `App\Models\Pengeluaran`, `App\Enums\BudgetEventStatus`, `App\Enums\BudgetLimitStatus` | Phase 4 | the budgeting report's rows and its two chips |
| `BudgetEvent::realisasi()` | Phase 4 | the live spending of one line (the sum of its live expenses) |
| `App\Budget\BudgetSummary` | Phase 4 | the aggregates and the percentage/limit arithmetic for the live side |

**Two cross-lane requests, to the orchestrator** (they are Phase 3's and Phase 4's files, not this lane's):

1. **CLOSED — Phase 4's budget snapshot freezes the event.** The orchestrator's ruling (27 Oct 2026) fixes the frozen keys to `id_budget, id_event, nama_event, tanggal_event, nama_anggaran, kategori_biaya, anggaran, realisasi, sisa, status_batas` ✓ — the ids **and** the names, exactly what amendment A5 asks for. **The Owner's budgeting report therefore reads the event from the payload**, with no live join, and this lane needs no change ✓.
2. **`App\Budget\BudgetSummary` should expose its percentage and limit arithmetic for arbitrary figures** — a static `tenths(int $anggaran, int $realisasi): ?int`, a static `statusBatas(int $anggaran, int $realisasi): BudgetLimitStatus`, and the percentage formatter — so the frozen side computes its percentage with the same code as the live side instead of a second formula. If it does not, Phase 6 adds `Reports\Data\Figures` with those three formulas **plus a parity test** pinning its output to `BudgetSummary`'s own numbers, so the two cannot silently diverge.

## Tasks

Each task is implemented by its own implementer, reviewed by a fresh reviewer, and committed separately. The order is sequential — Tasks 45 and 46 consume Task 43's and 44's builders, and Task 47 consumes the counts those builders already read. Task numbers 43–47 are reserved by the orchestrator's Ruling 3.

### Task 43 — The operational reports (live data)

- The three report builders under `app/Http/Controllers/Reports/Data/`: `ReportRegistry` (the key → builder + bilingual title map), `ReportFilters` (the lenient, server-side filter value object), `EventReport`, `VendorReport`, `BudgetingReport`, and `Rupiah` — which carries **only** the signed variant the variance column needs (`signed(int $amount): string` → `+Rp1.500.000` / `-Rp1.500.000`); the project-wide `format()` is **Phase 4's `App\Support\Rupiah`**, which this phase consumes (R1) ✓.
- `GET /reports?report=event|vendor|budgeting` — `read-module` on the report's module; the tabs filtered by capability; the default report is the first readable one; an unreadable `?report=` is 403; an unknown one is the default.
- **The event report:** ID, nama, tanggal, lokasi, status; filters `status`, `from`, `to`; the summary counting events per status.
- **The vendor report:** the register (ID, nama, jenis, alamat, kontak, status) with filters `jenis`, `status_vendor`, `event`; and the relation block (vendor, jenis, event, kebutuhan, status) with its own `relasi_page`.
- **The budgeting report:** event, kategori biaya, anggaran, realisasi, sisa, persentase, status batas; filters `event`, `kategori`; the trailer (total anggaran, total realisasi, total sisa, percentage, limit status) over the whole filtered set, with the double rule above the total and the rejected lines shown but outside the totals.
- The bilingual `COPY`-shaped copy for the screen's labels — Indonesian first, English beneath — from one map per unit.
- 25-row pagination with the query string carried; the three empty states (unfiltered-empty, filtered-empty with `pages/reports.md:99-100`'s own sentence, out-of-range page).
- **The tests:** `ReportAccessTest`, `EventReportTest`, `VendorReportTest`, `BudgetingReportTest` — named in the brief.

### Task 44 — The Owner's snapshot reports and the variance column

- The frozen-side builders: `OwnerBudgetReport` (the latest snapshot per budget line, `as_of`-aware, with the `selisih` column and the deactivation marker) and `OwnerVendorReport` (the frozen cooperation block with its textual status variance).
- `GET /owner/reports?report=event|vendor|budgeting&as_of=Y-m-d` — `Role::Owner`; the event report read live (Ruling R7) with the bilingual line saying so; the vendor report as two readings (R8); the budgeting report as the frozen figures plus the variance.
- The bilingual line stating how many lines were excluded for having no approved snapshot (R9).
- `resources/views/reports/owner.blade.php` and the three frozen-side table partials.
- **The tests:** `OwnerReportTest` — the snapshot is read not written, the variance's sign and colour, the exclusion count, `as_of`, a deactivated line, the Owner-only guard on every role.

### Task 45 — The exports: print, CSV, and the Owner's PDF

- `GET /reports/print`, `GET /owner/reports/print` (with `?format=pdf`) — the print view, one bare layout, its own `@media print` block, the applied filters rendered as text and the total block. **Print and CSV render the whole filtered set, not one page** (`page`/`relasi_page` are ignored): the screen's pagination is navigation, and its total block already covers that set.
- `GET /reports/export.csv`, `GET /owner/reports/export.csv` — `response()->streamDownload()` with `fputcsv` to `php://output`, semicolon-delimited, UTF-8 BOM, Indonesian headers, bare integer money, one table per file (the vendor report's `?section=vendors|relations`).
- The `ekspor` audit row, written before the stream, with the entity and payload the vocabulary table fixes.
- The export buttons on each screen and in the print view's chrome — three caps text buttons (`Cetak` / `CSV` / `PDF` for the Owner; `Cetak` / `CSV` for the others), never an icon menu, plus the vendor report's second CSV.
- **The tests:** `ReportExportTest` — the CSV's delimiter, BOM, header, row count and figures; the export equals the screen for the same filters; the print view renders the same rows; the PDF flag changes the heading and the instruction; the `ekspor` row's entity and payload; a role without the module read is refused on both export routes; the CSV of the specification's worked example reproduces 10.000.000 / 8.500.000 / 1.500.000 / 85.

### Task 46 — The audit log's filtered view, and the phase's closing sweep

- `GET /owner/audit` — `Role::Owner`; the columns `pages/owner-audit.md:14-19` names (waktu, aktor with role, aksi, entitas + id, nilai sebelum, nilai sesudah); the filters actor / entity / action / date range; 25 rows, newest first; the payload as `<details>` + `<dl>` (R16); no edit or delete control, and no POST route.
- The empty states (an empty log; a filter that matches nothing).
- **The closing sweep:** every link every Phase 6 screen renders resolves — `/reports` in each of its three reports, `/owner/reports` in each, both print views, `/owner/audit` — crawled as the Manager, as the Owner and as a Staff account holding one module.
- **The tests:** `AuditLogViewTest`, `ReportsLinkTest`.

## Constraints that bind every task

- **The link rule.** A Blade view can only call `route()` for a route that exists — an unregistered name raises `RouteNotFoundException` and the screen 500s. Phase 6's routes land in one group at the end of `routes/web.php` in **Task 43** (the three `/reports` routes) and are extended by Task 45 (the print and CSV routes) and Task 46 (the audit route) — and **each screen's links appear with the task that creates their route**: Task 43 renders the tabs, the filter forms, the tables and the pagination, and **no export button** and **no audit link**; Task 44 adds the Owner's screen with its tabs and tables; Task 45 adds **Cetak** / **CSV** / **PDF** and the print view's chrome; Task 46 adds `/owner/audit` and runs the final crawl. No placeholder button, no disabled control, no `#` href, no route-existence sniffing.
- **The bilingual copy.** Every string the reader sees is Indonesian first with its English line beneath, from **one `COPY` map per unit** with `id` and `en` keys — a plain PHP array in the controller or the builder, keyed by a stable rule key, exactly as the house does it. **A view never compares a message string**; it renders the Indonesian label and the resolved English companion.
- **The locked visual direction** (`concept/11-ui-visual-direction.md:255-279`): `--ivory` ground; no shadows, no gradients; 11 px caps table headers with 12–14 px cells and horizontal hairlines only; figures right-aligned and `tabular-nums`; percentages to one decimal (whole values drop it — `85%`, the specification's own figure); summary cards as a large figure over a caps label separated by rules; status as a hairline chip that always carries text, `--forest` for approved, `--rust` for rejected/over-limit; the budget trailer's double rule above the total; palette tokens only (`:56-62`), never a colour outside `resources/css/app.css:9-20`; `--ink-70` only for text ≥ 16 px.
- **No write to business data.** A report route is a `GET` that reads; the only row Phase 6 writes is the `ekspor` audit row of a CSV export. No report route may create, update, delete or deactivate anything, and no route may call `DB::transaction()` to mutate.
- **Fail closed** — every route authorises server-side before it reads anything; the UI hiding a tab is never the authority.
- **Money is an integer** — no float in a filter, a payload, a CSV cell or a cast; a percentage is integer tenths of a percent until it is formatted.
- **No migration, no model, no enum, no factory** — this lane adds none. If a task believes it needs one, it stops and reports.
- **Stage only the files you touch.** `git add <file>…`, never `git add -A`, never `git add .` — `.opencode/seed.md`, `.opencode/plans/…` and `.superpowers/…` are the controller's.
- **Do not touch** `concept/`, `app/Enums/Module.php`, `app/Models/AuditLog.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`, `phpunit.xml`, `composer.json`, `package.json`, and no event, vendor, budget, media or content file.
- **Never** print, echo, log or commit a password (plaintext or hashed) or a TOTP secret.
- **The lane's gate** — `DB_DATABASE=test_p6 php artisan test` green and `./vendor/bin/pint --test` clean before a task is reviewable. Never run the suite against `tendaroder_testing`.

## Review Focus

The five ways this phase can go wrong, most likely to be hit by a reader first:

1. **The Owner is shown a live figure inside a report that claims to be frozen** — or a snapshot is created at report time, or the snapshot is silently rewritten. Pinned by `OwnerReportTest`'s "the report reads the snapshot and writes nothing" and "the report does not move when the live line changes after approval".
2. **The variance lies about its sign or its base** — computed from `anggaran` instead of `sisa`, rendered unsigned, or rendered `--rust` at zero. Pinned by `OwnerReportTest`'s variance tests, including the negative and the zero case, and the deactivated-line `—`.
3. **The export does not equal the screen** — a CSV with a different filter, a different row count or a different total, or an unescaped `;` in a vendor name splitting a row. Pinned by `ReportExportTest`'s "the export equals the screen" and its quoting test.
4. **A report is readable by someone the matrix refuses** — a Client, a Staff without the module, a Web Manager at `/owner/reports`, anyone but the Owner at `/owner/audit`. Pinned by `ReportAccessTest` and `AuditLogViewTest`'s role sweep.
5. **The audit screen becomes a mutation surface** — an edit or delete control, a POST route, or a filter that writes. Pinned by `AuditLogViewTest`'s "the screen has no write route" and "the log's rows are unchanged after every filter combination".

## Self-review of this plan

- **Spec coverage:** Phase 6's four bullets (`10:83-93`) — the read-only live reports for Staff per permission and the Manager (Task 43); the snapshot reports with the variance column for the Owner (Task 44); print/CSV for every role and PDF for the Owner (Task 45); the append-only audit log with its filtered view (Task 46). Every line of `concept/08-reports-audit.md:26-115` and `concept/pages/reports.md` is implemented or explicitly excluded with its reason; `concept/pages/owner-audit.md` in full; `concept/pages/owner-overview.md` is excluded by Ruling R17 with its owner named. Every requirement in those files is implemented or explicitly deferred — none is unimplemented and unassigned.
- **Step scan:** each task names its files, its routes, its filters with their exact parameter names and their lenient behaviour, its columns, its empty states, its audit rows and its named tests; no task says "add appropriate validation" or "handle edge cases"; no task decides nothing.
- **Type consistency:** `ReportRegistry`, `ReportFilters` and the three builders are introduced in Task 43 and consumed by Tasks 44–46; the money formatter is **Phase 4's `App\Support\Rupiah`**, consumed here, and this lane's `Reports\Data\Rupiah` adds only `signed()` ✓; the route names used by a later view are created by an earlier task (`reports.index` in 43, `reports.print` / `reports.export.csv` in 45, `owner.audit.index` in 46, `owner.dashboard` in 47); `OwnerBudgetReport` is introduced in 44 and exported in 45; nothing consumes what a later task produces.
- **Review Focus:** all five classes have a named test in a named file.
- **Proportion:** four tasks across the live reports, the frozen reports, the exports and the audit screen — each independently testable, each a coherent screen family. The plan is longer than the Phase 2 plan because the specification for this phase is longer (115 + 104 + 27 lines against Phase 2's 83 + 44), not because it transcribes code: no task contains an implementation body.

## What this plan could not resolve from the spec (reported, not guessed)

- **The Owner dashboard is unbuilt and unowned.** `08:16-24` and `pages/owner-overview.md` describe it; no phase's bullets claim it and the app still serves `Route::view('/owner', 'landing')`. Ruling R17 defers it with a reason; the orchestrator should assign it (Phase 8, or a cross-lane navigation task) rather than let it fall between phases.
- **`05:78` / `pages/reports.md:54` "no write action" against an audited export.** The `ekspor` row is a write to `audit_logs`, not to business data, and `09:153` lists `ekspor` as an action the log records — so the two are compatible. Recorded because a reviewer will ask.
- **The audit log has no export in this phase.** `02:90`'s "👁 + ekspor" sits on the row that names both the snapshot reports and the audit log; `08:28-32`'s export table has no audit row, and `pages/owner-audit.md` names no export. The conservative reading is taken (no export), because an exported copy of the immutable record is editable outside it. If the human wants one, it is one route and one CSV in Task 45's shape.
- **`pages/reports.md:74`'s "one decimal" against `07:112`'s `85%`.** Both are implemented by one formatter: a whole value drops the fraction (`85%`, the specification's worked figure) and a fractional one keeps one decimal with the Indonesian comma (`85,3%`). If the human wants `85,0%` everywhere, that is one line in `BudgetSummary`'s formatter.
- **Phase 4's snapshot payload carries the event.** Cross-lane request 1 above, **closed** by the orchestrator's ruling (27 Oct 2026): the frozen keys are `id_budget, id_event, nama_event, tanggal_event, nama_anggaran, kategori_biaya, anggaran, realisasi, sisa, status_batas` ✓, so the Owner's report reads the event from the payload and never through a live join ✓.
- **One money formatter, and two percentage formulas.** The formatter is settled — `App\Support\Rupiah`, Phase 4's, consumed here (R1) ✓. The percentage arithmetic is still two formulas until cross-lane request 2 lands; both are pinned by tests (`Rp10.000.000`, `85`) and both are named here rather than hidden ✓.
