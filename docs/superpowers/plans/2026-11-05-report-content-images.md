# Report Content + Image Import — Implementation Plan (rev 2)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** (A) Attach the imported media to live catalogue items; (B) publish real business content from `Report.md` onto the public pages (About, Cara Kerja, FAQ).

**Architecture:** Copy edits live in `app/Http/Controllers/Public/*Controller.php` COPY maps + Blade views (bilingual ID/EN). Media attach = `catalog_items.media_id` update on the restored preview DB. Exports refreshed only after content lands.

**Tech Stack:** PHP/Laravel 13, Blade, MySQL (`test_preview_main`), existing capture/probe scripts.

**Spec:** `Report.md` §II (company profile, vision/mission, business process) + §III (interview-derived FAQ). Visual direction locked in `concept/11-ui-visual-direction.md`.

## Global Constraints

- **Copy**: bilingual maps (ID first, EN below); keep `tval()`; no invented statuses — verify against `EventStatus` enum before writing the 9-step flow.
- **Data**: `media_id` updates only; no schema/model/route changes; keep enum values valid.
- **Tests**: update pinned strings in `StaticPagesTest`/`PlaceholderLabelTest` in the same commit as copy changes.
- **Suite rule (hard)**: never run `php artisan test` with a `DB_DATABASE` override targeting a non-test DB (restored `test_preview_main` was once wiped by `RefreshDatabase` this way).

## Review Focus

- The 9-step process must match real statuses (pre-event stages described as workflow, not invented statuses).
- FAQ answers must not contradict app policy (approval chain, booking gates, no email reset).
- Export artifacts must include the new copy/views (bundle) and post-attach data (sql.zip).

### Task T0: Gate re-verify
- [ ] DB: Seminar Teknologi 10jt/8.5jt/85%
- [ ] `/catalogue` renders 6 items

### Task T1: Media attach (catalogue)
- [ ] Map imported plain-tent media to 10×20 Plaza + 8×15 items; update `media_id`
- [ ] Verify `/catalogue` img src shows new photos

### Task T2: About copy
- [ ] Replace profile/visi/misi with Report.md §II text (ID/EN)
- [ ] Update pinned tests; targeted tests + suite

### Task T3: Cara Kerja 9-step
- [ ] Read `EventStatus` enum + how view; write 9 bilingual steps
- [ ] Render check; suite

### Task T4: FAQ
- [ ] Add 5 bilingual Q&As derived from Report.md §III
- [ ] Suite

### Task T5: Exports + integration
- [ ] Refresh `sql.zip` (post-attach dump)
- [ ] Rebuild cPanel bundle + zip (new copy/views)
- [ ] Commit views/controllers/tests -> staging/demo; merge main; push both

### Task T6: Final suite + report
- [ ] Full suite WITHOUT DB override -> green
- [ ] Summarize compliance + content added

---

## Self-Review notes (rev 2)

- Original Task 1 (17-image import) superseded by restore; recorded as done.
- No subagent parallelism for copy tasks (shared PageController copy map).
- All export tasks gated behind content completion.
