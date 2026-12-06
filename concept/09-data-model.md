# 09 — Data Model / Model Data

Dasar: hasil normalisasi di Report.md (3NF). Tambahan untuk keamanan:
**audit log** dan **snapshot**.

Basis: normalization result in Report.md (3NF). Additions for security:
**audit log** and **snapshot**.

## Tabel Inti / Core Tables

### Event

| Field | Ket. / Note |
|---|---|
| id_event | Primary Key |
| nama_event | Nama kegiatan |
| tanggal_event | Tanggal pelaksanaan |
| lokasi | Lokasi kegiatan |
| deskripsi | Deskripsi |
| status_event | Direncanakan/Dalam Persiapan/Berlangsung/Selesai/Ditolak |
| id_client | FK ke Client (opsional) — tambahan spesifikasi, lihat `01` |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika event masih aktif |

### Vendor

| Field | Ket. |
|---|---|
| id_vendor | Primary Key |
| nama_vendor | Nama vendor |
| jenis_vendor | Jenis layanan |
| alamat | Alamat |
| kontak | Nomor kontak |
| status_vendor | Aktif/Nonaktif |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika vendor masih aktif |

**Catatan (ratifikasi Phase 3, 28 Okt 2026):** `deleted_at` ditambahkan pada
tabel ini oleh phase implementasi; `spec aslinya` tidak mencantumkannya.
**Note (Phase 3 ratification, 28 Oct 2026):** `deleted_at` is added to this
table by the implementation phase; the original spec did not list it. Soft
delete keeps every `event_vendors.id_vendor` and every audit row's referent
intact — an inactive vendor "tetap ada di data lama" (`06:74`), so deleting a
vendor never deletes its history.

### Kebutuhan_Event

| Field | Ket. |
|---|---|
| id_kebutuhan | Primary Key |
| id_event | Foreign Key → Event |
| nama_kebutuhan | Nama kebutuhan |
| jumlah | Jumlah |
| harga | Harga |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika kebutuhan masih aktif |

### Event_Vendor

| Field | Ket. |
|---|---|
| id_event_vendor | Primary Key |
| id_event | Foreign Key → Event |
| id_vendor | Foreign Key → Vendor |
| id_kebutuhan | Foreign Key → Kebutuhan_Event |
| status_vendor | Menunggu Persetujuan/Disetujui/Ditolak |
| alasan_penolakan | Alasan tolakan (opsional, maks. 500) — diisi saat status Ditolak |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika relasi masih aktif |

**Catatan (ratifikasi Phase 3, 28 Okt 2026):** `alasan_penolakan` dan
`deleted_at` ditambahkan pada tabel ini oleh phase implementasi.
**Note (Phase 3 ratification, 28 Oct 2026):** `alasan_penolakan` and
`deleted_at` are added to this table by the implementation phase. The reason is
optional (`06:61`, `pages/owner-approvals.md:16`) and capped at 500 characters,
and a deactivated relation is soft-deleted so a mistaken link is removable
without withdrawing the approval record or any audit row.

### Budget_Event

| Field | Ket. |
|---|---|
| id_budget | Primary Key |
| id_event | Foreign Key → Event |
| nama_anggaran | Nama anggaran |
| kategori_biaya | Kategori biaya |
| anggaran | Jumlah anggaran |
| keterangan | Keterangan |
| status_budget | Menunggu Persetujuan/Disetujui/Ditolak |
| catatan_penolakan | Catatan penolakan (opsional) — diisi saat status Ditolak |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika baris masih aktif |

**Catatan (ratifikasi Phase 4, 28 Okt 2026):** kolom `realisasi` dihapus dan
`catatan_penolakan` serta `deleted_at` ditambahkan oleh phase implementasi.
**Note (Phase 4 ratification, 28 Oct 2026):** the `realisasi` column is removed
and `catatan_penolakan` and `deleted_at` are added by the implementation phase.
`realisasi` is the sum of the row's `pengeluaran` — computed, never stored,
per the specification's own formula (`07:15-17`, `:51` "secara otomatis
menjumlahkan dan memperbarui sisa & persentase"); a stored copy would be a
second truth that drifts the moment an expense is edited or deactivated. A
rejected budget's reason is required (`07:60`, `08:78-79`) and a deactivated
line is soft-deleted, exactly as Phase 3's relation is.

### Pengeluaran

| Field | Ket. |
|---|---|
| id_pengeluaran | Primary Key |
| id_budget | Foreign Key → Budget_Event |
| tanggal_pengeluaran | Tanggal pengeluaran |
| jumlah | Jumlah pengeluaran |
| keterangan | Keterangan |
| deleted_at | Waktu penghapusan (soft delete) — kosong jika baris masih aktif |

**Catatan (ratifikasi Phase 4, 28 Okt 2026):** `deleted_at` ditambahkan pada
tabel ini oleh phase implementasi.
**Note (Phase 4 ratification, 28 Oct 2026):** `deleted_at` is added to this
table by the implementation phase — an expense is deactivated, never
destroyed, so the ledger and the audit trail keep their referent.

## Tabel Pengguna / User Tables

### User

- id_user, nama, email, password (hash), **telepon** (wajib, unik — dipakai
  pendaftaran Client dan auto-isi formulir), peran
  (client/staff/manager/owner/web_manager), status (aktif/nonaktif),
  sub_kelas_staff (untuk staff), izin per modul (baca/tulis) untuk staff,
  **harus_ganti_password** (boolean — dipakai saat Web Manager membuat akun
  dengan kata sandi awal; lihat `pages/web-manager.md:123`).

- id_user, name, email, password (hash), **phone** (required, unique — used
  for Client registration and form auto-fill), role
  (client/staff/manager/owner/web_manager), status (active/inactive),
  staff_subclass (for staff), per-module permissions (read/write) for staff,
  **must_change_password** (boolean — set when the Web Manager creates an
  account with an initial password; see `pages/web-manager.md:123`).

## Tabel Konten / Content Tables

### Konten_Situs

Untuk halaman Area Layanan dan Blog/Artikel (`12-seo-content.md`). Konten
publik lain (galeri, promo) tetap dikelola lewat alur usulan konten dan tidak
disimpan di sini; item katalog punya tabelnya sendiri (lihat bawah).

For Service-Area and Blog/Article pages (`12-seo-content.md`). Other public
content (gallery, promos) still goes through the content-proposal flow and is
not stored here; catalogue items have their own tables (see below).

| Field | Ket. |
|---|---|
| id_konten | Primary Key |
| jenis | area/artikel (Area Layanan atau Blog) |
| slug | Unik per jenis — dasar url `/areas/:slug` atau `/blog/:slug` |
| judul | Judul bersih (tanpa nomor telepon/kapital semua) |
| ringkasan | Ringkasan 1–2 kalimat + meta description |
| isi | Isi halaman/artikel |
| jenis_artikel | untuk artikel: studi_kasus/panduan/promo |
| event_id | FK → Event (opsional; studi kasus tertaut ke event tercatat) |
| parent_id | FK → Konten_Situs (opsional; anak halaman area/kecamatan) |
| status | draf/menunggu/disetujui/ditolak (governance konten) |
| penulis_id | FK → User (Marketing) |
| disetujui_oleh | FK → User (Owner), yang menyetujui/usul ditolak |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |
| meta_title, meta_description | SEO |
| media_id | FK → Media (opsional) — gambar hero/OG (`12-seo-content.md:92`) |
| judul_en, ringkasan_en, isi_en, meta_title_en, meta_description_en | Padanan bahasa Inggris (opsional) — dipakai `hreflang` id/en (`12-seo-content.md:102`) dan pemeriksaan "halaman tanpa terjemahan" |
| dibuat_pada, diubah_pada | Waktu |

**Catatan (ratifikasi Phase 7, 28 Okt 2026):** `media_id` dan lima kolom
bahasa Inggris ditambahkan pada tabel ini — layar spesifikasi
(`12-seo-content.md`, `pages/web-manager.md:155`) membutuhkannya. Kolom
`disetujui_oleh`, `disetujui_pada` dan `catatan_penolakan` dibuat di `000013`
jugas — usul yang ditolak diberi catatan, usul yang disetujui diberi penanda.
**Note (Phase 7 ratification, 28 Oct 2026):** `media_id` and the five English
columns are added to this table — the specification's own screens
(`12-seo-content.md`, `pages/web-manager.md:155`) require them: the hero/OG
image and the `hreflang` id/en pair cannot exist without them.

| Field | Note |
|---|---|
| id_konten | Primary Key |
| kind | area/article (Service Area or Blog) |
| slug | Unique per kind — url base for `/areas/:slug` or `/blog/:slug` |
| title | Clean title (no phone number/ALL CAPS) |
| summary | 1–2 sentence summary + meta description |
| body | Page/article content |
| article_type | for articles: case_study/guide/promo |
| event_id | FK → Event (optional; a case study links to a recorded event) |
| parent_id | FK → Konten_Situs (optional; area/district child pages) |
| status | draft/pending/approved/rejected (content governance) |
| author_id | FK → User (Marketing) |
| approved_by | FK → User (Owner), the Owner who decided |
| approved_at | Waktu persetujuan |
| rejection_reason | Alasan penolakan saat usul ditolak |
| meta_title, meta_description | SEO |
| created_at, updated_at | Timestamps |

Satu artikel per event (studi kasus) — dibatasi aplikasi; menghindari
duplikasi dengan album galeri.

One article per event (case study) — enforced by the app; avoids duplication
with the gallery album.

### Tabel Konten Publik / Public Content Tables

Enam tabel di-phase 5: lima tabel `catalog_items`, `catalog_packages`,
`gallery_albums`, `gallery_album_media`, `promotions`, `testimonials` (ini
semua berstatus `draf` menunggu persetujuan Owner), dan masing-masing
menyimpan kolom governance — `status`, `disetujui_oleh` + `disetujui_pada`
dan `catatan_penolakan` yang ditulis lewat `ApprovalController`, bukan
ditambahkan ke navigasi.

| Kolom governance | Keterangan |
|---|---|
| status | draft/menunggu/disetujui/ditolak — `setujui/tolak` mengubahnya |
| disetujui_oleh | FK → User (Owner), yang menyetujui |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |

Each of these six tables copies the governance columns of `Konten_Situs`:
`status`, `disetujui_oleh`/`disetujui_pada` and `catatan_penolakan`. The
`AuditLog` membership keys of `ubah`/`hapus`/`setujui`/`tolak` follow the row
across status changes.

#### catalog_categories (2026_11_09_000003)

| Field | Ket. |
|---|---|
| id | Primary Key |
| nama | Nama kategori |
| nama_en | Padanan bahasa Inggris (opsional) |
| slug | Unik — segmen url tab |
| urutan | Urutan tampilan tab |
| aktif | Boolean, default true — dinonaktifkan, tidak dihapus |
| created_by_id | FK → User (Manager), opsional |
| dibuat_pada, diubah_pada | Waktu |

**Catatan (keputusan pemilik, 9 Nov 2026):** `catalog_categories` ditambahkan —
katalog publik bernavigasi per kategori, jadi daftarnya hidup di basis data.
**Manager** memilikinya (`/manager/categories`); vendor juga dapat membuka satu
kategori dengan mengetik nama baru saat mengarsipkan item. Kategori
**dinonaktifkan, tidak pernah dihapus**, agar item tidak menjadi yatim. Tabel
ini tidak lewat alur usulan konten: tidak ada `status`/persetujuan Owner.

**Note (owner decision, 9 Nov 2026):** `catalog_categories` is added — the
public catalogue navigates by category, so the list lives in the database. The
**Manager** owns it (`/manager/categories`); a vendor may also open a category
by typing a new name while filing an item. A category is **deactivated, never
deleted**, so an item is never orphaned. This table does not go through the
content-proposal flow: no `status`, no Owner approval.

#### catalog_items (000015)

| Field | Ket. |
|---|---|
| id | Primary Key |
| nama | Nama item |
| slug | Unik per item — dasar url kartu |
| deskripsi | Deskripsi |
| kapasitas | Baris kapasitas/konten kartu |
| ketersediaan | Tersedia/Terbatas/Habis (tercatat, bukan stok) |
| media_id | FK → Media (opsional) |
| urutan | Urutan tampilan grid katalog |
| vendor_id | FK → Vendor (opsional) — null berarti item milik perusahaan |
| category_id | FK → catalog_categories (opsional) — item yang belum difilekan tetap tampil di tab "Semua" |
| jenis | paket/satuan — `paket` dihargai lewat paketnya, `satuan` lewat `harga` |
| harga | Harga item satuan (IDR); kosong pada item paket |
| status | draft/menunggu/disetujui/ditolak |
| penulis_id | FK → User (Marketing) |
| disetujui_oleh | FK → User (Owner) |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |
| deleted_at | Waktu penghapusan (soft delete) — item dikecualikan |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** `slug`, `ketersediaan` dan
`status` ada di tabel ini; `media_id` dinormalisasi oleh `Media` (Phase 7).
`ketersediaan` adalah **bidang** yang disetkan oleh proposer dan disetujui
Owner — sistem tidak menyimpan jumlah stok (lihat `pages/catalogue.md:17`).

**Note (Phase 5 ratification, 31 Oct 2026):** `slug`, `ketersediaan` and
`status` are in this table; `media_id` is normalized by `Media` (Phase 7).
The `availability` field is **a field the proposer sets and the Owner
approves** — the system keeps no inventory figure (see
`pages/catalogue.md:17`).

**Catatan (keputusan pemilik, 9 Nov 2026):** `vendor_id`, `category_id`, `jenis`
dan `harga` ditambahkan pada tabel ini oleh migrasi `2026_11_09_000004` —
katalog menjadi milik vendor. `vendor_id` nullable: null = item milik perusahaan
sendiri. `jenis` default `paket`, sehingga setiap baris tenda lama tetap apa
adanya; `harga` hanya diisi oleh item `satuan`.

**Note (owner decision, 9 Nov 2026):** `vendor_id`, `category_id`, `jenis` and
`harga` are added to this table by migration `2026_11_09_000004` — the catalogue
becomes vendor-owned. `vendor_id` is nullable (null = a company-owned item);
`jenis` defaults to `paket`, so every existing tent row stays exactly what it
was; `harga` is set only by a `satuan` item.

#### catalog_packages (000016)

| Field | Ket. |
|---|---|
| id | Primary Key |
| catalog_item_id | FK → catalog_items |
| tier | Basic/Standard/Premium |
| harga | Harga contoh (IDR) |
| keterangan | Catatan harga (opsional) |

Satu item menerbitkan beberapa paket — masing-masing dikunci pada `catalog_item_id` (satu item, satu harga per tier).

One item publishes several packages — each locked to `catalog_item_id` (one item, one price per tier).

#### gallery_albums (000017)

| Field | Ket. |
|---|---|
| id | Primary Key |
| event_id | FK → Event (opsional; album mencatat event yang terekam di phase 5) |
| nama_acara | Nama event |
| jenis_acara | Jenis acara (disetujui) |
| tanggal_acara | Tanggal pelaksanaan |
| lokasi | Lokasi kegiatan |
| keterangan | Keterangan |
| status | draft/menunggu/disetujui/ditolak |
| penulis_id | FK → User (Marketing) |
| disetujui_oleh | FK → User (Owner) |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |
| deleted_at | Waktu penghapusan (soft delete) |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** album dapat berdiri sendiri
(event tak tercatat) — dalam keadaan itu animasi album mengganti `event`
dengan статью `recorded`.

**Note (Phase 5 ratification, 31 Oct 2026):** a stand-alone album
(stand-alone — a recorded album whose event was not recorded) — in that case
the album replaces the event line with a typed caption.

#### gallery_album_media (000018)

| Field | Ket. |
|---|---|
| id | Primary Key |
| gallery_album_id | FK → gallery_albums |
| media_id | FK → Media |
| urutan | Urutan tampilan frame |
| keterangan | Keterangan frame (opsional) |

#### promotions (000020)

| Field | Ket. |
|---|---|
| id | Primary Key |
| judul | Judul promo |
| potongan | Potongan diskon (maks. 50 karakter) |
| keterangan | Keterangan promo (opsional) |
| mulai | Periode berlaku mulai |
| selesai | Periode berlaku selesai |
| urutan | Urutan tampilan Promo |
| status | draft/menunggu/disetujui/ditolak |
| penulis_id | FK → User (Marketing) |
| disetujui_oleh | FK → User (Owner) |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |
| deleted_at | Waktu penghapusan (soft delete) |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** `potongan` adalah **field**
satuan (mis. `10%`, `Gratis`) — dibedakan sebagai tanda fakta kecil di
bawah judul, bukan badge ikon (lihat `pages/promotions.md:14`).

**Note (Phase 5 ratification, 31 Oct 2026):** `potongan` is a **facts**
field (e.g. `10%`, `Gratis`) — rendered as a small-caps text line under the
title, not a discount badge (see `pages/promotions.md:14`).

#### testimonials (000021)

| Field | Ket. |
|---|---|
| id | Primary Key |
| kutipan | Kutipan |
| pemberi | Nama pemberi testimoni |
| konteks | Konteks (perusahaan/kegiatan); opsional |
| urutan | Urutan tampilan testimoni |
| status | draft/menunggu/disetujui/ditolak |
| penulis_id | FK → User (Marketing) |
| disetujui_oleh | FK → User (Owner) |
| disetujui_pada | Waktu persetujuan |
| catatan_penolakan | Alasan penolakan saat usul ditolak |
| deleted_at | Waktu penghapusan (soft delete) |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** `status` got the **Diajukan/Dikonfirmasi/Ditolak/Selesai** vocabulary, passed by the queue — a booking is wired to the event it becomes (see `08:96-114`).

**Note (Phase 5 ratification, 31 Oct 2026):** `status` carries the **Diajukan/Dikonfirmasi/Ditolak/Selesai** vocabulary, the queue's own; the booking is wired to the event it becomes (see `08:96-114`).

## Tabel Pemesanan / Order Tables

Dua tabel dari fase 5: `orders` (dari `booking.md` + `consultation.md`) dan
`order_items` (dari `inquiry-management.md`). Kosakata status antrian
`Diajukan → Dikonfirmasi → Ditolak/Selesai` hidup di `orders`.

### orders (000022)

| Field | Ket. |
|---|---|
| id | Primary Key |
| jenis | pemesanan/konsultasi |
| client_id | FK → User (Client) |
| status | Diajukan/Dikonfirmasi/Ditolak/Selesai |
| jenis_acara | Jenis acara (opsional) |
| tanggal_acara | Tanggal pelaksanaan |
| lokasi | Lokasi kegiatan |
| topik | Topik konsultasi |
| preferensi_waktu | Preferensi waktu |
| keterangan | Informasi tambahan |
| alasan_penolakan | Alasan penolakan saat tidak disetujui |
| event_id | FK → Event (opsional; booking ini menjadi event) |
| dibuat_pada, diubah_pada | Waktu |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** tidak ada `deleted_at` — pesanan
tidak pernah dihapus (lihat `pages/inquiry-management.md`).

**Note (Phase 5 ratification, 31 Oct 2026):** no `deleted_at` — the queue's
order is never removed (see `pages/inquiry-management.md`).

### order_items (000023)

| Field | Ket. |
|---|---|
| id | Primary Key |
| order_id | FK → orders |
| catalog_package_id | FK → catalog_packages (opsional) |
| catalog_item_id | FK → catalog_items (opsional) — baris satuan (a la carte) |
| nama_item | Nama item |
| tier | Dasar/Standar/Premium (opsional) |
| harga_contoh | Harga contoh (IDR) |
| jumlah | Jumlah (`default = 1`) |
| dibuat_pada, diubah_pada | Waktu |

Satu usul (`order`) menerbitkan baris-baris `order_items`: item + harga
contoh yang Client lihat (sesuai `pages/booking.md:17`).

One order line produces `order_items` rows: the item and the example price
the Client saw (see `pages/booking.md:17`).

**Catatan (keputusan pemilik, 9 Nov 2026):** `catalog_item_id` ditambahkan —
sebuah baris pesanan dapat berupa **satuan** (a la carte: item + nama dan harga
snapshot, tanpa paket) di samping baris **paket** yang lama. Satu pesanan boleh
memuat baris dari beberapa vendor.

**Note (owner decision, 9 Nov 2026):** `catalog_item_id` is added — an order
line may be a **single item** (a la carte: the item and a name/price snapshot,
no package) beside the existing **package** line. One order may mix lines from
several vendors.

## Tabel Keamanan / Security Tables

### Audit_Log (append-only)

| Field | Ket. |
|---|---|
| id_log | Primary Key |
| timestamp | Waktu |
| actor_id | FK → User |
| actor_role | Peran aktor (termasuk `web_manager`) |
| action | buat/ubah/hapus/setujui/tolak/revoke/daftar/masuk/keluar/impor/ekspor/backup |
| entity | Entitas (event/vendor/budget/konten/media/akun/konfigurasi) |
| entity_id | ID entitas |
| before_value | Nilai sebelum |
| after_value | Nilai sesudah |

**Catatan (ratifikasi Phase 5, 31 Okt 2026):** an order (booking /
consultation) is recorded on the `event` entity, with `entity_id` = the
order's id and `id_pesanan` in the payload; the closed vocabulary has no
`pesanan` entity. The order's status history and notes are `ubah` rows
filtered by payload key (`status_pesanan` / `catatan`).

**Note (Phase 5 ratification, 31 Oct 2026):** an order (booking /
consultation) is recorded on the `event` entity, with `entity_id` = the
order's id and `id_pesanan` in the payload; the closed vocabulary has no
`pesanan` entity. The order's status history and notes are `ubah` rows
filtered by payload key (`status_pesanan` / `catatan`) (see `08:96-114`).

Tidak ada operasi update/delete pada tabel ini — termasuk oleh Web Manager.
Penegakannya di lapisan basis data (izin `INSERT` saja), bukan sekadar izin
aplikasi.

No update/delete operations on this table — including by the Web Manager.
Enforced at the database layer (INSERT-only grant), not merely by app
permission.

Pada aksi `keluar` yang dipaksa — sesi berakhir karena akun dinonaktifkan
(`account_inactive`) atau tidak ada aktivitas selama 30 menit
(`idle_timeout`) — `after_value` membawa `reason`, bukan perubahan status.

For a forced `keluar` — the session ended because the account was deactivated
(`account_inactive`) or inactive for 30 minutes (`idle_timeout`) —
`after_value` carries the `reason`, not a status change.

Entitas `konten`, `media`, `akun`, dan `konfigurasi` menampung aksi Web
Manager (ganti media, impor peta redirect, ubah konfigurasi, backup) dan aksi
konten SEO (`Konten_Situs`), sehingga jejaknya terbaca lewat filter entitas.

The `content`, `media`, `account`, and `config` entities carry Web Manager
actions (media replacement, redirect-map import, configuration changes,
backups) and SEO content actions (`Konten_Situs`), so their trail is readable
through the entity filter.

### Approval_Snapshot

| Field | Ket. |
|---|---|
| id_snapshot | Primary Key |
| entity_type | budget / event_vendor / content |
| entity_id | ID entitas yang disetujui |
| data_frozen | Salinan data/angka saat disetujui (JSON) |

`data_frozen` menyertakan nama dan id entitas yang dibekukan, sehingga
laporan Owner tidak bergantung pada baris yang masih hidup.

`data_frozen` carries the names and ids of the frozen entities, so the
Owner's report does not depend on a row still being live.
| approved_at | Waktu persetujuan |
| approved_by | FK → User (Owner) |

Digunakan untuk laporan Owner; edit setelah approval hanya ditampilkan sebagai
selisih.

Dibuat sekali saat persetujuan; tidak ada update/delete setelahnya —
termasuk oleh Web Manager.

Used for Owner reports; post-approval edits only show as variance.

Written once at approval; no update/delete afterwards — including by the Web
Manager.

## Tabel Tambahan Platform / Additional Platform Tables

**Catatan (ratifikasi Phase 7, 28 Okt 2026):** tabel `Media` dan `Site_Setting`
ditambahkan oleh phase implementasi — layar-layar spesifikasi
(`pages/web-manager.md`) membutuhkannya tetapi model data tidak mencantumkannya.
**Note (Phase 7 ratification, 28 Oct 2026):** the `Media` and `Site_Setting`
tables are added by the implementation phase — the specification's own screens
(`pages/web-manager.md`) require them but the data model did not list them.

### Media

| Field | Ket. / Note |
|---|---|
| id_media | Primary Key |
| nama | Nama file |
| path | Unik — jalur di disk |
| disk | Disk penyimpanan |
| mime_type | Tipe MIME |
| ekstensi | Ekstensi file |
| ukuran | Ukuran (byte) |
| jenis | gambar/video/dokumen |
| folder | hero/katalog/galeri/promo/tentang |
| alt_text | Teks alternatif (opsional) |
| label_contoh | Boolean, default true — placeholder sampai diganti |
| lebar, tinggi | Dimensi (gambar) |
| diunggah_oleh | FK → User (Web Manager) |
| deleted_at | Waktu penghapusan (soft delete) |

### Site_Setting

| Field | Ket. / Note |
|---|---|
| id_setting | Primary Key |
| kunci | Unik — kunci konfigurasi |
| kelompok | Kelompok (identitas/navigasi/seo/peta_redirect) |
| nilai | JSON — nilai pengaturan |

Satu baris per kunci: identitas situs, item navigasi, peta redirect (301),
dan setelan SEO disimpan di sini, dan layar konfigurasi Web Manager
membaca/menulisnya. — One row per key: site identity, navigation items, the
redirect map (301), and SEO settings live here, and the Web Manager's
configuration screens read and write it.

`identitas.hero_media_id` menyimpan id media gambar hero beranda (kosong →
fallback ke media folder hero pertama). — `identitas.hero_media_id` holds the
homepage hero image media id (empty → fallback to the first hero-folder media).

### wiki_articles

| Field | Ket. / Note |
|---|---|
| id | Primary Key |
| audiens | Peran sasaran (owner/manager/staff/vendor/client/web_manager) |
| slug | Unik — dasar url `/bantuan/:slug` |
| title_id | Judul (Indonesia) |
| title_en | Judul bahasa Inggris |
| body_id | Isi (Indonesia) |
| body_en | Isi bahasa Inggris |
| urutan | Urutan tampilan |
| aktif | Boolean, default true — dinonaktifkan, tidak dihapus |
| penulis_id | FK → User (Web Manager) |

**Catatan (keputusan pemilik, 9 Nov 2026):** `wiki_articles` ditambahkan — pusat
bantuan per peran di `/bantuan`. Setiap peran (owner, manager, staff, vendor,
client, web_manager) memiliki artikel; sebuah artikel adalah langkah bernomor
(lihat `wiki_article_steps`), opsional dengan tangkapan layar antarmuka asli
(`Media` di folder `bantuan`). Ditulis oleh Web Manager.

**Note (owner decision, 9 Nov 2026):** `wiki_articles` is added — the per-role
help center at `/bantuan`. Each role (owner, manager, staff, vendor, client,
web_manager) has articles; an article is numbered steps (see
`wiki_article_steps`), optionally with a real UI screenshot (`Media` under the
`bantuan` folder). Authored by the Web Manager.

### wiki_article_steps

| Field | Ket. / Note |
|---|---|
| id | Primary Key |
| wiki_article_id | FK → wiki_articles |
| urutan | Urutan langkah dalam artikel |
| text_id | Teks langkah (Indonesia) |
| text_en | Padanan bahasa Inggris |
| media_id | FK → Media (opsional) — tangkapan layar UI (`bantuan`) |

## Relasi Utama / Key Relationships

- Event 1─N Kebutuhan_Event
- Event 1─N Budget_Event
- Event 1─N Event_Vendor
- Vendor 1─N Event_Vendor
- Kebutuhan_Event 1─N Event_Vendor
- Budget_Event 1─N Pengeluaran
- User 1─N Event (satu pengelola bisa mengelola banyak event)
- User 1─N Konten_Situs (penulis/author)
- Konten_Situs 1─N Konten_Situs (induk → halaman anak area)
- Event 1─N Konten_Situs (studi kasus, opsional)

- Event 1─N Kebutuhan_Event
- Event 1─N Budget_Event
- Event 1─N Event_Vendor
- Vendor 1─N Event_Vendor
- Kebutuhan_Event 1─N Event_Vendor
- Budget_Event 1─N Pengeluaran
- User 1─N Event (one manager can manage many events)
- User 1─N Konten_Situs (author)
- Konten_Situs 1─N Konten_Situs (parent → area child pages)
- Event 1─N Konten_Situs (case study, optional)
