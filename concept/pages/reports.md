# Laporan / Reports

Rute: `/reports` (Staff & Manager) dan `/owner/reports` (Owner).
(EN: Operational reports for Staff/Manager; snapshot reports for Owner.)

| Peran | Rute | Sumber data | Ekspor |
|---|---|---|---|
| Staff (per izin modul) | `/reports` | Data terkini (live) | Cetak/CSV |
| Manager | `/reports` | Data terkini (live) | Cetak/CSV |
| Owner | `/owner/reports` | **Snapshot persetujuan + varians** | Cetak/CSV/PDF |

Sumber wewenang: Report.md "Tabel 2 Kebutuhan Pengguna Sistem" memberi
Admin/Staff Event hak "melihat laporan"; Report.md juga menyebut laporan
"dapat digunakan oleh pengguna dan pimpinan". Bagian Owner (snapshot) adalah
tambahan anti-tamper — lihat `01` butir 5 dan `07`.

## Tujuan / Purpose

Menyediakan tiga laporan inti yang sama isinya, dengan **sumber data
berbeda** menurut peran: staff/Manager melihat kondisi terkini, Owner
melihat angka yang dibekukan saat persetujuan.

## Tiga laporan

### 1. Laporan Event

- Kolom: ID, nama, tanggal, lokasi, status.
- Filter: status, periode.
- Ringkasan: jumlah event per status.

### 2. Laporan Vendor

- Kolom: ID, nama, jenis, kontak, status.
- Relasi vendor↔event: vendor mana dipakai di event mana (dari
  `Event_Vendor`).
- Filter: jenis vendor, status, event.

### 3. Laporan Budgeting

- Kolom: event, kategori biaya, anggaran, realisasi, sisa, persentase,
  status batas (Dalam Batas / Melebihi).
- Total di atas tabel: total anggaran, total realisasi, total sisa.
- Angka acuan validasi (Report.md): E001 Seminar Teknologi — Rp10.000.000
  anggaran, Rp8.500.000 realisasi, Rp1.500.000 sisa, 85%.

## Perbedaan per peran

**Staff / Manager** (`/reports`)

- Hanya modul yang diizinkan Manager (`02-roles-permissions.md`); tanpa izin
  modul → laporan tidak muncul di navigasi.
- Data **terkini** — termasuk perubahan yang belum disetujui Owner.
- Tidak memuat snapshot, varians, atau audit log.
- Tidak ada aksi tulis.

**Owner** (`/owner/reports`)

- Semua modul, read-only.
- Laporan Budgeting memakai **snapshot persetujuan**, ditambah kolom
  **selisih** bila data berubah setelah approval.
- Dapat mengekspor CSV/PDF dan membuka audit log (`owner-audit.md`).

## Ekspor

- Cetak (semua peran), CSV (semua peran), PDF (Owner).
- PDF dihasilkan dari tampilan cetak melalui dialog cetak peramban (Simpan
  sebagai PDF); server tidak membuat berkas.
- Laporan Vendor mengekspor dua berkas CSV — pendaftaran vendor dan
  relasinya — karena satu berkas CSV hanya memuat satu tabel.
- Isi ekspor = persis data yang sedang tampil, termasuk kolom varians pada
  tampilan Owner.

PDF comes from the print view through the browser's print dialog (Save as
PDF); the server produces no file. The Vendor report exports two CSV files —
the vendor register and its relations — because one CSV file holds one
table.

## Visual / Visual notes

Mengikuti `11-ui-visual-direction.md` (register internal).

- Tabel bergaris rambut horizontal; header kapital 11px; tanpa zebra stripe.
- Kolom uang rata kanan, `tabular-nums`; persentase satu desimal.
- Blok total di atas tabel seperti kepala buku besar: garis ganda 1px di
  atas baris total.
- Tampilan Owner: kolom **selisih** memakai `--rust` hanya bila ≠ 0 dan
  selalu disertai tanda + / −.
- Ekspor berupa tiga tombol teks kapital (Cetak / CSV / PDF), bukan menu
  ikon.
- Tanpa grafik dekoratif; bila perlu tren, gunakan garis 1px `--ink` di atas
  `--ivory`, tanpa area fill berwarna.

Following `11-ui-visual-direction.md` (internal register).

- Tables use horizontal hairlines; 11px caps headers; no zebra striping.
- Money columns right-aligned with `tabular-nums`; percentages to one
  decimal.
- The total block above the table reads like a ledger head: a 1px double rule
  above the total row.
- Owner view: the **variance** column uses `--rust` only when ≠ 0 and always
  carries a + / − sign.
- Export is three caps text buttons (Cetak / CSV / PDF), not an icon menu.
- No decorative charts; if a trend is needed, a 1px `--ink` line on `--ivory`
  with no coloured area fill.

## State

- **Kosong**: filter tidak menghasilkan data → "Tidak ada data pada filter
  ini."
- **Sukses**: n/a (halaman baca).

Karena halaman dirender di server, tidak ada status memuat; kegagalan
mengambil data ditangani halaman galat aplikasi.

Because the page is server-rendered, there is no loading state; a failed
query is handled by the application's error page.
