# Konten Publik / Public Content (propose)

Peran: **Staff (Marketing)** & **Manager** — mengusulkan.
Rute: `/content`. Owner menyetujui (lihat `owner-approvals.md`).
(EN: Content change proposals — staff/manager propose, owner approves.)

## Tujuan / Purpose

Perubahan konten publik (katalog/paket, promo, testimoni, stakeholder, izin,
artikel Blog, halaman Area Layanan) tidak langsung tampil: harus melalui
persetujuan Owner.

## Daftar Usulan

- Kolom: ID, Jenis, Ringkasan (terbit dari judul + isi baris), Status
  (Draf/Menunggu/Disetujui/Ditolak).

## Formulir Usulan

| Field | Ketentuan |
|---|---|
| Jenis konten | select: Katalog/paket, Promo, Testimoni, Galeri, Artikel Blog, Area Layanan — Stakeholder dan Izin hadir hanya saat dokumen realnya ada. |
| Baris entitas itu sendiri | field per jenis (lihat `09-data-model.md`): katalog `nama/slug/deskripsi/kapasitas/ketersediaan/media_id`, promo `judul/potongan/keterangan/mulai/selesai`, testimoni `kutipan/pemberi/konteks`, galeri `nama_acara/jenis_acara/tanggal_acara/lokasi/keterangan`, area `judul/ringkasan/isi`, artikel `judul/ringkasan/isi/jenis_artikel` |

The proposal form edits the governed row's own fields (the per-type fields —
see `09-data-model.md`); the list's `Ringkasan` column is derived from the row
(the title and a truncated body). The Stakeholder and Permit types join the
flow when their real documents exist.

## Perilaku

- Simpan → usulan masuk daftar menunggu Owner; audit log tercatat.
- Diterima → konten publik diperbarui; cache publik di-refresh.
- Ditolak → usulan ditandai ditolak; tidak diterapkan.
- Status memakai satu kosakata: **Draf → Menunggu → Disetujui/Ditolak**
  (selaras `Konten_Situs.status` di `09`).
- Konten SEO (Area/Artikel) disimpan di tabel `Konten_Situs` (`09`); alurnya
  tetap melewati persetujuan Owner.

## Media & penggantian gambar / Media & image replacement

- Usulan gambar disertakan sebagai lampiran Media Library; pratinjau
  menampilkan label "contoh" sampai Owner menyetujui.
- **Web Manager** tidak melalui alur usulan: ia mengganti media langsung di
  Media Library dan setiap aksi tercatat di audit log
  (`pages/web-manager.md`).
- Pemilik proyek (developer) memakai jalur Web Manager yang sama; tidak ada
  akun "super" di luar sistem.

- Image proposals are attached from the Media Library; previews keep the
  "contoh" label until the Owner approves.
- The **Web Manager** bypasses the proposal flow: it replaces media directly
  in the Media Library and every action is audit-logged
  (`pages/web-manager.md`).
- The project owner (developer) uses the same Web Manager path; there is no
  undocumented "super" account.

## State

- Kosong: "Belum ada usulan."
- Sukses: toast "Usulan terkirim ke Owner".
