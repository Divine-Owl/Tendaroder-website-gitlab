# 11 — UI Visual Direction / Arah Visual UI

Status: **dikunci oleh pemilik proyek (24 Okt 2026)**.
(EN: Locked by the project owner, 24 Oct 2026.)

Dokumen ini adalah kontrak visual: ia menetapkan rupa situs, bukan
fungsinya. Perilaku, izin, dan data tetap diatur `02`–`10` dan `pages/`.

This document is the visual contract: it fixes how the site looks, not
what it does. Behaviour, permissions, and data stay in `02`–`10` and
`pages/`.

## Arah: "Sailcloth" / The Direction

**Antarmuka tidak pernah bersaing dengan acaranya.** UI-nya akromatik;
warna datang dari fotografi. Kemewahan dibuktikan lewat presisi dan
ruang, bukan ornamen.

**The interface never competes with the event.** The UI is achromatic;
colour comes from photography. Luxury is proven by precision and space,
not ornament.

Referensi kerja: `sperrytents.com` (disiplin fotografi, chrome minimal,
bukti proses) dan `rajtents.com` (penjelajahan per dunia acara), dengan
register korporat dari `nyceventpro.com`. Yang diambil adalah *metode*,
bukan tampilannya.

Working references: `sperrytents.com` (photographic discipline, minimal
chrome, proof of process) and `rajtents.com` (browsing by event world),
with the corporate register of `nyceventpro.com`. We take the *method*,
not the look.

## Satu Dunia, Dua Register / One World, Two Registers

| Register | Halaman | Postur / Posture |
|---|---|---|
| **Publik / Public** | `/`, `/catalogue`, `/gallery`, `/about`, `/promotions`, `/testimonials`, `/contact`, `/booking` | Persuasif: fotografi penuh, tipografi display besar, satu ide per band / Persuasive: full-bleed photography, large display type, one idea per band |
| **Internal / Internal** | `/dashboard`, `/events`, `/vendors`, `/budgeting`, `/reports`, `/owner/*`, `/admin` | Operasional: ivory + ink, garis rambut, angka tabular, tanpa gradien / Operational: ivory + ink, hairline rules, tabular figures, no gradients |

Keduanya memakai palet dan tipografi yang sama. Yang berubah hanya
kepadatan dan jumlah fotografi — bukan identitasnya.

Both use the same palette and type. Only density and photographic volume
change — not identity.

## Palet / Palette

Nilai di bawah adalah token dokumentasi; implementasi menyalinnya apa
adanya.

The values below are documentation tokens; implementation copies them
verbatim.

| Token | Nilai / Value | Pemakaian / Use |
|---|---|---|
| `--ivory` | `#EDE5D9` | Latar halaman, semua register / Page ground, both registers |
| `--paper` | `#E1D7C6` | Wash tonal lembut, maks. satu per halaman publik / Soft tonal wash, max one per public page |
| `--ink` | `#4A443C` | Teks utama (7,7:1) / Primary text (7.7:1) |
| `--ink-70` | `#655D51` | Teks sekunder, metadata (4,55:1 di atas `--paper`; hanya ≥16px) / Secondary text, metadata (4.55:1 on `--paper`; ≥16px only) |
| `--ink-warm` | `#3E372E` | Ujung gradien hangat (pengecualian B) / Warm gradient end (the B exception) |
| `--hairline` | `#D5CAB8` | Garis 1px, border tabel / 1px rules, table borders |
| `--brand-blue` | `#4D616A` | Aksen merek (slate berdebu) — teks interaktif, tombol primer (kontras 4,56:1 di atas `--paper`) / Brand accent (dusty slate) — interactive text, primary button (4.56:1 on `--paper`) |
| `--brand-blue-bright` | `#6E8590` | Aksen merek, slate terang — elemen besar/grafis / permukaan gelap saja (3,1:1) / Brand accent (light slate) — large/graphical/dark only (3.1:1) |
| `--brand-blue-deep` | `#42545E` | Tombol primer hover/aktif (6,32:1) / Primary button hover/active (6.32:1) |
| `--forest` | `#1E3F30` | Status disetujui/terkonfirmasi (9,3:1) / Approved or confirmed state (9.3:1) |
| `--rust` | `#9A4529` | Perhatian, ditolak, tindakan merusak (4,52:1 di atas `--paper`) / Attention, rejected, destructive (4.52:1 on `--paper`) |
| `--on-photo` | `#EDE5D9` | Teks di atas fotografi; **sama di kedua tema** (≥5,0:1 pada scrim penuh — 14,2:1 di atas foto hitam, 5,0:1 di atas foto putih) / Text over photography; **identical in both themes** (≥5.0:1 at full scrim — 14.2:1 on a black photo, 5.0:1 on a white one) |
| `--scrim` | `rgba(38,34,28,0.72)` | Hanya overlay di atas foto; **sama di kedua tema** / Photographic overlay only; **identical in both themes** |

Catatan revisi 2026-11-07 / Revision note 2026-11-07: tiga token teks
digelapkan agar lolos 4,5:1 di atas `--paper` — `--ink-70` `#6A6155` →
`#655D51` (4,27 → 4,55:1), `--brand-blue` `#536973` → `#4D616A`
(4,05 → 4,56:1), `--rust` `#9E472A` → `#9A4529` (4,35 → 4,52:1). Pasangan
gelapnya dihitung ulang, bukan disalin: `--ink-70` `#AB9F8C` (7,00:1),
`--brand-blue` `#94ACC2` (7,76:1), `--rust` `#D98D64` (6,89:1) di atas
`#171512`. Hero tema gelap kini selalu terbaca sebagai permukaan gelap:
`--scrim` tetap `rgba(38,34,28,0,72)` di kedua tema (dulu berubah menjadi
kabut terang 32% di tema gelap) dan token baru `--on-photo` `#EDE5D9` tidak
pernah berbalik, sehingga judul hero tidak lagi nyaris hitam di atas foto.
Tujuh input formulir (booking + konsultasi) dan wadah lightbox `:target`
mendapat cincin fokus yang terlihat (2px `--ink`, offset 2px / −2px).
Tipografi dan struktur tidak berubah.

Revision note 2026-11-07: three text tokens are darkened to clear 4.5:1 on
`--paper` — `--ink-70` `#6A6155` → `#655D51` (4.27 → 4.55:1), `--brand-blue`
`#536973` → `#4D616A` (4.05 → 4.56:1), `--rust` `#9E472A` → `#9A4529`
(4.35 → 4.52:1). The dark counterparts are computed, not copied: `--ink-70`
`#AB9F8C` (7.00:1), `--brand-blue` `#94ACC2` (7.76:1), `--rust` `#D98D64`
(6.89:1) on `#171512`. The dark-theme hero now always reads as a dark
surface: `--scrim` stays `rgba(38,34,28,0.72)` in both themes (it used to
flip to a light 32% wash in dark) and the new `--on-photo` `#EDE5D9` token
never flips, so the hero heading is no longer near-black over the photo.
The form inputs and the `:target` lightbox container gain a visible focus
ring (2px `--ink`, offset 2px / −2px). Typography and structure are
unchanged.

Catatan revisi 2026-11-06 / Revision note 2026-11-06: palet "Onyx & Taupe"
(2026-11-02) diganti dengan "Warm Sand" atas keputusan pemilik proyek —
kontras 17:1 dari tinta nearly-black di atas alabaster dinilai terlalu
kontras dan tidak nyaman dipandang. Tinta utama turun ke 7,7:1, aksen navy
menjadi slate berdebu, semua rasio tetap memenuhi aturan di bawah. Latar
gelap `#171512`, teks `#D6CFC0` (11,75:1), aksen `#8FA6BC` (7,24:1). Footer
tetap tanah hangat `#26221C` dengan teks `#EDE5D9` (12,66:1). Tipografi,
struktur, dan aturan penggunaan warna tidak berubah.

Revision note 2026-11-06: the "Onyx & Taupe" palette (2026-11-02) is
replaced with "Warm Sand" by the project owner's decision — the 17:1 ink-
on-alabaster contrast was judged too harsh and uncomfortable to look at.
Primary ink drops to 7.7:1, the navy accent becomes dusty slate, and every
ratio still satisfies the rules below. Dark ground `#171512`, text
`#D6CFC0` (11.75:1), accent `#8FA6BC` (7.24:1). The footer keeps its warm
dark ground `#26221C` with `#EDE5D9` text (12.66:1). Typography, structure,
and the colour-usage rules are unchanged.

Catatan revisi 2026-11-05 / Revision note 2026-11-05: aksen interaktif
merek kini menyeluruh — tombol primer memakai `--brand-blue` (navy) dengan
teks ivory; hover/aktif memakai `--brand-blue-deep`; tautan konten publik,
fokus ring, dan state terpilih memakai `--brand-blue`. Foto-hero CTA tetap
ivory (lihat di bawah), dan `--brand-blue-bright` hanya untuk elemen besar.

Revision note 2026-11-05: the brand interactive accent is now site-wide —
primary buttons use `--brand-blue` (navy) with ivory text; hover/active use
`--brand-blue-deep`; public content links, focus rings, and selected states
use `--brand-blue`. Photo-hero CTAs stay ivory (see below); `--brand-blue-bright`
remains for large elements only.

Aturan warna:

1. Tidak ada emas, tidak ada hitam-keemasan, tidak ada aksen dekoratif.
2. Warna hanya boleh muncul sebagai **status**, atau sebagai **aksen
   interaktif merek** (`--brand-blue`/`--brand-blue-bright`): dipakai hemat
   pada elemen bernilai tinggi (aktif, terpilih, CTA), bukan hiasan.
3. Kontras teks minimum 4.5:1; `--ink-70` hanya untuk teks ≥ 16px;
   `--brand-blue-bright` hanya untuk elemen besar/grafis (≥3:1).
4. Foto membawa warna; UI tidak.

Colour rules:

1. No gold, no black-and-gold, no decorative accent.
2. Colour appears only as **state**, or as the **brand interactive accent**
   (`--brand-blue`/`--brand-blue-bright`): used sparingly on high-value
   elements (active, selected, CTA), never as decoration.
3. Text contrast ≥ 4.5:1; `--ink-70` only for text ≥ 16px;
   `--brand-blue-bright` only for large/graphical elements (≥3:1).
4. Photography carries colour; the UI does not.

## Tipografi / Typography

| Peran / Role | Keluarga / Family | Skala / Scale |
|---|---|---|
| Display | Didone (Bodoni Moda atau setara / or equivalent) | 80 / 64 / 48 px desktop, 44 / 36 px mobile; line-height 0.95–1.05; tracking −0.02em |
| Judul bagian / Section title | Didone | 40 / 32 px |
| Label & navigasi / Labels & nav | Grotesque lebar, kapital / wide grotesque, caps | 13 px, tracking 0.14em, uppercase |
| Teks isi / Body | Grotesque netral / neutral grotesque | 17 px / 1.6 desktop, 16 px mobile, max 68ch |
| Angka & tabel / Figures & tables | Grotesque dengan **tabular numerals** | 15 px, rata kanan / right-aligned |

Aturan:

- Didone **tidak pernah** di bawah 28px — ia suara kemewahan, bukan teks baca.
- Tracking display: `-0.02em` di mobile; `-0.03em` di desktop (≥64px) agar
  wajah besar lebih tenang. Satu kata aksen boleh memakai italic Didone
  (`.accent-italic`), paling banyak satu per layar.
- `font-variant-numeric: tabular-nums` wajib di semua angka uang, tanggal,
  persentase, dan tabel.
- Kontras bobot, bukan banyak jenis huruf: satu didone + satu grotesque
  (dua berat).
- Nama keluarga final menunggu lisensi; yang dikunci adalah *perannya*.

Rules:

- The didone never goes below 28px — it is the luxury voice, not reading text.
- `font-variant-numeric: tabular-nums` is mandatory on every money figure,
  date, percentage, and table.
- Weight contrast, not many typefaces: one didone + one grotesque (two weights).
- Final family names wait on licensing; the *roles* are what's locked.

## Skala & Jarak / Scale & Spacing

- Basis 8pt. Section vertikal: 128px desktop / 80px mobile; section rapat:
  96px / 64px.
- Grid 12 kolom, lebar maksimum 1280px, gutter 24px. Foto full-bleed keluar
  dari grid, bukan dari layar.
- Sudut **0px** untuk gambar, tabel, dan kartu. Input 2px. Tidak ada
  `border-radius` besar dan tidak ada pill dekoratif.
- Bayangan: **tidak ada**. Pemisah memakai garis rambut 1px.
- Gerak: 200ms ease-out untuk fade/geser kecil; quote rail crossfade 600ms;
  tanpa parallax, tanpa scroll-jacking; hormati `prefers-reduced-motion`.

- 8pt base. Vertical section rhythm: 128px desktop / 80px mobile; tight
  section: 96px / 64px.
- 12-column grid, 1280px max width, 24px gutters. Full-bleed photos break
  the grid, not the viewport.
- **0px** radius on images, tables, cards. Inputs 2px. No large radii, no
  decorative pills.
- Shadows: **none**. Separation uses 1px hairlines.
- Motion: 200ms ease-out for small fades/shifts; quote rail crossfade 600ms;
  no parallax, no scroll-jacking; honour `prefers-reduced-motion`.

## Lima Perangkat / The Five Devices

### 1. Hero full-bleed

Satu foto, tepi ke tepi, rasio 21:9 desktop dan crop 4:5 di mobile. Satu
baris didone, satu tombol primer + satu tautan teks sekunder. Tanpa slider,
tanpa video autoplay, tanpa indikator slide.

One photograph, edge to edge, 21:9 on desktop with a 4:5 mobile crop. One
didone line, one primary button + one secondary text link. No slider, no
autoplay video, no slide indicators.

- Teks diletakkan di area tergelap foto; scrim `--scrim` hanya jika kontras
  belum cukup.
- Teks di atas foto memakai `--on-photo` (tidak pernah berbalik di tema
  gelap); foto selalu terbaca sebagai permukaan gelap di kedua tema.
- Tinggi minimum 78vh desktop, 72vh mobile; tidak pernah lebih dari 100vh.
- Tombol primer: latar `--on-photo`, teks gelap stabil (di atas foto);
  sekunder: garis 1px `--on-photo`.

- Text sits in the photo's darkest area; the `--scrim` overlay is used only
  when contrast is insufficient.
- Text over photography uses `--on-photo` (never flips in the dark theme);
  the photograph always reads as a dark surface in both themes.
- Minimum height 78vh desktop, 72vh mobile; never more than 100vh.
- Primary button: `--on-photo` ground, stable dark text (over photography);
  secondary: 1px `--on-photo` outline.

### 2. Quote rail (testimonial carousel)

Satu kutipan per tampilan, selebar kontainer, didone 40–56px. Nama dan
konteks dalam kapital kecil di bawah. Navigasi berupa dua panah garis
rambut dan penghitung `01 / 06` — bukan titik-titik.

One quote per view, container-wide, didone 40–56px. Name and context in
small caps below. Navigation is two hairline arrows and a `01 / 06`
counter — not dots.

- Satu kutipan per tampilan dipilih lewat `?quote=N`, panah hairline prev/next
  dan penghitung `01 / 06`; tidak ada auto-advance dan tidak ada crossfade
  (satu kutipan dipilih di server).
- Spesifikasi keyboard dan `prefers-reduced-motion` terpenuhi karena kontrol
  adalah tautan nyata, bukan aplikasi.
- Di `/testimonials` perangkat yang sama dipakai sebagai daftar panjang
  (satu kolom, garis rambut antar kutipan), bukan grid kartu.

- One quote per view, selected by `?quote=N`, hairline prev/next links and a
  counter — no auto-advance and no crossfade (server-rendered).
- The keyboard and reduced-motion requirements are met by construction
  because the controls are real links, not a script.
- On `/testimonials` the same device becomes a long single-column list with
  hairline separators, not a card grid.

### 3. Gradien latar lembut / Soft background gradient

Dua pemakaian sah, tidak lebih:

1. **Scrim fotografis** — gradien gelap di bawah foto hero/album agar teks
   ivory terbaca (`linear-gradient(to top, rgba(18,18,18,.55), transparent 60%)`).
2. **Wash tonal** — peralihan `--ivory` → `--paper` pada satu section panjang
   di halaman publik; selisih luminansi maksimum 4%, tanpa warna jenuh.

Two legitimate uses, no more:

1. **Photographic scrim** — a dark gradient at the bottom of hero/album
   photos so ivory text stays legible.
2. **Tonal wash** — an `--ivory` → `--paper` transition on one long public
   section; max 4% luminance shift, no saturated colour.

Dilarang: gradien mesh, gradien ungu/biru, gradien di belakang teks UI,
gradien di register internal.

- **Pengecualian B (2026-11-02):** satu gradien kontras-rendah, hangat
  (`--ink` → `--ink-warm`, 135deg) **hanya pada isian tombol saat hover/aktif**.
  Tidak pernah pada teks, latar, tabel, atau permukaan lain. Dianimasikan lewat
  opasitas pseudo-elemen (200ms ease-out), patuh reduced-motion.

Forbidden: mesh gradients, purple/blue gradients, gradients behind UI text,
gradients in the internal register.

- **Exception B (2026-11-02):** one low-contrast warm gradient (`--ink` →
  `--ink-warm`, 135deg) **only on button fills while hovered/active**. Never on
  text, backgrounds, tables, or any other surface. Animated via pseudo-element
  opacity (200ms ease-out), reduced-motion compliant.

### 4. Kemewahan lewat pengekangan / Elegance through restraint

- Satu ide per band; satu CTA per layar; satu foto per band.
- Ruang kosong adalah material, bukan sisa.
- Tanpa badge diskon berteriak, tanpa countdown, tanpa "terbatas!".
- Angka dan fakta ditulis tenang: "Sejak 2015", "120+ acara", tanpa
  tanda seru.

- One idea per band; one CTA per screen; one photo per band.
- Negative space is material, not leftover.
- No shouting discount badges, no countdowns, no "limited!".
- Numbers and facts stated calmly: "Since 2015", "120+ events", no
  exclamation marks.

### 5. Berani lewat skala / Bold through scale

- Lompatan 3–4× antara display dan teks isi.
- Baris pernyataan selebar kontainer, rata kiri, bukan center.
- Katalog dibaca sebagai **spec plate**: nama item, kapasitas, isi paket,
  harga tabular — bukan kartu foto dengan harga mengambang.
- Satu angka besar per layar bila angkanya memang penting (85%, Rp10 jt).

- A 3–4× jump between display and body text.
- Statement lines run container-wide, left-aligned, not centered.
- The catalogue reads as a **spec plate**: item name, capacity, package
  contents, tabular price — not a photo card with a floating price.
- One large figure per screen when the figure matters (85%, Rp10 jt).

## Aturan per Halaman Publik / Public Page Rules

| Halaman / Page | Aturan visual / Visual rule |
|---|---|
| `/` Home | Hero → promo band (tanpa badge) → katalog spec-plate → about band → **logo rail (Dipercaya oleh)** → capabilities (4 kolom, garis rambut) → quote rail → CTA band didone → footer ink (baris merek tagline) |
| `/catalogue` | Header tenang + grid spec-plate 3 kolom; foto 4:5; harga tabular; ketersediaan sebagai chip garis rambut (bukan warna) |
| `/gallery` | Sampul album full-bleed 3:2; metadata kapital kecil; lightbox latar `--ink`, chrome minimal |
| `/testimonials` | Daftar satu kolom, didone 40px, garis rambut antar kutipan |
| `/about` | Satu foto establishing full-bleed + teks 68ch; visi/misi sebagai dua kolom bernomor |
| `/promotions` | Band editorial; periode berlaku dalam kapital; tanpa hitung mundur |
| `/booking` | Formulir satu kolom, label kapital kecil di atas field, garis bawah 1px (bukan kotak), error `--rust` di bawah field |
| `/contact` | WhatsApp sebagai aksi utama; peta/alamat dalam blok tenang |
| `/areas` | Tabel garis rambut dua kolom (daftar area); kepercayaan lokal lewat foto + nama area, tanpa kartu per area |
| `/areas/:slug` | Judul didone + intro 68ch + foto establishing opsional + daftar kecamatan dua kolom + FAQ garis rambut + satu tombol WhatsApp |
| `/blog` | Artikel unggulan full-bleed + daftar baris garis rambut (tanpa grid kartu, tanpa sidebar) |
| `/blog/:slug` | Majalah: judul didone 48px, isi 68ch, foto full-bleed antar bagian |

| Page | Visual rule |
|---|---|
| `/` Home | Hero → promo band (no badges) → spec-plate catalogue → about band → **logo rail (Trusted by)** → capabilities (4 columns, hairlines) → quote rail → didone CTA band → ink footer (tagline brand line) |
| `/catalogue` | Calm header + 3-column spec-plate grid; 4:5 photos; tabular prices; availability as a hairline chip (not colour) |
| `/gallery` | 3:2 full-bleed album covers; small-caps metadata; lightbox on `--ink` with minimal chrome |
| `/testimonials` | Single-column list, 40px didone, hairlines between quotes |
| `/about` | One full-bleed establishing photo + 68ch text; vision/mission as two numbered columns |
| `/promotions` | Editorial band; validity period in caps; no countdown |
| `/booking` | Single-column form, small-caps labels above fields, 1px underline (not boxes), `--rust` errors under the field |
| `/contact` | WhatsApp as the primary action; map/address in a calm block |
| `/areas` | Two-column hairline table (area list); local trust via photo + area name, no per-area cards |
| `/areas/:slug` | Didone title + 68ch intro + optional establishing photo + two-column district list + hairline FAQ + one WhatsApp button |
| `/blog` | Full-bleed featured article + hairline row list (no card grid, no sidebar) |
| `/blog/:slug` | Magazine: 48px didone title, 68ch body, full-bleed photos between sections |

## Aturan Register Internal / Internal Register Rules

- Latar `--ivory`; tanpa foto kecuali header detail event.
- Tanpa gradien, tanpa bayangan, tanpa radius.
- Tabel: header kapital 11px, sel 12–14px, garis rambut horizontal saja;
  angka rata kanan dan tabular.
- Kartu ringkasan: angka besar (didone 40px) + label kapital; dipisah garis,
  bukan bayangan.
- Status: chip garis rambut dengan teks; `--forest` untuk disetujui,
  `--rust` untuk ditolak/melebihi batas. Tidak pernah warna sebagai
  satu-satunya penanda (selalu disertai teks).
- Budget trailer: blok seperti buku besar — kolom anggaran/realisasi/sisa,
  garis ganda di atas total, angka tabular.

- `--ivory` ground; no photography except event-detail headers.
- No gradients, no shadows, no radii.
- Tables: 11px caps headers, 12–14px cells, horizontal hairlines only;
  figures right-aligned and tabular.
- Summary cards: large figure (40px didone) + caps label; separated by rules,
  not shadows.
- Status: hairline chip with text; `--forest` for approved, `--rust` for
  rejected/over-limit. Colour is never the only signal (always paired with
  text).
- Budget trailer: a ledger block — budget/realisation/remaining columns,
  double rule above the total, tabular figures.

## Fotografi / Photography

Arah foto: **senja, hangat, terang dari dalam**. Tenda menyala; langit biru
gelap; orang bekerja, bukan berpose. Tanpa HDR, tanpa filter berlebih,
tanpa stok "orang tersenyum di kantor".

Photo direction: **dusk, warm, lit from inside**. The tent glows; the sky is
deep blue; people are working, not posing. No HDR, no heavy filters, no
"smiling office people" stock.

Lima bingkai wajib / Five required frames:

1. **Hero** — tenda roder saat senja, cahaya dari dalam, 21:9.
2. **Interior** — detail langit-langit/rigging/lampu, 4:5.
3. **Crew** — tim memasang, tangan dan alat, 3:2.
4. **Detail** — meja, kain, lipatan tenda, grommet, 1:1.
5. **Establishing** — lokasi luas dengan tenda terpasang, 3:2.

1. **Hero** — roder tent at dusk, lit from inside, 21:9.
2. **Interior** — ceiling/rigging/light detail, 4:5.
3. **Crew** — crew setting up, hands and tools, 3:2.
4. **Detail** — table, fabric, tent fold, grommet, 1:1.
5. **Establishing** — wide site with the tent installed, 3:2.

## Placeholder & Penggantian Gambar / Placeholders & Image Replacement

Sampai foto asli tersedia:

Until real photos exist:

- Gunakan stok berlisensi sebagai **placeholder**, bukan klaim karya sendiri.
- Setiap gambar placeholder wajib berlabel terlihat "contoh" (caption atau
  `data-placeholder="contoh"`), dan `alt` yang jujur.
- Tidak boleh memakai foto acara yang tidak tercatat di sistem.

- Use licensed stock as a **placeholder**, never as a claim of own work.
- Every placeholder carries a visible "contoh" label (caption or
  `data-placeholder="contoh"`) and honest `alt` text.
- Never use photos of events not recorded in the system.

Penggantian gambar / Replacing images:

| Peran / Role | Wewenang / Authority |
|---|---|
| Marketing (staff) / Manager | Mengusulkan penggantian → persetujuan Owner (`pages/content-management.md`) / Propose a replacement → Owner approval |
| **Web Manager** | Mengganti langsung lewat Media Library, termasuk mencabut label "contoh"; setiap aksi tercatat di audit log / Replaces directly via the Media Library, including removing the "contoh" label; every action is audit-logged |
| Owner | Menyetujui usulan konten; melihat riwayat penggantian / Approves content proposals; sees replacement history |

Detail alur dan field: `pages/web-manager.md` (Media Library) dan
`pages/gallery.md`.

Flow and fields: `pages/web-manager.md` (Media Library) and
`pages/gallery.md`.

## Anti-pola / Anti-patterns

Dilarang keras / Strictly forbidden:

- Emas + hitam, ornamen, motif batik sebagai tekstur dekoratif.
- Kream hangat + serif kontras tinggi + terakota (klise "AI luxury").
- Gradien mesh ungu/biru; glassmorphism; bayangan lembut besar.
- Kartu di dalam kartu; pill dekoratif; ikon berwarna-warni.
- Slider hero, autoplay video, countdown, badge "PROMO!".
- Teks didone di bawah 28px; teks rata tengah untuk paragraf.
- Foto stok yang tidak diberi label placeholder.

- Gold + black, ornament, batik as decorative texture.
- Warm cream + high-contrast serif + terracotta (the "AI luxury" cliché).
- Purple/blue mesh gradients; glassmorphism; large soft shadows.
- Cards inside cards; decorative pills; multicoloured icons.
- Hero sliders, autoplay video, countdowns, "SALE!" badges.
- Didone below 28px; centered body paragraphs.
- Unlabelled stock photography.

## Aksesibilitas / Accessibility

- Kontras teks ≥ 4.5:1 (teks besar ≥ 3:1); uji pada `--ivory` dan di atas
  scrim foto.
- Fokus terlihat: outline 2px `--ink` dengan offset 2px (ivory di atas foto).
- Semua gambar punya `alt`; gambar dekoratif `alt=""`.
- Carousel dapat dioperasikan keyboard, berhenti saat fokus, dan tidak
  memindahkan fokus otomatis.
- Tidak ada informasi yang hanya disampaikan lewat warna.
- Target sentuh minimum 44×44px.

- Text contrast ≥ 4.5:1 (large text ≥ 3:1); test on `--ivory` and over the
  photo scrim.
- Visible focus: 2px `--ink` outline, 2px offset (ivory over photography).
- Every image has `alt`; decorative images `alt=""`.
- The carousel is keyboard-operable, pauses on focus, and never moves focus
  automatically.
- No information conveyed by colour alone.
- Minimum touch target 44×44px.

## Di Luar Cakupan / Out of Scope

- Logo dan aset merek resmi (belum tersedia).
- Lisensi keluarga huruf final — peran tipografi sudah dikunci, nama belum.
- Nada suara / copywriting (mengikuti `Report.md` dan `Pamphlet.md`).
- Implementasi CSS/komponen — dokumen ini spesifikasi, bukan kode.

- Logo and official brand assets (not available yet).
- Final typeface licensing — type roles are locked, family names are not.
- Tone of voice / copywriting (follows `Report.md` and `Pamphlet.md`).
- CSS/component implementation — this document is a spec, not code.
