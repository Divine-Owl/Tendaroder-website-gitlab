# 05 — Event Management / Sistem Event Management

Akses: **Staff** (sub-kelas Admin Event, per izin), **Manager** (penuh),
**Owner** (read-only).

Access: **Staff** (Admin Event sub-class, per permissions), **Manager** (full),
**Owner** (read-only).

## Alur Status Event / Event Status Workflow

Status dalam urutan: **Direncanakan** → **Dalam Persiapan** → **Berlangsung**
→ **Selesai**. Status **Ditolak** dapat terjadi kapan saja sebelum
Berlangsung (mis. tidak disetujui Owner).

Server menolak perpindahan status yang tidak sesuai urutan di atas; formulir
hanya menawarkan status yang sah berikutnya.

Status in order: **Planned** → **In Preparation** → **Ongoing** → **Completed**.
Status **Rejected** can occur anytime before Ongoing (e.g., not approved by
Owner).

The server refuses a status transition that does not follow the order above;
the form offers only the legal next states.

## Halaman Daftar Event / Event List (`/events`)

- Kolom: ID Event, Nama Event, Tanggal, Lokasi, Status, Aksi.
- Pencarian per nama/lokasi; filter per status.
- Tombol **Tambah Event** (jika izin tulis).
- Setiap baris: Lihat / Edit / Hapus (konfirmasi) sesuai izin.

- Columns: Event ID, Event Name, Date, Location, Status, Actions.
- Search by name/location; filter by status.
- **Add Event** button (if write permission).
- Each row: View / Edit / Delete (confirmed) per permissions.

## Halaman Tambah/Edit Event / Add/Edit Event

- Field:
  - Nama Event (wajib)
  - Tanggal Event (wajib, valid)
  - Lokasi (wajib)
  - Deskripsi (opsional)
  - Status (default Direncanakan)
  - Pelanggan terkait (opsional, link ke Client)
- Simpan → validasi → simpan ke DB → tampilkan daftar terbaru.

- Fields:
  - Event Name (required)
  - Event Date (required, valid)
  - Location (required)
  - Description (optional)
  - Status (default Planned)
  - Linked client (optional, link to Client)
- Save → validate → save to DB → show updated list.

## Detail Event / Event Detail (`/events/:id`)

- Informasi event lengkap.
- **Tab Kebutuhan**: daftar Kebutuhan_Event (nama kebutuhan, jumlah, harga).
  Tambah/ubah/hapus kebutuhan sesuai izin.
- **Tab Vendor**: vendor yang terhubung (lihat `06`).
- **Tab Anggaran**: ringkasan anggaran event (lihat `07`).
- **Riwayat status**: perubahan status dengan waktu & aktor.

- Full event info.
- **Needs tab**: list of Kebutuhan_Event (need name, qty, price).
  Add/edit/delete needs per permissions.
- **Vendors tab**: linked vendors (see `06`).
- **Budget tab**: event budget summary (see `07`).
- **Status history**: status changes with time & actor.

## Perilaku / Behaviors

- Menghapus event meminta konfirmasi dan menandai data terkait (kebutuhan,
  vendor, anggaran) sesuai kebijakan (soft-delete disarankan).
- Menghapus kebutuhan menonaktifkan relasi vendor yang menunjuk kebutuhan
  tersebut, dalam transaksi yang sama (soft-delete relasi) — relasi aktif
  tidak boleh menunjuk kebutuhan yang sudah dihapus.
- Semua CRUD tercatat di audit log (lihat `08`).
- Client yang terhubung melihat status event di dashboard mereka.

- Deleting an event asks for confirmation and marks related data (needs,
  vendors, budget) per policy (soft-delete recommended).
- Deleting a need deactivates the vendor relations pointing at it, in the same
  transaction (relation soft-delete) — a live relation must never point at a
  deleted need.
- All CRUD recorded in the audit log (see `08`).
- Linked Clients see event status on their dashboard.
