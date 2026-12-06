# 06 — Vendor Management / Sistem Vendor Management

Akses: **Staff** (per izin modul Vendor), **Manager** (penuh),
**Owner** (read-only), **Vendor** (penugasan dan item katalognya sendiri di `/vendor`).

Sejak 2026-11-09 vendor memiliki akun, dibuat oleh Manager dari data vendor.
Vendor mengonfirmasi ketersediaan pada setiap penugasan; jawaban itu berdampingan
dengan persetujuan staff/Owner, bukan menggantikannya. Vendor tidak melihat
anggaran, vendor lain, atau modul internal mana pun.

Access: **Staff** (per Vendor-module permission), **Manager** (full),
**Owner** (read-only), **Vendor** (its own assignments and catalogue items, on `/vendor`).

Since 2026-11-09 a vendor holds an account, created by the Manager from the
vendor record. The vendor confirms availability per assignment; that answer sits
beside the staff/Owner approval, never in place of it. A vendor sees no budget,
no other vendor, and no internal module.

## Halaman Daftar Vendor / Vendor List (`/vendors`)

- Kolom: ID Vendor, Nama Vendor, Jenis Layanan, Alamat, Kontak, Status, Aksi.
- Pencarian per nama/jenis; filter per status (Aktif/Nonaktif).
- Tombol **Tambah Vendor** (jika izin tulis).
- Setiap baris: Lihat / Edit / Hapus sesuai izin.

- Columns: Vendor ID, Vendor Name, Service Type, Address, Contact, Status,
  Actions.
- Search by name/type; filter by status (Active/Inactive).
- **Add Vendor** button (if write permission).
- Each row: View / Edit / Delete per permissions.

## Halaman Tambah/Edit Vendor / Add/Edit Vendor

- Field:
  - Nama Vendor (wajib)
  - Jenis Layanan (wajib) — mis. Tenda, Sound System, Konsumsi, Dekorasi
  - Alamat (opsional)
  - Kontak (opsional)
  - Status (Aktif/Nonaktif)
- Simpan → validasi → simpan → tampilkan daftar terbaru.

- Fields:
  - Vendor Name (required)
  - Service Type (required) — e.g., Tent, Sound System, Catering, Decoration
  - Address (optional)
  - Contact (optional)
  - Status (Active/Inactive)
- Save → validate → save → show updated list.

## Item Katalog Vendor / Vendor Catalogue Items (`/vendor/items`)

- Vendor mengarsipkan item katalognya sendiri dari portal `/vendor`: buat/ubah
  item, termasuk memilih atau membuka kategori.
- Item yang dibuat vendor **langsung tayang** di katalog publik lalu ditinjau
  kemudian — bukan menunggu persetujuan sebelum tayang.
- Item itu kemudian ditinjau **Manager**: **disetujui** atau **ditolak**
  setelah tayang.
- Vendor **memiliki** item katalognya; **Manager** yang memiliki daftar kategori
  (`/manager/categories`). Vendor dapat membuka kategori baru dengan mengetik nama
  baru saat mengarsipkan item; kategori **dinonaktifkan, tidak pernah dihapus**.
- Katalog bisnis nyata terkirim sebagai **seed**: tiga tenda asli —
  **Konvensional**, **Serut**, **Transparan** — masing-masing dengan foto asli
  dan paket tier (4×6, 6×8, 10×20).

- A vendor files its own catalogue items from the `/vendor` portal: create/edit
  items, including picking or opening a category.
- A vendor-created item **goes live at once** in the public catalogue and is
  reviewed later — it does not wait for approval before appearing.
- The item is then reviewed by the **Manager**: **approved** or **rejected**
  after going live.
- A vendor **owns** its catalogue items; the **Manager** owns the category list
  (`/manager/categories`). A vendor may open a new category by typing a new name
  while filing an item; a category is **deactivated, never deleted**.
- The real business catalogue ships as a **seed**: three genuine tents —
  **Konvensional**, **Serut**, **Transparan** — each with a real photo and
  tier packages (4×6, 6×8, 10×20).

## Menghubungkan Vendor ke Event / Linking Vendor to Event

Di halaman detail event (Tab Vendor) atau layar khusus `Event_Vendor`:

- Pilih event, kebutuhan event, dan vendor.
- Simpan relasi: event ↔ kebutuhan ↔ vendor.
- Status relasi: **Menunggu Persetujuan** → **Disetujui** / **Ditolak**
  (Owner yang menyetujui; lihat bawah).

On the event detail page (Vendors tab) or a dedicated `Event_Vendor` screen:

- Select event, event need, and vendor.
- Save the relation: event ↔ need ↔ vendor.
- Relation status: **Pending Approval** → **Approved** / **Rejected**
  (approved by Owner; see below).

## Persetujuan Kerja Sama / Cooperation Approval

- Saat relasi vendor dibuat/diubah oleh staff/Manager, relasi masuk status
  **Menunggu Persetujuan**.
- Owner melihat daftar relasi menunggu di `08`.
- Owner memilih **Setujui** atau **Tolak** (dengan alasan opsional).
- Snapshot data relasi dibekukan saat disetujui (lihat `07` untuk mekanisme).
- Relasi yang ditolak tidak dipakai dalam perhitungan anggaran.

- When a vendor relation is created/changed by staff/Manager, it enters
  **Pending Approval** status.
- Owner sees the pending list in `08`.
- Owner chooses **Approve** or **Reject** (optional reason).
- Relation data is snapshotted at approval (see `07` for the mechanism).
- Rejected relations are not used in budget calculations.

## Perilaku / Behaviors

- Vendor nonaktif tidak muncul di pilihan baru namun tetap ada di data lama.
- Semua CRUD & keputusan persetujuan tercatat di audit log.

- Inactive vendors do not appear in new selections but remain in old records.
- All CRUD & approval decisions recorded in the audit log.
