# Audit Log Owner

Peran: **Owner** (read-only). Rute: `/owner/audit`. **Web Manager** memakai
`/admin/audit` dengan data yang sama, read-only.
(EN: Append-only audit log.)

## Tujuan / Purpose

Akuntabilitas: siapa melakukan apa, kapan, sebelum/sesudah — tanpa bisa
diubah atau dihapus.

## Konten

- Tabel append-only:
  - Waktu, aktor (ID + peran)
  - Aksi: buat / ubah / hapus / setujui / tolak / revoke / daftar / masuk / keluar
  - Entitas + ID
  - Nilai sebelum, nilai sesudah
- Filter: per aktor / entitas / periode.

## Perilaku

- **Tidak ada operasi edit/hapus** pada log ini — termasuk oleh Web Manager;
  penegakannya di lapisan basis data.
- Owner membaca penuh; Web Manager membaca untuk diagnosis (tanpa akses
  tulis).
- Semua keputusan persetujuan dan aksi akun otomatis tercatat.
