# Testimoni / Testimonials

Peran: **Guest**. Rute: `/testimonials`.
(EN: Client testimonials.)

## Tujuan / Purpose

Bukti sosial; menguatkan keputusan memesan.

## Layout

- Header: judul + subline + label placeholder.
- Grid kartu kutipan:
  - Kutipan
  - Penulis + peran/konteks (mis. "HRD, perusahaan swasta")

## Perilaku

- **Tidak boleh mengklaim asli** — semua kutipan adalah placeholder berlabel
  sampai data asli disediakan.
- Perubahan testimoni menunggu persetujuan Owner.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register publik).

- Daftar satu kolom, bukan grid kartu: kutipan didone 40px, nama + konteks
  dalam kapital kecil, garis rambut 1px antar kutipan.
- Di beranda, perangkat yang sama tampil sebagai **quote rail** (satu kutipan
  per tampilan, dirancang-di-server: `?quote=N` memilihnya; panah garis
  rambut + penghitung, tanpa auto-advance, tanpa crossfade).
- Tanpa tanda kutip dekoratif raksasa, tanpa bintang rating berwarna, tanpa
  avatar bulat.

Following `11-ui-visual-direction.md` (public register).

- A single-column list, not a card grid: 40px didone quote, name + context in
  small caps, 1px hairlines between quotes.
- On the home page the same device appears as a **quote rail** (one quote per
  view, server-rendered: `?quote=N` selects it; hairline arrows + counter, no
  auto-advance, no crossfade).
- No oversized decorative quote marks, no coloured star ratings, no circular
  avatars.

## State

- Kosong: "Belum ada testimoni."
