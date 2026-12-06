# Vendor Management (Staff)

Peran: **Staff** (per izin modul Vendor) & **Manager**.
Rute: `/vendors`. Owner read-only. Tidak ada login vendor.
(EN: Vendor records + event relations + cooperation approval.)

## Daftar Vendor

- Kolom: ID, Nama, Jenis Layanan, Alamat, Kontak, Status, Aksi.
- Pencarian nama/jenis; filter status (Aktif/Nonaktif).

## Tambah/Edit Vendor

| Field | Ketentuan |
|---|---|
| Nama vendor | wajib |
| Jenis layanan | wajib (Tenda/Sound/Konsumsi/Dekorasi/dll) |
| Alamat | opsional |
| Kontak | opsional |
| Status | Aktif/Nonaktif |

## Menghubungkan Vendor ke Event (Event_Vendor)

- Pilih event, kebutuhan event, dan vendor → simpan relasi.
- Status relasi: Menunggu Persetujuan → Disetujui/Ditolak (oleh Owner).
- Relasi ditolak tidak dipakai dalam perhitungan anggaran.

## Perilaku

- Vendor nonaktif tidak muncul di pilihan baru; tetap ada di data lama.
- Semua CRUD & keputusan approval tercatat di audit log.

## State

- Kosong: daftar kosong → empty-state + CTA "Tambah Vendor".
