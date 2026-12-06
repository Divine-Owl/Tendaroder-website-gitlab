# Dashboard Client / Client Dashboard

Peran: **Client**. Rute: `/client`.
(EN: Client's own bookings + read-only budget summary.)

## Tujuan / Purpose

Client memantau pemesanan/konsultasi miliknya dan melihat ringkasan anggaran
event-nya (read-only).

## Layout

1. Header: sapaan + email akun.
2. **Pemesanan saya** — daftar inquiry milik client:
   - Nama event (atau jenis inquiry/konsultasi), ID inquiry, tanggal
     diajukan, tanggal & lokasi acara
   - Status badge: Diajukan / Dikonfirmasi / Ditolak / Selesai
   - Detail kebutuhan layanan yang diajukan (read-only)
3. **Ringkasan anggaran** (read-only, per event miliknya):
   - Total anggaran, realisasi, sisa, persentase penggunaan
   - Progress bar (persentase)

## Perilaku

- Hanya data milik client sendiri (scoping ketat; tidak ada data client lain).
- Tidak ada aksi tulis di halaman ini.

## State

- Kosong: "Belum ada pemesanan" + CTA ke `/booking`.
- Error: alert + coba lagi.
