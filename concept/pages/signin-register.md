# Masuk / Daftar — Sign in / Register

Peran: **Guest → Client**. Rute: `/signin`, `/register`.
(EN: Account gate for booking & consultation.)

## Tujuan / Purpose

Prasyarat pemesanan & konsultasi: client harus memiliki akun
(nama + email + telepon + password).

## `/signin` — Masuk

- Field: email, password.
- Validasi: email & password cocok; akun aktif.
- Error: "Email atau password salah" / "Akun Anda dinonaktifkan".
- Sukses → dialihkan ke tujuan semula (booking/consultation) atau dashboard.

## `/register` — Daftar

| Field | Tipe | Ketentuan |
|---|---|---|
| Nama | text | wajib |
| Email | email | wajib, unik, format valid |
| Telepon | tel | wajib, unik |
| Password | password | wajib, min. 8 karakter |
| Konfirmasi password | password | wajib, cocok |

- Validasi duplikat: email/telepon sudah terdaftar → error inline.
- Sukses: akun dibuat, **otomatis login**, dialihkan ke `#/booking`.
- Registrasi tercatat di audit log.

## Perilaku

- Logout tersedia di dashboard; kembali ke Guest.
- Tidak ada reset password manual di lingkup ini (ganti oleh pemilik akun).
