# Kelola Staff / Manage Staff

Peran: **Manager**. Rute: `/manager/staff`.
(EN: Manager creates/revokes staff accounts, sets permissions.)

## Tujuan / Purpose

Manager mengelola akun staff: membuat, revoke, mengaktifkan kembali, dan
mengatur sub-kelas + izin modul.

## Daftar Staff

- Kolom: ID, Nama, Email, Sub-kelas, Izin, Status, Aksi.
- Status: Aktif / Nonaktif.

## Tambah Staff

| Field | Ketentuan |
|---|---|
| Nama | wajib |
| Email | wajib, unik |
| Telepon | wajib, unik |
| Password awal | wajib |
| Konfirmasi password awal | wajib, cocok |
| Sub-kelas | Admin Event / Keuangan / Marketing |
| Izin modul | toggle baca/tulis per modul (Event/Vendor/Anggaran/Konten) |

## Ubah Izin Staff

| Field | Ketentuan |
|---|---|
| Sub-kelas | Admin Event / Keuangan / Marketing |
| Izin modul | toggle baca/tulis per modul (Event/Vendor/Anggaran/Konten) |

- Aksi **Ubah Izin** tersedia pada setiap staff aktif; nama, email, dan telepon
  tidak dapat diubah dari layar ini.
- Manager hanya dapat memberikan izin yang dimilikinya sendiri; izin di atas
  level Manager ditolak.
- Perubahan dicatat di audit log sebagai aksi `ubah` pada entitas `akun`.
- Staff nonaktif tidak dapat diubah izinya sampai diaktifkan kembali.

## Perilaku

- **Revoke** → status nonaktif; staff tidak bisa masuk; sesi aktif terputus;
  data tidak dihapus.
- **Aktifkan kembali** → pulihkan.
- Manager **tidak dapat** mengubah akun Owner atau akun Manager lain, dan
  tidak dapat memberi izin di atas levelnya.

## State

- Kosong: "Belum ada staff."
- Error: email duplikat → alert validasi.
