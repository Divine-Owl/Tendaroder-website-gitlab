# 03 — Account System / Sistem Akun

## Alur Autentikasi / Authentication Flow

**Halaman Masuk** (`/signin`) — untuk semua peran dengan akun
(Client, Staff, Manager, Owner, Web Manager).

- Field: email, password.
- Validasi: email & password cocok; akun aktif (tidak di-revoke).
- Error: "Email atau password salah" atau "Akun Anda dinonaktifkan".
- Berhasil → dialihkan ke dashboard sesuai peran.

**Sign-in page** (`/signin`) — for all roles with accounts (Client, Staff,
Manager, Owner, Web Manager).

- Fields: email, password.
- Validation: email & password match; account active (not revoked).
- Errors: "Email or password incorrect" or "Your account is disabled".
- Success → redirected to role dashboard.

**Logout** — tersedia di semua halaman setelah login; mengakhiri sesi dan
kembali ke `/signin`.

**Logout** — available on all pages post-login; ends the session and returns
to `/signin`.

## Pendaftaran Client / Client Registration

**Halaman Daftar** (`/register`) — publik. Mendaftar adalah prasyarat
untuk memesan layanan atau melakukan konsultasi online.

**Register page** (`/register`) — public. Registration is a prerequisite
for ordering services or online consultation.

- Field:
  - Nama (wajib)
  - Email (wajib, unik, format valid)
  - Nomor telepon (wajib, unik)
  - Password (wajib, min. 8 karakter)
  - Konfirmasi password (wajib, harus cocok)
- Validasi: nama wajib; email unik; telepon unik; password ≥ 8 karakter;
  konfirmasi cocok.
- Setelah terdaftar: akun otomatis berperan **Client**, langsung login,
  dan dialihkan ke pemesanan/konsultasi yang diminta.
- Semua pendaftaran tercatat di audit log.

- Fields:
  - Name (required)
  - Email (required, unique, valid format)
  - Phone number (required, unique)
  - Password (required, min. 8 chars)
  - Password confirmation (required, must match)
- Validation: name required; email unique; phone unique; password ≥ 8 chars;
  confirmation matches.
- After registering: the account is automatically **Client**, logged in
  immediately, and directed to the requested booking/consultation.
- All registrations recorded in the audit log.

## Manager → Staff / Manager creates Staff

Hanya Manager yang dapat membuat akun staff.

Only the Manager can create staff accounts.

**Halaman Kelola Staff** (`/manager/staff`) — Manager.

- Lihat daftar staff + status aktif/nonaktif.
- Tombol **Tambah Staff**:
  - Field: nama, email, telepon, password awal, konfirmasi password awal,
    sub-kelas (Admin Event / Keuangan / Marketing), sakelar baca/tulis
    per modul.
  - Simpan → akun dibuat dengan sub-kelas & izin tersebut.
- Tombol **Ubah Izin**: mengubah sub-kelas & izin modul staff yang sudah ada;
  nama, email, dan telepon tidak berubah. Tercatat di audit log sebagai aksi
  `ubah`.
- Tombol **Revoke / Nonaktifkan**: mengubah status akun menjadi nonaktif;
  staff tidak bisa login. Tidak menghapus data.
- Tombol **Aktifkan kembali** untuk memulihkan.
- Manager **tidak dapat** mengubah akun Owner atau akun Manager lain.

**Manage Staff page** (`/manager/staff`) — Manager.

- View staff list + active/inactive status.
- **Add Staff** button:
  - Fields: name, email, phone, initial password, initial password
    confirmation, sub-class (Admin Event/Keuangan/Vendor/Marketing), read/write
    toggles per module.
  - Save → account created with that sub-class & permissions.
- **Edit Permissions** button: changes the sub-class & module permissions of an
  existing staff account; name, email, and phone do not change. Recorded in the
  audit log as the `ubah` action.
- **Revoke/Disable** button: sets account status to inactive; staff cannot
  log in. Does not delete data.
- **Reactivate** button to restore.
- Manager **cannot** modify the Owner account or other Manager accounts.

## Owner → Manager / Owner administers Manager

Hanya Owner yang dapat membuat akun Manager.

Only the Owner can create Manager accounts.

**Halaman Kelola Manager** (`/owner/managers`) — Owner.

- Lihat daftar Manager + status.
- Tombol **Tambah Manager**: field nama, email, telepon, password awal,
  konfirmasi password awal.
- Tombol **Revoke / Nonaktifkan** dan **Aktifkan kembali**.
- Owner read-only terhadap data operasional; layar ini khusus pengelolaan akun
  Manager.

**Manage Managers page** (`/owner/managers`) — Owner.

- View manager list + status.
- **Add Manager** button: fields name, email, phone, initial password, initial
  password confirmation.
- **Revoke/Disable** and **Reactivate** buttons.
- Owner is read-only over operational data; this screen is specifically for
  managing Manager accounts.

## Owner → Web Manager / Owner creates the Web Manager

Akun pemeliharaan situs (mis. developer atau web-manager yang dipekerjakan).
Hanya Owner yang dapat membuat dan mencabutnya; Manager tidak melihat akun
ini.

The site maintenance account (e.g. the hired developer or web-manager). Only
the Owner can create or revoke it; the Manager cannot see this account.

**Halaman Kelola Web Manager** (`/owner/web-manager`) — Owner.

- Lihat status akun (aktif/nonaktif, terakhir masuk).
- Tombol **Buat Akun Web Manager**: field nama, email, password awal,
  konfirmasi password; wajib 2FA saat masuk pertama.
- Maksimal **satu** akun Web Manager aktif; membuat yang baru berarti
  mencabut yang lama.
- Tombol **Revoke**: memutus sesi aktif segera; data dan audit log tetap.
- Owner **tidak dapat** mengubah isi audit log atau snapshot dari layar ini.

**Manage Web Manager page** (`/owner/web-manager`) — Owner.

- View account status (active/inactive, last sign-in).
- **Create Web Manager** button: fields name, email, initial password,
  password confirmation; 2FA required at first sign-in.
- At most **one** active Web Manager; creating a new one revokes the old.
- **Revoke** button: terminates active sessions immediately; data and audit
  log remain.
- The Owner **cannot** alter audit-log or snapshot contents from this screen.

## Aturan Keamanan / Security Rules

- Password disimpan sebagai hash (tidak pernah plaintext).
- Revoke langsung memutus sesi aktif staff/Manager tersebut.
- Tidak ada reset password manual yang melewati aturan; ganti password oleh
  pemilik akun.
- Semua aksi akun (daftar, masuk, keluar, buat staff, revoke) tercatat di
  audit log (lihat `08`).
- Akun **Web Manager** wajib 2FA; sesi berakhir setelah 30 menit tanpa
  aktivitas; revoke langsung memutus sesi.
- Mencabut Web Manager tidak menghapus audit log atau snapshot — keduanya
  tetap utuh.

- Passwords stored hashed (never plaintext).
- Revoke immediately terminates that staff/Manager's active session.
- No manual password reset bypassing rules; password changed by account owner.
- All account actions (register, sign-in, sign-out, staff creation, revoke)
  recorded in the audit log (see `08`).
- The **Web Manager** account requires 2FA; sessions end after 30 minutes of
  inactivity; revocation terminates sessions immediately.
- Revoking the Web Manager does not delete the audit log or snapshots — both
  remain intact.
