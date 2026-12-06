# Phase 7 — Media Library & Maintenance — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Each task gets its own brief in `.superpowers/sdd/2026-10-27-phase-7-media-maintenance/`, written from this plan.

**Goal:** Deliver Phase 7 of the specification — the Media Library, the site content and configuration, the technical SEO and the old-site redirect map, the Web Manager's account management, and the maintenance surface — plus the database-layer `INSERT`-only enforcement the specification demands for `Audit_Log` and `Approval_Snapshot`.

**Architecture:** Three new tables (`media`, `konten_situs`, `site_settings`), one additive column on `users`, seven enums, three models with factories, one `Module::Content` authorisation path, and one screen group under `/admin` — the dashboard, the Media Library, the content editor, the configuration screen, the SEO and redirect screens, the user list, the maintenance screen and the read-only audit list. Public artefacts (`/sitemap.xml`, `/robots.txt`, the 301 middleware, the `seo`/`schema` partials) are server-rendered. History for media and content is the audit log's own `ubah` rows, exactly as Phase 2's status history is; no version table is added. The `INSERT`-only grants are delivered as a privileged SQL runbook against a **second, restricted runtime account**, because the application's existing database user holds no `GRANT OPTION` and MariaDB 13.0 has no partial revokes — proved below — and they are proved by a test that connects as that restricted account and expects the database to refuse the write.

**Tech Stack:** Laravel 13.38.0, PHP 8.5.12, MariaDB 13.0.2, Blade + Tailwind v4, PHPUnit.

**Spec:** `concept/10-build-phases.md:95-113` (the phase's six bullets); `concept/pages/web-manager.md` (the whole screen contract); `concept/12-seo-content.md` (the 301 map, `/areas`, `/blog`, the technical-SEO list); `concept/09-data-model.md:93-141` (`Konten_Situs`), `:143-204` (the two immutable tables); `concept/02-roles-permissions.md:26-49` (the technical role's authority table); `concept/03-account-system.md` (the account powers); `concept/08-reports-audit.md:96-115` (the audit contract); `concept/11-ui-visual-direction.md` (the locked visual direction).

**Lane:** L2/L4 — `feature/phase-7-media` in `./.worktrees/phase-7-media` (Wave 1: tasks 37, 38, 39, 41), then `feature/phase-7-maintenance` in `./.worktrees/phase-7-maintenance` (Wave 2: tasks 40, 42, branched from the merged `main` after Phase 4). **Test database: `test_p7`.** Test command: `DB_DATABASE=test_p7 php artisan test`. Never `tendaroder_testing`.

## Scope

**In scope:** the `media`, `konten_situs` and `site_settings` tables and their models/factories; the `users.harus_ganti_password` column; the `/admin` dashboard; the Media Library (upload, replace, alt text, the **"contoh"** label, folders, filters, delete-with-usage-block); the content editor for `Konten_Situs` (areas and articles) with its history and restore; the site configuration (identity, contact, menus, language, SEO settings) and the read-only display of the locked visual tokens; `/sitemap.xml`, `/robots.txt`, the 301 redirect map and its import; the `LocalBusiness`/`Service`/`FAQPage` JSON-LD and the `hreflang` partials; the Web Manager's account management (Client, Staff, Manager) with the initial-password flag; the maintenance screen (cache, backup, integrity checks, maintenance mode, data export); the read-only `/admin/audit`; the `INSERT`-only grants and their proof; every audit row the Web Manager's actions write.

**Out of scope (deliberately):** the public pages themselves (`/areas`, `/blog`, `/catalogue`, `/gallery`, home, contact) — Phase 5 owns the routes and the page views; this phase owns only `resources/views/public/partials/**` and the sitemap's source query. The content **proposal** flow (`/content`, `/owner/approvals`) and the Owner's `/owner/audit` — Phase 5/6; the Web Manager writes content directly (`pages/web-manager.md:23-24`, `:108`). Vendor, budget and event writes — never this phase. Cropping — see Ruling R13. Real photography and the redirect map's live target domain — deferred by the orchestrator's plan.

**The obligations this phase hands forward.** Two things the specification asks for cannot be finished inside this lane's files, so they are carried forward, not dropped:

| The obligation | The phase that owns it | What it must do |
|---|---|---|
| Manager→Staff creation should set the same `harus_ganti_password` flag this phase adds, so "must change at first sign-in" is one rule for every created account | Phase 8 (or a Phase 1 follow-up) | Set the flag in `Manager\StaffController::store` and prove it in `StaffManagementTest` |
| The Media Library's "in use" count cannot see the catalogue/gallery tables, which do not exist yet | Phase 5 | Register its media references in `App\Support\MediaUsage::references()` in the commit that adds each table |

## The permission model

From `concept/02-roles-permissions.md:34-45` — the Web Manager's authority over the **platform**, never over **business data**:

| Capability | Web Manager | Enforcement |
|---|---|---|
| Media, content, configuration, SEO, backup, accounts | ✅ | `write-module` with `Module::Content` |
| Event, Vendor, Budgeting (and their writes) | 👁 read only | `write-module` is `false`; the operational routes refuse 403 |
| `Audit_Log`, `Approval_Snapshot` | 👁 read, never write | the model's guards (Phase 1) and the database grants (Task 42) |
| Owner accounts, other Web Manager accounts | ❌ | `UserPolicy::manageAccounts()` refuses the target |

**The one change to the capability:** `User::moduleCapability()` (owned by this lane) today answers `read` only for a Web Manager on **every** module. The Web Manager must **write** content and media — `02:36-40` grants it media, live content, configuration and SEO — while the three operational modules stay read-only. So:

```php
Role::Owner, Role::WebManager => $ability === 'read'
    || ($this->role() === Role::WebManager && $module === Module::Content && $ability === 'write'),
```

The gates `read-module` / `write-module` are unchanged and stay closed; no controller hardcodes a role check. Phase 1's `tests/Feature/Authz/RoleMatrixTest.php:133-141` asserts the old rule for **all** modules — that assertion changes with the rule, deliberately, and the test is renamed to say what it now proves: the Web Manager **writes Content** and **reads** the three operational modules.

**Every `/admin` route authorises twice, on two different questions.** `Gate::authorize('managePlatform', User::class)` — the appended `UserPolicy::managePlatform()` answering "is this the platform role?" — and `Gate::authorize('read-module'|'write-module', Module::Content)` answering "which ability?". Both are needed because `Module::Content`'s write is also held by a Manager and by a Marketing Staff account whose Manager switched it on (`02:85`), and neither may replace media directly: the proposal flow is theirs, the Media Library is the Web Manager's (`pages/content-management.md:38-42`, `11:325-327`). `Gate::authorize('managePlatform', User::class)` calls `UserPolicy::managePlatform($actor)` — Laravel drops the class string — so no `AppServiceProvider` edit is needed and no controller hardcodes a role.

**Every screen fails closed server-side.** The two gates are called in the controller *and* in the form request. A hidden control is never the authority. A Web Manager POSTing to an event, vendor or budget route gets 403 — Task 42 proves it.

## The audit vocabulary is closed

`concept/09-data-model.md:151-157` and `concept/08-reports-audit.md:98-101` fix the lists. This phase uses only what exists:

| The action | The action name | The entity | `entity_id` |
|---|---|---|---|
| upload media | `buat` | `media` | the media row |
| replace / alt / folder / "contoh" toggle | `ubah` | `media` | the media row |
| delete media | `hapus` | `media` | the media row |
| create / edit / delete / restore content | `buat` / `ubah` / `ubah` / `hapus` | `konten` | the content row |
| change configuration, robots, maintenance mode, cache | `ubah` | `konfigurasi` | `null` |
| add / edit / delete one redirect | `ubah` | `konfigurasi` | `null` |
| import the redirect map | `impor` | `konfigurasi` | `null` |
| run a backup (success or failure) | `backup` | `konfigurasi` | `null` |
| export data | `ekspor` | `konfigurasi` | `null` |
| create an account | `buat` | `akun` | the account row |
| revoke an account | `revoke` | `akun` | the account row |
| reactivate / reset password / change toggles / first-sign-in change | `ubah` | `akun` | the account row |

**There is no `media_versi`, `konten_versi` or `backup` entity, and none is needed** — the history of a media row and of a content row is that row's own `ubah` audit rows read back scoped, and the backup history is the `backup` rows. The vocabulary is not widened.

## Rulings

- **R1 — the vocabulary is closed.** No new `Module` case, no new audit action, no new audit entity. The media, content, configuration and account work all reach the existing lists.
- **R2 — the Web Manager writes `Module::Content`, reads the rest.** `User::moduleCapability()` answers `read` on every module and `write` on `Content` only. This is the permission table above, in one method every route already consults.
- **R3 — the Web Manager's account ceiling is the Manager level, not its own module capability.** `pages/web-manager.md:122-123` lets it create a Manager — who holds every module, write included — so a Staff toggle it sets is not "above its own level". `HandlesModulePermissions::withinTheActorsLevel()` is `private`; Task 41 changes that one keyword to `protected` and the Web Manager's request overrides it with a closure that refuses an unknown module or ability and nothing else (the two `array_keys` rules already refuse those). Every existing Manager screen keeps the strict ceiling, proved by its existing tests.
- **R4 — the media file path is stable, its display name is not.** `path` is `media/{folder}/{ulid}.{ext}`, written once and never derived from the uploaded name; `nama` keeps the original filename. Replace overwrites the file at the same `path` — so every public page that already points at it updates immediately (`pages/web-manager.md:99-100`) — and copies the previous file to `media/versions/{id}/{timestamp}-{nama}` first.
- **R5 — media and content history is the audit log, not a version table.** `pages/web-manager.md:99-100` ("records the previous version in history") and `:117` ("per-section change history + restore") are satisfied by the row's own `ubah` audit rows: the media screen lists the previous file's path and size from `before_value`, and the content screen restores `before_value` by writing a **new** `ubah` row. Restore is an `ubah`, never a delete; a restore whose media no longer exists is refused with a notice.
- **R6 — a new upload is labelled "contoh" by default.** `11-ui-visual-direction.md:305-319` — licensed stock is a placeholder until proven real, and the Web Manager is the one who clears the label. The label is `label_contoh` (boolean, default `true`), rendered as a visible text label **and** `data-placeholder="contoh"` on every preview. Clearing it is an `ubah` on `media`, audited.
- **R7 — the alt text is required at the form, nullable in the schema.** `pages/web-manager.md:84` ("alt text is required before saving") and `12-seo-content.md:104` ("mandatory for every image") are enforced by the request, not the column: a row imported or written by another path may lack it, and the integrity check exists precisely to find those. A `NULL` column would make the check impossible.
- **R8 — deleting media that is in use is refused, not cascaded.** `pages/web-manager.md:89-90` — the delete screen names the places, and the POST refuses while the count is above zero. Usage is counted by `App\Support\MediaUsage`: `konten_situs.media_id`, the media-valued `site_settings` keys, and (from Phase 5) the catalogue/gallery references registered in that one class. Media is soft-deleted (`deleted_at`) so its audit rows keep a referent.
- **R9 — uploads are images only; the media **type** filter covers all three.** `pages/web-manager.md:83` fixes the upload to JPG/PNG/WebP, 10 MB. Video and document rows may exist (another lane writes them); the filter selects them, the upload does not create them.
- **R10 — the redirect map lives in `site_settings` as `seo.redirects`, a JSON object of `{old path: new path}`.** `12-seo-content.md:146-148` says "stored as a file". A file cannot share the audit row's transaction and cannot carry a unique key over hundreds of entries, so the settings table holds it and the **file is the import/export format** (`:139-140` "imported from the old site") — the `/admin/seo/redirects` screen imports a CSV/JSON file, and an export produces the same file. No new table, no new migration number, no amendment to what the map *is*.
- **R11 — a redirect target is a path, never a route name.** The old site's URLs point at pages Phase 5 has not built yet, and the map must survive a route rename. Both sides are validated as site-relative paths beginning with `/`; an entry whose target does not resolve is listed by the integrity check, not rejected at write time.
- **R12 — the sitemap reads `Konten_Situs`, not the public routes.** `12-seo-content.md:101` lists static pages, areas and blog. The static list is a constant in `App\Support\Sitemap` (the pages `11:37` names, filtered to the ones Phase 5 will build), and the areas/articles come from the `konten_situs` rows whose status is `disetujui`. This keeps Task 40 free of any Phase 5 dependency: the sitemap is correct today and grows by itself when Phase 5 publishes.
- **R13 — crop is deferred.** `pages/web-manager.md:85` lists "potong"; the phase's own bullet (`10:97`, `10:106`) does not, and cropping needs an image-processing decision that is not this phase's. Proposed amendment below.
- **R14 — maintenance mode is a setting and a middleware, not `php artisan down`.** `pages/web-manager.md:157-158` wants a public "back soon" page with internal access intact. `artisan down` writes `storage/framework/down`, which a failing test could leave behind and poison the whole suite; a `site_settings` boolean is testable, reversible and auditable. Guests get 503 with `errors.503`; `/signin`, `/two-factor/*`, `/up` and every authenticated request pass.
- **R15 — backup is a dependency-free PDO dump; its history is the audit log.** `pages/web-manager.md:154` wants a manual backup and its history. `App\Support\BackupDumper` writes `SHOW CREATE TABLE` plus row `INSERT`s per table to `storage/app/private/backups/{Y-m-d-His}.sql`, and the history is the `backup` audit rows — a failed run writes one too, with the reason. No `backups` table, no shell-out to `mysqldump`, no new dependency.
- **R16 — the visual tokens are displayed, never edited.** `pages/web-manager.md:137-138` ("allowed values only; no free-form CSS upload") and `AGENTS.md` (the direction is the sole authority). `App\Support\VisualTokens` mirrors the `:root` values and the Configuration screen renders them read-only; a test asserts every token in the map exists in `resources/css/app.css` with the same value, so drift cannot pass.
- **R17 — content written by the Web Manager is live: `status = disetujui`.** `pages/web-manager.md:106-108` — no pending state. `penulis_id` is the Web Manager's id. The proposal flow's `draf`/`menunggu`/`ditolak` values stay reachable for Phase 5/6 and are not written here.
- **R18 — the account's first password is temporary.** `pages/web-manager.md:123` — the Web Manager sets it on creation and on reset, and sets `harus_ganti_password`; `ForceInitialPasswordChange` sends the account to `/password/awal` before anything else. The change writes `ubah` on `akun` with `['kata_sandi' => 'diganti']` — the password itself, plaintext or hashed, never reaches the audit log.
- **R19 — the grants are a privileged SQL runbook against a second, restricted account — not a migration, and not a table-level `REVOKE`.** Measured on this machine, 27 Oct 2026:

  ```
  GRANT USAGE ON *.* TO `tendaroder`@`localhost` IDENTIFIED BY PASSWORD '…'
  GRANT ALL PRIVILEGES ON `tendaroder`.* TO `tendaroder`@`localhost`
  GRANT ALL PRIVILEGES ON `tendaroder_testing`.* TO `tendaroder`@`localhost`
  ```

  No `WITH GRANT OPTION`, so the application user cannot `REVOKE` at all. Worse, MariaDB here is **13.0.2**, and 13.0 has **no partial revokes** — the manual states "a privilege that a broader grant still covers remains in effect after the narrower grant is revoked" — and no `DENY` (that negative privilege arrives in **13.1**). A table-level `REVOKE UPDATE, DELETE ON db.audit_logs` would therefore be a **silent no-op**: the schema-wide `ALL` still covers the table. The change is delivered instead as `database/grants/audit-immutability.sql`, run **once per database by root after `migrate`**, which creates a separate runtime account (`tendaroder_app`) with `SELECT, INSERT` on the schema and `UPDATE, DELETE` on every **mutable** table, and **nothing** on `audit_logs` and `approval_snapshots`; the deployed `.env` switches the application to it, while migrations keep the owner account. The proof is `AuditImmutabilityTest` connecting as the restricted account through a **second PDO** and expecting `1142` on `UPDATE`/`DELETE` and success on `SELECT`/`INSERT`. The suite's default connection stays the owner, so `RefreshDatabase` keeps its `DROP`/`CREATE`; grants are name-based and survive a `migrate:fresh`. Without the guard credentials the proof skips; `AUDIT_GUARD_REQUIRED=1` turns the skip into a failure naming the script. Reverting is the `REVOKE ALL … FROM` and `DROP USER` pair in the file's tail, plus the `.env` switch back.
- **R20 — the dashboard grows in installments, one link per task.** The house link rule: Task 38 creates `/admin` with the media cards and the attention queue; Task 41 adds the account card and the Users link; Task 42 adds the backup card, the Maintenance and Audit links and the failed-backup queue. No placeholder card, no dead link.
- **R22 — "may maintain the platform" is a policy method, not a role string in a controller.** `UserPolicy::managePlatform(User $actor): bool` is appended in Task 38 and answers `$actor->role() === Role::WebManager`; `UserPolicy::manageAccounts()` is appended in Task 41. Neither existing method is touched, and `AppServiceProvider` (closed) is not edited: `Gate::authorize('managePlatform', User::class)` resolves the policy by class string and Laravel strips it before the call.
- **R23 — the `/admin` screens are the Web Manager's alone.** A Manager holds `Module::Content` write and still gets 403 on every `/admin` route; so does a Marketing Staff account whose Content write its Manager switched on. The platform boundary is the role policy, the module gate is the ability, and both are required.
- **R21 — the app's own `/admin` placeholder route is replaced, not duplicated.** `routes/web.php:38` (`Route::view('/admin', 'landing')->name('admin.dashboard')`) becomes the dashboard route in Task 38. Everything else this phase adds is **one appended group** at the end of `routes/web.php`, under a comment naming the module.

## Spec amendments this phase needs (for the human to ratify)

1. **`concept/09-data-model.md` — three tables and five columns the spec's own screens require but its data model does not list.**
   - a `Media` table (`id`, `nama`, `path` unique, `disk`, `mime_type`, `ekstensi`, `ukuran`, `jenis` gambar/video/dokumen, `folder` hero/katalog/galeri/promo/tentang, `alt_text` nullable, `label_contoh` boolean default true, `lebar`, `tinggi`, `diunggah_oleh` FK User, `created_at`, `updated_at`, `deleted_at`);
   - a `Site_Setting` table (`id`, `kunci` unique, `kelompok`, `nilai` JSON, timestamps);
   - `Konten_Situs.media_id` FK → Media (the hero/OG image `12-seo-content.md:92` requires), and the English columns `judul_en`, `ringkasan_en`, `isi_en`, `meta_title_en`, `meta_description_en` (all nullable) without which `12-seo-content.md:102`'s `hreflang` id/en and `pages/web-manager.md:155`'s "pages missing translations" check cannot exist;
   - `User.harus_ganti_password` boolean (`pages/web-manager.md:123`).
2. **`concept/12-seo-content.md:146-148`** — say that the redirect map is *stored in the site configuration and imported/exported as a file*, which is what the rule already means operationally.
3. **`concept/pages/web-manager.md:85,97-98`** — drop "potong"/"crop" from the v1 Media Library (the phase bullet does not carry it), or name the phase that does.
4. **`concept/02-roles-permissions.md:34-45`** — state the Web Manager's module-vocabulary mapping in one line: it **writes** *Konten* (media, content, configuration, SEO) and **reads** *Event*, *Vendor* and *Budgeting*. This is a clarification of the table already there, not a new power.

## Tasks

Six tasks, reserved as 37–42. Tasks 37, 38, 39 and 41 run in Wave 1 on `feature/phase-7-media`; tasks 40 and 42 run in Wave 2 on `feature/phase-7-maintenance`, branched from `main` after Phase 4 has merged (Task 42's `approval_snapshots` grant needs the table, which Phase 3 creates and Phase 4 exercises).

### Task 37 — The schema, the enums, the models

- The three pre-assigned migrations, never renamed: `0001_01_01_000012_create_media_table.php`, `…_000013_create_konten_situs_table.php`, `…_000014_create_site_settings_table.php`.
- Seven enums under `app/Enums/`: `MediaKind`, `MediaFolder`, `KontenJenis`, `JenisArtikel`, `KontenStatus`, `SettingGroup` — Indonesian values as the database values, English names in the docblock, the bilingual label map in the view layer (the Phase 2 `EventStatus` shape).
- `Media`, `KontenSitus`, `SiteSetting` models with casts (JSON for `site_settings.nilai`, enums for the four enum columns), relationships (`KontenSitus::media()`, `::penulis()`, `::event()`, `::induk()`, `::anak()`, `Media::diunggahOleh()`, `KontenSitus::media()`), `SiteSetting::get()/put()` helpers with the file's defaults, and three factories.
- `SiteSetting` carries the spec's own defaults in one constant: the WhatsApp number `0813-1473-1956` (`pages/web-manager.md:134`), the identity, the navigation, the language toggles, the SEO block, and the maintenance flag off. No seeding at migration time.
- **The tests:** each migration applies on a clean database; the factories create valid rows; the relationships resolve; the enums' values are exactly the spec's; `SiteSetting::get()` falls back to the default; `konten_situs` refuses a duplicate `(jenis, slug)`.

### Task 38 — The Media Library and the `/admin` shell

- `/admin` — the dashboard shell with the media count, the "contoh" count, the storage size and the attention queue's first row (media without alt). Quick link to the Media Library only (the later links arrive with their routes, per R20).
- `/admin/media` — the grid with the three filters (jenis, label, folder), paginated at 25, the empty state ("Belum ada media" + the drop-zone guidance and the size rules), the filtered-empty state.
- Upload — `alt_text` required, `image` + `mimes:jpg,jpeg,png,webp` + `max:10240`, dims read from `getimagesize`, `label_contoh` default true, the file on the `media` disk at `media/{folder}/{ulid}.{ext}`.
- Per image: replace (new file, same path, the old one copied to `media/versions/…`), alt text, folder, the "contoh" toggle, delete.
- Delete — a confirmation screen that names the usage count; a POST that refuses while in use; a soft delete otherwise.
- The preview ground is `--ink` (`pages/web-manager.md:220-226`) and every "contoh" image carries the visible label and `data-placeholder="contoh"`.
- **The tests:** the grid and the three filters; write access refused to a Staff account without it and to every non-Web-Manager role that lacks it; the upload's four validations (alt, mime, size, folder); the stored path and the audit row; replace keeps the path and moves the old file; the "contoh" toggle is audited; the delete is refused while in use and soft-deletes otherwise; the audit rows use the `media` entity; the rollback when the audit write fails.

### Task 39 — The site content and the configuration

- `/admin/content` — the list of `Konten_Situs` rows with the `jenis` filter and the status chip, paginated at 25.
- `/admin/content/create`, `/admin/content/{konten}/edit` — jenis (area/artikel), slug (unique per jenis), judul, ringkasan, isi, jenis_artikel (required for an article, refused for an area), event_id (optional, a case study only), parent_id (optional, an area only), media_id (optional), meta_title, meta_description, and the five English fields (optional).
- `/admin/content/{konten}` — the detail with the change history (the row's `ubah` audit rows) and **Kembalikan versi ini** per entry.
- `/admin/site` — identity, contact, menus (main + footer, as an ordered list of label/path pairs), language, the SEO settings, and the read-only visual tokens.
- Copy discipline: the slug is normalised before validation; a title carrying a phone number or an ALL-CAPS title is refused (`12-seo-content.md:27-30`, `:174-181`).
- **The tests:** the content list and its filter; create/edit/delete each write their audit row on `konten`; the status is `disetujui`; the duplicate slug is refused; the article/area cross-field rules; the phone-number and ALL-CAPS title refusals; the history lists the changes and a restore writes a new `ubah` row; a restore whose media is gone is refused; the settings save writes one `ubah` on `konfigurasi`; the tokens are rendered and cannot be posted; the token map matches `app.css`.

### Task 40 — The migration and the technical SEO

- The 301 middleware: `seo.redirects` resolved once and cached, matched on the request path, `301` to the target, cache forgotten on every write.
- `/admin/seo` — the robots.txt text, the sitemap's current entry count, the link to the map.
- `/admin/seo/redirects` — the map, paginated; add, edit, delete one entry; import a CSV/JSON file; export the map as the same CSV.
- `/sitemap.xml` — the static list from R12 plus the `disetujui` content, `lastmod` from `updated_at`, XML-escaped, `noindex` never.
- `/robots.txt` — the stored text plus the `Sitemap:` line, served from the route (`public/robots.txt`, the framework's 24-byte default, is deleted so the route is reachable).
- The partials: `resources/views/public/partials/seo-meta.blade.php` (title, description, canonical, `hreflang` id/en, OG image) and `…/schema.blade.php` (`LocalBusiness`, `Service` per area, `FAQPage`), which Phase 5 includes.
- **The tests:** an old path 301s to its new one and an unknown path 404s; the cache is cleared by a write; the map's validation (path shape, self-redirect); the import writes one `impor` row and refuses a malformed file; the export writes one `ekspor` row; the sitemap lists exactly the static pages and the approved content, and escapes a `&` in a slug; robots carries the sitemap line; the JSON-LD parses and carries the settings' values; the `hreflang` pair appears only when the English title exists.

### Task 41 — The Web Manager's account management

- The `users.harus_ganti_password` column — one additive migration, number **`0001_01_01_000019`** reserved by this plan for the orchestrator to ratify (L5 must not take 019).
- `/admin/users` — every Client, Staff and Manager account: nama, email, peran, status, terakhir masuk (from the `masuk` rows, as the Owner's screen does); no Owner and no Web Manager row, ever.
- `/admin/users/create` — Client, Staff (sub-class + module toggles through `HandlesModulePermissions`) and Manager; the role is chosen from an allow-list and forced server-side; the initial password is set here and the flag with it.
- Revoke / reactivate; the Ubah Izin screen for a Staff account; a password reset screen.
- `/password/awal` — the forced first-sign-in change, with `ForceInitialPasswordChange` appended to the `web` group.
- `UserPolicy::manageAccounts()` — appended, never rewritten: a Web Manager may act on a Client, Staff or Manager target and on nothing else.
- **The tests:** the list excludes the Owner and the Web Manager; create each of the three roles; a crafted `peran` payload is ignored; the Staff toggles are stored in the ratified shape and a full Manager-level grant is accepted (R3); revoke ends the sessions and is audited `revoke`; reactivate is `ubah`; a Manager cannot be created by a Manager; a Web Manager cannot be revoked here; the first sign-in is redirected to the change screen and the change clears the flag; the reset sets the flag; a GET never mutates.

### Task 42 — The maintenance and the database-layer immutability

- `/admin/maintenance` — clear the cache (+ compiled views), run a backup, the backup history (the `backup` rows), the integrity checks (media without alt, broken internal links in content, content rows without an English title), the data export (JSON), the maintenance-mode toggle.
- `/admin/audit` — the read-only list with the actor/entity/period filters and the actor = Web Manager shortcut.
- The dashboard's last installment: the backup card, the failed-backup queue, the Maintenance and Audit links.
- `database/grants/audit-immutability.sql` — the restricted-account creation, the schema `SELECT, INSERT` grant, the per-table `UPDATE, DELETE` cursor, the two verification queries, the revert block, and the note that root runs it after `migrate` on every database. **No table-level `REVOKE` against the schema grant** (R19).
- `AuditImmutabilityTest` — `DatabaseTruncation`, a second PDO as the restricted account; `UPDATE` and `DELETE` on `audit_logs` each raise `PDOException` 1142 and leave the row count unchanged; the same for `approval_snapshots`; `SELECT` and `INSERT` succeed (INSERT-only, not no-access); the Eloquent paths still throw `LogicException`. It skips without the guard credentials and fails under `AUDIT_GUARD_REQUIRED=1`, naming the script.
- **The tests:** the dashboard's three installments; cache clear audited; the backup file written and its `backup` row; a failed backup audited with its reason; the dump carries every table's `CREATE` and escapes exactly as `PDO::quote()`; each integrity check finds its defect and clean data reports clean; maintenance mode 503s a guest and lets a signed-in account through, and the mode is audited; the export writes `ekspor` and carries no account rows; the audit list filters and has no POST route; a Web Manager gets 403 on an event write and 200 on an event read; the grants proof.

## Constraints that bind every task

- **The link rule.** A Blade view can only call `route()` for a route that exists — an unregistered name raises `RouteNotFoundException` and the screen 500s. This phase's screens are reached from the dashboard, so **each link appears in the task that creates its route**: Task 38 creates `/admin` and the Media Library link; Task 39 adds Content and Configuration; Task 40 adds SEO; Task 41 adds Users; Task 42 adds Maintenance and Audit. No placeholder card, no disabled button, no `#` href.
- **The bilingual copy map** — a stable rule key plus a `COPY` entry carrying both an `id` and an `en` line; the view renders the resolved `$english` array and **never compares a message string**. Success notices live in one `App\Support\WebManagerNotice` map keyed by a stable key (the `SessionNotice` shape).
- **The locked visual direction** (`concept/11-ui-visual-direction.md`) — the label role `block text-[13px] uppercase tracking-[0.14em]`; tables with 11 px caps headers, 12–14 px cells, horizontal hairlines only, figures right-aligned and tabular; palette tokens only; no shadows, no gradients, 0 px radius on tables and cards, 2 px on inputs; `--ink-70` only for text ≥ 16 px; a status is a hairline chip **with text**, never colour alone; the media preview ground is `--ink`. New tokens are not invented.
- **Atomicity** — every database mutation and its audit row commit in **one** `DB::transaction()`. The file-backed actions (media replace, backup, redirect import) write the file first and audit only after it lands; a failed file write leaves no audit row.
- **Fail closed** — every route authorises server-side, in the controller and in the request; the UI hiding a control is never the authority.
- **Never** print, echo, log or commit a password (plaintext or hashed), a TOTP secret, or the contents of `.env`.
- **Stage only the files you touch** — `git add <file> …`, never `git add -A`, never `git add .`.
- **Do not touch** `concept/`, `app/Enums/Module.php`, `app/Models/AuditLog.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`, `phpunit.xml`, `composer.json`, `package.json`, or any event, vendor or budget file.
- **The suite is the gate** — `DB_DATABASE=test_p7 php artisan test` green and `./vendor/bin/pint --test` clean before a task is reviewable.
- **Task 42's merge precondition is operational, not a merge gate.** The runbook (`database/grants/audit-immutability.sql`) and the proof test land in this task's commit. The proof test skips without the guard credentials (`AUDIT_GUARD_REQUIRED=1` not set) and records the skip; under `AUDIT_GUARD_REQUIRED=1` with the credentials it asserts 1142 on UPDATE/DELETE of `audit_logs` and `approval_snapshots`. **Running the runbook as root against the live databases (`tendaroder`, `tendaroder_testing` and every `test_*` database) is an operational step for the human**, recorded in the phase's ledger as open — the orchestrator has no root on this machine and will not run privileged SQL against the databases. A later lane that adds a table re-runs the script because the per-table grants are generated from the catalogue. The suite's default connection stays the owner (so `RefreshDatabase` works).

## Self-review of this plan

- **Spec coverage:** Phase 7's six bullets — the Media Library (`10:97`) ✓ Task 38; the site content and configuration incl. the visual tokens (`10:98`) ✓ Task 39; the migration and technical SEO (`10:99-100`) ✓ Task 40; account management (`10:101`) ✓ Task 41; backups, cache, integrity, maintenance mode (`10:102`) ✓ Task 42; the `INSERT`-only grants and the Web Manager's audit trail (`10:103-104`) ✓ Task 42. Every screen in `pages/web-manager.md` is implemented (1 ✓ 38/41/42, 2 ✓ 38, 3 ✓ 39, 4 ✓ 41, 5 ✓ 39, 6 ✓ 42, 7 ✓ 42) and every "not allowed" row is either refused by `moduleCapability()` (operational writes), by the policy (Owner/Web Manager targets) or by the grants (the two immutable tables). `12-seo-content.md`'s technical-SEO table is covered one row at a time in Task 40's brief.
- **Task scan:** each task names its files, its routes, its fields and its tests; no task says "add appropriate validation" and no task consumes what a later task produces — 37 → 38/39/41, 39 → 40, and 38/39/40/41 → 42.
- **Type consistency:** `Media`, `KontenSitus`, `SiteSetting` and the six enums are introduced in Task 37 and consumed unchanged afterwards; `MediaUsage` and `WebManagerNotice` are introduced in Task 38 and extended, never renamed; `moduleCapability()`'s new branch is used by every later route; the audit entity names match `AuditLog::ENTITIES` exactly.
- **Review Focus:** the five ways a user gets hurt — a Web Manager writes operational data; a "contoh" image reaches the public site unlabelled; a redirect loops or 404s a live URL; the grants are absent and the audit log is mutable; a created account keeps its temporary password. Each has a named test in its task.
- **Proportion:** six tasks across the schema, the media, the content/config, the SEO, the accounts and the maintenance — each independently testable, each with its own commit range.
