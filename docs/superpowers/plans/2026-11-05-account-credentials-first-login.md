# Account Credentials + Forced First-Login Reset — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Set real demo credentials for Owner/Manager/Web Manager and force a first-login password reset for them and for every Manager-created staff account.

**Architecture:** Reuse the existing `harus_ganti_password` flag → `ForceInitialPasswordChange` middleware → `/password/awal` change-screen pipeline (already role-agnostic). The work is wiring the flag into the seeders, the Manager staff-creation controller, the live preview DB, and the tests.

**Tech Stack:** Laravel 12 (PHP), MySQL/MariaDB, PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-11-05-account-credentials-first-login-design.md`

## Global Constraints

- Emails: `owner@tendaroderindonesia.my.id`, `manager@tendaroderindonesia.my.id`, `developer@tendaroderindonesia.my.id`.
- Passwords: `owner@tendaroder`, `manager@tendaroder`, `developer@tendaroder` (hashed via `Hash::make`; never in logs).
- `harus_ganti_password` is NOT fillable — set it after `User::create` via `$user->harus_ganti_password = true; $user->save();`.
- Staff/client demo accounts unchanged. Client registration unchanged.
- Web Manager 2FA enrolment untouched (same user row).
- Audit log: password never stored — `after_value` records `kata_sandi => 'diganti'` + flag false.
- Repo stays architecture-only: `sql.zip` + deploy bundle are untracked artifacts rebuilt at the end.
- Both branches advance together (ff after every code commit).

## Review Focus

- **Seed re-run on a DB already seeded with old emails:** the `DemoSeeder` guard keys on the owner email; if it only checks the new email, a pre-migration DB would re-seed everything (duplicates). Guard must accept either old or new owner email.
- **Manager-created staff while flag set:** after creation, the staff account must be locked out of everything except `/password/awal` — verified by a full first-sign-in flow test.
- **Web Manager 2FA ordering:** two-factor routes stay reachable while flagged (middleware already allows `two-factor.*`); the change screen comes after 2FA. Not altered, but the new tests must not break that path.
- **Validation failure on staff creation:** flag is only set on successful create, so a failed validation must leave no partial row (route test already covers; flag assertion only on success).
- **Owner flow:** an Owner who logs in with the seeded password lands on `/password/awal` before the owner dashboard.

---

### Task 1: Seeders — new credentials + first-login flag for Owner/Manager/Web Manager

**Files:**
- Modify: `database/seeders/DemoSeeder.php` (guard line 43; Owner block 56–63; Manager block 65–72; Web Manager block 113–120)
- Modify: `database/seeders/DemoOperationalSeeder.php` (`seedUsers` 76–77, 104; `upsertUser` 107–127; `owner()` 134–137)
- Modify: `database/seeders/DemoPublicSeeder.php` (`authorId()` fallback list line 201)

**Interfaces:**
- Produces: `DemoOperationalSeeder::upsertUser(string $email, string $nama, Role $peran, string $telepon, ?StaffSubclass $subKelas = null, array $izinModul = [], bool $harusGantiPassword = false): User` — new final param.

- [ ] **Step 1: `DemoSeeder` guard accepts old or new owner email**

Replace `User::where('email', 'owner@tendaroder.test')->exists()` with `User::whereIn('email', ['owner@tendaroder.test', 'owner@tendaroderindonesia.my.id'])->exists()` (Review Focus: no duplicate re-seed on pre-migration DBs).

- [ ] **Step 2: `DemoSeeder` — Owner block**

`nama` stays `Ratna Kusuma`; email → `owner@tendaroderindonesia.my.id`; `'password' => Hash::make('owner@tendaroder')`; add `'harus_ganti_password' => true`.

- [ ] **Step 3: `DemoSeeder` — Manager block**

`nama` stays `Dedi Pratama`; email → `manager@tendaroderindonesia.my.id`; `'password' => Hash::make('manager@tendaroder')`; add `'harus_ganti_password' => true`.

- [ ] **Step 4: `DemoSeeder` — Web Manager block**

`nama` stays `Fajar Nugroho`; email → `developer@tendaroderindonesia.my.id`; `'password' => Hash::make('developer@tendaroder')`; add `'harus_ganti_password' => true`.

- [ ] **Step 5: `DemoOperationalSeeder::upsertUser` takes the flag**

Add `bool $harusGantiPassword = false` as the last parameter; include `'harus_ganti_password' => $harusGantiPassword` in the `updateOrCreate` values array.

- [ ] **Step 6: `DemoOperationalSeeder::seedUsers` call sites**

Owner, Manager, Web Manager (lines 76, 77, 104) pass the new emails and `true` for the flag. Staff/client call sites unchanged.

- [ ] **Step 7: `DemoOperationalSeeder::owner()` + `DemoPublicSeeder::authorId()`**

`owner()` looks up `owner@tendaroderindonesia.my.id`. `authorId()` fallback list → `['staff.marketing@tendaroder.test', 'developer@tendaroderindonesia.my.id']`.

- [ ] **Step 8: Verify**

Run: `php -l database/seeders/DemoSeeder.php && php -l database/seeders/DemoOperationalSeeder.php && php -l database/seeders/DemoPublicSeeder.php` — all "No syntax errors". Then:
`rg -n "tendaroder\.test" database/seeders/` — only staff/client emails remain in the seeders.

- [ ] **Step 9: Commit**

```bash
git add database/seeders/DemoSeeder.php database/seeders/DemoOperationalSeeder.php database/seeders/DemoPublicSeeder.php
git commit -m "data: real demo credentials + first-login flag for Owner/Manager/Web Manager"
```

---

### Task 2: Manager-created staff accounts are forced to reset at first sign-in

**Files:**
- Modify: `app/Http/Controllers/Manager/StaffController.php` (`store`, ~84–110)
- Modify: `tests/Feature/Manager/StaffManagementTest.php` (creation test 58–83; audit test 85–115)
- Modify: `app/Http/Requests/Auth/InitialPasswordRequest.php` (header comment 14–20)
- Modify: `app/Http/Controllers/Auth/InitialPasswordController.php` (header comment 16–22)

**Interfaces:**
- Consumes: existing `App\Models\User::mustChangePassword()`, `/password/awal` routes (`password.awal.edit` / `password.awal.update`), `InitialPasswordRequest` (`password_awal`, `password_awal_confirmation`).
- Produces: audit `after_value` for staff creation now includes `'harus_ganti_password' => true`.

- [ ] **Step 1: Extend the staff-creation test**

In `test_manager_creates_a_staff_account_with_sub_class_and_module_toggles`, after the `Hash::check` assertion add:

```php
// The Manager sets the initial password; the staff account must
// replace it at its first sign-in.
$this->assertTrue($staff->mustChangePassword());
```

- [ ] **Step 2: Extend the audit test**

In `test_new_staff_account_is_written_to_the_audit_log_with_action_buat`, add `'harus_ganti_password' => true` to the expected `after_value` array (between `status` and the comment below).

- [ ] **Step 3: Write the first-sign-in flow test**

Add to `StaffManagementTest` (after `test_new_staff_account_…`):

```php
public function test_new_staff_first_signin_is_forced_to_change_password(): void
{
    $manager = User::factory()->create(['peran' => Role::Manager]);
    $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());

    $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();

    // The dashboard is unreachable while the initial password stands.
    $this->actingAs($staff)->get(route('dashboard'))
        ->assertRedirect(route('password.awal.edit'));

    // The change screen is the only way through.
    $this->actingAs($staff)->post(route('password.awal.update'), [
        'password_awal' => 'baru-panjang-aman',
        'password_awal_confirmation' => 'baru-panjang-aman',
    ])->assertRedirect(route('dashboard'));

    $staff->refresh();

    $this->assertFalse($staff->mustChangePassword());
    $this->assertTrue(Hash::check('baru-panjang-aman', $staff->password));

    // The change is audited with the flag in both halves.
    $log = AuditLog::query()->where('action', 'ubah')->where('entity', 'akun')->sole();
    $this->assertArrayHasKey('harus_ganti_password', $log->before_value);
    $this->assertSame('diganti', $log->after_value['kata_sandi']);
}
```

(Confirm `AuditLog` and `Hash` are imported in the test file; add `use Illuminate\Support\Facades\Hash;` if missing.)

- [ ] **Step 4: Run the new tests to verify they fail**

Run: `php artisan test --filter=StaffManagementTest`
Expected: FAIL — `mustChangePassword()` returns false / audit `after_value` has no flag / redirect goes to home instead of `password.awal.edit`.

- [ ] **Step 5: Implement in `StaffController@store`**

Inside the `DB::transaction`, after `User::create(...)` and before `AuditLogger::record(...)`:

```php
// The Manager sets the initial password; the staff account must
// replace it at its first sign-in (user decision 2026-11-05).
$staff->harus_ganti_password = true;
$staff->save();
```

Add `'harus_ganti_password' => true` to the audit `after_value` array.

- [ ] **Step 6: Update the stale docblocks**

`InitialPasswordRequest` header: replace "the Web Manager set its initial password" with the general rule (the flag is set by whoever creates the account — Web Manager, Manager, or the demo seed). Same for `InitialPasswordController` header ("The Web Manager sets the first password of the accounts it creates and resets" → "An account that carries its initial password (set by the Web Manager, the Manager, or the demo seed)").

- [ ] **Step 7: Run the suite**

Run: `php artisan test --filter=StaffManagementTest` → PASS. Then `php artisan test` → 1010+ tests, all pass (4 skipped).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Manager/StaffController.php app/Http/Requests/Auth/InitialPasswordRequest.php app/Http/Controllers/Auth/InitialPasswordController.php tests/Feature/Manager/StaffManagementTest.php
git commit -m "feat: Manager-created staff must reset their initial password at first sign-in"
```

---

### Task 3: Apply the new credentials + flag to the live preview DB

**Files:**
- No source changes; one-off script against `test_preview_main`.

- [ ] **Step 1: Update the three user rows**

Run (from repo root):

```php
DB_DATABASE=test_preview_main php -r '
require "vendor/autoload.php"; $app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$updates = [
    "owner@tendaroder.test" => ["owner@tendaroderindonesia.my.id", "owner@tendaroder"],
    "manager@tendaroder.test" => ["manager@tendaroderindonesia.my.id", "manager@tendaroder"],
    "webmanager@tendaroder.test" => ["developer@tendaroderindonesia.my.id", "developer@tendaroder"],
];
foreach ($updates as $old => [$email, $password]) {
    $n = Illuminate\Support\Facades\DB::table("users")
        ->where("email", $old)
        ->update(["email" => $email, "password" => Illuminate\Support\Facades\Hash::make($password), "harus_ganti_password" => true]);
    echo $old." -> ".$email." (".$n." row)\n";
}
'
```

Expected: three lines, each `(1 row)`.

- [ ] **Step 2: Verify the rows**

Run:

```php
DB_DATABASE=test_preview_main php -r '
require "vendor/autoload.php"; $app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (Illuminate\Support\Facades\DB::table("users")->whereIn("peran", ["owner","manager","webmanager"])->get(["id","email","peran","harus_ganti_password"]) as $u) {
    echo "#{$u->id} [{$u->peran}] {$u->email} harus_ganti_password=".var_export($u->harus_ganti_password, true)."\n";
}
'
```

Expected: three rows, new emails, `harus_ganti_password=true`. Also confirm no other table references the old emails (`rg` none — emails are only on `users`).

---

### Task 4: Full suite, rebuild exports, push

**Files:**
- Rebuild: `database/dumps/sql.zip`, `deploy/Tendaroder-cpanel-ROOT.zip`
- Commit: docs (`docs/superpowers/specs/2026-11-05-account-credentials-first-login-design.md`, this plan)

**Interfaces:**
- Consumes: Task 1–3 code + live DB state.

- [ ] **Step 1: Full suite**

Run: `php artisan test` → all pass (4 skipped).

- [ ] **Step 2: Rebuild `sql.zip`**

Dump `test_preview_main` → `database/dumps/tendaroder-demo-20261105.sql` → zip as `sql.zip` (same commands as the previous export; delete the intermediate `.sql`).

- [ ] **Step 3: Rebuild the cPanel bundle**

Run `bash scripts/build-cpanel-bundle.sh`, copy `.env` into `deploy/cpanel-root/.env`, apply the production overrides (`APP_ENV=production`, `APP_URL=https://tendaroderindonesia.my.id`, `SESSION_SECURE_COOKIE=true`), zip `deploy/cpanel-root` → `deploy/Tendaroder-cpanel-ROOT.zip`.

- [ ] **Step 4: Verify the bundle**

```python
import zipfile
z = zipfile.ZipFile("deploy/Tendaroder-cpanel-ROOT.zip")
sql = z.read("database/dumps/install.sql").decode()
assert z.testzip() is None
for email in ("owner@tendaroderindonesia.my.id", "manager@tendaroderindonesia.my.id", "developer@tendaroderindonesia.my.id"):
    assert email in sql, email
print("ok")
```

Expected: `ok`.

- [ ] **Step 5: Commit docs + push**

```bash
git add docs/superpowers/specs/2026-11-05-account-credentials-first-login-design.md docs/superpowers/plans/2026-11-05-account-credentials-first-login.md
git commit -m "docs: design + plan for account credentials and first-login reset"
git push origin staging/demo
git checkout main && git merge --ff-only staging/demo && git push origin main
git ls-remote origin
```

Expected: both refs at the same new head.

- [ ] **Step 6: Report**

Summarize: new credentials, forced-reset behavior, what the deploy needs (re-extract bundle, clear `bootstrap/cache/*.php`, re-run `install.php` on a fresh DB), and the one caveat that these credentials ship in the bundle.
