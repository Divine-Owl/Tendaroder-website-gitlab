# Dashboard Staff & Manager / Staff & Manager Dashboard

Peran: **Manager** (penuh) & **Staff** (kartu difilter sesuai izin modul).
Rute: `/dashboard`. Owner memakai `owner-overview.md`.
(EN: Operational landing page after login for staff and Manager.)

Sumber: Report.md BAB III "Rancangan Layar Dashboard" — ringkasan "jumlah
event, jumlah vendor, total anggaran, dan total pengeluaran" dengan menu
navigasi ke Event Management, Vendor Management, Budgeting Event, dan
Laporan.

## Tujuan / Purpose

Halaman pendarat setelah login: memberi gambaran operasional sekilas dan
jalan cepat ke modul.

## Layout

1. Sapaan + nama + sub-kelas (untuk Staff).
2. **Kartu ringkasan** (hanya modul yang diizinkan):
   - Jumlah event (total + per status)
   - Jumlah vendor (aktif / total)
   - Total anggaran
   - Total pengeluaran + persentase penggunaan
3. **Antrean tindakan** — jumlah pengajuan "Diajukan"
   (`inquiry-management.md`) dan jumlah anggaran "Menunggu Persetujuan".
4. **Event terdekat** — 5 event dengan tanggal terdekat + status.
5. **Navigasi modul** — Event, Vendor, Budgeting, Laporan (read-only),
   Konten (jika diizinkan).
6. **Editor foto hero** (`/manager/hero`) — mengganti gambar hero beranda.
7. **Launchpad bantuan** — tautan "Buka panduan peran Anda" ke `/bantuan`
   (pusat bantuan per peran).

## Perilaku

- Semua angka dihitung dari data (tidak hardcoded); event E001 menjadi acuan
  validasi: anggaran Rp10.000.000, realisasi Rp8.500.000, sisa
  Rp1.500.000, 85%.
- Staff tanpa izin suatu modul tidak melihat kartunya (matriks:
  `02-roles-permissions.md`).
- Halaman ini **tidak** memuat laporan/snapshot Owner dan **tidak** memuat
  audit log.
- Tidak ada aksi tulis di halaman ini; semua lewat modul masing-masing.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register internal).

- Latar `--ivory`; tanpa foto, tanpa gradien, tanpa bayangan.
- Kartu ringkasan: angka didone 40px + label kapital 13px, dipisah garis
  rambut — bukan kartu berwarna.
- Semua angka uang memakai `tabular-nums` dan rata kanan.
- Antrean tindakan sebagai baris tabel dengan chip status bergaris rambut
  (`--forest` disetujui, `--rust` ditolak/terlambat), selalu disertai teks.
- Navigasi modul berupa daftar teks kapital; tidak ada ikon berwarna-warni.
- Kepadatan: tinggi baris 44–48px, jarak antar-blok 24px.

Following `11-ui-visual-direction.md` (internal register).

- `--ivory` ground; no photography, no gradients, no shadows.
- Summary cards: 40px didone figure + 13px caps label, separated by hairline
  rules — not coloured cards.
- All money figures use `tabular-nums` and are right-aligned.
- The action queue is a table with hairline status chips (`--forest`
  approved, `--rust` rejected/overdue), always paired with text.
- Module navigation is a caps text list; no multicoloured icons.
- Density: 44–48px row height, 24px block spacing.

## State

- **Kosong**: belum ada data → kartu menampilkan 0 + CTA "Tambah event
  pertama".
- **Memuat**: skeleton kartu.
- **Error**: kartu gagal dimuat → alert per kartu.
- **Sukses**: n/a (halaman baca).
