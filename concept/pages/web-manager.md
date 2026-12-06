# Web Manager / Pengelola Situs

Peran: **Web Manager** (peran teknis, bukan operasional). Rute: `/admin`.
Dibuat dan dicabut **hanya oleh Owner** (`03-account-system.md`).
(EN: Technical maintenance role. Created and revoked by the Owner only.)

## Tujuan / Purpose

Memberi satu akun yang benar-benar bisa merawat situs — konten, gambar,
akun, konfigurasi, dan pemeliharaan — tanpa merusak jaminan integritas
yang dilihat Owner (audit log + snapshot).

One account that can genuinely maintain the site — content, imagery,
accounts, configuration, and upkeep — without breaking the integrity
guarantee the Owner relies on (audit log + snapshots).

## Batas Wewenang / Authority Boundary

**Boleh / Allowed**

- Mengelola Media Library: unggah, ganti, potong, hapus, atur teks alt, dan
  mencabut label "contoh".
- Mengubah konten publik **langsung** (katalog, paket, promo, testimoni,
  galeri, halaman legal, teks situs) tanpa alur usulan Owner.
- Mengelola akun pengguna: Client, Staff, **Manager**; reset password awal;
  revoke/aktifkan.
- Konfigurasi situs: identitas, kontak/WhatsApp, menu, footer, toggle ID/EN,
  SEO (judul, deskripsi, gambar berbagi, **sitemap.xml, robots.txt, peta
  redirect 301, schema, canonical**), token warna/tipografi.
- Pemeliharaan: cache, backup terjadwal, cek integritas, ekspor data.
- Membaca audit log dan snapshot (untuk diagnosis).

- Manage the Media Library: upload, replace, crop, delete, set alt text, and
  clear the "contoh" label.
- Change public content **directly** (catalogue, packages, promos,
  testimonials, gallery, legal pages, site copy) without the Owner proposal
  flow.
- Manage user accounts: Client, Staff, **Manager**; reset initial passwords;
  revoke/reactivate.
- Site configuration: identity, contact/WhatsApp, menus, footer, ID/EN
  toggle, SEO (title, description, share image, **sitemap.xml, robots.txt,
  301 redirect map, schema, canonical**), colour/type tokens.
- Maintenance: cache, scheduled backups, integrity checks, data export.
- Read the audit log and snapshots (for diagnosis).

**Tidak boleh / Not allowed**

| Larangan / Restriction | Alasan / Why |
|---|---|
| Mengubah/menghapus baris `Audit_Log` | Append-only di lapisan basis data, bukan sekadar izin / Append-only at the database layer, not just a permission |
| Mengubah/menghapus `Approval_Snapshot` | Snapshot adalah bukti persetujuan Owner / Snapshots are the Owner's approval evidence |
| Membuat/mengubah/menghapus data operasional (Event, Kebutuhan_Event, Vendor, Event_Vendor, Budget_Event, Pengeluaran) | Itu wewenang staff/Manager; Web Manager hanya membaca / That belongs to staff/Manager; the Web Manager reads only |
| Menyetujui anggaran, kerja sama, atau konten | Wewenang Owner / Owner-only |
| Membuat atau mencabut akun Owner | Hanya Owner / Owner-only |
| Memberi dirinya izin baru di luar peran Web Manager | Tidak ada eskalasi mandiri / No self-escalation |

Data operasional tetap **terbaca** oleh Web Manager untuk keperluan
diagnosis, tetapi tidak dapat diubah — inilah yang membuat "akses admin
penuh" tidak menghapus jaminan anti-tamper.

Portal vendor `/vendor` dan daftar itemnya `/vendor/items` termasuk data
operasional: Web Manager **membacanya dalam mode tinjauan** (nama tersamar,
nilai uang tersamar, satu vendor representative ber-id terkecil) dan **tidak
pernah menulisnya** — tidak ada tombol jawab, tidak ada tombol tambah/ubah/
nonaktifkan, dan setiap POST portal menjawab 403.

Operational data stays **readable** to the Web Manager for diagnosis but is
not mutable — this is what keeps "full admin access" from erasing the
anti-tamper guarantee.

The vendor portal `/vendor` and its item list `/vendor/items` are operational
data too: the Web Manager **reads them in review mode** (redacted names, masked
money, one representative lowest-id vendor) and **never writes them** — no
answer button, no add/edit/deactivate control, and every portal POST answers
403.

## Layar / Screens

### 1. Ringkasan (`/admin`)

- Kartu: jumlah media, media berlabel "contoh", akun aktif per peran,
  ukuran penyimpanan, status backup terakhir.
- Antrean perhatian: media tanpa alt, gambar rusak, backup gagal.
- Tautan cepat: Media Library, Pengguna, Konfigurasi, Pemeliharaan, Audit.

- Cards: media count, media still labelled "contoh", active accounts per
  role, storage used, last backup status.
- Attention queue: media missing alt text, broken images, failed backups.
- Quick links: Media Library, Users, Configuration, Maintenance, Audit.

### 2. Media Library (`/admin/media`)

- Grid media dengan filter: jenis (gambar/video/dokumen), label
  (contoh/asli), folder (hero, katalog, galeri, promo, tentang).
- Unggah: drag-and-drop, maksimum 10 MB per gambar, format JPG/PNG/WebP;
  alt text wajib sebelum simpan.
- Per gambar: ganti (versi baru), alt text, folder, label
  "contoh" (on/off), hapus. — **Catatan (ratifikasi Phase 7, 28 Okt 2026):**
  "potong"/crop dihapus dari Media Library v1 — tidak ada fase yang
  memilikinya; bila diperlukan nanti, fase tersebut menamainya.
- **Ganti** mempertahankan URL agar halaman publik langsung ikut berubah,
  dan mencatat versi lama di riwayat.
- Hapus media yang sedang dipakai → dialog "Media dipakai di N tempat" +
  wajib ganti dulu.
- Setiap unggah/ganti/hapus tercatat di audit log (aktor = Web Manager).

- Media grid with filters: type (image/video/document), label
  (placeholder/real), folder (hero, catalogue, gallery, promo, about).
- Upload: drag-and-drop, max 10 MB per image, JPG/PNG/WebP; alt text is
  required before saving.
- Per image: replace (new version), alt text, folder, "contoh" label
  (on/off), delete. — **Note (Phase 7 ratification, 28 Oct 2026):** "crop" is
  dropped from the v1 Media Library — no phase carries it; if it is needed
  later, the phase that delivers it names it.
- **Replace** keeps the URL so public pages update immediately, and records
  the previous version in history.
- Deleting media in use → "Used in N places" dialog + must replace first.
- Every upload/replace/delete is audit-logged (actor = Web Manager).

### 3. Konten Situs (`/admin/content`)

- Editor per bagian: hero (foto + baris tagline + CTA), promo band,
  katalog/paket, tentang, capabilities, testimoni, footer, halaman legal.
- Perubahan langsung tayang; tidak ada status "menunggu persetujuan".
- Tombol **Pratinjau** (desktop/mobile) sebelum simpan.
- Riwayat perubahan per bagian + tombol "Kembalikan versi ini".

- Per-section editor: hero (photo + tagline line + CTA), promo band,
  catalogue/packages, about, capabilities, testimonials, footer, legal
  pages.
- Changes go live directly; no "pending approval" state.
- **Preview** button (desktop/mobile) before saving.
- Per-section change history + "Restore this version".

### 4. Pengguna (`/admin/users`)

- Tabel semua akun: nama, email, peran, status, terakhir masuk.
- Tambah akun: Client, Staff (sub-kelas + izin per modul), Manager.
- Revoke/aktifkan; reset password awal (wajib ganti saat masuk pertama).
- Tidak dapat membuat/mencabut akun Owner atau akun Web Manager lain.

- Table of all accounts: name, email, role, status, last sign-in.
- Add account: Client, Staff (sub-class + module permissions), Manager.
- Revoke/reactivate; reset initial password (must change at first sign-in).
- Cannot create/revoke Owner accounts or other Web Manager accounts.

### 5. Konfigurasi (`/admin/site`)

- Identitas: nama, logo, favicon, tagline, pemilih Foto hero.
- Kontak: WhatsApp 0813-1473-1956, email, alamat, sosial media.
- Navigasi: menu utama + footer.
- Bahasa: default ID, toggle EN, kelengkapan terjemahan per halaman.
- Tampilan: token warna dan skala tipografi dari `11-ui-visual-direction.md`
  (hanya nilai yang diizinkan; tidak ada unggah CSS bebas).
- SEO: judul, deskripsi, gambar berbagi, sitemap.xml, robots.txt, peta
  redirect 301 (impor dari situs lama), schema, canonical.

- Identity: name, logo, favicon, tagline, hero-photo picker.
- Contact: WhatsApp 0813-1473-1956, email, address, social.
- Navigation: main menu + footer.
- Language: ID default, EN toggle, per-page translation completeness.
- Appearance: colour tokens and type scale from `11-ui-visual-direction.md`
  (allowed values only; no free-form CSS upload).
- SEO: title, description, share image, sitemap.xml, robots.txt, 301
  redirect map (imported from the old site), schema, canonical.

### 6. Pemeliharaan (`/admin/maintenance`)

- Bersihkan cache publik.
- Jalankan backup manual + lihat riwayat backup.
- Cek integritas: tautan rusak, media tanpa alt, halaman tanpa terjemahan.
- Ekspor data (JSON/CSV) untuk arsip.
- Mode pemeliharaan situs (halaman "segera kembali" untuk publik, internal
  tetap masuk).

- Clear public cache.
- Run a manual backup + view backup history.
- Integrity checks: broken links, media without alt, pages missing
  translations.
- Data export (JSON/CSV) for archiving.
- Site maintenance mode (public "back soon" page, internal sign-in still
  works).

### 7. Audit (`/admin/audit`)

- Sama seperti `owner-audit.md`, read-only.
- Filter tambahan: aktor = Web Manager, untuk meninjau pekerjaan sendiri.

- Same as `owner-audit.md`, read-only.
- Extra filter: actor = Web Manager, to review its own work.

**Catatan (keputusan pemilik, 9 Nov 2026):** Web Manager **menulis** artikel pusat
bantuan per peran (tabel `wiki_articles` + `wiki_article_steps`, lihat `09`).

**Note (owner decision, 9 Nov 2026):** the Web Manager **authors** the per-role
help-center articles (`wiki_articles` + `wiki_article_steps` tables, see `09`).

## Keamanan Akun / Account Security

- Hanya satu akun Web Manager aktif pada satu waktu.
- Wajib 2FA; sesi kedaluwarsa setelah 30 menit tanpa aktivitas.
- Aksi merusak (hapus media, revoke Manager, restore konten) meminta
  konfirmasi ulang password.
- Revoke oleh Owner langsung memutus sesi aktif.
- Kredensial tidak pernah dibagikan; developer memakai akunnya sendiri,
  bukan akun milik klien.

- Only one active Web Manager account at a time.
- 2FA required; sessions expire after 30 minutes of inactivity.
- Destructive actions (delete media, revoke Manager, restore content) ask for
  password re-confirmation.
- Owner revocation terminates active sessions immediately.
- Credentials are never shared; the developer uses its own account, not the
  client's.

## Audit

Semua aksi Web Manager tercatat dengan `actor_role = web_manager`:
unggah/ganti/hapus media, ubah konten, buat/revoke akun, ubah konfigurasi,
backup, restore, ekspor.

Every Web Manager action is logged with `actor_role = web_manager`: media
upload/replace/delete, content edits, account creation/revocation,
configuration changes, backups, restores, exports.

## State

- **Kosong**: belum ada media → drop zone + panduan ukuran.
- **Memuat**: skeleton grid/tabel.
- **Error**: unggah gagal (format/ukuran) → pesan spesifik di field;
  backup gagal → banner `--rust` + tautan log.
- **Sukses**: toast tenang + entri audit baru; tanpa modal perayaan.

- **Empty**: no media yet → drop zone + size guidance.
- **Loading**: skeleton grid/table.
- **Error**: upload failure (format/size) → field-specific message; backup
  failure → `--rust` banner + log link.
- **Success**: quiet toast + a new audit entry; no celebratory modal.

## Visual / Visual notes

Register internal (`11-ui-visual-direction.md`): ivory + ink, garis rambut,
tanpa gradien. Media Library memakai `--ink` sebagai latar pratinjau agar
foto tidak tertutup chrome terang.

Internal register: ivory + ink, hairlines, no gradients. The Media Library
uses `--ink` as the preview ground so photos are not washed out by bright
chrome.
