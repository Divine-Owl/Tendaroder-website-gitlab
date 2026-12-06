# 2026-11-05 — Account credentials + forced first-login password reset (design)

## Intent & why

The demo's top accounts ship with a shared throwaway password (`password`).
The Owner wants real credentials for the three principal accounts, and every
account that starts with a manager-chosen password must be forced to replace
it at first sign-in, so the shared/initial secret never persists.

## Goals

- Owner account: `owner@tendaroderindonesia.my.id` / `owner@tendaroder`.
- Manager account: `manager@tendaroderindonesia.my.id` / `manager@tendaroder`
  (user confirmed the typo — "tenaroder" was a mistake).
- Web Manager account: `developer@tendaroderindonesia.my.id` /
  `developer@tendaroder`.
- These three are flagged `harus_ganti_password = true` so the first sign-in
  lands on the forced password-change screen.
- Staff accounts created by the Manager must also be flagged, so new staff
  reset their initial password at first login.
- Demo DB (`test_preview_main`) updated to match; seeder updated so fresh
  installs (bundle `install.sql`) carry the same state.
- Suite green; both branches (main, staging/demo) pushed; deploy bundle +
  `sql.zip` rebuilt.

## Non-goals / anti-goals

- No new auth system: reuse the existing flag + middleware + change screen.
- No soft "encourage" nudges — the enforced gate is the whole point.
- Client demo account (`client@tendaroder.test`) stays as-is (signs up
  itself in real life).
- Staff demo accounts (`staff.event@…`, `staff.keuangan@…`,
  `staff.marketing@…`) stay as-is for now (user: "yes, for now").
- No changes to 2FA enrolment of the Web Manager (secret stays on the same
  user row).

## What exists today (verified)

- `users.harus_ganti_password` boolean (default false) — migration
  `0001_01_01_000019_add_harus_ganti_password_to_users_table.php`.
- `User::mustChangePassword()`, cast `'harus_ganti_password' => 'boolean'`.
- `ForceInitialPasswordChange` — **global** middleware (bootstrap/app.php):
  any signed-in user with the flag is sent to `/password/awal` (GET/POST),
  except logout, two-factor and the change screen itself. Role-agnostic.
- `InitialPasswordController` — clears the flag + rewrites the hash in one
  transaction with an audit row (`ubah` / `akun`; before
  `harus_ganti_password => true`, after `kata_sandi => 'diganti'` + false).
- Web Manager's `UserController` already sets the flag when it creates/resets
  accounts (tests: `WebManager/InitialPasswordTest`).

## Gap found

- Manager's `StaffController@store` creates staff with `password_awal` but
  **does not set `harus_ganti_password`** — manager-created staff never get
  prompted today.
- Seeder (`DemoSeeder`, `DemoOperationalSeeder`, `DemoPublicSeeder`) creates
  Owner/Manager/Web Manager with `password` and no flag.

## Approach (chosen)

Reuse the existing flag pipeline end-to-end; only wire it to the accounts
that should carry it.

1. **Seeder** (`DemoSeeder`): Owner/Manager/Web Manager get the new emails,
   the new passwords (`Hash::make`), and `harus_ganti_password => true`.
   Update the idempotency guard email to the new owner email. Update
   `DemoOperationalSeeder` (upsertUser by email) and `DemoPublicSeeder`
   (references `webmanager@tendaroder.test`) to the new emails. Staff/client
   unchanged.
2. **Manager staff creation** (`StaffController@store`): add
   `'harus_ganti_password' => true` to the new Staff row; include the flag in
   the audit `after_value`. (Flag is not fillable — same pattern as Web
   Manager's controller.)
3. **Live demo DB** (`test_preview_main`): update the three user rows —
   email, password hash, flag true. Keep ids, 2FA secret, audit history
   (username column? none — audit rows hold actor id; the owner's historic
   rows stay attached to the same id).
4. **Tests**:
   - `Manager/StaffManagementTest` (or a new assertion in it): created staff
     has `harus_ganti_password === true`; first sign-in lands on
     `/password/awal`; after change, reaches `/dashboard`.
   - Update seed-email assertions (if any test asserts
     `owner@tendaroder.test` from the seeder itself — factory-based tests are
     unaffected).
   - `InitialPasswordTest` already covers the pipe (should stay green).
5. **Exports/commit**: refresh `sql.zip` + cPanel bundle from
   `test_preview_main`, verify install.sql contains the new emails + flag,
   commit, push both branches (ff).

## Decisions left to the builder

- Whether to also include the flag in the staff-creation audit payload
  (suggested: yes — it documents the policy).
- Seeder guard: `DemoSeeder` skips when owner exists (idempotent) — after
  this change the preview DB is updated by script, not by re-seeding.
