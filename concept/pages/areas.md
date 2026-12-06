# Area Layanan / Service Areas

Peran: **Guest** (publik). Rute: `/areas` dan `/areas/:slug`.
(EN: Public service-area pages; the home of long-tail SEO — see `12`.)

Sumber: struktur area dipetik dari situs berjalan `sewatendaindonesia.com`
(24 Okt 2026); aturan kontennya di `12-seo-content.md`.

## Tujuan / Purpose

Menjawab pencarian "sewa tenda roder <area>" dengan halaman yang benar-benar
berguna — konteks lokal, layanan, dan satu jalur kontak — tanpa menjadikan
kata kunci sebagai navigasi utama.

Answer "sewa tenda roder <area>" searches with genuinely useful pages —
local context, services, one contact path — without turning keywords into
the main navigation.

## Layout — `/areas` (indeks / index)

- Header: judul didone + subline.
- **Peta wilayah** — dua kelompok:
  - **Jabodetabek inti:** Jakarta (Pusat, Utara, Barat, Selatan, Timur),
    Bogor, Depok, Tangerang, Tangerang Selatan, Bekasi.
  - **Perluasan:** Cikarang, Karawang, Cikampek, Purwakarta, Subang, Cirebon,
    Sumedang, Bandung, Sukabumi, Serang, Cilegon, Balaraja.
- Setiap area: nama + satu baris konteks + jumlah kecamatan terlayani.
- CTA band di bawah: "Area Anda tidak tercantum? Tanyakan ketersediaan" →
  `/contact`.

- Header: didone title + subline.
- **Region map** — two groups:
  - **Core Jabodetabek:** Jakarta (all five cities), Bogor, Depok, Tangerang,
    South Tangerang, Bekasi.
  - **Extended:** Cikarang, Karawang, Cikampek, Purwakarta, Subang, Cirebon,
    Sumedang, Bandung, Sukabumi, Serang, Cilegon, Balaraja.
- Per area: name + one context line + count of districts served.
- CTA band below: "Area not listed? Ask about availability" → `/contact`.

## Layout — `/areas/:slug` (per area)

1. **Judul** — "Sewa Tenda Roder <Area>" + label placeholder jika konten
   belum disetujui Owner.
2. **Intro ≥ 150 kata unik** — konteks lokal: jenis venue, jenis acara yang
   lazim di area itu, catatan akses/pengiriman.
3. **Layanan inti** — ringkasan 3–4 item katalog (tautan ke `/catalogue`).
4. **Cakupan kecamatan** — daftar kecamatan (data dari situs lama), format
   dua kolom teks kecil.
5. **FAQ** — 3–5 pertanyaan (harga contoh, lama pemasangan, minimum order,
   jangka sewa, cuaca).
6. **CTA WhatsApp** — pesan terisi: "Halo, saya ingin sewa tenda di <area>".
7. **Tautan area tetangga** — 2–3 tautan internal.

1. **Title** — "Sewa Tenda Roder <Area>" + placeholder label until
   Owner-approved.
2. **Intro ≥ 150 unique words** — local context: venue types, common event
   types, access/delivery notes.
3. **Core services** — a 3–4 item catalogue summary (links to `/catalogue`).
4. **District coverage** — district list (carried from the old site) in a
   small two-column text block.
5. **FAQ** — 3–5 questions (example pricing, setup time, minimum order, rental
   duration, weather).
6. **WhatsApp CTA** — prefilled message: "Halo, saya ingin sewa tenda di
   <area>".
7. **Neighbouring areas** — 2–3 internal links.

## Konten & sumber data / Content & sources

| Blok | Sumber | Status |
|---|---|---|
| Daftar area & kecamatan | situs berjalan (24 Okt 2026) | asli, perlu pemeriksaan Owner |
| Intro, FAQ | Marketing (usulan) | contoh, perlu approval Owner |
| Harga apa pun | katalog (label "contoh harga") | tidak hardcode per area |

| Block | Source | Status |
|---|---|---|
| Area & district lists | live site (24 Oct 2026) | real, needs Owner verification |
| Intros, FAQs | Marketing (proposals) | draft, needs Owner approval |
| Any pricing | the catalogue ("contoh harga" label) | never hardcoded per area |

## Perilaku / Behaviors

- Halaman area dibuat hanya untuk area yang **benar-benar dilayani** —
  dilarang membuat halaman untuk area pemasaran aspirasional.
- Konten area melewati alur usulan konten (`content-management.md`, jenis
  konten: **Area**).
- Nomor telepon **tidak pernah** muncul di judul, heading, atau meta — hanya
  di blok CTA.
- WhatsApp CTA memakai `wa.me` dengan pesan terisi + UTM area.
- Schema: `Service` + `FAQPage` per area (`12-seo-content.md`).

- Area pages exist only for areas **actually served** — no aspirational
  marketing pages.
- Area content goes through the proposal flow (`content-management.md`,
  content type: **Area**).
- Phone numbers **never** appear in titles, headings, or meta — only in the
  CTA block.
- The WhatsApp CTA uses `wa.me` with a prefilled message + area UTM.
- Schema: `Service` + `FAQPage` per area (`12-seo-content.md`).

## State

- **Kosong**: area belum punya konten intro → halaman disembunyikan dari
  indeks (tidak tayang setengah jadi).
- **Memuat**: skeleton teks.
- **Error**: gagal ambil daftar area → alert + tautan `/contact`.
- **Sukses**: n/a (halaman baca).

- **Empty**: an area without intro content stays out of the index (no
  half-finished pages go live).
- **Loading**: text skeleton.
- **Error**: area list fetch fails → alert + `/contact` link.
- **Success**: n/a (read page).

## Visual / Visual notes

Register publik (`11-ui-visual-direction.md`).

- Indeks area: tabel garis rambut dua kolom — nama area kapital kecil,
  konteks satu baris; tanpa kartu foto per area.
- Halaman area: satu foto establishing di bawah intro (opsional, dari Media
  Library), sisanya teks tenang dan daftar kecamatan dua kolom.
- FAQ: pasangan tanya-jawab dipisah garis rambut; tanya dalam kapital kecil,
  jawab dalam teks isi.
- Tidak ada badge, countdown, atau angka telepon besar; CTA WhatsApp satu
  tombol primer per halaman.

Public register (`11-ui-visual-direction.md`).

- Area index: a two-column hairline table — small-caps area name, one-line
  context; no per-area photo cards.
- Area page: one establishing photo under the intro (optional, from the Media
  Library), otherwise calm text and a two-column district list.
- FAQ: question-answer pairs split by hairlines; question in small caps,
  answer in body text.
- No badges, countdowns, or oversized phone numbers; one primary WhatsApp
  button per page.
