# Persetujuan Owner / Owner Approvals

Peran: **Owner**. Rute: `/owner/approvals`.
(EN: Owner approves budgets, cooperation, content changes.)

## Tujuan / Purpose

Satu pusat keputusan Owner: anggaran, kerja sama vendor, dan perubahan
konten.

## Tiga daftar menunggu

1. **Anggaran** — item: event, nama, kategori, jumlah.
   - Setujui → status approved + **snapshot** dibuat.
   - Tolak → status ditolak (**alasan wajib** untuk antrean anggaran; opsional
     untuk antrean kerja sama vendor).
2. **Kerja sama vendor** — item: vendor, event.
   - Setujui/Tolak (snapshot relasi saat disetujui).
3. **Perubahan konten** — item: jenis + ringkasan.
   - Jenis: katalog/paket, promo, testimoni, stakeholder, galeri, izin,
     **Area Layanan, Artikel Blog (SEO)**; filter per jenis.
   - Setujui → konten publik diterapkan.
   - Tolak → usulan ditandai ditolak.

## Perilaku

- Semua keputusan tercatat di audit log (entitas `konten` untuk usulan
  konten/SEO; lihat `09-data-model.md`).
- Tampilan read-only setelah keputusan (badge status).
- Antrean konten dapat difilter per jenis (termasuk Area/Blog) agar Owner
  melihat backlog SEO Marketing terpisah dari katalog/galeri.

## State

- Kosong per daftar: "Tidak ada … menunggu."
