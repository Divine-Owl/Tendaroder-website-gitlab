# Beranda / Home

Peran: **Guest** (dan semua peran). Rute: `/`.
(EN: All roles can view; public landing.)

## Tujuan / Purpose

Mengonversi pengunjung: memperkenalkan perusahaan, menampilkan promo,
katalog, bukti sosial, dan mengarahkan ke pemesanan.

## Layout — urutan section (scroll vertikal)

1. **Hero** — nama perusahaan, tagline ("Setiap acara punya cerita…"),
   CTA primer *Pesan Sekarang* (→ `#/booking`) + tautan teks *Lihat Layanan*
   (→ `#/catalogue`), strip kontak: WhatsApp 0813-1473-1956,
   Instagram/TikTok (TBA).
2. **Promotions** — 3 kartu promo aktif teratas; tautan "Selengkapnya"
   → `/promotions`.
3. **General Catalogue preview** — grid ringkasan item (gambar placeholder,
   nama, paket Basic + harga contoh); tautan → `/catalogue`.
4. **Simplified About-Us preview** — intro singkat + tag layanan; tautan
   → `/about`.
5. **Dipercaya oleh / Trusted by** — band fakta terverifikasi (per keputusan
   2026-11-07): menamakan layanan dan wilayah (se-Jabodetabek sejak 2023,
   dari Report.md/Pamphlet.md) tanpa logo atau nama yang dikarang; saat logo
   stakeholder berlisensi belum ada, band tidak pernah menampilkan logo
   inventif atau klaim sosial yang belum terbukti; tautan → `/about`.
6. **Capabilities grid** ("Apa yang kami kelola") — 4 kartu: Event
   Management, Vendor Network, Anggaran Transparan, Konsultasi Online.
7. **Testimonials strip** — 3 kutipan; tautan → `/testimonials`.
8. **Booking CTA band** — display besar, subline, tombol primer
   → `#/booking` (login-gated).
9. **Footer** — baris merek ("Setiap acara punya cerita."), tautan: T&C,
   Privacy, Permits, Gallery, Areas, Blog, Contact, Consultation.

## Konten & sumber data / Content & sources

| Blok | Sumber | Status |
|---|---|---|
| Tagline, layanan | Pamphlet.md | asli |
| Profil, visi/misi | Report.md | asli |
| Logo stakeholder | About (placeholder) | contoh, perlu approval |
| Katalog, paket, harga | Konten contoh (placeholder) | contoh, perlu approval |
| Promo, testimoni | Konten contoh (placeholder) | contoh, perlu approval |

## Perilaku / Behaviors

- CTA Pesan saat Guest → diarahkan ke `/signin` atau `/register`
  (gate: lihat `booking.md`).
- Semua blok placeholder menampilkan label "contoh — ganti dengan data asli".

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register publik).

- **Hero**: satu foto full-bleed senja (21:9 desktop, crop 4:5 mobile),
  tinggi 78vh, satu baris didone + satu tombol primer + tautan teks. Strip
  kontak WhatsApp menjadi label kapital kecil di bawah, bukan bar berwarna.
- **Promosi**: band editorial tanpa badge; periode berlaku dalam kapital.
- **Katalog preview**: spec plate (nama, kapasitas, isi paket, harga
  tabular), bukan kartu foto dengan harga mengambang.
- **Capabilities**: 4 kolom dipisah garis rambut; tanpa ikon berwarna.
- **Dipercaya oleh**: satu baris logo grayscale tanpa bingkai; maksimum 6
  logo; placeholder berlabel "contoh".
- **Testimoni**: quote rail — satu kutipan per tampilan, didone 40–56px,
  navigasi panah garis rambut + penghitung `01 / 03`.
- **CTA band**: didone selebar kontainer di atas `--paper` (satu-satunya
  wash tonal di halaman ini).
- **Footer**: latar `--ink`, teks ivory, tautan kapital kecil; baris pertama
  = tagline Pamphlet "Setiap acara punya cerita." dalam didone miring.
- Dilarang di halaman ini: slider hero, badge diskon berteriak, gradien mesh.

Following `11-ui-visual-direction.md` (public register).

- **Hero**: one full-bleed dusk photo (21:9 desktop, 4:5 mobile crop), 78vh,
  one didone line + one primary button + one text link. The WhatsApp strip
  becomes small caps beneath it, not a coloured bar.
- **Promotions**: editorial band without badges; validity period in caps.
- **Catalogue preview**: spec plate (name, capacity, package contents,
  tabular price), not a photo card with a floating price.
- **Capabilities**: 4 columns split by hairlines; no coloured icons.
- **Trusted by**: one row of unframed grayscale logos; max 6 logos;
  placeholder logos labelled "contoh".
- **Testimonials**: quote rail — one quote per view, 40–56px didone,
  hairline arrows + a `01 / 03` counter.
- **CTA band**: container-wide didone on `--paper` (the only tonal wash on
  this page).
- **Footer**: `--ink` ground, ivory text, small-caps links; the first line is
  the Pamphlet tagline "Setiap acara punya cerita." in italic didone.
- Forbidden here: hero slider, shouting discount badges, mesh gradients.

## State

- Kosong: jika belum ada promo → section disembunyikan; jika katalog kosong
  → empty-state dengan CTA ke Admin.
- Error: posisi load gagal → alert ringkas + tombol coba lagi.
- Sukses: n/a (halaman statis).
