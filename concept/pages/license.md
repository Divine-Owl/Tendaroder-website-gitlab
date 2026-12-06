# Lisensi / License

Peran: **Guest**. Rute: `/license`.
(EN: License — DB-backed, edited by Owner/Manager.)

## Tujuan / Purpose

Dokumen legal terkait lisensi penggunaan konten/layanan situs.

## Konten

- Didukung tabel `site_legal_documents` (`doc_type=license`); judul & body
  bilingual (ID/EN), `updated_by_id`.
- Diedit oleh **Owner** dan **Manager** (gate `manage-legal`); Web Manager
  tidak mengedit body legal.
- Body dirender sebagai paragraf (dipisah baris kosong).
- Bagian yang disarankan (diedit via admin): tidak dikunci — mengikuti pola
  terms/privacy, tanpa mengarang substansi legal.

## Perilaku

- Tidak boleh menyatakan klaim legal yang tidak didukung dokumen asli.
- Status "belum diterbitkan / not yet published" (Dokumen belum diterbitkan
  / This document is not yet published) sampai ada body di salah satu bahasa;
  setelah itu diterbitkan.
