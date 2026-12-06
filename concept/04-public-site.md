# 04 — Public Site / Situs Publik

> Spesifikasi per halaman ada di `concept/pages/` (home, catalogue, about,
> promotions, testimonials, consultation, contact, booking, signin/register,
> client dashboard, dan halaman legal). Dokumen ini adalah ringkasan.
>
> Per-page specs live in `concept/pages/`. This document is the summary.

Bagian ini melayani **Guest** (publik) dan **Client** (setelah login).
Semua konten "merek" (katalog, promo, testimoni, stakeholder, izin)
diawali sebagai **placeholder berlabel** dan hanya dapat berubah di publik
setelah disetujui Owner (lihat `08`). Arah visual halaman publik:
`11-ui-visual-direction.md` (register publik).

This section serves **Guest** (public) and **Client** (after login). All
"brand" content (catalogue, promos, testimonials, stakeholders, permits)
starts as **labeled placeholders** and only changes publicly after Owner
approval (see `08`). Public-page visual direction:
`11-ui-visual-direction.md` (public register).

## 4.1 Beranda / Home (`/`) — satu halaman scroll vertikal

Urutan section (atas ke bawah):

Home is a single vertical-scroll page. Section order (top to bottom):

1. **Hero** — nama & tagline perusahaan (dari Pamphlet: "Setiap acara punya
   cerita…"), CTA Pesan, strip kontak WhatsApp. Gambar hero adalah setelan
   basis data (`identitas.hero_media_id` di `site_settings`), diubah lewat
   admin — bukan aset hardcoded.
2. **Promotions** — strip promo/diskon terkini (di baris atas, setelah hero).
3. **General Catalogue** — ringkasan grid jenis item (dari Pamphlet) dengan
   tautan ke Catalogue penuh.
4. **Simplified About-Us** — intro singkat perusahaan + cuplikan event baru
   dan stakeholder, tautan ke About penuh.
5. **Dipercaya oleh / Trusted by** — band berlabel: menamai bagannya dan menyatakan logo akan tampil; saat logo stakeholder berlisensi belum ada, band hanya menamakan bagian ini dan tidak pernah menampilkan logo atau nama yang dikarang; tautan ke About.
6. **Capabilities** — grid "Apa yang kami kelola": Event Management, Vendor
   Network, Anggaran Transparan, Konsultasi Online.
7. **Testimonials** — strip kutipan klien.
8. **Online Booking CTA** — ajakan memesan (login-gated).
9. **Footer** — baris merek (tagline Pamphlet), tautan T&C, Privacy,
   Permits, Gallery, Areas, Blog, Contact, Consultation.

1. **Hero** — company name & tagline (from Pamphlet: "Setiap acara punya
   cerita…"), Book CTA, WhatsApp contact strip. The hero image is a database
   setting (`identitas.hero_media_id` in `site_settings`), changeable via
   admin — not a hard-coded asset.
2. **Promotions** — current promo/discount strip (top row, after hero).
3. **General Catalogue** — item-type summary grid (from Pamphlet) linking to
   the full Catalogue.
4. **Simplified About-Us** — short company intro + recent events/stakeholder
   snippet, linking to full About.
5. **Trusted by** — stakeholder/client logo row (labeled placeholder),
   linking to About.
6. **Capabilities** — "What we manage" grid: Event Management, Vendor
   Network, Transparent Budget, Online Consultation.
7. **Testimonials** — client quote strip.
8. **Online Booking CTA** — booking push (login-gated).
9. **Footer** — brand line (Pamphlet tagline) + T&C, Privacy, Permits,
   Gallery, Areas, Blog, Contact, Consultation links.

## 4.2 Catalogue / Katalog (`/catalogue`)

- Grid kartu per **jenis item** (dari Pamphlet):
  Pelaminan, Tenda Bazar, Tenda Dekorasi, Panggung Rigging, Sound System,
  Perlengkapan Event, Perlengkapan Pesta, Photo/VideoGrapher, Photo Booth
  Spin 360.
- Setiap kartu: gambar (placeholder), deskripsi, **paket dengan harga**
  (placeholder berlabel "contoh harga"; tiered Basic/Standard/Premium),
  CTA "Pesan".
- **Dekorasi Tenda Roder**: 10 model (Kain Plafon, Sentris, Gelombang, Kain
  Juntai, Serut, Modifikasi, VIP, Fairy Light, Lampu Bintang Juntai, Lengkap
  Tirai) + 16 warna kain sebagai sub-spesifikasi — sumber situs berjalan
  (lihat `pages/catalogue.md`).
- **Sewa jangka panjang**: harian/mingguan/bulanan + opsi kantor sementara
  (pintu-jendela kaca) — sumber situs berjalan.
- Dikelola oleh staff/Manager; perubahan menunggu persetujuan Owner.

- Card grid per **item type** (from Pamphlet): Pelaminan, Tenda Bazar,
  Tenda Dekorasi, Panggung Rigging, Sound System, Perlengkapan Event,
  Perlengkapan Pesta, Photo/VideoGrapher, Photo Booth Spin 360.
- Each card: image (placeholder), description, **packages with prices**
  (labeled "contoh harga"; tiered Basic/Standard/Premium), "Book" CTA.
- **Roder tent decor**: 10 models + 16 fabric colours as a sub-spec — from
  the live site (see `pages/catalogue.md`).
- **Long-term rental**: daily/weekly/monthly + a temporary-office option
  (glass doors/windows) — from the live site.
- Managed by staff/Manager; changes wait for Owner approval.

## 4.3 About Us / Tentang Kami (`/about`)

- Profil perusahaan, visi & misi (dari Report.md).
- Event terkini/berhasil (placeholder berlabel).
- Pemangku kepentingan bisnis (placeholder berlabel).
- Konten dapat diusulkan Manager → persetujuan Owner.

- Company profile, vision & mission (from Report.md).
- Recent/successful events (labeled placeholder).
- Business stakeholders (labeled placeholder).
- Content can be proposed by Manager → Owner approval.

## 4.4 Promotions / Promo (`/promotions`)

- Kartu promo/diskon dengan periode berlaku (placeholder berlabel).
- Menampilkan di strip Beranda (section 2).

- Promo/discount cards with validity periods (labeled placeholder).
- Featured on the Home strip (section 2).

## 4.5 Testimonials / Testimoni (`/testimonials`)

- Kutipan klien (placeholder berlabel — jangan mengklaim asli).
- Menampilkan di strip Beranda (section 5).

- Client quotes (labeled placeholder — do not claim real).
- Featured on the Home strip (section 5).

## 4.6 Online Consultation / Konsultasi Online (`/consultation`)

- Formulir: topik, preferensi tanggal/waktu, kebutuhan singkat.
- Login-gated (Client) — email/telepon terisi otomatis dari akun.
- Inquiry konsultasi tercatat di antrean staff
  (`pages/inquiry-management.md`) dan terlihat Client di dashboard.

- Form: topic, preferred date/time, short needs.
- Login-gated (Client) — email/phone auto-filled from account.
- Consultation inquiry lands in the staff queue
  (`pages/inquiry-management.md`) and is visible to the Client on their
  dashboard.

## 4.7 Contact / Kontak (`/contact`)

- WhatsApp: 0813-1473-1956 (dari Pamphlet).
- Instagram/TikTok: TBA (dari Pamphlet).
- Alamat: Jl. Mustika Jaya No.2, RT.003/RW.007, Kel. Mustika Jaya, Kec.
  Mustika Jaya, Kota Bekasi, Jawa Barat 17156 (dari Report.md).
- Formulir pesan cepat (opsional; tautan WhatsApp adalah jalur utama).

- WhatsApp: 0813-1473-1956 (from Pamphlet).
- Instagram/TikTok: TBA (from Pamphlet).
- Address: Jl. Mustika Jaya No.2, RT.003/RW.007, Kel. Mustika Jaya, Kec.
  Mustika Jaya, Kota Bekasi, Jawa Barat 17156 (from Report.md).
- Quick message form (optional; the WhatsApp link is the main channel).

## 4.8 Online Booking / Pemesanan (`/booking`)

- **Login-gated**: Guest dialihkan ke Masuk/Daftar.
- Formulir (terisi otomatis dari akun untuk email/telepon):
  - Jenis acara (dropdown penuh dari Pamphlet: Event, Bazaar, Pentas Seni,
    Majelis Ta'lim, Anniversary Bikers, Rapat Perusahaan, Tasyakuran Rumah,
    Pesta Ulang Tahun, Pernikahan/Lamaran, Peresmian Perusahaan, Acara
    Musik/Konser, Kompetisi/Perlombaan — ditambah dari situs berjalan:
    Tenda Duka/Pemakaman, Khitanan/Sunatan, Acara Keagamaan
    (Pengajian/Tarawih/Buka Puasa), Acara Kenegaraan/Pemilu; + Lainnya).
  - Tanggal acara, lokasi, kebutuhan layanan (cek dari item Catalogue),
    informasi tambahan.
- Kirim → inquiry tercatat; status di Dashboard Client
  (Diajukan → Dikonfirmasi → Selesai/Ditolak).

- **Login-gated**: Guest redirected to Sign in/Register.
- Form (auto-filled from account for email/phone):
  - Event type (full Pamphlet dropdown: Event, Bazaar, Pentas Seni,
    Majelis Ta'lim, Anniversary Bikers, Rapat Perusahaan, Tasyakuran Rumah,
    Pesta Ulang Tahun, Pernikahan/Lamaran, Peresmian Perusahaan, Acara
    Musik/Konser, Kompetisi/Perlombaan — plus from the live site: Tenda
    Duka/Pemakaman, Khitanan/Sunatan, Religious Events (Pengajian/Tarawih/
    Buka Puasa), State Occasions/Pemilu; + Other).
  - Event date, location, service needs (checkboxes from Catalogue items),
    additional info.
- Submit → inquiry recorded; status on Client Dashboard
  (Submitted → Confirmed → Completed/Rejected).

## 4.9 Lainnya / Other pages

- **Terms & Conditions** (`/terms`) — didukung DB (`site_legal_documents`),
  diedit Owner/Manager (gate `manage-legal`); status "belum diterbitkan"
  sampai ada body.
- **Privacy Policy** (`/privacy`) — didukung DB (`site_legal_documents`),
  diedit Owner/Manager (gate `manage-legal`); status "belum diterbitkan"
  sampai ada body (selaras UU PDP).
- **License** (`/license`) — didukung DB (`site_legal_documents`), diedit
  Owner/Manager (gate `manage-legal`); status "belum diterbitkan" sampai ada
  body.
- **Permits & Licenses** (`/permits`) — daftar izin (placeholder berlabel).
- **How It Works** (`/how`) — 3–4 langkah: daftar → ajukan kebutuhan →
  konfirmasi → event.
- **FAQ** (`/faq`) — pertanyaan umum.
- **Area Layanan** (`/areas`, `/areas/:slug`) — halaman SEO per area
  (Jabodetabek + perluasan); lihat `12` dan `pages/areas.md`.
- **Blog / Artikel** (`/blog`, `/blog/:slug`) — studi kasus, panduan, promo;
  lihat `12` dan `pages/blog.md`.
- **Sign in / Register** (`/signin`, `/register`) — lihat `03`.
- **Language toggle** ID/EN — tersedia di seluruh situs.

- **Terms & Conditions** (`/terms`) — DB-backed (`site_legal_documents`),
  edited by Owner/Manager (`manage-legal` gate); "not yet published" state
  until a body exists.
- **Privacy Policy** (`/privacy`) — DB-backed (`site_legal_documents`),
  edited by Owner/Manager (`manage-legal` gate); "not yet published" state
  until a body exists (aligned with UU PDP).
- **License** (`/license`) — DB-backed (`site_legal_documents`), edited by
  Owner/Manager (`manage-legal` gate); "not yet published" state until a body
  exists.
- **Permits & Licenses** (`/permits`) — permit list (labeled placeholder).
- **How It Works** (`/how`) — 3–4 steps: register → submit needs → confirm →
  event.
- **FAQ** (`/faq`) — common questions.
- **Service Areas** (`/areas`, `/areas/:slug`) — per-area SEO pages (core
  Jabodetabek + extended); see `12` and `pages/areas.md`.
- **Blog / Articles** (`/blog`, `/blog/:slug`) — case studies, guides, promos;
  see `12` and `pages/blog.md`.
- **Sign in / Register** (`/signin`, `/register`) — see `03`.
- **Language toggle** ID/EN — available site-wide.

## 4.10 Dashboard Client / Client Dashboard (`/client`)

Hanya milik sendiri (data dibatasi per Client).

Only the Client's own data (scoped per Client).

- Daftar pemesanan/inquiry miliknya + status.
- Detail event miliknya: tanggal, lokasi, kebutuhan, status.
- **Ringkasan anggaran** miliknya (read-only): total anggaran, total
  pengeluaran, sisa anggaran, persentase penggunaan (untuk event yang
  terkait dengan Client tersebut).

- List of own bookings/inquiries + status.
- Own event details: date, location, needs, status.
- **Budget summary** for own events (read-only): total budget, total spending,
  remaining budget, usage percentage (for events linked to that Client).

## 4.11 Galeri Portofolio / Portfolio Gallery (`/gallery`)

Wajib menurut Report.md BAB I 1.5.2 (Sub-Sistem Galeri Portofolio).

- Filter per jenis acara (daftar Pamphlet) + "Semua".
- Grid album: sampul, nama event, jenis, tanggal, jumlah media.
- Tampilan album `/gallery/:id` — **event plate**: lightbox + kepala album
  (nama, jenis, tanggal, lokasi) + daftar item yang dipasok (otomatis dari
  event tercatat) + tautan ke artikel studi kasus bila ada.
- Media tayang hanya setelah disetujui Owner (lihat
  `pages/content-management.md`); placeholder berlabel "contoh".
- Detail: `pages/gallery.md`.

Required by Report.md BAB I 1.5.2 (Portfolio Gallery sub-system).

- Filter by event type (Pamphlet list) + "All".
- Album grid: cover, event name, type, date, media count.
- Album view `/gallery/:id` — **event plate**: lightbox + album header (name,
  type, date, location) + the list of items supplied (auto-filled from a
  recorded event) + a link to the case-study article where one exists.
- Media goes live only after Owner approval (see
  `pages/content-management.md`); labeled "contoh" placeholders.
- Details: `pages/gallery.md`.
