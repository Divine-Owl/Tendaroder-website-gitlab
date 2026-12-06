# Katalog / Catalogue

Peran: **Guest** (publik). Rute: `/catalogue`.
(EN: Public catalogue — packages and a-la-carte items, by category.)

## Tujuan / Purpose

Menampilkan item sewa dari banyak vendor per **kategori** (tab) — **paket** (tenda
berukuran) atau **satuan** (satu harga); mengarahkan ke pemesanan.

## Layout

- Header halaman: judul + subline; **tab kategori** (satu tab per kategori aktif, urut, + tab "Semua").
- Grid kartu item (auto-fit, min. 14rem). Setiap kartu:
  - Thumbnail gambar (foto asli; jika foto belum ada, fallback bersih "Belum ada foto")
  - Nama item, deskripsi singkat; **nama vendor** pemilik item
  - **Ketersediaan** — status "Tersedia" / "Terbatas" / "Habis" (bidang yang disetkan oleh proposer dan disetujui Owner; sistem tidak menyimpan jumlah stok)
  - Daftar paket: **Basic / Standard / Premium** — masing-masing harga
    (khusus item paket; item satuan tanpa daftar paket)
  - Tombol "Pesan" (→ `#/booking`; item terpilih otomatis tercentang di
    kebutuhan layanan)
- **Dua jenis item**: **paket** — tenda berukuran, dihargai lewat paketnya
  (4×6, 6×8, 10×20); **satuan** — satu hal pada satu harga, dipesan a la carte,
  tanpa daftar paket (hanya harganya sendiri).
- **Beberapa vendor per kategori**: satu kategori dapat memuat item dari
  beberapa vendor (mis. Sound System dari tiga vendor); tiap kartu menyebut
  vendor pemiliknya (item tanpa vendor = milik perusahaan).

## Item (dari Pamphlet.md)

| Item | Paket contoh (IDR) |
|---|---|
| Pelaminan | 1,5jt / 2,5jt / 4jt |
| Tenda Bazar | 1jt / 1,8jt / 3jt |
| Tenda Dekorasi | 1,2jt / 2jt / 3,5jt |
| Panggung Rigging | 3jt / 5jt / 9jt |
| Sound System | 1,5jt / 2,5jt / 4,5jt |
| Perlengkapan Event | 800rb / 1,5jt / 2,8jt |
| Perlengkapan Pesta | 700rb / 1,4jt / 2,6jt |
| Photo/VideoGrapher | 1,2jt / 2,2jt / 4jt |
| Photo Booth Spin 360 | 1,8jt / 3jt / 5jt |

## Dekorasi Tenda Roder / Roder Tent Decor

Sumber: situs berjalan (24 Okt 2026) — sub-spesifikasi untuk item tenda
roder (Tenda Bazar, Tenda Dekorasi, Pelaminan):

| Model dekorasi | |
|---|---|
| Kain Plafon | Sentris |
| Gelombang | Kain Juntai |
| Serut | Modifikasi |
| VIP | Fairy Light |
| Lampu Bintang Juntai | Lengkap Tirai |

**Warna kain dekorasi** (label kapital, swatch kecil): putih, merah, hijau,
biru, gold, pink, hitam, silver, orange, cokelat, ungu, biru muda, biru BCA,
pink fanta, moka, hijau botol — satu warna atau kombinasi.

Pemilihan model + warna menjadi **opsi pada formulir pemesanan** (keterangan
di "Informasi tambahan"), bukan harga terpisah; harga paket dekor mengikuti
tier katalog.

Source: live site (24 Oct 2026) — a sub-specification for the roder tent
items:

Decor models: Kain Plafon, Sentris, Gelombang, Kain Juntai, Serut,
Modifikasi, VIP, Fairy Light, Lampu Bintang Juntai, Lengkap Tirai.

**Fabric colours** (caps labels, small swatches): white, red, green, blue,
gold, pink, black, silver, orange, brown, purple, light blue, BCA blue,
fanta pink, moka, bottle green — single colour or combinations.

Model + colour choice becomes an **option on the booking form** (noted under
"Additional information"), not a separate price; decor package pricing follows
the catalogue tiers.

## Sewa Jangka Panjang / Long-term Rental

- Tenda roder tersedia untuk sewa **harian, mingguan, dan bulanan** (atap
  vinyl untuk pemakaian panjang).
- Opsi **kantor sementara**: pintu + jendela kaca — untuk kantor pemasaran,
  gudang sementara, galeri.
- Paket jangka panjang ditampilkan sebagai baris tambahan pada kartu tenda
  roder: "Paket Mingguan / Bulanan — hubungi untuk penawaran" (tanpa harga
  contoh; penawaran via konsultasi).
- Sumber: situs berjalan (24 Okt 2026).

- Roder tents rent **daily, weekly, and monthly** (vinyl roof for long
  use).
- **Temporary-office option**: glass doors + windows — for marketing offices,
  temporary warehouses, galleries.
- Long-term packages appear as an extra row on roder tent cards: "Weekly /
  Monthly package — ask for a quote" (no example price; quoted via
  consultation).
- Source: live site (24 Oct 2026).

## Perilaku

- Item, harga, dan foto ditampilkan apa adanya (konten asli); foto yang belum ada memakai fallback "Belum ada foto".
- Item difilekan **vendor** dari `/vendor/items` dan **langsung tayang**, ditinjau
  kemudian; **Manager** juga dapat membuat/mengubah item (milik perusahaan atau
  atas nama vendor) di balik izin `manage-catalog`.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register publik).

- Header tenang: judul didone + subline 68ch; tanpa label "contoh" di katalog publik.
- Grid **spec plate** 3 kolom (2 di tablet, 1 di mobile): foto 4:5 di atas,
  lalu nama item, kapasitas/isi, tiga baris paket dengan harga tabular rata
  kanan, garis rambut antar baris.
- Ketersediaan = chip garis rambut dengan teks ("Tersedia" / "Terbatas" /
  "Habis"). Warna bukan satu-satunya penanda.
- Tombol "Pesan": garis 1px, teks kapital; bukan tombol besar berwarna.
- Sudut 0px, tanpa bayangan; pemisah antarkartu memakai garis rambut.

Following `11-ui-visual-direction.md` (public register).

- Calm header: didone title + 68ch subline; no "contoh" label on the public catalogue.
- **Spec-plate** grid, 3 columns (2 tablet, 1 mobile): 4:5 photo on top, then
  item name, capacity/contents, three package rows with right-aligned
  tabular prices, hairlines between rows.
- Availability = hairline chip with text ("Tersedia" / "Terbatas" /
  "Habis"); a field the proposer sets and the Owner approves — the system
  keeps no stock count.
- "Pesan" button: 1px outline, caps text; not a large filled button.
- 0px radius, no shadows; hairline separators between cards.

## State

- Kosong: empty-state: "Belum ada item di kategori ini."
- Error: alert + coba lagi.
