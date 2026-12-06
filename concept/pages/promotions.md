# Promosi / Promotions

Peran: **Guest**. Rute: `/promotions`.
(EN: Active promos/discounts.)

## Tujuan / Purpose

Menginformasikan promo dan diskon yang sedang berlaku.

## Layout

- Header: judul + subline + label placeholder.
- Grid kartu promo. Setiap kartu:
  - Potongan diskon (mis. "10%", "Gratis") — baris teks kecil di bawah judul
    (bukan badge ikon, lihat `11:199-205`)
  - Judul promo
  - Periode berlaku (s.d. tanggal)
  - Status: Aktif / Berakhir
- Strip Beranda menampilkan s.d. 3 promo aktif (section 2 di `home.md`).

- Promo cards: a small-caps discount line under the title (not a discount
  badge; see `11:199-205`), the title, the period, the status. The strip
  shows up to 3 active promos (section 2 of `home.md`).

## Perilaku

- Promo nonaktif/berakhir tidak tampil di Beranda, tetap terlihat di halaman
  ini dengan status "Berakhir".
- Perubahan promo menunggu persetujuan Owner.

## State

- Kosong: "Belum ada promo aktif."
