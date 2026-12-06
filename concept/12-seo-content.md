# 12 — SEO & Konten / SEO & Content Strategy

Status: ditambahkan 25 Okt 2026 dari analisis situs berjalan
`sewatendaindonesia.com` (keputusan pemilik proyek).
(EN: Added 25 Oct 2026 from analysis of the live site, project-owner
decision.)

Situs berjalan memenangkan pencarian long-tail ("sewa tenda roder
<area>") dengan ratusan halaman kata kunci — tetapi dengan navigasi yang
tak bisa dipakai manusia. Dokumen ini memindahkan aset SEO itu ke dalam
konsep tanpa merusak pengalaman pengguna.

The live site wins long-tail searches ("sewa tenda roder <area>") with
hundreds of keyword pages — but with a navigation no human can use. This
document moves that SEO asset into the concept without wrecking the user
experience.

## Prinsip / Principles

1. **Navigasi untuk manusia.** Menu utama memuat halaman produk; kata kunci
   area hidup di `/areas`, bukan di navigasi.
2. **Satu sumber per topik.** Setiap area punya SATU halaman; setiap artikel
   SATU url. Tidak ada duplikat near-identical.
3. **Konten nyata.** Setiap artikel area/blog dipetakan ke layanan atau event
   yang benar-benar ada; tidak ada halaman untuk layanan yang tidak
   dikerjakan.
4. **Judul bersih.** Dilarang: nomor telepon di judul, huruf kapital semua,
   judul duplikat dengan kata tambahan.
5. **Governance berjalan.** Semua konten SEO melewati alur usulan →
   persetujuan Owner (`pages/content-management.md`).

1. **Navigation for humans.** The main menu holds product pages; area
   keywords live at `/areas`, not in the navigation.
2. **One source per topic.** Each area has ONE page; each article ONE url. No
   near-identical duplicates.
3. **Real content.** Every area/blog article maps to a service or event that
   actually exists; no pages for work the company does not do.
4. **Clean titles.** Forbidden: phone numbers in titles, ALL CAPS, duplicate
   titles with an extra word.
5. **Governance applies.** All SEO content goes through the propose → Owner
   approval flow (`pages/content-management.md`).

## Halaman Area Layanan / Service-Area Pages

Rute: `/areas` (indeks) dan `/areas/:slug` (per area, mis.
`/areas/jakarta-selatan`). Detail halaman: `pages/areas.md`.

| Elemen | Ketentuan / Rule |
|---|---|
| Struktur | `/areas` mengelompokkan per wilayah: Jabodetabek inti (Jakarta, Bogor, Depok, Tangerang, Tangsel, Bekasi) + perluasan (Cikarang, Karawang, Cikampek, Purwakarta, Subang, Cirebon, Sumedang, Bandung, Sukabumi, Serang, Cilegon, Balaraja) |
| Intro | **≥ 150 kata unik** per area — konteks lokal, jenis venue, jenis acara yang lazim. Boilerplate modul boleh diulang; paragraf pembuka tidak |
| Isi | Layanan inti (katalog ringkas), cakupan kecamatan (data dari situs lama), CTA WhatsApp dengan pesan terisi otomatis ("Halo, saya ingin sewa tenda di <area>"), FAQ 3–5 pertanyaan |
| Tautan internal | Setiap halaman area menaut ke `/catalogue`, `/gallery`, dan 2–3 halaman area tetangga |
| Sumber data | Daftar area/kecamatan dipetik dari situs berjalan (24 Okt 2026); hanya area yang benar-benar dilayani boleh dibuatkan halaman |

Routes: `/areas` (index) and `/areas/:slug` (per area, e.g.
`/areas/jakarta-selatan`). Page detail: `pages/areas.md`.

| Element | Rule |
|---|---|
| Structure | `/areas` groups by region: core Jabodetabek + extended cities |
| Intro | **≥ 150 unique words** per area — local context, venue types, common event types. Module boilerplate may repeat; the opening paragraph may not |
| Content | Core services (compact catalogue), district coverage (carried over from the old site), WhatsApp CTA with a prefilled message ("Halo, saya ingin sewa tenda di <area>"), a 3–5 question FAQ |
| Internal links | Every area page links to `/catalogue`, `/gallery`, and 2–3 neighbouring area pages |
| Data source | Area/district lists taken from the live site (24 Oct 2026); only genuinely served areas may get a page |

## Blog / Artikel / Blog & Articles

Rute: `/blog` (indeks) dan `/blog/:slug`. Detail halaman: `pages/blog.md`.

Tiga jenis konten / Three content types:

| Jenis / Type | Isi / Content | Sumber data / Data source |
|---|---|---|
| **Studi kasus event** | Rekap event nyata: foto, item yang dipasok, lokasi, hasil — terhubung ke album galeri | Event tercatat di sistem (`Kebutuhan_Event`, `Event_Vendor`) |
| **Panduan** | "Memilih ukuran tenda roder", "Tenda transparan vs putih solid", "Persiapan acara outdoor" | Pengetahuan internal, ditulis Marketing |
| **Promo & berita** | Pengumuman paket/promo — sinkron dengan `/promotions` | Usulan promo (alur konten) |

Aturan / Rules:

- Satu artikel per event — tidak ada rekap ganda dengan galeri; artikel
  menaut ke album, tidak menyalin medianya.
- Terbit maksimal 2–4 artikel per bulan; kualitas di atas kuantitas
  (kebalikan dari situs lama yang memposting tiap hari).
- Setiap artikel memiliki: judul bersih, ringkasan 1–2 kalimat, gambar utama
  (dari Media Library), meta description unik.

- One article per event — no duplicate recaps with the gallery; the article
  links to the album, it does not copy its media.
- Publish at most 2–4 articles per month; quality over quantity (the inverse
  of the old site's daily posting).
- Every article has: a clean title, a 1–2 sentence summary, a hero image (from
  the Media Library), a unique meta description.

## SEO Teknis / Technical SEO

| Item | Ketentuan / Rule |
|---|---|
| Meta | Judul + deskripsi unik per halaman; OG image dari Media Library |
| Schema | `LocalBusiness` + `Service` (per area) + `FAQPage` (area & FAQ) |
| Sitemap | `sitemap.xml` otomatis (halaman statis, area, blog); `robots.txt` |
| Bahasa | ID utama, EN sekunder dengan `hreflang` id/en |
| Canonical | Setiap halaman area/artikel punya canonical; parameter query tidak diindeks |
| Alt text | Wajib untuk semua gambar — dikelola lewat Media Library (`pages/web-manager.md`) |
| Kecepatan | Gambar WebP, lazy-load, tanpa render-blocking font |
| Pemeliharaan | Web Manager mengelola sitemap, robots, redirect, schema (`pages/web-manager.md`) |

| Item | Rule |
|---|---|
| Meta | Unique title + description per page; OG image from the Media Library |
| Schema | `LocalBusiness` + `Service` (per area) + `FAQPage` (area & FAQ pages) |
| Sitemap | Auto `sitemap.xml` (static pages, areas, blog); `robots.txt` |
| Language | ID primary, EN secondary with `hreflang` id/en |
| Canonical | Every area/article page has a canonical; query parameters are not indexed |
| Alt text | Mandatory for every image — managed via the Media Library |
| Performance | WebP images, lazy-load, no render-blocking fonts |
| Maintenance | The Web Manager owns sitemap, robots, redirects, schema |

## Migrasi dari Situs Lama / Migration from the Old Site

Situs WordPress lama (`sewatendaindonesia.com`) saat tayang:

The current WordPress site (sewatendaindonesia.com), as scraped 24 Oct 2026:

- ±200 kategori kata kunci dan ratusan postingan harian dengan **nomor telepon
  di judul**;
- tema default Twenty Twenty-One dengan teks boilerplate WordPress masih
  terlihat ("Need help? Read the Theme Documentation");
- tiga varian alamat dan tiga nomor telepon (satu tombol WhatsApp bahkan
  memuat gambar dari domain lain, `alatpestajaksel.top`);
- tautan keluar "SEWA TENDA RODER JAKARTA" menuju perusahaan lain
  (`bintangjaya.co.id`).

- ~200 keyword categories and hundreds of daily posts with **phone numbers in
  their titles**;
- the default Twenty Twenty-One theme with WordPress boilerplate still
  visible;
- three address variants and three phone numbers (one WhatsApp button even
  loads an image from another domain);
- an outbound "SEWA TENDA RODER JAKARTA" link pointing at another company.

Rencana migrasi / Migration plan:

1. **Konsolidasi:** 200+ kategori area dipetakan ke halaman `/areas/:slug`;
   beberapa kategori lama → satu halaman area baru.
2. **Redirect:** setiap url lama yang punya trafik mendapat **301** ke
   halaman baru terdekat (area, katalog, atau beranda). Peta redirect disimpan
   **di konfigurasi situs (`Site_Setting`) dan diimpor/diekspor sebagai
   berkas**, dikelola Web Manager.
3. **Pensiunkan:** postingan judul-nomor-telepon dihapus tanpa redirect
   (spam); artikel yang masih berguna ditulis ulang sebagai blog.
4. **Perbaiki data:** satu alamat resmi (lihat catatan sumber `01`), satu
   nomor WhatsApp utama, hapus aset dari domain pihak ketiga, hapus tautan
   `bintangjaya.co.id`.
5. **Cutover:** situs baru tayang, situs lama mati; Search Console
   diperbarui dengan sitemap baru.

1. **Consolidate:** map the 200+ area categories onto `/areas/:slug` pages;
   several old categories → one new area page.
2. **Redirect:** every old url with traffic gets a **301** to the nearest new
   page (area, catalogue, or home). The redirect map is stored **in the site
   configuration (`Site_Setting`) and imported/exported as a file**, owned by
   the Web Manager.
3. **Retire:** delete phone-number-titled posts without redirects (spam);
   rewrite still-useful articles as blog posts.
4. **Fix the data:** one official address (see `01` source notes), one primary
   WhatsApp number, drop third-party-domain assets, drop the `bintangjaya.co.id`
   link.
5. **Cutover:** the new site goes live, the old one is retired; Search Console
   is updated with the new sitemap.

## Anti-pola / Anti-patterns

Dilarang (semua dipelajari dari situs lama) / Forbidden (all learned from the
old site):

- Menu navigasi berupa kata kunci; label kapital semua.
- Judul halaman/postingan memuat nomor telepon.
- Konten duplikat near-identical antar halaman area.
- Blogroll kategori/arsip/komentan di setiap halaman.
- Aset (gambar tombol) dimuat dari domain pihak ketiga.
- Tautan keluar kata kunci ke perusahaan lain.
- Halaman untuk area/layanan yang tidak benar-benar dilayani.

- Keyword-text navigation menus; ALL-CAPS labels.
- Phone numbers inside page/post titles.
- Near-identical duplicate content across area pages.
- Category/archive/comment blogrolls on every page.
- Button images loaded from third-party domains.
- Keyword outbound links to another company.
- Pages for areas/services not actually served.

## Peran / Roles

| Peran / Role | Wewenang / Authority |
|---|---|
| Marketing (staff) | Menulis artikel blog, halaman area, draf meta — semua lewat usulan konten |
| Manager | Meninjau usulan konten sebelum diteruskan ke Owner |
| Owner | Menyetujui/menolak konten SEO sebagaimana konten publik lainnya |
| Web Manager | Sitemap, robots, redirect map, schema, canonical — pemeliharaan teknis |

| Role | Authority |
|---|---|
| Marketing (staff) | Writes blog articles, area pages, meta drafts — all via the content-proposal flow |
| Manager | Reviews proposals before they reach the Owner |
| Owner | Approves/rejects SEO content like any other public content |
| Web Manager | Sitemap, robots, redirect map, schema, canonical — technical upkeep |

## KPI

- Peringkat dan klik untuk "sewa tenda roder <area>" (Search Console).
- Inquiri WhatsApp yang berasal dari halaman area (UTM/pesan terisi).
- Artikel blog yang menghasilkan tautan masuk atau inquiry.

- Rankings and clicks for "sewa tenda roder <area>" (Search Console).
- WhatsApp inquiries originating from area pages (UTM/prefilled messages).
- Blog articles that earn inbound links or inquiries.

## Di Luar Cakupan / Out of Scope

- Iklan berbayar (Google Ads) — di luar konsep ini.
- Konten media sosial — kanal Instagram/TikTok masih TBA.
- Penulisan artikel aktual — konsep ini menetapkan struktur dan aturannya,
  bukan naskahnya.

- Paid ads (Google Ads) — outside this concept.
- Social media content — Instagram/TikTok channels still TBA.
- Writing the actual articles — this concept fixes structure and rules, not
  copy.
