# Kelola Pemesanan / Order Management

Peran: **Staff** (sub-kelas Admin Event / Marketing, per izin) & **Manager**.
Rute: `/inquiries`, `/inquiries/:id`. Owner read-only.
(EN: Staff view/confirm/process client booking & consultation inquiries.)

Sumber: Report.md BAB I 1.5.2 — "Sub-Sistem Kelola Pemesanan (*Order
Management*): Modul untuk melihat, mengonfirmasi, dan memproses riwayat
pengajuan pesanan dari calon klien."

## Tujuan / Purpose

Menutup celah antara formulir publik (`booking.md`, `consultation.md`) dan
data internal: setiap pengajuan Client harus masuk ke antrean staff,
dikonfirmasi, lalu menjadi event (jika disetujui).

## Daftar Pengajuan / Inquiry List

- Kolom: ID pengajuan, Nama/Jenis acara, Client (nama + telepon), Tanggal
  acara, Tanggal diajukan, Status, Aksi.
- Filter status: **Diajukan / Dikonfirmasi / Ditolak / Selesai**.
- Filter jenis: **Pemesanan** / **Konsultasi**.
- Pencarian nama client / ID pengajuan.
- Urutan default: terbaru di atas; indikator jumlah "Diajukan" pada menu.

## Detail Pengajuan (`/inquiries/:id`)

- Data pemesan: nama, email, telepon (dari akun Client).
- Data acara: jenis acara, tanggal, lokasi, kebutuhan layanan, informasi
  tambahan.
- Riwayat status dengan waktu & aktor.
- Riwayat komunikasi (catatan internal staff).

## Aksi

| Aksi | Efek | Syarat |
|---|---|---|
| **Konfirmasi** | Status → Dikonfirmasi; tercatat di audit | izin tulis |
| **Tolak** | Status → Ditolak + alasan wajib | izin tulis |
| **Buat Event** | Membuat data Event (`event-management.md`) terhubung ke Client, lalu status → Selesai bila event selesai | izin tulis Event |
| **Tandai Selesai** | Status → Selesai | event terkait berstatus Selesai |

## Perilaku

- Satu pengajuan hanya dapat dikonfirmasi oleh staff dengan izin tulis;
  tanpa izin, hanya tombol lihat.
- Konfirmasi **tidak** membuat anggaran otomatis; anggaran disusun di
  `budgeting.md`.
- Semua aksi (konfirmasi/tolak/buat event) tercatat di audit log
  (`owner-audit.md`).
- Client melihat status yang sama di `client-dashboard.md` (satu sumber
  status, tidak ada input ganda).

## State

- **Kosong**: "Belum ada pengajuan masuk."
- **Memuat**: skeleton tabel.
- **Error**: gagal simpan → alert validasi, status tidak berubah.
- **Sukses**: toast "Pengajuan dikonfirmasi" + baris diperbarui.
