# Galeri Portofolio / Portfolio Gallery

Peran: **Guest** (publik). Rute: `/gallery`. Dikelola Staff (Marketing) →
persetujuan Owner.
(EN: Public portfolio gallery; Marketing-managed with Owner approval.)

Sumber: Report.md BAB I 1.5.2 — "Sub-Sistem Galeri Portofolio
(*Portfolio/Gallery*): Menampilkan dokumentasi foto/video dari *event-event*
yang pernah ditangani perusahaan (misalnya konser, *family gathering*,
bazaar, hingga acara kedinasan/kantor)."

## Tujuan / Purpose

Menampilkan bukti visual event yang pernah ditangani, sebagai pendukung
keputusan calon pelanggan. Melengkapi `about.md` (event terkini) dan
`testimonials.md` (bukti sosial).

## Layout

- Header: judul + subline + label placeholder.
- **Filter jenis acara** — dari daftar Pamphlet.md (Event, Bazaar, Pentas
  Seni, Pernikahan/Lamaran, Acara Musik/Konser, dst) + "Semua".
- **Grid album** — kartu per event:
  - Sampul (placeholder berlabel)
  - Nama event, jenis acara, tanggal
  - Jumlah foto/video
- **Tampilan album** (`/gallery/:id`) — **event plate**:
  - Kepala album: nama event, jenis acara, tanggal, **lokasi**.
  - **Daftar item yang dipasok** — bila album ditautkan ke event yang
    tercatat, daftar diambil otomatis dari `Kebutuhan_Event` /
    `Event_Vendor` (nama item, jumlah); album lepas (event tak tercatat)
    tidak boleh menamai event yang tercatat — itemnya adalah typed
    caption — dan album memakai label "contoh" sampai Owner menyetujui.
  - Grid media, lightbox, tombol kembali.
  - Tautan ke artikel studi kasus bila ada (`blog.md`).

## Konten & sumber data

| Blok | Sumber | Status |
|---|---|---|
| Jenis acara (filter) | Pamphlet.md | asli |
| Album, media | — | placeholder berlabel "contoh" |

## Perilaku

- Media hanya tayang setelah usulan disetujui Owner
  (lihat `content-management.md`, jenis konten: **Galeri**).
- **Web Manager** dapat mengganti/menambah media langsung lewat Media
  Library (termasuk mencabut label "contoh"); aksinya tercatat di audit log
  (`pages/web-manager.md`).
- Tidak boleh mengklaim event yang tidak tercatat; sampul/album placeholder
  wajib berlabel "contoh".
- Media berat dimuat bertahap (lazy-load); klik membuka lightbox, bukan
  halaman baru.

- **The album records a recorded event only:** an album whose event is not
  recorded (a stand-alone album) may never name a recorded event; its items
  are a typed caption and the album carries the "contoh" label until the
  Owner approves it.
- Media loads progressively; a click opens the lightbox, never a new page.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register publik).

- Sampul album full-bleed rasio 3:2, tanpa bingkai; metadata (jenis acara,
  tanggal) dalam kapital kecil di bawah judul.
- Filter jenis acara berupa baris teks kapital dengan garis bawah pada item
  aktif — bukan deretan pill.
- Lightbox: latar `--ink`, media di tengah, chrome minimal (tutup,
  sebelumnya/berikutnya, penghitung `03 / 12`).
- Media placeholder wajib berlabel "contoh" di dalam bingkai, bukan hanya di
  caption album.
- Grid album: 3 kolom desktop, 2 tablet, 1 mobile; jarak 24px; tanpa
  bayangan.

Following `11-ui-visual-direction.md` (public register).

- Album covers are 3:2 full-bleed, unframed; metadata (event type, date) in
  small caps under the title.
- The event-type filter is a row of caps text with an underline on the active
  item — not a row of pills.
- Lightbox: `--ink` ground, centred media, minimal chrome (close, prev/next,
  a `03 / 12` counter).
- Placeholder media carries a "contoh" label inside the frame, not only in
  the album caption.
- Album grid: 3 columns desktop, 2 tablet, 1 mobile; 24px gaps; no shadows.

## State

- **Kosong**: "Belum ada dokumentasi yang tayang." + CTA ke `/contact`.
- **Memuat**: skeleton grid.
- **Error**: alert ringkas + tombol coba lagi.
- **Sukses**: n/a (halaman baca).
