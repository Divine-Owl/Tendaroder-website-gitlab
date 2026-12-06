# Event Management (Staff)

Peran: **Staff** (sub-kelas Admin Event, per izin) & **Manager**.
Rute: `/events`, `/events/:id`. Owner read-only.
(EN: Event list/detail/CRUD + needs + status workflow.)

## Daftar / List

- Kolom: ID, Nama, Tanggal, Lokasi, Status, Aksi.
- Pencarian nama/lokasi; filter status.
- Status alur: Direncanakan → Dalam Persiapan → Berlangsung → Selesai
  (+ Ditolak).

## Tambah/Edit Event

| Field | Ketentuan |
|---|---|
| Nama event | wajib |
| Tanggal | wajib, valid |
| Lokasi | wajib |
| Deskripsi | opsional |
| Status | default Direncanakan |
| Pelanggan terkait | opsional (link Client) |

## Detail Event (`/events/:id`)

- Informasi lengkap + status.
- Tab **Kebutuhan**: tabel kebutuhan (nama, jumlah, harga) + tambah/hapus
  sesuai izin tulis.
- Tab **Vendor**: relasi Event_Vendor + status (menunggu/disetujui/ditolak).
- Tab **Anggaran**: ringkasan (anggaran, realisasi, sisa).
- Riwayat perubahan status.

## Perilaku

- CRUD memerlukan izin tulis; read-only menyembunyikan tombol aksi.
- Hapus event: konfirmasi; soft-delete disarankan (kebutuhan/anggaran
  terkait ikut dinonaktifkan).
- Semua aksi tercatat di audit log.

## State

- Kosong: daftar kosong → empty-state + CTA "Tambah Event".
- Error: gagal simpan → alert validasi.
