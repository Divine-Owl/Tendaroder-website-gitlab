# 10 — Build Phases / Tahapan Pembangunan

Urutan pengiriman yang disarankan agar setiap fase dapat divalidasi.

Target stack: **Laravel (PHP) + MySQL/MariaDB**, Blade + Tailwind
(lihat `PRODUCT.md`).

Suggested delivery order so each phase can be validated.

Target stack: **Laravel (PHP) + MySQL/MariaDB**, Blade + Tailwind (see
`PRODUCT.md`).

## Fase 1 — Pondasi & Akun / Phase 1 — Foundation & Accounts

- Setup proyek **Laravel** + database **MySQL/MariaDB** (tabel inti + User
  sebagai migrasi).
- Sistem login/logout, registrasi Client.
- Peran & izin dasar (Client, Staff, Manager, Owner, Web Manager).
- Kelola akun staff (Manager) termasuk ubah izin modul setelah pembuatan,
  akun Manager (Owner), dan akun Web Manager (Owner), revoke.

- **Laravel** project + **MySQL/MariaDB** setup (core tables + User as
  migrations).
- Login/logout, Client registration.
- Basic roles & permissions (Client, Staff, Manager, Owner, Web Manager).
- Staff account management (Manager) including changing module permissions
  after creation, Manager accounts (Owner), Web Manager account (Owner),
  revoke.

## Fase 2 — Event Management / Phase 2 — Event Management

- CRUD event, status workflow.
- Kebutuhan_Event (tambah/ubah/hapus).
- Daftar & detail event.

- Event CRUD, status workflow.
- Kebutuhan_Event (add/edit/delete).
- Event list & detail.

## Fase 3 — Vendor Management / Phase 3 — Vendor Management

- CRUD vendor.
- Relasi Event_Vendor (hubungkan event ↔ kebutuhan ↔ vendor).
- Status relasi (menunggu/disetujui/ditolak) — alur persetujuan Owner.

- Vendor CRUD.
- Event_Vendor relations (link event ↔ need ↔ vendor).
- Relation status (pending/approved/rejected) — Owner approval flow.

## Fase 4 — Budgeting & Persetujuan / Phase 4 — Budgeting & Approval

- CRUD Budget_Event & Pengeluaran.
- Perhitungan: total, sisa, persentase, status batas.
- Approval snapshot (anggaran & kerja sama vendor).
- Pusat persetujuan Owner.

- Budget_Event & Pengeluaran CRUD.
- Calculations: totals, remaining, percentage, limit status.
- Approval snapshots (budget & vendor cooperation).
- Owner approval center.

## Fase 5 — Konten Publik, Client & Pemesanan / Phase 5 — Public Content, Client & Orders

- Katalog, galeri, promo, testimoni (kelola Marketing → persetujuan Owner).
- Halaman **Area Layanan** (`/areas`) + **Blog/Artikel** (`/blog`) dengan
  governance konten dan SEO teknis dasar (`12-seo-content.md`).
- Formulir pemesanan & konsultasi (Guest + Client).
- Antrean pengelolaan pemesanan (staff: lihat/konfirmasi/proses).
- Dashboard Client (pemesanan sendiri + ringkasan anggaran).
- Terapkan arah visual `11-ui-visual-direction.md` pada halaman publik
  (hero full-bleed, quote rail, spec plate, footer ink).

- Catalogue, gallery, promos, testimonials (Marketing-managed → Owner
  approval).
- **Service-Area** (`/areas`) + **Blog/Article** (`/blog`) pages with content
  governance and baseline technical SEO (`12-seo-content.md`).
- Booking & consultation forms (Guest + Client).
- Order management queue (staff: view/confirm/process).
- Client dashboard (own bookings + budget summary).
- Apply the `11-ui-visual-direction.md` direction to public pages (full-bleed
  hero, quote rail, spec plate, ink footer).

## Fase 6 — Laporan & Audit / Phase 6 — Reports & Audit

- Laporan operasional read-only (data terkini) untuk staff per izin & Manager.
- Laporan snapshot + kolom varians untuk Owner.
- Ekspor: cetak/CSV (semua peran), PDF (Owner).
- Audit log append-only + tampilan filter (Owner).

- Read-only operational reports (live data) for staff per permission & Manager.
- Snapshot reports + variance column for the Owner.
- Export: print/CSV (all roles), PDF (Owner).
- Append-only audit log + filtered view (Owner).

## Fase 7 — Media Library & Pemeliharaan / Phase 7 — Media Library & Maintenance

- Media Library: unggah/ganti/hapus, alt text, label "contoh", folder.
- Konten situs & konfigurasi (identitas, menu, kontak, SEO, token visual).
- **Migrasi & SEO teknis**: peta redirect 301 dari WordPress lama, sitemap.xml,
  robots.txt, schema, hreflang (`12-seo-content.md`).
- Pengelolaan akun oleh Web Manager (Client, Staff, Manager).
- Backup, cache, cek integritas, mode pemeliharaan.
- Pemaksaan immutability `Audit_Log` & `Approval_Snapshot` di lapisan basis
  data (grant INSERT-only) + audit aksi Web Manager.

- Media Library: upload/replace/delete, alt text, "contoh" label, folders.
- Site content & configuration (identity, menus, contact, SEO, visual tokens).
- **Migration & technical SEO**: 301 redirect map from the old WordPress site,
  sitemap.xml, robots.txt, schema, hreflang (`12-seo-content.md`).
- Account management by the Web Manager (Client, Staff, Manager).
- Backups, cache, integrity checks, maintenance mode.
- Enforce `Audit_Log` & `Approval_Snapshot` immutability at the database layer
  (INSERT-only grants) + audit Web Manager actions.

## Fase 8 — Pengujian & Dokumentasi / Phase 8 — Testing & Documentation

- Pengujian fungsional per modul (sesuai tabel pengujian Report.md).
- Manual penggunaan program.
- Finalisasi dokumentasi.
- **Pendefinisian jalur anak (katalog/paket, bingkai galeri)** — keputusan F1:
  tanpa jalur anak, item katalog dan bingkai galeri tidak punya jalur usul;
  alur usulan yang ada menemani jalur anak baru (Phase 8).

- Functional testing per module (per Report.md test table).
- Program usage manual.
- Finalize documentation.
- **The children-editor lane (catalog packages + gallery frames)** — the F1
  decision: without it, catalogue packages and gallery frames have no proposal
  path; the new children-editor joins the existing proposal flow (Phase 8,
  `pages/catalogue.md:17`, `pages/gallery.md:29-32`).
