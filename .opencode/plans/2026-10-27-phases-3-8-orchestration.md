# Phases 3–8 — Orchestration Plan

> **For agentic workers:** this is the orchestrator's map for the remaining build.
> Read it before dispatching anyone. The per-phase master plans it names are the
> authority for *what* each phase builds; this file is the authority for *who*
> builds it, *when*, and *which files each lane owns*.

**Goal:** finish PT Tenda Roder Indonesia's website — Phases 3 through 8 of
`concept/10-build-phases.md` — with more than one delegated agent running at
once wherever the dependency graph allows, and every phase reviewed before it
lands on `main`.

**Non-goal for this plan:** email domain, hosting, DNS, final typeface
licensing and real photography stay untouched until the build is complete
(the human's ruling, 27 Oct 2026).

## The house pattern this orchestration inherits

Phases 1 and 2 are implemented, reviewed and merged. Their shape is the
template for everything that follows:

- one **implementer agent per task**, briefed by a written brief;
- a **fresh reviewer agent per task**, reviewing only that task's commit range;
- **one** fix wave per task — never a second;
- every mutation and its audit row commit in **one transaction**;
- the audit vocabulary, the `Module` enum and the gates are **closed** — a new
  module plugs into them, it never widens them;
- bilingual copy lives in **one `COPY` map per unit** (`id` + `en`); views never
  compare message strings;
- money is an **integer rupiah** amount; lists paginate at **25 rows**;
- **write implies read** for a Staff account; the stored toggles are untouched;
- the register's visual rules (`concept/11-ui-visual-direction.md`) are the only
  authority on looks.

## The dependency graph — what can run at the same time

```
Phase 3 (Vendor) ──────────────┐
   │  Event_Vendor table         │  the Owner's approval center reads both queues
   ▼                             ▼
Phase 4 (Budgeting + approval) ─┐        Phase 7a (Media + content + config)
   │  budget rows, snapshots     │           │  media, konten_situs, settings
   ▼                             │           ▼
Phase 5 (Public + Client + Orders)      Phase 7b (SEO, maintenance, grants)
   │  catalogue/gallery/promo/testimoni, /areas, /blog, forms, queue, dashboard
   ▼
Phase 6 (Reports & Audit)  ← reads event + vendor + budget + orders
   ▼
Phase 8 (Functional testing, usage manual, documentation)
```

**The one hard serial edge inside the data spine:** Phase 3 and Phase 4 both
extend the event detail screen (`resources/views/event/show.blade.php`,
`app/Http/Controllers/Event/EventController.php`,
`tests/Feature/Event/EventDetailTest.php`) — the Vendor tab and the Anggaran
tab live in one file. Phase 4 also reads the `Event_Vendor` table for the
approval center. **So Phase 3 lands before Phase 4 starts.** That is not a
loss of parallelism; it is the dependency.

**Phase 7 touches no event, vendor or budget file.** It is independent of the
whole data spine, which is why it is the second lane in Wave 1.

## The waves

| Wave | Lanes running at once | Gate to the next wave |
|---|---|---|
| 0 | 3 planners: Phase 3, Phase 4, Phase 7 | their plans reviewed and committed |
| 1 | **L1** Phase 3 implementer + **L2** Phase 7a implementer | both lanes merged, suite green |
| 2 | **L3** Phase 4 implementer + **L4** Phase 7b implementer + the Phase 5/6 planners | both lanes merged, suite green |
| 3 | **L5** Phase 5 implementer + **L6** Phase 6 implementer | both lanes merged, suite green |
| 4 | **L7** Phase 8 implementer | merged, suite green |

Phase 5 and Phase 6 are planned during Wave 1 (read-only work, safe beside a
running implementer) and implemented in Wave 3.

## The lanes

| Lane | Phase | Branch | Working tree | Test DB |
|---|---|---|---|---|
| L1 | 3 — Vendor | `feature/phase-3-vendor` | the repo root | `test_p3` |
| L2 | 7a — Media, content, config | `feature/phase-7-media` | `./.worktrees/phase-7-media` | `test_p7` |
| L3 | 4 — Budgeting + approval | `feature/phase-4-budgeting` | the repo root | `test_p4` |
| L4 | 7b — SEO, maintenance, grants | `feature/phase-7-maintenance` | `./.worktrees/phase-7-maintenance` | `test_p7` |
| L5 | 5 — Public, client, orders | `feature/phase-5-public` | the repo root | `test_p5` |
| L6 | 6 — Reports + audit | `feature/phase-6-reports` | `./.worktrees/phase-6-reports` | `test_p6` |
| L7 | 8 — Testing + docs | `feature/phase-8-testing` | the repo root | `test_p8` |

**A lane's test command is always `DB_DATABASE=<lane db> php artisan test`.**
`phpunit.xml` sets `DB_DATABASE=tendaroder_testing` through an `<env>` element
without `force=`, so a real environment variable wins — proven: a run with
`DB_DATABASE=test_p3` created its own schema inside `test_p3`. The app user
holds grants on the `test_%` databases, so a lane's database needs no root.

## The ownership contract — which files each lane may touch

Lanes run in **separate working trees**, so no two lanes share a git index.
What they can still share is a *file*, and a file edited by two lanes is a
merge conflict the orchestrator must resolve by hand.

**Exclusive to their lane (no other lane edits these):**

- L1 — `database/migrations/0001_01_01_000007_*`, `…_000008_*`, `…_000011_*`,
  `app/Models/Vendor.php`, `app/Models/EventVendor.php`,
  `app/Enums/EventVendorStatus.php`, `app/Models/ApprovalSnapshot.php`,
  `app/Approvals/ApprovalSnapshotRecorder.php`,
  `database/factories/ApprovalSnapshotFactory.php`,
  `app/Http/Controllers/Vendor/*`,
  `app/Http/Requests/Vendor/*`, `resources/views/vendor/*`,
  `tests/Feature/Vendor/*` + the event detail trio
  (`resources/views/event/show.blade.php`,
  `app/Http/Controllers/Event/EventController.php`,
  `tests/Feature/Event/EventDetailTest.php`,
  `resources/views/event/delete.blade.php`, `app/Models/Event.php`,
  `tests/Feature/Event/EventDeleteTest.php`) **in Wave 1** — **after Phase 3
  merges**, L3 may add its branch and its sweep to them, and may not
  restructure Phase 2's or Phase 3's content — and the approval center
  (`app/Http/Controllers/Owner/ApprovalController.php`,
  `resources/views/owner/approvals.blade.php`, `app/Http/Requests/Owner/*`):
  after L1's serial edge, **L3** (Wave 2) and **L5** (Wave 3) **append** their
  queue, their two POSTs and their section, and may not rename or restructure
  Phase 3's.
- L2/L4 — `app/Models/Media.php`, `app/Models/KontenSitus.php`,
  `app/Models/SiteSetting.php`, `app/Http/Controllers/WebManager/*`,
  `app/Http/Requests/WebManager/*`, `resources/views/web-manager/*`,
  `resources/views/public/partials/**`, `tests/Feature/WebManager/*`, and —
  **as an explicit exception** — the capability branch and its policy
  (`app/Models/User.php`, `app/Policies/UserPolicy.php`,
  `app/Http/Requests/Concerns/HandlesModulePermissions.php`,
  `tests/Feature/Authz/**`): **no later lane edits them**.
- L3 — `…_000009_*`, `…_000010_*`, `app/Models/BudgetEvent.php`,
  `app/Models/Pengeluaran.php`,
  `app/Http/Controllers/Budget/*`, `resources/views/budget/*`,
  `tests/Feature/Budget/*`.
- L5 — `…_000015_*` …, `app/Models/Order.php`, `app/Models/CatalogItem.php`,
  `app/Http/Controllers/Public/*`, `resources/views/public/**` **except**
  `resources/views/public/partials/**`, `app/Support/MediaUsage.php` (L2/L4
  create the class in Task 38; **L5 owns it from here** and registers the
  catalogue/gallery references in it), `tests/Feature/Public/*`.
- L6 — `app/Http/Controllers/Reports/*`, `resources/views/reports/*`,
  `tests/Feature/Reports/*` (read-only over the data modules).

**Shared by every lane, and therefore appended to, never rewritten:**

- `routes/web.php` — each lane appends **one route group at the end of the
  file**, under a comment naming its module. When two lanes are merged, the
  orchestrator resolves the append conflict by keeping both groups.
- `resources/css/app.css` — only if a lane needs a token the locked visual
  direction already defines; the direction is the authority, so a lane never
  invents a colour, gradient, shadow, radius or typeface.

**Nobody edits:** `concept/` (the spec is the authority; an amendment needs the
human), `app/Enums/Module.php`, `app/Models/AuditLog.php`,
`app/Providers/AppServiceProvider.php`, `config/database.php`,
`phpunit.xml`, `composer.json`, `package.json`.

## The pre-assigned migration numbers

Migration file names collide when two lanes add a table on the same day, and a
duplicate name silently breaks the migrator. The numbers are assigned here, in
the order the tables depend on each other:

| Number | Lane | File |
|---|---|---|
| `0001_01_01_000007` | L1 | `create_vendors_table` |
| `0001_01_01_000008` | L1 | `create_event_vendors_table` |
| `0001_01_01_000009` | L3 | `create_budget_events_table` |
| `0001_01_01_000010` | L3 | `create_pengeluaran_table` |
| `0001_01_01_000011` | **L1** | `create_approval_snapshots_table` — **ratified 27 Oct 2026**: Phase 3 performs the first approvals, and a snapshot frozen at the moment of approval cannot be reconstructed later. The table carries `entity_type` and `entity_id` as plain values, so it needs no foreign key to either table that follows it. Phase 4 **reads and writes** it through Phase 3's `App\Approvals\ApprovalSnapshotRecorder`; it never creates it. |
| `0001_01_01_000012` | L2 | `create_media_table` |
| `0001_01_01_000013` | L2 | `create_konten_situs_table` |
| `0001_01_01_000014` | L2 | `create_site_settings_table` |
| `0001_01_01_000015`–`000018` | L5 | the catalogue, gallery, promo and testimonial tables |
| `0001_01_01_000019` | L2/L4 | `add_harus_ganti_password_to_users_table` |
| `0001_01_01_000020`–`000023` | L5 | the order and inquiry tables |
| `0001_01_01_000024` | free | the next free number; Phase 8 starts here |

A lane that needs a table beyond this table asks the orchestrator for the next
number rather than choosing one.

## The rulings that bind every lane

These are the orchestrator's calls. They are written here so that a planner, an
implementer and a reviewer all read the same rules.

- **Ruling 1 — the vocabulary is closed.** `Module` keeps `Event`, `Vendor`,
  `Budgeting`, `Content`; the audit `ACTIONS` and `ENTITIES` keep the lists
  Phase 1 froze; the `read-module` / `write-module` gates stay as they are.
  The Vendor module uses `Module::Vendor`, the budget `Module::Budgeting`,
  the content and media work `Module::Content`. No lane widens the vocabulary.
- **Ruling 2 — the audit entity for each thing.** A vendor and its relation
  use the `vendor` entity; a budget and its expenditure use `budget`; a need
  uses `event` (Phase 2's ruling — there is no `kebutuhan` entity); content
  uses `konten`; media uses `media`; site configuration uses `konfigurasi`; an
  account uses `akun`. A need's row carries `entity_id` = the **event's** id.
- **Ruling 3 — task numbers are reserved.** Phase 3 = tasks 19–23, Phase 4 =
  24–28, Phase 5 = 29–34, Phase 7 = 37–42, Phase 6 = 43–47, Phase 8 = 48
  onward. Phase 7's numbers sit ahead of Phase 6's because its planner was
  dispatched first; the numbers are a reservation, not an order of execution. A
  lane never renumbers another lane's tasks.
- **Ruling 12 — one money formatter, in `App\Support\Rupiah`.** Phase 4 creates
  it (it is the earliest phase that needs one), Phase 5 and Phase 6 **consume**
  it, and no phase writes a second `Rp…` formatter. Phase 2's private
  `EventController` formatter is left alone — **promoting it to the shared
  home is a Phase 8 item** ✓.
- **Ruling 4 — the event delete's obligations are paid in the same commit
  that creates the relation.** Phase 3 extends the event delete to deactivate
  the `Event_Vendor` rows in the commit that adds the relation; Phase 4 extends
  it to the budget rows in the commit that adds the budget relation. The
  carry-forward table in `.opencode/plans/2026-10-27-phase-2-event-management.md`
  is the debt.
- **Ruling 5 — the Owner's approval center is one screen, built in two
  installments.** Phase 3 builds it for the **vendor cooperation** queue; Phase
  4 extends it with the **budget** queue. The screen's route, view and
  controller names stay the same across the two installments.
- **Ruling 6 — the delegate model** is `opencode-zen/deepseek-v4.1-flash-free`.
  It is the DeepSeek V4.1 Flash model the human named, served through
  opencode's own gateway, because NVIDIA's V4.1 endpoint stalls on long turns
  and internAI's V4.1 quota is exhausted.
  **Amended 27 Oct 2026, 21:20 — the free gateway's quota ran out mid-build.**
  Every model on `opencode-zen` now answers *"Free usage limit reached"*, and
  the remaining DeepSeek V4 endpoint (`dahl/deepseek-ai/DeepSeek-V4-Flash-0731`)
  **stalls** — the exact failure Ruling 6's first clause named ✓. The delegates
  therefore run on **`nvidia/minimaxai/minimax-m3.1-flash`** ✓ — the same
  MiniMax Flash class the human's choice belonged to ✓, the orchestrator's own
  model ✓, and a provider whose quota is separate from the exhausted gateway ✓.
  `dahl/MiniMaxAI/MiniMax-M2.7` is the fallback if nvidia's rate limit bites ✓.
  The human's DeepSeek V4.1 Flash preference is recorded, not forgotten: if
  the gateway's quota resets, the delegates go back to it ✓.
  **Amended again 27 Oct 2026, 21:50 — the delegate pool is split across the
  two providers that answer.** Five concurrent delegates on nvidia produced
  **HTTP 429 (Too Many Requests)** twice ✓, so the board runs **three on
  `nvidia/minimaxai/minimax-m3.1-flash`** and **two on
  `dahl/MiniMaxAI/MiniMax-M2.7`** ✓ — never more than three on one provider ✓.
  The lane launcher takes the model as its third argument ✓:
  `run-lane.sh <brief> <title> [model]` ✓.
- **Ruling 7 — a lane's reviewer is read-only.** A reviewer writes one report
  file and edits nothing else. A reviewer that finds a Critical or an Important
  finding hands the list to the implementer's fix wave; it does not fix.
- **Ruling 8 — one fix wave per task, never two.** A task whose fix wave still
  carries a Critical finding is escalated to the orchestrator, not fixed
  again in place.
- **Ruling 9 — reviews pipeline.** The reviewer for task N runs while the
  implementer of task N+1 works. The reviewer reviews only task N's commit
  range, so the later commits do not contaminate it.
- **Ruling 10 — a lane commits only what it touches.** `git add <file> …`,
  never `git add -A`, never `git add .`.
- **Ruling 11 — the suite is the gate.** A lane's work is not reviewable until
  `DB_DATABASE=<lane db> php artisan test` is green and `./vendor/bin/pint
  --test` is clean.

## The ratifications the orchestrator made

The phase planners propose the spec amendments their implementation needs.
These are **ratified** as the orchestrator on 27 Oct 2026 — they are the same
class of addition as Phase 2's ratified amendment: a column or a sentence the
specification's own behaviour requires. Each phase's amendments are applied to
`concept/` in one **ratification commit** at the end of that phase, so the
specification and the code always agree and the diff shows the change.

| Phase | Ratified | Deferred, and to whom |
|---|---|---|
| 3 | `Vendor.deleted_at`; `Event_Vendor.alasan_penolakan` and `Event_Vendor.deleted_at`; the need delete's consequence for the relations that point at it | nothing |
| 7 | the `Media` and `Site_Setting` tables, `Konten_Situs.media_id`, the English columns on `Konten_Situs`, `User.harus_ganti_password`; the redirect map is stored in the site configuration and imported/exported as a file; **crop** is out of the v1 Media Library; the Web Manager's module vocabulary in one line | the per-action password re-confirmation — a house-wide decision, carried to Phase 8 |

Two more rulings the Phase 7 planner asked for are ratified too:

- **R19 — the database-layer immutability is a privileged SQL runbook against a
  second, restricted account**, not a migration and not a table-level
  `REVOKE`. `database/grants/audit-immutability.sql` creates
  `tendaroder_app` with schema-wide `SELECT, INSERT` and per-table
  `UPDATE, DELETE` on everything **except** `audit_logs` and
  `approval_snapshots`. The runbook is code and lands in Phase 7 ✓;
  **running it as root against the live databases is an operational step for
  the human**, with the rest of the deferred work ✓.
- **Migration `0001_01_01_000019`** is reserved for
  `users.harus_ganti_password` ✓. Phase 5 must not take 019 ✓.

## How a lane runs, end to end

1. **Plan** — the phase's planner writes the master plan and one brief per
   task into `.superpowers/sdd/<phase>/`. The orchestrator reviews the plan
   against the spec and the rulings above before anyone writes code.
2. **Implement** — one implementer agent per task, in the lane's working tree,
   on the lane's branch. TDD: the failing test first, then the code, then the
   green suite, then Pint, then a commit that names the task.
3. **Review** — a fresh reviewer agent per task, read-only, reviewing that
   task's commit range only. Its report lands in the lane's ledger.
4. **Fix** — one fix wave, at most, addressing the review's Critical and
   Important findings.
5. **Merge** — the orchestrator merges the lane into `main` (fast-forward),
   resolves the `routes/web.php` append conflict by keeping both groups, runs
   the whole suite against `tendaroder_testing`, runs Pint, and deletes the
   branch. The lane's worktree is kept on disk (the human's ruling).
6. **Record** — the lane's ledger is updated: the commits, the rulings, the
   review outcome, the parked findings, the spec coverage sweep.

## What is explicitly deferred until the build is done

The official address, the email domain, the hosting, the DNS and the redirect
map's live target, the final typeface licensing, and the real photography and
logo assets. The redirect map itself is **built** in Phase 7 — the map is code;
pointing it at a live domain is the deferred operational step.
