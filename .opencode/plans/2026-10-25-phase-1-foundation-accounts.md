# Phase 1 — Foundation & Accounts Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A Laravel + MySQL application that authenticates the five account-bearing roles, enforces the `02` permission matrix at the server, and lets a Manager administer Staff, an Owner administer Managers and the single Web Manager slot — with every account action written to an append-only audit log.

**Architecture:** Laravel 11+ slim skeleton in the repo root, server-rendered Blade, session auth against a custom `users` table whose columns mirror `concept/09-data-model.md`. Authorization is Laravel Policies + Gates over the spec's role/sub-class/module model; account administration is three separate screens (`/manager/staff`, `/owner/managers`, `/owner/web-manager`) each guarded by a policy. A small `AuditLogger` service is the only writer to `audit_logs`.

**Tech Stack:** Laravel (PHP, current stable — pin in Task 1), Blade, Tailwind CSS, MySQL/MariaDB, PHPUnit (Laravel's default runner), Laravel's built-in session guard (no Breeze/Fortify/Jetstream).

**Spec:** `concept/02-roles-permissions.md`, `concept/03-account-system.md`, `concept/09-data-model.md`, `concept/pages/signin-register.md`, `concept/pages/staff-management.md`, `concept/10-build-phases.md` (Phase 1). Read all five before starting; this plan argues from them and they travel with it.

## Global Constraints

- Roles are exactly five values: `client`, `staff`, `manager`, `owner`, `web_manager`. Guest is the absence of an account, never a stored role.
- Account status values: `aktif` / `nonaktif`. Revoke sets `nonaktif`; it never deletes the row or its data.
- Staff sub-classes are fixed: `admin_event`, `keuangan`, `vendor`, `marketing`. The Manager picks one at creation.
- Operational modules are exactly four: `event`, `vendor`, `budgeting`, `content`. Staff permission is a read/write toggle per module, set by the Manager.
- Registration fields: email (required, unique, valid format), phone (`telepon`, required, unique), password (required, min. 8 characters), password confirmation (required, must match). No username field anywhere.
- Registration auto-logs-in and lands the Client on `/booking`. Every registration is written to the audit log.
- Sign-in fields: email + password. Errors are exactly "Email atau password salah" or "Akun Anda dinonaktifkan". Success redirects to the role dashboard (or the originally requested destination).
- Passwords are stored hashed, never plaintext. There is no manual password-reset flow in this scope; passwords are changed by the account owner.
- Revoke immediately terminates that account's active session.
- Only the Owner creates and revokes the Web Manager account, and there is **at most one active** Web Manager.
- The Web Manager account requires 2FA and its session ends after 30 minutes of inactivity.
- A Manager cannot modify or revoke the Owner account, cannot modify another Manager account, and cannot grant a permission above their own level.
- The Owner is read-only over operational data and acts only through approvals and account administration.
- Audit actions are exactly: `buat`, `ubah`, `hapus`, `setujui`, `tolak`, `revoke`, `daftar`, `masuk`, `keluar`, `impor`, `ekspor`, `backup`. Audit entities are exactly: `event`, `vendor`, `budget`, `konten`, `media`, `akun`, `konfigurasi`.
- `audit_logs` is append-only: no update, no delete, by any role including the Web Manager.
- Column names are the spec's, verbatim and lowercase: `nama`, `email`, `telepon`, `password`, `peran`, `status`, `sub_kelas_staff`, `izin_modul`. Table names are the spec's, lowercased and pluralised for Laravel: `User`→`users`, `Audit_Log`→`audit_logs`, `Event`→`events`, `Kebutuhan_Event`→`kebutuhan_events`, `Vendor`→`vendors`, `Event_Vendor`→`event_vendors`, `Budget_Event`→`budget_events`, `Pengeluaran`→`pengeluarans`. The mapping is one-to-one and no domain field is renamed — **with one documented exception: the spec's surrogate keys (`id_user`, `id_log`, `id_event`, …) all map to Laravel's conventional `id` primary key.** Every other column keeps its spec name verbatim.
- UI copy is Indonesian first, English second, toggle site-wide. Error strings above are the authoritative Indonesian text.
- The repository root holds the Laravel app (`app/`, `routes/`, `database/`, …) **alongside** the existing docs (`concept/`, `PRODUCT.md`, `AGENTS.md`, `Report.md`, `Pamphlet.md`). Do not move or rewrite the docs to accommodate the app.

## Review Focus

These are input classes the spec implies but no task's tests obviously exercise. Each line is pinned to a task below by the test named in parentheses.

1. **Registration racing on the same email or phone** — two simultaneous submits must not create two accounts; the database unique constraint is the backstop, not form validation alone. (Task 5)
2. **A revoked account replaying an old session cookie** — revocation must terminate the live session, not merely block the next login attempt. (Task 11)
3. **A crafted request granting a Staff more than the Manager's own level** — the permission ceiling is enforced server-side on the request payload, not by disabling UI controls. (Task 8)
4. **Creating a second Web Manager while one is active** — the "at most one active" invariant must hold even if two requests interleave; creating the new one revokes the old atomically. (Task 10)
5. **Email casing and surrounding whitespace** — `Foo@Example.com ` and `foo@example.com` are the same account at both registration and sign-in; they must not produce two accounts nor split an existing one in two. (Task 5)

---

### Task 1: Laravel scaffold, MySQL connection, bootable app

**Files:**
- Create: Laravel application skeleton in the repo root (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `artisan`, `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, `.env`, `.env.example`, `.gitignore`)
- Modify: `.env`, `.env.example`
- Test: `tests/Feature/HealthTest.php`

**Interfaces:**
- Consumes: nothing (first task).
- Produces: a running app at the repo root; `.env` with `DB_CONNECTION=mysql`, `DB_DATABASE=tendaroder`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`; database `tendaroder` owned by a dedicated MySQL user `tendaroder`; health endpoint `/up` returning HTTP 200.

- [ ] **Step 1: Confirm the current Laravel version and skeleton layout via context7**

  Resolve `laravel/docs` for the current stable Laravel and confirm: minimum PHP version; whether the skeleton ships PHPUnit or Pest; whether `php artisan make:enum`, `make:policy`, `make:request`, `make:command` exist; whether `/up` health route is registered by default; the `bootstrap/app.php` middleware-registration shape. Pin the version in `composer.json` and note it in this plan's Task 1 commit message. If the scaffold ships Pest rather than PHPUnit, keep Pest and translate the test snippets below to Pest syntax — do not install both.

- [ ] **Step 2: Scaffold into a temporary directory and move it into the repo root**

  The repo root is not empty, so `composer create-project` cannot target it directly. Run:
  ```bash
  composer create-project laravel/laravel /tmp/opencode/tendaroder-scaffold
  ```
  then move every entry of that directory into the repo root, and delete `/tmp/opencode/tendaroder-scaffold`. The repo root currently contains `AGENTS.md`, `PRODUCT.md`, `Report.md`, `Pamphlet.md`, `concept/`, `.opencode/` — the scaffold must not overwrite any of them (it ships a `README.md`; the repo root has none, so no conflict).

- [ ] **Step 3: Create the database and its least-privilege owner**

  ```bash
  sudo mariadb -e "CREATE DATABASE tendaroder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                   CREATE USER 'tendaroder'@'localhost' IDENTIFIED BY '<generated>';
                   GRANT ALL PRIVILEGES ON tendaroder.* TO 'tendaroder'@'localhost'; FLUSH PRIVILEGES;"
  ```
  Store the generated password in `.env` only; `.env` must be mode `0600` and must be listed in `.gitignore`.

- [ ] **Step 4: Write the failing test**

  `tests/Feature/HealthTest.php`:
  ```php
  public function test_health_endpoint_reports_ok(): void
  {
      $this->get('/up')->assertOk();
  }

  public function test_application_reaches_the_database(): void
  {
      $this->assertNotNull(DB::connection()->getPdo());
  }
  ```

- [ ] **Step 5: Run the test to verify it fails, then make it pass**

  Run: `php artisan test --filter=HealthTest`
  Expected before `.env` is filled in: FAIL on the database assertion. After configuring `.env` and running `php artisan migrate`: PASS.

- [ ] **Step 6: Commit**

  ```bash
  git add -A && git commit -m "chore: scaffold Laravel + MySQL foundation (phase 1, task 1)"
  ```
  The repository is already under version control on branch `feature/phase-1-foundation` (baseline `378d195` on `main`) — do **not** run `git init`. The root `.gitignore` already excludes `.env`, `vendor/`, `node_modules/`, `storage/*.key` and `/.superpowers/`. When the scaffold brings its own `.gitignore`, **merge** its entries into the existing file rather than replacing it, so `.superpowers/` stays ignored. The existing docs (`concept/`, `PRODUCT.md`, `AGENTS.md`, `Report.md`, `Pamphlet.md`) stay tracked.

---

### Task 2: Enums, `users` table, `User` model, factory

**Files:**
- Create: `app/Enums/Role.php`, `app/Enums/StaffSubclass.php`, `app/Enums/Module.php`, `app/Enums/AccountStatus.php`
- Create: `database/migrations/XXXX_XX_XX_000001_create_users_table.php` (replaces Laravel's default users migration — delete the default one)
- Modify: `app/Models/User.php`
- Create: `database/factories/UserFactory.php`
- Test: `tests/Feature/Schema/UserSchemaTest.php`

**Interfaces:**
- Consumes: Task 1 (running app, MySQL connection).
- Produces:
  - `enum Role: string { case Client='client'; case Staff='staff'; case Manager='manager'; case Owner='owner'; case WebManager='web_manager'; }`
  - `enum StaffSubclass: string { case AdminEvent='admin_event'; case Keuangan='keuangan'; case Vendor='vendor'; case Marketing='marketing'; }`
  - `enum Module: string { case Event='event'; case Vendor='vendor'; case Budgeting='budgeting'; case Content='content'; }`
  - `enum AccountStatus: string { case Aktif='aktif'; case Nonaktif='nonaktif'; }`
  - `User` columns: `id`, `nama`, `email` (unique), `telepon` (unique), `password`, `peran` (enum), `status` (enum, default `aktif`), `sub_kelas_staff` (nullable enum), `izin_modul` (json, nullable), timestamps.
  - `User::role(): Role`, `User::staffSubclass(): ?StaffSubclass`, `User::accountStatus(): AccountStatus`, `User::staffModulePermission(Module $module, string $ability): bool` where `$ability` is `'read'` or `'write'` — reads only this Staff's own `izin_modul` toggles.

- [ ] **Step 1: Write the failing schema test**

  `tests/Feature/Schema/UserSchemaTest.php` — assert with `RefreshDatabase`:
  ```php
  public function test_users_table_has_the_spec_columns(): void
  public function test_email_is_unique(): void          // second insert with same email throws QueryException
  public function test_telepon_is_unique(): void        // second insert with same telepon throws QueryException
  public function test_peran_rejects_a_value_outside_the_five_roles(): void
  public function test_izin_modul_round_trips_as_an_array(): void
  public function test_password_is_never_stored_in_plaintext(): void
  ```
  Use the spec's column names exactly: `nama`, `email`, `telepon`, `peran`, `status`, `sub_kelas_staff`, `izin_modul`.

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=UserSchemaTest`
  Expected: FAIL — columns do not exist.

- [ ] **Step 3: Implement the enums, migration, model, and factory**

  Delete Laravel's default `create_users_table` migration and write the migration above. `User` casts: `peran` → `Role`, `status` → `AccountStatus`, `sub_kelas_staff` → `StaffSubclass`, `izin_modul` → `array`, `password` → `hashed` (Laravel's `hashed` cast). `staffModulePermission()` returns `false` for any module absent from `izin_modul`, and for `'write'` also requires the module's `write` flag.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=UserSchemaTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: user schema, role enums and model (phase 1, task 2)"
  ```

---

### Task 3: Append-only audit log

**Files:**
- Create: `database/migrations/XXXX_XX_XX_000002_create_audit_logs_table.php`
- Create: `app/Models/AuditLog.php`
- Create: `app/Audit/AuditLogger.php`
- Test: `tests/Feature/Audit/AuditLoggerTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`).
- Produces:
  - `audit_logs` columns: `id`, `timestamp`, `actor_id` (FK → users), `actor_role` (string), `action` (string), `entity` (string), `entity_id` (nullable), `before_value` (json nullable), `after_value` (json nullable).
  - `AuditLogger::record(User $actor, string $action, string $entity, ?int $entityId = null, ?array $before = null, ?array $after = null): AuditLog`
  - `AuditLog` throws `LogicException` from any `update()` or `delete()` call.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_recording_an_action_writes_a_row_with_actor_action_and_entity(): void
  public function test_audit_log_row_cannot_be_updated(): void     // expects LogicException
  public function test_audit_log_row_cannot_be_deleted(): void     // expects LogicException
  public function test_before_and_after_values_are_persisted_as_json(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=AuditLoggerTest`
  Expected: FAIL — class `AuditLogger` not found.

- [ ] **Step 3: Implement the migration, model, and logger**

  `AuditLogger::record()` is the single write path used by every later task. `AuditLog::update()` and `AuditLog::delete()` throw `LogicException('Audit_Log is append-only')`. The database-level `INSERT`-only grant for `audit_logs` is **not** in this phase — the spec assigns it to Phase 7 (`concept/10-build-phases.md`); the handoff is recorded in the "Not covered" note at the end of this plan.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=AuditLoggerTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: append-only audit log and logger (phase 1, task 3)"
  ```

---

### Task 4: Sign in and sign out

**Files:**
- Create: `app/Http/Controllers/Auth/LoginController.php`
- Create: `app/Http/Requests/Auth/LoginRequest.php`
- Create: `app/Services/SessionTerminator.php`
- Create: `resources/views/auth/login.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Auth/LoginTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `AccountStatus`), Task 3 (`AuditLogger`).
- Produces: `GET /signin` renders the form; `POST /signin` authenticates; `POST /logout` ends the session. `Auth::attempt(['email' => …, 'password' => …], $remember = false)` is the only authentication call — never `Auth::login` with an unverified user. `SessionTerminator::terminateAllSessions(User $user): void` — invalidates every authenticated session for that user immediately; produced here and consumed by the revoke paths in Tasks 8, 9, and 10.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_valid_credentials_authenticate_and_redirect_to_the_role_dashboard(): void
  public function test_incorrect_password_shows_email_or_password_salah(): void
  public function test_inactive_account_shows_akun_anda_dinonaktifkan(): void
  public function test_successful_sign_in_is_written_to_the_audit_log_with_action_masuk(): void
  public function test_logout_ends_the_session_and_is_written_to_the_audit_log_with_action_keluar(): void
  public function test_logout_terminates_all_sessions_for_that_user(): void
  public function test_email_is_matched_case_insensitively_and_trimmed(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=LoginTest`
  Expected: FAIL — route `/signin` not defined.

- [ ] **Step 3: Implement the request, controller, and view**

  `LoginRequest::authenticate()` throws `ValidationException` with `Email atau password salah` when the credentials do not match, and `Akun Anda dinonaktifkan` when the matched account has `status = nonaktif`. On success: `Auth::attempt()`, then `AuditLogger::record($user, 'masuk', 'akun', $user->id)`. Redirect target per role: `client` → `/client`, `staff` → `/dashboard`, `manager` → `/dashboard`, `owner` → `/owner`, `web_manager` → `/admin`.

  These are the spec's own routes (`concept/pages/client-dashboard.md`, `manager-dashboard.md`, `owner-overview.md`, `web-manager.md`) — the Staff and Manager dashboard is `/dashboard`, **not** `/manager/dashboard`. Task 4 also registers these four role landing routes as minimal authenticated placeholders, so a successful sign-in never redirects into a 404; later phases fill in their content.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=LoginTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: sign in and sign out (phase 1, task 4)"
  ```

---

### Task 5: Client registration

**Files:**
- Create: `app/Http/Controllers/Auth/RegisterController.php`
- Create: `app/Http/Requests/Auth/RegisterRequest.php`
- Create: `resources/views/auth/register.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Auth/RegisterTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`), Task 3 (`AuditLogger`).
- Produces: `GET /register` renders the form; `POST /register` creates a `client` account, authenticates it immediately, records `daftar` in the audit log, and redirects to `/booking`.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_registration_creates_a_client_account_and_logs_it_in(): void
  public function test_password_shorter_than_eight_characters_is_rejected(): void
  public function test_password_confirmation_must_match(): void
  public function test_duplicate_email_is_rejected_inline(): void
  public function test_duplicate_telepon_is_rejected_inline(): void
  public function test_registration_is_written_to_the_audit_log_with_action_daftar(): void
  public function test_email_variants_do_not_create_two_accounts(): void   // Review Focus 1 + 5
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=RegisterTest`
  Expected: FAIL — route `/register` not defined.

- [ ] **Step 3: Implement the request, controller, and view**

  `RegisterRequest` rules: `email` required|email|unique:users; `telepon` required|unique:users; `password` required|min:8|confirmed. Normalise `email` with `Str::lower(trim(...))` **before** the unique check, and normalise `telepon` by stripping spaces, `+`, `-`, and parentheses so `0812-111` and `0812111` are the same number. The unique rules stay in place as the race-condition backstop (Review Focus 1) — the database constraint is what actually prevents the duplicate.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=RegisterTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: client registration (phase 1, task 5)"
  ```

---

### Task 6: Authorization core — policies and gates

**Files:**
- Create: `app/Policies/UserPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/Authz/RoleMatrixTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`, `Module`, `StaffSubclass`).
- Produces: `UserPolicy` with `manageStaff(User $actor, ?User $target = null): bool`, `manageManagers(User $actor, ?User $target = null): bool`, `manageWebManager(User $actor, ?User $target = null): bool`, `approve(User $actor): bool`; Gate names `manage-staff`, `manage-managers`, `manage-web-manager`, `approve`. `User::moduleCapability(Module $module, string $ability): bool` — Manager `true` for every module; Owner `true` for `read`, `false` for `write`; Staff their `staffModulePermission()` value; Client `false` for both (a Client sees only their *own* bookings and budget summary, which are self-scoped queries, not operational-module access); Web Manager `true` for `read`, `false` for `write` — the technical role's operational data is read-only per spec key rule 6 and `AGENTS.md`.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_manager_may_manage_staff(): void
  public function test_manager_may_not_manage_another_manager(): void
  public function test_manager_may_not_manage_the_owner(): void
  public function test_manager_may_not_grant_permissions_above_their_own_level(): void
  public function test_owner_may_manage_managers_and_the_web_manager(): void
  public function test_owner_is_read_only_over_operational_modules(): void
  public function test_client_and_guest_have_no_account_management_access(): void
  public function test_web_manager_may_not_approve(): void
  public function test_web_manager_has_read_only_access_to_operational_modules(): void
  public function test_client_has_no_access_to_operational_modules(): void
  public function test_staff_module_access_follows_the_manager_set_toggles(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=RoleMatrixTest`
  Expected: FAIL — policy class not found.

- [ ] **Step 3: Implement the policy and register the gates**

  Register the policy in `AppServiceProvider::boot()` and expose the four Gate names. The "above their own level" rule lives in the policy, not the request, so it holds whatever the payload contains.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=RoleMatrixTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: role policies and gates (phase 1, task 6)"
  ```

---

### Task 7: Owner bootstrap command

**Files:**
- Create: `app/Console/Commands/CreateOwnerCommand.php`
- Test: `tests/Feature/Console/CreateOwnerCommandTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`), Task 3 (`AuditLogger`).
- Produces: `php artisan tendaroder:create-owner {--name=} {--email=} {--telepon=} {--password=}` — creates the first Owner account, refuses when an active Owner already exists, writes `buat` to the audit log. `--telepon` is required because the spec's `User` table makes `telepon` mandatory (`NOT NULL`, unique).

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_command_creates_an_owner_account(): void
  public function test_command_requires_a_phone_number(): void
  public function test_command_refuses_when_an_active_owner_already_exists(): void
  public function test_created_owner_password_is_hashed(): void
  public function test_command_writes_an_audit_log_entry(): void
  public function test_audit_log_entry_never_contains_the_password(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=CreateOwnerCommandTest`
  Expected: FAIL — command not defined.

- [ ] **Step 3: Implement the command**

  This command exists because the spec has a bootstrap hole: only the Owner may create Managers, so no in-app screen can create the first Owner. Prompt for any missing option, refuse with a non-zero exit code if an Owner with `status = aktif` exists, create the account with `peran = owner`.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=CreateOwnerCommandTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: owner bootstrap command (phase 1, task 7)"
  ```

---

### Task 8: Manager — manage Staff accounts

**Files:**
- Create: `app/Http/Controllers/Manager/StaffController.php`
- Create: `app/Http/Requests/Manager/StoreStaffRequest.php`
- Create: `resources/views/manager/staff/index.blade.php`
- Create: `resources/views/manager/staff/create.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Manager/StaffManagementTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `StaffSubclass`, `Module`), Task 3 (`AuditLogger`), Task 4 (`SessionTerminator`), Task 6 (`manage-staff` gate).
- Produces: `GET /manager/staff` (list: ID, Nama, Email, Sub-kelas, Izin, Status, Aksi), `GET|POST /manager/staff/create`, `POST /manager/staff/{user}/revoke`, `POST /manager/staff/{user}/reactivate`. `StoreStaffRequest` fields: `nama` required, `email` required|email|unique:users, `password_awal` required|min:8, `sub_kelas_staff` required and one of the four sub-classes, `izin_modul` an array keyed by the four modules with `read`/`write` booleans.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_manager_sees_the_staff_list_with_sub_class_and_status(): void
  public function test_manager_creates_a_staff_account_with_sub_class_and_module_toggles(): void
  public function test_new_staff_account_is_written_to_the_audit_log_with_action_buat(): void
  public function test_revoke_sets_the_account_nonaktif_and_never_deletes_it(): void
  public function test_revoke_is_written_to_the_audit_log_with_action_revoke(): void
  public function test_reactivate_restores_the_account(): void
  public function test_reactivated_staff_can_sign_in_again(): void
  public function test_manager_cannot_open_the_staff_screen(): void          // client + staff get 403
  public function test_manager_cannot_revoke_the_owner_or_another_manager(): void
  public function test_manager_cannot_grant_module_access_above_their_own_level(): void  // Review Focus 3
  public function test_duplicate_email_on_staff_creation_shows_an_error(): void
  public function test_empty_staff_list_shows_belum_ada_staff(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=StaffManagementTest`
  Expected: FAIL — route `/manager/staff` not defined.

- [ ] **Step 3: Implement the controller, request, and views**

  Every mutating route calls `Gate::authorize('manage-staff', $targetUser)` before acting, so a crafted request cannot bypass the ceiling (Review Focus 3). Revoke sets `status = nonaktif` and records `revoke`; it never deletes the row, and its data stays. Revoke must also terminate the target's live session — call `SessionTerminator::terminateAllSessions()` (produced in Task 4).

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=StaffManagementTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: manager staff administration (phase 1, task 8)"
  ```

---

### Task 9: Owner — manage Manager accounts

**Files:**
- Create: `app/Http/Controllers/Owner/ManagerController.php`
- Create: `app/Http/Requests/Owner/StoreManagerRequest.php`
- Create: `resources/views/owner/managers/index.blade.php`
- Create: `resources/views/owner/managers/create.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Owner/ManagerManagementTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`), Task 3 (`AuditLogger`), Task 4 (`SessionTerminator`), Task 6 (`manage-managers` gate).
- Produces: `GET /owner/managers` (list + status), `GET|POST /owner/managers/create`, `POST /owner/managers/{user}/revoke`, `POST /owner/managers/{user}/reactivate`. `StoreManagerRequest` fields: `nama` required, `email` required|email|unique:users, `password_awal` required|min:8.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_owner_creates_a_manager_account(): void
  public function test_new_manager_account_is_written_to_the_audit_log_with_action_buat(): void
  public function test_owner_revokes_and_reactivates_a_manager(): void
  public function test_revoked_manager_cannot_sign_in(): void
  public function test_manager_and_client_cannot_open_the_owner_managers_screen(): void
  public function test_owner_screen_does_not_list_staff_or_web_manager_accounts(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=ManagerManagementTest`
  Expected: FAIL — route `/owner/managers` not defined.

- [ ] **Step 3: Implement the controller, request, and views**

  The list shows Manager accounts only. This screen is account administration; per the spec the Owner remains read-only over operational data, so no operational data is exposed here.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=ManagerManagementTest`
  Expected: PASS.

- [ ] **Step 5: Commit**

  ```bash
  git add -A && git commit -m "feat: owner manager administration (phase 1, task 9)"
  ```

---

### Task 10: Owner — the single Web Manager slot, with 2FA

**Files:**
- Create: `app/Http/Controllers/Owner/WebManagerController.php`
- Create: `app/Http/Requests/Owner/StoreWebManagerRequest.php`
- Create: `app/Services/TwoFactorService.php`
- Create: `resources/views/owner/web-manager/index.blade.php`
- Create: `resources/views/owner/web-manager/create.blade.php`
- Create: `database/migrations/XXXX_XX_XX_000003_add_two_factor_columns_to_users_table.php`
- Modify: `app/Models/User.php` (add `two_factor_secret`, `two_factor_confirmed_at`)
- Test: `tests/Feature/Owner/WebManagerManagementTest.php`, `tests/Feature/Auth/TwoFactorTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `Role`), Task 3 (`AuditLogger`), Task 4 (`SessionTerminator`), Task 6 (`manage-web-manager` gate).
- Produces: `GET /owner/web-manager` (status: active/inactive, last sign-in), `GET|POST /owner/web-manager/create`, `POST /owner/web-manager/{user}/revoke`. `StoreWebManagerRequest` fields: `nama` required, `email` required|email|unique:users, `telepon` required|unique:users (the `users` table makes it mandatory — the spec's field list omits it), `password_awal` required|min:8, `password_awal_confirmation` required|same:password_awal. `TwoFactorService::enrol(User $user): string` generates the TOTP secret, stores it encrypted and returns it; `TwoFactorService::verify(User $user, string $code): bool` checks a submitted code. Packages: `pragmarx/google2fa` v9.1.0 + `bacon/bacon-qr-code` v3.1.1 (SVG renderer, no imagick/gd). The secret is generated on the **Web Manager's first sign-in**, never by the Owner.

- [ ] **Step 1: Confirm a TOTP package via context7 and pin it**

  Resolve the current Laravel-idiomatic TOTP library, confirm its API for secret generation and code verification, and confirm its Laravel version support. Prefer a package that works without a headless browser and can render the enrolment QR/otpauth URI as a string.

- [ ] **Step 2: Write the failing test**

  ```php
  public function test_owner_creates_a_web_manager_account(): void
  public function test_creating_a_web_manager_revokes_the_previously_active_one(): void
  public function test_at_most_one_web_manager_is_active_after_concurrent_creations(): void  // Review Focus 4
  public function test_owner_revokes_the_web_manager_without_deleting_audit_entries(): void
  public function test_web_manager_sign_in_requires_a_two_factor_code(): void
  public function test_web_manager_reaches_the_admin_area_only_after_two_factor_succeeds(): void
  public function test_invalid_two_factor_code_is_rejected(): void
  public function test_manager_cannot_see_or_manage_the_web_manager_account(): void
  public function test_web_manager_account_creation_is_written_to_the_audit_log(): void
  ```

- [ ] **Step 3: Run the test to verify it fails**

  Run: `php artisan test --filter=WebManagerManagementTest`
  Expected: FAIL — route `/owner/web-manager` not defined.

- [ ] **Step 4: Implement the controller, request, views, and 2FA service**

  Create the new Web Manager and revoke the previous one **inside one database transaction** with a row lock on the existing active Web Manager, so the "at most one active" invariant holds even if two requests interleave (Review Focus 4). A row lock alone is insufficient when no active Web Manager exists yet (no row to lock), so the critical section is also guarded by a MariaDB advisory lock — `GET_LOCK('tendaroder.web_manager.slot', 10)` before the transaction, `RELEASE_LOCK(...)` in a `finally`. Add `two_factor_secret` and `two_factor_confirmed_at` through a **new** migration — do not edit Task 2's `create_users_table` migration, which has already run. Store the TOTP secret with Laravel's `encrypted` cast; never write it to the audit log or to any view other than the Web Manager's own enrolment page, and never render the QR through a third-party service. Revoking the Web Manager must not delete audit log rows or snapshots.

- [ ] **Step 5: Run the test to verify it passes**

  Run: `php artisan test --filter=WebManagerManagementTest --filter=TwoFactorTest`
  Expected: PASS.

- [ ] **Step 6: Commit**

  ```bash
  git add -A && git commit -m "feat: web manager slot with two-factor authentication (phase 1, task 10)"
  ```

---

### Task 11: Session security — revoke termination and idle timeout

**Files:**
- Create: `app/Http/Middleware/EnsureAccountIsActive.php`
- Create: `app/Http/Middleware/EnforceIdleTimeout.php`
- Modify: `app/Providers/AppServiceProvider.php` (or `bootstrap/app.php`) — register the middleware
- Test: `tests/Feature/Auth/SessionSecurityTest.php`

**Interfaces:**
- Consumes: Task 2 (`User`, `AccountStatus`), Task 4 (`SessionTerminator`, session guard), Task 8 (revoke flow).
- Produces:
  - `EnsureAccountIsActive` — on every authenticated request, logs the user out and invalidates the session if `status = nonaktif` (Review Focus 2).
  - `EnforceIdleTimeout` — ends the session after 30 minutes without activity, applied to the `web_manager` role only.

- [ ] **Step 1: Write the failing test**

  ```php
  public function test_revoked_account_is_logged_out_on_its_next_request(): void   // Review Focus 2
  public function test_revoked_web_manager_session_is_terminated_immediately(): void
  public function test_web_manager_session_ends_after_thirty_inactive_minutes(): void
  public function test_active_web_manager_session_survives_activity_under_thirty_minutes(): void
  public function test_other_roles_are_not_subject_to_the_thirty_minute_timeout(): void
  ```

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test --filter=SessionSecurityTest`
  Expected: FAIL — middleware not registered.

- [ ] **Step 3: Implement the middleware and the session terminator**

  `EnsureAccountIsActive` runs on every authenticated request and re-reads the account status, so a revocation takes effect on the victim's very next request even without an explicit push. `EnforceIdleTimeout` records the last-activity timestamp in the session and applies the 30-minute rule to `web_manager` accounts only, per the spec.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test --filter=SessionSecurityTest`
  Expected: PASS.

- [ ] **Step 5: Run the full suite and commit**

  Run: `php artisan test`
  Expected: all tests PASS.
  ```bash
  git add -A && git commit -m "feat: session termination and idle timeout (phase 1, task 11)"
  ```

---

## Spec Coverage

| Spec requirement | Task |
|---|---|
| `03` sign-in fields, errors, role redirect | 4 |
| `03` logout ends session, returns to `/signin` | 4 |
| `03` registration fields, validation, auto-login, audit | 5 |
| `03` Manager creates Staff (sub-class + module toggles) | 8 |
| `03` revoke / reactivate, data never deleted | 8, 9, 10 |
| `03` Owner administers Managers | 9 |
| `03` Owner administers the single Web Manager + 2FA | 10 |
| `03` passwords hashed; no manual reset | 2, 5, 8, 9, 10 |
| `03` revoke terminates the active session | 11 |
| `03` Web Manager 30-minute idle timeout | 11 |
| `03` all account actions audited | 3, 4, 5, 7, 8, 9, 10 |
| `02` five roles + Guest-is-absent | 2 |
| `02` four staff sub-classes, four modules, read/write toggles | 2, 6, 8 |
| `02` Manager cannot touch Owner/Manager, cannot grant above own level | 6, 8 |
| `02` Owner read-only over operational data | 6, 9 |
| `02` Web Manager cannot approve | 6 |
| `02` only Owner creates the Web Manager, max one active | 10 |
| `09` `User` table fields | 2 |
| `09` `Audit_Log` fields, append-only | 3 |
| `09` core tables + User as migrations | 2 (+ Phase 2 domain tables) |
| `pages/signin-register.md` field table, inline duplicate errors, empty state | 4, 5 |
| `pages/staff-management.md` list columns, add-staff fields, states | 8 |

**Not covered by this phase (deliberately):** the domain tables `Event`, `Kebutuhan_Event`, `Vendor`, `Event_Vendor`, `Budget_Event`, `Pengeluaran` — `10-build-phases.md` Phase 1 mentions "core tables + User", but those tables carry no behaviour until Phase 2, so they are created there with their models. The `INSERT`-only database grant on `audit_logs` belongs to Phase 7 per `10-build-phases.md`; Task 3 enforces append-only in code until then.

## Decisions Taken — confirm or override before Task 1

| Decision | Choice | Why it is a decision |
|---|---|---|
| Table naming | Spec names lowercased and pluralised: `User`→`users`, `Audit_Log`→`audit_logs` | The spec fixes Indonesian column names (`nama`, `telepon`, `peran`) but not table casing; Laravel and MySQL conventions want lowercase plural. The column mapping stays verbatim, so no domain field is renamed. |
| Auth scaffolding | Hand-written on Laravel's built-in session guard | Breeze/Fortify/Jetstream bring their own registration, username/email options, and password-reset flows, all of which conflict with `03` (no username, phone required, no manual reset). |
| Audit log timing | Created in Phase 1, not Phase 6 | `03` requires every account action to be audited. Retrofitting a logger into six features later is far costlier than adding it now. The DB-layer grant still lands in Phase 7. |
| First Owner | A CLI command, `tendaroder:create-owner` | The spec has a bootstrap hole — only the Owner may create Managers, so no screen can create the first Owner. |
| Test runner | Whatever the scaffold ships (PHPUnit unless the skeleton says otherwise) | Confirmed in Task 1 Step 1 via context7; do not install both runners. |
| 2FA | TOTP inside Phase 1 | The spec makes 2FA mandatory for the Web Manager. If you would rather ship Phase 1 without it, Task 10 splits: keep the single-active-slot invariant and defer TOTP to its own plan. |
| Version control | `git init` in Task 1 | The repo is not under version control today, and every task in this plan ends with a commit. |

## Prerequisites Before Task 1

1. **Install the toolchain** (not yet done — the machine has no PHP, Composer, or MariaDB):
   ```bash
   zenity --password | sudo -S pacman -Syu --needed php composer mariadb php-intl php-gd
   ```
   The package database is 45 updates behind and includes `linux-cachyos` and `linux-cachyos-nvidia-open` (both `7.3.0-3 → 7.3.0-4`), so Arch requires a full `-Syu` rather than a partial install. **Reboot afterwards** to pick up the new kernel. Confirm the PHP version floor that the pinned Laravel release requires (Task 1 Step 1) before installing, and add that package if it is not the one `-Syu` already pulls in.
2. **Initialise MariaDB** on Arch: `mariadb-install-db --user=mysql --basedir=/usr --datadir=/var/lib/mysql`, then `systemctl enable --now mariadb`. The fresh install's root uses unix_socket auth, so `sudo mariadb` works without a password.
3. **Filesystem caveat:** the repo lives on an NTFS partition (`ntfs3`). POSIX permissions and case sensitivity both work (verified), but `vendor/` holds ~10k files, so Composer will be slow there and a `composer clear-cache` may be needed if the drive is ever unplugged mid-write.
4. **Context7** must be loaded before writing any call into Laravel or the TOTP package — Task 1 Step 1 and Task 10 Step 1 are the two points where it applies.

