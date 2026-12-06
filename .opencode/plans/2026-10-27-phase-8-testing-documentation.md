# Phase 8 — Testing & Documentation — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/`, written from this plan.

**Goal:** Deliver Phase 8 of the specification — the functional test matrix derived from `Report.md`'s testing table, the program usage manual, and the final documentation gap-fill.

**Spec:** `concept/10-build-phases.md:115-123` (Phase 8 bullets); `Report.md:1983-1997` (the testing table); `concept/01-overview.md`, `concept/02-roles-permissions.md`, `concept/03-account-system.md` (the roles and screens); `concept/08-reports-audit.md` (reports and audit); `concept/11-ui-visual-direction.md` (the locked visual direction); `README.md` (existing docs).

## Scope

**In scope:** the functional test matrix from `Report.md:1983-1997`, the program usage manual in the existing docs' home, and the final documentation gap-fill.

**Out of scope (deliberately):** any new feature; any change to `concept/`; any change to `app/Enums/Module.php`, `app/Models/AuditLog.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`, `phpunit.xml`, `composer.json`, `package.json`.

## The permission model

Phase 8 adds no new permissions. The permission model is inherited from Phases 1–7 and is documented in `concept/02-roles-permissions.md:78-91`.

| Role | Access model |
|---|---|
| Guest | public screens only; no mutations |
| Client | own bookings + own budget summary; no operational modules |
| Staff | per sub-class toggles (`read-module` / `write-module` gates) |
| Manager | full operational CRUD; read-only on Owner account |
| Owner | read-only on all operational data; approval authority; exports |
| Web Manager | platform maintenance; operational data read-only; audit log read-only |

## The audit vocabulary is closed

Phase 8 adds no new entities, actions or audit vocabulary. The closed vocabulary is `event/vendor/budget/konten/media/akun/konfigurasi` per `concept/08-reports-audit.md:95-99`.

## Rulings

- **Ruling: the test matrix maps the Report.md table, not the spec.** The brief is `Report.md:1983-1997`'s ten-row table. Each row names a screen, a role, an expected result and a test that proves it. Where the test already exists and passes, the matrix records it. Where it does not, the implementer writes it.
- **Ruling: every test lands in the same file the other tests of its module live.** `tests/Feature/Event/EventFormTest.php` holds Event form tests; `tests/Feature/Budget/` holds Budget tests. The matrix names the file; the implementer creates it if the file does not yet exist.
- **Ruling: the usage manual is written in the existing documentation's language.** `README.md` is English. The manual is English. Bilingual UI copy in the app stays bilingual (Indonesian first, English below or parallel) per the spec. The manual is the project's own voice and is not a UI string.
- **Ruling: the manual lives in the existing docs' home.** The deliverable is `README.md` expanded with a usage manual section, not a parallel documentation tree in `docs/` or elsewhere. If there is no appropriate section, a new one is added to `README.md` itself.
- **Ruling: Task 50's gap-fill targets the documentation, not the code.** Every link resolves, every screen's copy is bilingual, the documented flow matches the built flow, and the docs describe what the code actually does. Where the code and the docs disagree, the code wins — but a discrepancy is a finding to report, not a code change to make.

## Spec amendments this phase needs (for the human to ratify)

Phase 8 finds no spec amendments. The documentation gap-fill is corrections to the documentation only.

## Tasks

Each task is implemented by its own implementer, reviewed, and committed separately. Tasks 48 and 49 may run in parallel; Task 50 runs after both.

### Task 48 — The functional test matrix

Turn `Report.md:1983-1997`'s ten-row table into a machine-readable test matrix: one row per screen/role/expected-result/test-name. Where the test does not yet exist, write it.

The matrix format:

| # | Module | Screen | Role | Scenario | Expected result | Test file | Test method | Status |
|---|---|---|---|---|---|---|---|---|
| 1 | Event Management | `/events` | Manager | create event | event stored | `tests/Feature/Event/EventFormTest.php` | `test_an_event_can_be_created` | exists ✓ |

**Existing coverage (confirmed by file scan):**

- Event Management CRUD: `tests/Feature/Event/EventFormTest.php`, `tests/Feature/Event/EventListTest.php`, `tests/Feature/Event/EventDetailTest.php`, `tests/Feature/Event/EventDeleteTest.php`
- Vendor Management: `tests/Feature/Vendor/VendorListTest.php`, `tests/Feature/Vendor/VendorDomainTest.php`
- Auth: `tests/Feature/Auth/LoginTest.php`, `tests/Feature/Auth/RegisterTest.php`, `tests/Feature/Auth/TwoFactorTest.php`, `tests/Feature/Auth/SessionSecurityTest.php`
- Manager/Owner account management: `tests/Feature/Owner/ManagerManagementTest.php`, `tests/Feature/Manager/StaffManagementTest.php`
- Web Manager: `tests/Feature/Owner/WebManagerManagementTest.php`
- Audit: `tests/Feature/Audit/AuditLoggerTest.php`

**Gaps identified:**

1. Budget module — no `tests/Feature/Budget/` directory at all. The matrix will show 5 missing tests:
   - add budget plan → `tests/Feature/Budget/BudgetPlanTest.php` → `test_a_budget_plan_can_be_created`
   - record expense → `tests/Feature/Budget/BudgetPlanTest.php` → `test_an_expense_can_be_recorded`
   - calculate remaining → `tests/Feature/Budget/BudgetCalculationsTest.php` → `test_the_remaining_budget_is_calculated_correctly`
   - link vendor to event → `tests/Feature/Event/EventVendorTest.php` → `test_a_vendor_can_be_linked_to_an_event` (Phase 3 obligation, not yet written)
   - budget report display → `tests/Feature/Budget/BudgetReportTest.php` → `test_the_budget_report_shows_the_numbers`

**The deliverable:** the matrix as a section in `task-48-brief.md`, plus the actual test files for any missing tests.

### Task 49 — The usage manual

The program usage manual, written from the spec's roles and screens (`concept/02-roles-permissions.md`, `concept/03-account-system.md`, `concept/08-reports-audit.md`) — how each role signs in, what each role sees, and what each action does.

The manual follows `README.md`'s existing format and language (English). It is added as a new section to `README.md`.

**Structure:**

1. Signing in (`/signin` — `concept/03-account-system.md:3-20`)
2. The roles and what they see
   - Guest (`concept/02-roles-permissions.md:10`): public site, register, no operational access
   - Client (`concept/02-roles-permissions.md:11`): own bookings, own event budget summary
   - Staff (`concept/02-roles-permissions.md:12`): per sub-class (Admin Event, Keuangan, Vendor, Marketing)
   - Manager (`concept/02-roles-permissions.md:13`): full operational CRUD, staff accounts
   - Owner (`concept/02-roles-permissions.md:14`): read-only review, approvals, exports, Manager accounts
   - Web Manager (`concept/02-roles-permissions.md:15`): site maintenance, content, media, config
3. Key screens per module
   - Event Management: list, form, detail (needs, vendor placeholder, anggaran placeholder, status history)
   - Vendor Management: register, vendor detail, event-vendor link (Phase 3)
   - Budgeting: budget plan, expense recording, the budget trailer, the approval snapshot
   - Reports: operational reports (Staff/Manager), snapshot reports (Owner), the approval center
   - Audit log: the Owner's append-only log, the Web Manager's read-only view
4. Signing out

### Task 50 — The final documentation gap-fill

Read every file in `resources/views/` that the phases built. Check:

1. **Every `route()` call resolves** — no `RouteNotFoundException` if the route does not exist.
2. **Every screen's copy is bilingual** — Indonesian first, English beneath or parallel, per `concept/11-ui-visual-direction.md`.
3. **The documented flow matches the built flow** — `concept/05-event-management.md`'s status workflow, `concept/06-vendor-management.md`'s approval flow, `concept/07-budgeting.md`'s snapshot flow, `concept/08-reports-audit.md`'s report sourcing.
4. **The docs describe what the code does** — not what the spec wishes it did.

**Findings are reported, not fixed in code.** If a discrepancy is found, it is noted in the task brief's findings section. Only documentation is corrected.

## Constraints that bind every task

- **The link rule.** Every `route()` call in every view must name a route that exists. An implementer who finds a broken link reports it; they do not create a placeholder route to make it pass.
- **The locked visual direction** (`concept/11-ui-visual-direction.md`) is the authority on looks; the manual may describe it, never restyle it.
- **Never** print, echo, log or commit a password (plaintext or hashed) or a TOTP secret.
- **Stage only the files you touch.** Never `git add -A`.
- **Do not touch `concept/`** — the spec is the authority; a discrepancy is a finding, not a change request.
- **The test database is `test_p8`** — `DB_DATABASE=test_p8 php artisan test`, never `tendaroder_testing`.

## Self-review of this plan

- **Spec coverage:** Phase 8's three bullets — functional testing per Report.md table ✓, usage manual ✓, final documentation ✓ — are all addressed.
- **Task scan:** each task names its files, its behaviour and its tests ✓; Task 48 names the exact missing test files and methods; Task 49 names the README section; Task 50 names the review method.
- **Ruling scan:** all six rulings above are documented so the implementer and reviewer share the same rules.
- **Proportion:** three tasks — test matrix, manual, gap-fill — proportionate to the deliverables.
