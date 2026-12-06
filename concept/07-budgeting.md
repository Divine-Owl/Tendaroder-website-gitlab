# 07 — Budgeting Event / Sistem Budgeting Event

Akses: **Staff** (sub-kelas Keuangan, per izin), **Manager** (penuh),
**Owner** (read-only + persetujuan), **Client** (ringkasan read-only event
miliknya).

Access: **Staff** (Keuangan sub-class, per permissions), **Manager** (full),
**Owner** (read-only + approval), **Client** (read-only summary of own events).

## Konsep / Concepts

- **Anggaran** = rencana alokasi biaya per event per kategori.
- **Pengeluaran** = realisasi biaya aktual terhadap anggaran.
- Perhitungan:
  - `Total Pengeluaran = Σ pengeluaran`
  - `Sisa Anggaran = Total Anggaran − Total Pengeluaran`
  - `Persentase penggunaan = (Total Pengeluaran / Total Anggaran) × 100%`

- **Budget** = planned cost allocation per event per category.
- **Expense** = actual cost realization against budget.
- Calculations:
  - `Total Spending = Σ expenses`
  - `Remaining = Total Budget − Total Spending`
  - `Usage % = (Total Spending / Total Budget) × 100%`

## Halaman Daftar Anggaran / Budget List (`/budgets`)

- Kolom: Nama Event, Nama Anggaran, Kategori Biaya, Anggaran, Realisasi
  (Pengeluaran), Sisa, Status Anggaran, Aksi.
- Filter per event; pencarian.
- Tombol **Tambah Anggaran** (jika izin tulis).
- **Status Anggaran** menampilkan dua status: persetujuan
  (Menunggu Persetujuan/Disetujui/Ditolak) dan batas (Dalam Batas/Melebihi).
- **Catatan (ratifikasi Phase 4, 28 Okt 2026):** kolom **Nama Anggaran**
  ditambahkan setelah Nama Event, agar dua baris satu kategori dapat
  dibedakan; dan **Status Anggaran** menjadi dua status. Daftar karenanya
  memiliki delapan kolom, bukan tujuh. — **Note (Phase 4 ratification,
  28 Oct 2026):** a **Nama Anggaran** column follows Nama Event so two lines
  of one category can be told apart, and **Status Anggaran** carries the
  approval status and the limit status. The register therefore has eight
  columns, not seven.

- Columns: Event Name, Cost Category, Budget, Realization (Spending),
  Remaining, Budget Status, Actions.
- Filter by event; search.
- **Add Budget** button (if write permission).

## Halaman Tambah/Edit Anggaran / Add/Edit Budget

- Field: Event (pilih), Nama Anggaran, Kategori Biaya, Jumlah Anggaran,
  Keterangan.
- Simpan → validasi (angka non-negatif) → simpan → daftar terbaru.

- Fields: Event (select), Budget Name, Cost Category, Budget Amount, Notes.
- Save → validate (non-negative number) → save → updated list.

## Pencatatan Pengeluaran / Recording Expenses

- Field: Anggaran (pilih), Tanggal Pengeluaran, Jumlah, Keterangan.
- Setiap pengeluaran disimpan dan dikaitkan ke anggaran yang sesuai.
- Sistem otomatis menjumlahkan dan memperbarui sisa & persentase.

- Fields: Budget (select), Expense Date, Amount, Notes.
- Each expense saved and linked to the matching budget.
- System automatically sums and updates remaining & percentage.

## Persetujuan Anggaran / Budget Approval

- Anggaran baru/diubah oleh staff/Manager masuk status **Menunggu Persetujuan**.
- Owner melihat daftar menunggu; memilih **Setujui** atau **Tolak**.
- Ketika disetujui, **snapshot** angka dibekukan (lihat bawah).

- New/changed budgets by staff/Manager enter **Pending Approval** status.
- Owner sees the pending list; chooses **Approve** or **Reject**.
- When approved, a **snapshot** of the numbers is frozen (see below).

## Snapshot & Anti-Rusak / Snapshots & Tamper-Proofing

Mekanisme agar Owner tenang tanpa bergantung pada "Manager tidak bisa mengubah
laporan" (yang tidak dapat diberlakukan karena laporan hanyalah tampilan data):

A mechanism so the Owner can rest easy without relying on "Manager cannot
change the report" (which is unenforceable because a report is just a view of
data):

- **Snapshot pada persetujuan**: saat Owner menyetujui anggaran atau relasi
  vendor, sistem menyimpan salinan angka saat itu. Edit berikutnya tidak
  menulis ulang snapshot; hanya tampil sebagai selisih (variance).
- **Audit log append-only**: semua buat/ubah/hapus tercatat (siapa, kapan,
  sebelum/sesudah). Tidak ada yang dapat mengubah/menghapus entri log.
- Owner melihat laporan dari **snapshot tersetujui + selisih**, bukan dari
  data yang bisa diubah hangat. Staff/Manager melihat **angka terkini** di
  laporan operasional (lihat `08`).

- **Approval snapshots**: when the Owner approves a budget or vendor relation,
  the system stores a copy of the figures at that moment. Later edits do not
  rewrite the snapshot; they only show as variance.
- **Append-only audit log**: every create/edit/delete recorded (who, when,
  before/after). No one can alter/delete log entries.
- The Owner views reports from **approved snapshot + variance**, not from
  warm mutable data. Staff/Manager see **live figures** in the operational
  reports (see `08`).

## Contoh Data (dari Report.md) / Example Data (from Report.md)

Event **E001 Seminar Teknologi** — total anggaran Rp10.000.000:

Event **E001 Technology Seminar** — total budget Rp10,000,000:

| Kategori / Category | Anggaran / Budget | Realisasi / Realization |
|---|---|---|
| Penyewaan Tenda / Tent rental | Rp2.000.000 | Rp1.800.000 |
| Sound System | Rp1.500.000 | Rp1.400.000 |
| Konsumsi / Catering | Rp3.000.000 | Rp2.800.000 |
| Dekorasi / Decoration | Rp1.000.000 | Rp900.000 |
| Biaya Lain-lain / Others | Rp2.500.000 | Rp1.600.000 |
| **Total** | **Rp10.000.000** | **Rp8.500.000** |

Hasil / Result:

- Sisa Anggaran / Remaining = Rp10.000.000 − Rp8.500.000 = **Rp1.500.000**
- Persentase / Percentage = (8.500.000 / 10.000.000) × 100% = **85%**
- Status anggaran: **Dalam Batas** (≤ 100%); jika > 100% → **Melebihi**.

- Budget status: **Within Limit** (≤ 100%); if > 100% → **Over**.
