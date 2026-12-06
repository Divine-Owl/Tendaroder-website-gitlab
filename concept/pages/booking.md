# Pemesanan / Booking

Peran: **Client** (login-gated). Rute: `/booking`.
(EN: Booking — requires a Client account.)

## Tujuan / Purpose

Client mengirimkan kebutuhan acara secara terstruktur (inti masalah Report.md:
pelanggan harus komunikasi langsung).

## Gate

- **Guest** → alert: "Anda harus masuk untuk memesan." + tautan `/signin`
  dan `/register`.

## Formulir

| Field | Tipe | Ketentuan |
|---|---|---|
| Jenis acara | select | daftar penuh Pamphlet + "Lainnya" |
| Tanggal acara | date | wajib, valid |
| Lokasi acara | text | wajib |
| Kebutuhan layanan | checkbox multi | dari item Catalogue |
| Informasi tambahan | textarea | opsional |
| Email | readonly | dari akun |
| Telepon | readonly | dari akun |

## Jenis acara (dari Pamphlet.md)

Event, Bazaar, Pentas Seni, Majelis Ta'lim, Anniversary Bikers, Rapat
Perusahaan, Tasyakuran Rumah, Pesta Ulang Tahun, Pernikahan/Lamaran,
Peresmian Perusahaan, Acara Musik/Konser, Kompetisi/Perlombaan, Tenda
Duka/Pemakaman, Khitanan/Sunatan, Acara Keagamaan (Pengajian/Tarawih/Buka
Puasa), Acara Kenegaraan/Pemilu, Lainnya.

Empat jenis terakhir ditambahkan dari situs berjalan (24 Okt 2026);
sisanya dari Pamphlet.md.

The last four types come from the live site (24 Oct 2026); the rest from
Pamphlet.md.

## Baris pemesanan / Order lines

- Baris **paket** seperti sebelumnya: item + tier (Basic/Standard/Premium) +
  harga contoh.
- Baris **satuan** (a la carte): item + nama dan harga item sebagai snapshot,
  tanpa paket, dengan **jumlah**.
- Setiap baris mencatat **vendor** itemnya; satu pesanan boleh memuat baris dari
  beberapa vendor (mis. Sound System dari tiga vendor).

## Perilaku

- Kirim → inquiry tercatat (status: Diajukan), Client dialihkan ke Dashboard
  Client, toast sukses berisi ID inquiry.
- Status alur: Diajukan → Dikonfirmasi → Selesai / Ditolak.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register publik, formulir).

- Satu kolom, lebar maksimum 640px; label kapital kecil di atas field.
- Field bergaris bawah 1px (`--hairline`), bukan kotak; fokus → garis
  `--ink` 2px.
- Grup kebutuhan layanan sebagai daftar centang dengan garis rambut, bukan
  kartu berwarna.
- Ringkasan pilihan (item + perkiraan) memakai angka tabular di kolom kanan.
- Error `--rust` tepat di bawah field; pesan sukses berupa toast tenang tanpa
  konfeti.
- Tanpa ilustrasi dekoratif di halaman ini.

Following `11-ui-visual-direction.md` (public register, forms).

- Single column, 640px max; small-caps label above each field.
- Fields are 1px underlines (`--hairline`), not boxes; focus → 2px `--ink`
  line.
- The service-needs group is a hairline checklist, not coloured cards.
- The selection summary (items + estimate) uses tabular figures in a right
  column.
- `--rust` errors sit directly under the field; success is a quiet toast, no
  confetti.
- No decorative illustration on this page.

## State

- Sukses: toast + inquiry di dashboard.
- Error: validasi form — jenis acara wajib, tanggal wajib & valid, lokasi
  wajib; kebutuhan layanan opsional (bila kosong tim menanyakannya saat
  konfirmasi).
