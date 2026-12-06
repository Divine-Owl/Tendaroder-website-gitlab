# Blog / Artikel / Blog & Articles

Peran: **Guest** (baca). Rute: `/blog` dan `/blog/:slug`.
(EN: Public blog; three content types, governed like all public content.)

Aturan konten, ritme terbit, dan tujuan SEO: `12-seo-content.md`.

## Tujuan / Purpose

Membangun otoritas dan trafik organik dengan konten yang benar-benar berguna
— studi kasus event nyata dan panduan — bukan posting harian kata kunci.

Build authority and organic traffic with genuinely useful content — real
event case studies and guides — not daily keyword posts.

## Layout — `/blog` (indeks / index)

- Header: judul didone + subline.
- **Artikel unggulan** — satu studi kasus terbaru, foto besar + judul + ringkas.
- **Daftar artikel** — baris: gambar kecil 4:5, judul, ringkasan 1–2 kalimat,
  jenis (Studi Kasus / Panduan / Promo), tanggal. Filter jenis.
- Newsletter band (opsional) — email + persetujuan, tercatat di audit log.

- Header: didone title + subline.
- **Featured article** — the newest case study, large photo + title + summary.
- **Article list** — rows: small 4:5 photo, title, 1–2 sentence summary, type
  (Case Study / Guide / Promo), date. Type filter.
- Newsletter band (optional) — email + consent, recorded in the audit log.

## Layout — `/blog/:slug` (artikel / article)

1. Judul + jenis + tanggal + penulis (Marketing) + label approval.
2. Gambar utama (dari Media Library; alt wajib).
3. Isi: paragraf pendek, sub-judul per bagian, foto/galeri inline opsional.
4. **Studi kasus** wajib memuat: nama event, jenis, lokasi, tanggal, **daftar
   item yang dipasok** (terhubung data event), dan tautan ke album galeri
   terkait.
5. CTA band di akhir: "Rencanakan acara Anda" → `/booking` (login-gated) +
   tautan WhatsApp.
6. Artikel terkait (2–3) dan tautan ke `/areas` bila relevan.

1. Title + type + date + author (Marketing) + approval label.
2. Hero image (from the Media Library; alt text required).
3. Body: short paragraphs, section sub-heads, optional inline photos/gallery.
4. **Case studies must include:** event name, type, location, date, the
   **list of items supplied** (linked from event data), and a link to the
   related gallery album.
5. End CTA band: "Plan your event" → `/booking` (login-gated) + a WhatsApp
   link.
6. Related articles (2–3) and a `/areas` link where relevant.

## Konten & sumber data / Content & sources

| Blok | Sumber | Status |
|---|---|---|
| Studi kasus | Event tercatat di sistem (E001 Seminar Teknologi dst.) | asli, perlu approval Owner |
| Panduan | Pengetahuan internal Marketing | draft, perlu approval Owner |
| Promo | Usulan promo | sinkron `/promotions` |
| Foto | Media Library | tanpa foto stok tanpa label |

| Block | Source | Status |
|---|---|---|
| Case study | Event recorded in the system (E001 etc.) | real, needs Owner approval |
| Guide | Marketing's internal knowledge | draft, needs Owner approval |
| Promo | Promo proposals | synced with `/promotions` |
| Photos | Media Library | no unlabelled stock |

## Perilaku / Behaviors

- Semua artikel melewati alur usulan konten (`content-management.md`, jenis
  konten: **Artikel**) — tidak ada pengecualian untuk konten SEO.
- Ritme terbit maksimal 2–4 artikel/bulan (`12-seo-content.md`).
- Studi kasus hanya untuk event yang **tercatat** — sama seperti aturan
  galeri, tidak boleh mengklaim event yang tidak ada.
- Satu artikel per event; menaut ke album galeri, tidak menduplikasi media.
- Komentar publik **tidak ada** (menghindari spam seperti situs lama);
  reaksi lewat kanal sosial media saat tersedia.
- Meta description unik per artikel; tanpa nomor telepon di judul/meta.

- Every article goes through the proposal flow (`content-management.md`,
  content type: **Article**) — no exceptions for SEO content.
- Publish at most 2–4 articles/month (`12-seo-content.md`).
- Case studies only for **recorded** events — same rule as the gallery; never
  claim an event that does not exist.
- One article per event; link to the gallery album, never duplicate its media.
- **No** public comments (avoid the old site's spam blogroll); reactions move
  to social channels once those exist.
- Unique meta description per article; no phone numbers in titles/meta.

## State

- **Kosong**: belum ada artikel tayang → empty-state + CTA ke `/gallery`
  ("lihat dokumentasi acara kami").
- **Memuat**: skeleton baris artikel.
- **Error**: gagal ambil daftar → alert + tombol coba lagi.
- **Sukses**: n/a (halaman baca).

- **Empty**: no published articles → empty state + CTA to `/gallery` ("see our
  event documentation").
- **Loading**: article-row skeleton.
- **Error**: list fetch fails → alert + retry button.
- **Success**: n/a (read page).

## Visual / Visual notes

Register publik (`11-ui-visual-direction.md`).

- Artikel membaca seperti majalah: judul didone 48px, teks isi 68ch maksimum,
  foto full-bleed di antara bagian.
- Daftar artikel: baris dengan garis rambut, bukan grid kartu; jenis dalam
  kapital kecil.
- Jenis "Promo" tidak memakai badge mencolok — hanya label kapital.
- Tidak ada widget sidebar, arsip, atau kategori di setiap halaman
  (anti-pola `12-seo-content.md`).

Public register (`11-ui-visual-direction.md`).

- Articles read like a magazine: 48px didone title, 68ch-max body text,
  full-bleed photos between sections.
- The article list uses hairline rows, not a card grid; type in small caps.
- The "Promo" type gets no loud badge — a caps label only.
- No sidebar widgets, archives, or category blogrolls on every page
  (`12-seo-content.md` anti-patterns).
