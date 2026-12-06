# Ringkasan Owner / Owner Overview

Peran: **Owner** (read-only). Rute: `/owner`.
(EN: Owner overview — read-only metrics.)

## Tujuan / Purpose

Tinjauan cepat seluruh operasional tanpa aksi tulis.

## Layout

- Kartu metrik: jumlah Event, jumlah Vendor, total anggaran, total
  pengeluaran, jumlah menunggu persetujuan (anggaran + kerja sama + konten).
- Navigasi: Persetujuan, Laporan, Audit.

## Perilaku

- Owner read-only terhadap data operasional; satu-satunya tindakan lewat
  persetujuan (`owner-approvals.md`) dan pengelolaan akun Manager.
- Semua angka dihitung dari data (tidak hardcoded).
