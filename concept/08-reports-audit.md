# 08 — Reports & Audit / Laporan & Audit

Akses: **Owner** (read-only + ekspor), **Staff** (per izin modul, read-only),
**Manager** (read-only). Tiga laporan inti (Event, Vendor, Budgeting)
tersedia untuk ketiganya, tetapi **sumber datanya berbeda**: staff/Manager
memakai data terkini, Owner memakai **snapshot persetujuan + varians**.
Audit log: Owner (penuh) dan Web Manager (read-only, untuk diagnosis).

Access: **Owner** (read-only + export), **Staff** (per module permission,
read-only), **Manager** (read-only). The three core reports (Event, Vendor,
Budgeting) are available to all three, but **the data source differs**:
staff/Manager use live data, the Owner uses **approval snapshots +
variance**. Audit log: Owner (full) and Web Manager (read-only, for
diagnosis).

## Halaman Ringkasan Owner / Owner Dashboard (`/owner`)

- Kartu ringkasan: jumlah event, jumlah vendor, total anggaran, total
  pengeluaran, jumlah menunggu persetujuan (anggaran, kerja sama, konten).
- Navigasi ke laporan event/vendor/budgeting, persetujuan, dan audit log.

- Summary cards: event count, vendor count, total budget, total spending,
  pending approval count (budget, cooperation, content).
- Navigation to event/vendor/budgeting reports, approvals, and audit log.

## Rute & Sumber Data / Routes & Data Source

| Peran / Role | Rute / Route | Sumber / Source | Ekspor / Export |
|---|---|---|---|
| Staff (per izin modul) | `/reports` | Data terkini / live data | Cetak, CSV |
| Manager | `/reports` | Data terkini / live data | Cetak, CSV |
| Owner | `/owner/reports` | Snapshot + varians / snapshot + variance | Cetak, CSV, PDF |

PDF Owner dihasilkan dari tampilan cetak melalui dialog cetak peramban
(Simpan sebagai PDF); server tidak membuat berkas.

The Owner's PDF comes from the print view through the browser's print dialog
(Save as PDF); the server produces no file.

Detail halaman: `pages/reports.md`.

Page detail: `pages/reports.md`.

## Laporan Event / Event Report

- Tabel semua event: ID, nama, tanggal, lokasi, status.
- Filter per status/periode.
- Ekspor CSV/PDF.

- Table of all events: ID, name, date, location, status.
- Filter by status/period.
- Export CSV/PDF.

## Laporan Vendor / Vendor Report

- Tabel vendor: ID, nama, jenis, kontak, status.
- Relasi vendor↔event (vendor mana dipakai di event mana).
- Ekspor.

- Vendor table: ID, name, type, contact, status.
- Vendor↔event relations (which vendor used on which event).
- Export.

## Laporan Budgeting / Budgeting Report

- Staff/Manager (`/reports`): angka **terkini** — per event → kategori,
  anggaran, realisasi, sisa, persentase, status batas.
- Owner (`/owner/reports`): berdasarkan **snapshot tersetujui** + kolom
  **selisih** bila data berubah setelah approval.
- Ekspor sesuai peran (lihat tabel rute).

- Staff/Manager (`/reports`): **live** figures — per event → category,
  budget, realization, remaining, percentage, limit status.
- Owner (`/owner/reports`): based on **approved snapshots** + a **variance**
  column when data changed after approval.
- Export per role (see the routes table).

## Pusat Persetujuan / Approval Center (`/owner/approvals`)

Tiga daftar menunggu:

Three pending lists:

1. **Anggaran menunggu** — Owner pilih Setujui / Tolak. Setujui → buat
   snapshot. Tolak → kembali dengan alasan.
2. **Kerja sama vendor menunggu** — Owner pilih Setujui / Tolak.
3. **Perubahan konten menunggu** — Owner pilih Setujui / Tolak. Setujui →
   konten publik diterapkan. Jenis konten: katalog/paket, promo, testimoni,
   stakeholder, galeri, izin, serta **Area Layanan / Artikel Blog (SEO)**.
   Daftar dapat difilter per jenis agar antrean SEO Marketing terlihat
   terpisah.

1. **Pending budgets** — Owner chooses Approve / Reject. Approve → create
   snapshot. Reject → return with reason.
2. **Pending vendor cooperation** — Owner chooses Approve / Reject.
3. **Pending content changes** — Owner chooses Approve / Reject. Approve →
   public content is applied. Content types: catalogue/packages, promos,
   testimonials, stakeholders, gallery, permits, plus **Service Areas / Blog
   Articles (SEO)**. The list can be filtered by type so the Marketing SEO
   backlog is visible separately.

## Audit Log / Audit Log (`/owner/audit`)

- Daftar append-only: timestamp, aktor (role), aksi (buat/ubah/hapus/
  setujui/tolak/revoke/daftar/masuk/keluar/impor/ekspor/backup), entitas
  (event/vendor/budget/konten/media/akun/konfigurasi), nilai sebelum, nilai
  sesudah — kosakata selaras `09-data-model.md`.
- An order (booking / consultation) is recorded on the `event` entity, with
  `entity_id` = the order's id and `id_pesanan` in the payload; the closed
  vocabulary has no `pesanan` entity — the order's status history and notes
  are `ubah` rows filtered by payload key (`status_pesanan` / `catatan`).
- Hanya Owner yang dapat membaca penuh; tidak ada yang dapat mengubah atau
  menghapus entri.
- Filter per aktor/entitas/periode (mis. entitas `konten` → jejak usulan SEO
  Marketing; `media`/`konfigurasi` → aksi Web Manager).
- Tidak ada aksi edit/hapus pada log ini.

- Append-only list: timestamp, actor (role), action (create/update/delete/
  approve/reject/revoke/register/sign-in/sign-out/import/export/backup),
  entity (event/vendor/budget/content/media/account/config), before value,
  after value — vocabulary aligned with `09-data-model.md`.
- An order (booking / consultation) is recorded on the `event` entity, with
  `entity_id` = the order's id and `id_pesanan` in the payload; the closed
  vocabulary has no `pesanan` entity — the order's status history and notes
  are `ubah` rows filtered by payload key (`status_pesanan` / `catatan`).
- Only the Owner can read the full log; no one can modify or delete entries.
- Filter by actor/entity/period (e.g. entity `content` → Marketing's SEO
  proposal trail; `media`/`config` → Web Manager actions).
- No edit/delete action on this log.
