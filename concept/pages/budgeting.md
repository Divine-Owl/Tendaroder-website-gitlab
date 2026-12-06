# Budgeting Event (Staff)

Peran: **Staff** (sub-kelas Keuangan, per izin) & **Manager**.
Rute: `/budgets`. Owner read-only + persetujuan. Client: ringkasan
read-only.
(EN: Budget plan, expenses, remaining/%, approval, snapshots.)

## Konsep

- **Anggaran** = rencana alokasi per event per kategori.
- **Pengeluaran** = realisasi aktual.
- Perhitungan: total pengeluaran = Σ; sisa = anggaran − pengeluaran;
  persentase = (pengeluaran/anggaran) × 100.

## Daftar Anggaran

- Kolom: Event, Kategori, Anggaran, Realisasi, Sisa, Status, Aksi.
- Ringkasan atas: total anggaran, total realisasi, sisa.

## Tambah Anggaran

| Field | Ketentuan |
|---|---|
| Event | pilih (wajib) |
| Nama anggaran | wajib |
| Kategori biaya | wajib |
| Jumlah anggaran | angka non-negatif |
| Keterangan | opsional |

- Simpan → status **Menunggu Persetujuan** (Owner).

## Catat Pengeluaran

| Field | Ketentuan |
|---|---|
| Anggaran | baris yang tetap (diambil dari tab Anggaran event tempat form dibuka, bukan pilihan) |
| Tanggal pengeluaran | wajib, valid (tidak di masa depan) |
| Jumlah | angka non-negatif, wajib |

**Catatan (ratifikasi Phase 4, 28 Okt 2026):** field Anggaran ditampilkan
sebagai baris yang tetap, bukan pilihan — pengeluaran dicatat dari tab Anggaran
event, di bawah baris anggarannya, agar tidak bisa dipindahkan ke baris event
lain. Kolom **Nama Anggaran** ditambahkan setelah Nama Event, agar dua baris
satu kategori dapat dibedakan; dan kolom **Status Anggaran** menampilkan dua
status: persetujuan (Menunggu Persetujuan/Disetujui/Ditolak) dan batas
(Dalam Batas/Melebihi). Daftar anggaran karenanya memiliki delapan kolom, bukan
tujuh.
**Note (Phase 4 ratification, 28 Oct 2026):** the Anggaran field is shown as a
fixed line, not a select — an expense is recorded from the event's Anggaran
tab, beneath its budget line, so it cannot be moved onto another event's line.
A **Nama Anggaran** column follows Nama Event so two lines of one category can
be told apart; and the **Status Anggaran** column carries two statuses: the
approval status and the limit status. The register therefore has eight columns,
not seven.
| Keterangan | opsional |

- Simpan → realisasi ter-update otomatis (sisa & persentase).

## Persetujuan & snapshot

- Owner setujui → **snapshot** angka dibekukan (laporan Owner memakai
  snapshot + selisih, bukan data hangat).
- Owner tolak → kembali dengan alasan.

## State

- Kosong: tidak ada anggaran → empty-state + CTA.
- Error: angka negatif/format salah → alert validasi.
