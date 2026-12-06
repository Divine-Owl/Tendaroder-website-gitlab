# 01 — Overview / Ringkasan

## Tujuan / Purpose

Mendefinisikan konsep website untuk **PT Tenda Roder Indonesia**, sebuah
event organizer yang menyediakan penyewaan tenda roder dan perlengkapan
event. Website terdiri dari tiga modul yang saling terhubung:
**Sistem Event Management**, **Sistem Vendor Management**, dan
**Sistem Budgeting Event**. Dokumen ini adalah spesifikasi konsep,
bukan kode.

Define the website concept for **PT Tenda Roder Indonesia**, an event
organizer providing roder tent rental and event equipment. The website
comprises three connected modules: **Event Management**,
**Vendor Management**, and **Budgeting Event**. This document is a
concept specification, not code.

## Goals / Tujuan

1. Menyajikan informasi layanan, katalog berpaket, promo, testimoni, dan
   jalur kontak/konsultasi kepada publik (Guest) dalam satu situs yang
   terstruktur.
2. Memungkinkan pengunjung mendaftar (email/telepon/password) dan Client
   memesan serta berkonsultasi online, melihat status pesanan sendiri.
3. Memungkinkan staff mengelola data event, vendor, anggaran, dan konten
   publik (dengan pengajuan perubahan ke Owner).
4. Memungkinkan Manager mengelola operasional dan akun staff, serta
   mengusulkan perubahan konten.
5. Memungkinkan Owner meninjau, melacak, menyetujui anggaran/kerja sama/
   perubahan konten, dan mengekspor laporan dengan rasa aman.
6. Menyediakan jejak audit dan snapshot persetujuan agar laporan tidak dapat
   diubah secara diam-diam.

1. Present service information, packaged catalogue, promos, testimonials,
   and contact/consultation channels to the public (Guest) in one structured
   site.
2. Let visitors register (email/phone/password) and Clients book and consult
   online, seeing their own order status.
3. Let staff manage event, vendor, budget, and public-content data (with
   change proposals routed to the Owner).
4. Let the Manager run operations and staff accounts, and propose content
   changes.
5. Let the Owner review, track, approve budgets/cooperation/content changes,
   and export reports securely.
6. Provide an audit trail and approval snapshots so reports cannot be
   silently altered.

## Non-goals / Bukan tujuan

- Bukan aplikasi produksi; tidak ada kode.
- Tidak ada login vendor — vendor adalah catatan, bukan pengguna sistem.
- Tidak ada payment gateway / pembayaran online (per batasan di Report.md).
- Tidak membahas pelaksanaan event di lapangan setelah konfirmasi.
- Tidak ada keuangan perusahaan menyeluruh — hanya anggaran per event.

- Not a production app; no code.
- Vendors hold accounts (decision reversed 2026-11-09): a Manager creates one from
  the vendor record, and the vendor confirms availability in their own `/vendor`
  portal. The confirmation sits beside the staff/owner approval, never in place
  of it; the vendor sees only their own assignments, never budgets.
- No payment gateway / online payments (per Report.md limitation).
- Does not cover on-site event execution after confirmed.
- No company-wide finance — only per-event budgeting.

## Cakupan / Scope

Lima peran operasional (Five operational roles): **Guest, Client, Staff,
Manager, Owner** — ditambah satu peran teknis, **Web Manager**
(pemeliharaan situs).

Five operational roles: **Guest, Client, Staff, Manager, Owner** — plus one
technical role, **Web Manager** (site maintenance).

Tiga modul (Three modules): **Event, Vendor, Budgeting** plus konten publik
(public content), konten SEO (SEO content, `12`), dan laporan/audit
(reports/audit).

## Terminologi / Terminology

| Istilah / Term | Arti / Meaning |
|---|---|
| Event | Kegiatan yang dikelola (nama, tanggal, lokasi, status) |
| Kebutuhan_Event | Barang/jasa yang dibutuhkan sebuah event |
| Vendor | Pihak luar penyedia barang/jasa (catatan, bukan pengguna) |
| Event_Vendor | Penghubung event ↔ kebutuhan ↔ vendor |
| Budget_Event | Rencana anggaran per event per kategori |
| Pengeluaran | Realisasi biaya aktual terhadap anggaran |
| Audit log | Catatan append-only siapa/tanggal/apa/`/sesudah |
| Snapshot | Salinan angka saat persetujuan, dibekukan |
| Area Layanan / Service Area | Halaman SEO per wilayah (`/areas/:slug`); hanya area yang benar-benar dilayani (lihat `12`) |
| Konten_Situs | Tabel konten SEO (Area/Artikel) dengan alur persetujuan; lihat `09` |

## Rujukan ke Report.md / References to Report.md

Semua fakta domain bersumber dari `Report.md`. Rujukan utama:

All domain facts are sourced from `Report.md`. Key references:

- **Tiga modul** (Event/Vendor/Budgeting): BAB II, profil instansi —
  "Sistem yang dikembangkan terdiri dari tiga bagian utama" dan BAB III,
  pembahasan.
- **Alur proses bisnis**: BAB II 2.4.1 Proses Bisnis Event Management
  (Permintaan Event → Pencatatan → Perencanaan → Kebutuhan → Vendor →
  Budget → Persiapan → Pelaksanaan → Monitoring → Selesai).
- **Struktur organisasi & tugas**: BAB II 2.2, "Tugas dan Wewenang
  Setiap Bagian" (Owner, Manajer, Admin Event, Keuangan, Vendor,
  Team Pelaksanaan Event).
- **Kebutuhan pengguna**: BAB II 2.6, "Tabel 2 Kebutuhan Pengguna Sistem"
  (Admin/Staff Event: kelola event, vendor, anggaran, laporan; Pelanggan:
  lihat layanan & ajukan pemesanan/konsultasi).
- **Model data (3NF)**: BAB III 3.2, Normalisasi — tabel Event, Vendor,
  Kebutuhan_Event, Event_Vendor, Budget_Event, Pengeluaran.
- **Contoh data pengujian**: BAB III, Uji Coba Program dengan Contoh Data —
  E001 Seminar Teknologi, anggaran Rp10.000.000, realisasi Rp8.500.000,
  sisa Rp1.500.000, persentase 85%.
- **Situs berjalan** `sewatendaindonesia.com` (diambil 24 Okt 2026) — model
  dekorasi, warna kain, jenis acara tambahan, cakupan area, sewa jangka
  panjang, dan konfirmasi kontak (GUNTUR, 0813-1473-1956, 24 jam). Catatan
  konflik datanya ada di bawah.

- **Live site** `sewatendaindonesia.com` (scraped 24 Oct 2026) — decor
  models, fabric colours, additional event types, area coverage, long-term
  rental, and contact confirmation (GUNTUR, 0813-1473-1956, 24 hours). Its
  data conflicts are noted below.

## Penyimpangan yang Disengaja / Intentional Deviations

Perbedaan berikut adalah keputusan pengguna yang **memperluas** cakupan
laporan; setiap item dirujuk ke sumbernya.

The following are user decisions that **extend** the report's scope; each
item is cited to its source.

1. **Peran lima kelas** — Report.md hanya mendefinisikan dua pengguna
   (Admin/Staff Event dan Pelanggan, BAB II 2.6). Spesifikasi ini
   memperluas menjadi Guest, Client, Staff, Manager, Owner, serta
   sub-kelas staff (Admin Event, Keuangan, Marketing) yang
   dipetakan dari struktur organisasi BAB II 2.2.

   1. **Five-role model** — Report.md defines only two users (Admin/Staff
      Event and Pelanggan, BAB II 2.6). This spec extends to Guest, Client,
      Staff, Manager, Owner, plus staff sub-classes (Admin Event, Keuangan,
      Vendor, Marketing) mapped from the BAB II 2.2 org structure.

2. **Vendor management sebagai modul penuh** — Report.md batasan (BAB I
   1.6, poin 8) menyatakan "Sistem tidak membahas pengelolaan vendor secara
   mendalam"; namun BAB II 2.4.2 tetap menjadikan Vendor Management salah
   satu dari tiga sistem utama. Spesifikasi ini mengikuti bab tersebut dan
   mendetailkan modul vendor (termasuk relasi Event_Vendor), sambil tetap
   **tidak** membuat login vendor (vendor = catatan).

   2. **Vendor management as a full module** — Report.md's limitation
      (BAB I 1.6, point 8) states "The system does not discuss vendor
      management in depth"; yet BAB II 2.4.2 still makes Vendor Management
      one of the three main systems. This spec follows that chapter and
      details the vendor module (incl. Event_Vendor relations), while still
      **not** creating vendor logins (vendors = records).

3. **Persetujuan Owner atas anggaran & kerja sama** — Report.md
   "Tugas dan Wewenang" (BAB II 2.2) menyatakan Owner memegang
   "persetujuan kegiatan atau anggaran tertentu" dan "Kerjasama".
   Spesifikasi ini mewujudkannya sebagai alur persetujuan eksplisit
   dengan snapshot.

   3. **Owner approval over budgets & cooperation** — Report.md's
      "Tugas dan Wewenang" (BAB II 2.2) states the Owner holds "approval
      of certain activities or budgets" and "cooperation". This spec
      realizes it as an explicit approval flow with snapshots.

4. **Ringkasan anggaran untuk Client** — Report.md (BAB II 2.6) hanya
   memberi Pelanggan akses melihat layanan dan mengajukan pemesanan.
   Spesifikasi menambah ringkasan anggaran read-only untuk event milik
   Client (perkembangan dapat ditinjau di akhir).

   4. **Budget summary for Client** — Report.md (BAB II 2.6) gives
      Pelanggan only service viewing and booking submission. This spec adds
      a read-only budget summary for the Client's own events.

5. **Audit log & snapshot** — tidak terdapat di Report.md; ditambahkan
   sebagai mekanisme keamanan/akuntabilitas agar laporan Owner tidak dapat
   diubah secara diam-diam (lihat `07`, `08`, `09`).

   5. **Audit log & snapshots** — not present in Report.md; added as a
      security/accountability mechanism so Owner reports cannot be silently
      altered (see `07`, `08`, `09`).

6. **Tanpa payment gateway & tanpa keuangan perusahaan menyeluruh** — sesuai
   batasan Report.md (BAB I 1.6, poin 10 dan 7); spesifikasi hanya memuat
   anggaran per event.

   6. **No payment gateway & no company-wide finance** — per Report.md
      limitations (BAB I 1.6, points 7 and 10); the spec only covers
      per-event budgeting.

7. **Login dengan email, bukan username** — Report.md (BAB III, Algoritma
   Login dan Rancangan Layar Login) memakai *username* + *password*.
   Spesifikasi memakai **email** + *password* untuk semua peran karena email
   sudah unik dan sekaligus menjadi kanal kontak; tidak ada kolom username
   terpisah.

   7. **Email login instead of username** — Report.md (BAB III, Login
      Algorithm and Login Screen Design) uses *username* + *password*. This
      spec uses **email** + *password* for all roles because email is already
      unique and doubles as the contact channel; there is no separate
      username column.

8. **Registrasi akun Client** — Report.md hanya memberi Pelanggan akses
   melihat layanan dan mengajukan pemesanan (BAB II 2.6); tidak
   mendefinisikan akun pelanggan. Spesifikasi menambah pendaftaran
   (email/telepon/password) karena pemesanan dan konsultasi online
   digerbangi akun (lihat `03`).

   8. **Client account registration** — Report.md only gives the customer
      access to view services and submit a booking (BAB II 2.6); it defines no
      customer account. This spec adds registration (email/phone/password)
      because online booking and consultation are account-gated (see `03`).

9. **Dua lapis laporan: operasional vs snapshot** — Report.md "Tabel 2
   Kebutuhan Pengguna Sistem" memberi Admin/Staff Event wewenang "serta
   melihat laporan". Spesifikasi memenuhinya dengan **laporan operasional
   read-only berbasis data terkini** untuk staff (sesuai izin modul) dan
   Manager; sementara **laporan berbasis snapshot, kolom varians, dan audit
   log** hanya untuk Owner sebagai mekanisme anti-tamper (lihat `07`, `08`,
   `pages/reports.md`).

   9. **Two report layers: operational vs snapshot** — Report.md's "Tabel 2
      Kebutuhan Pengguna Sistem" grants Admin/Staff Event the right to
      "view reports". This spec honours it with **read-only operational
      reports on live data** for staff (per module permission) and the
      Manager, while **snapshot-based reports, the variance column, and the
      audit log** remain Owner-only as the anti-tamper mechanism (see `07`,
      `08`, `pages/reports.md`).

10. **Toggle bahasa ID/EN** — tidak diminta Report.md; kebutuhan pengguna
    agar situs dapat dibaca dalam dua bahasa.

    10. **ID/EN language toggle** — not requested by Report.md; a user
        requirement so the site is readable in two languages.

11. **Alur status pemesanan** — Report.md menyebut modul "melihat,
    mengonfirmasi, dan memproses" pengajuan (BAB I 1.5.2) tanpa enumerasi
    status. Spesifikasi menetapkan **Diajukan → Dikonfirmasi → Selesai /
    Ditolak** agar konsisten di sisi staff dan Client.

    11. **Booking status flow** — Report.md mentions a module to "view,
        confirm, and process" submissions (BAB I 1.5.2) without an enumerated
        status. This spec fixes **Submitted → Confirmed → Completed /
        Rejected** so staff and Client see the same state.

12. **Akun Web Manager (pemeliharaan situs)** — tidak ada di Report.md.
    Akun teknis yang dipekerjakan pemilik usaha (developer/web-manager) agar
    situs bisa dirawat — konten, media, akun, konfigurasi, backup — tanpa
    memakai akun Owner. Wewenang penuh atas platform, **bukan** atas data
    bisnis: data operasional read-only, dan audit log/snapshot tetap
    immutable di lapisan basis data (lihat `02`, `03`, `09`,
    `pages/web-manager.md`).

    12. **Web Manager account (site maintenance)** — not in Report.md. A
        technical account hired by the business owner (developer/web-manager)
        so the site can be maintained — content, media, accounts,
        configuration, backups — without using the Owner account. Full
        authority over the platform, **not** over business data: operational
        data is read-only, and the audit log/snapshots stay immutable at the
        database layer (see `02`, `03`, `09`, `pages/web-manager.md`).

13. **Strategi SEO & konten** — tidak ada di Report.md. Situs berjalan
    `sewatendaindonesia.com` mengandalkan trafik pencarian long-tail
    ("sewa tenda roder <area>") lewat ratusan halaman kata kunci, tetapi
    dengan navigasi yang tak terpakai dan pola spam. Spesifikasi menambahkan
    strategi SEO yang terstruktur — halaman Area Layanan, blog dengan
    governance, SEO teknis, dan rencana migrasi dari WordPress — tanpa
    menjadikan kata kunci sebagai navigasi (lihat `12`, `pages/areas.md`,
    `pages/blog.md`).

    13. **SEO & content strategy** — not in Report.md. The live site,
        `sewatendaindonesia.com`, depends on long-tail search traffic
        ("sewa tenda roder <area>") via hundreds of keyword pages, but with
        an unusable navigation and spam patterns. This spec adds a structured
        SEO strategy — service-area pages, a governed blog, technical SEO,
        and a migration plan from WordPress — without turning keywords into
        navigation (see `12`, `pages/areas.md`, `pages/blog.md`).

## Catatan Konsistensi Sumber / Source Data Notes

Report.md memuat beberapa angka yang tidak konsisten; spesifikasi memakai
versi final pada bab pengujian.

Report.md contains a few inconsistent figures; the spec uses the final
figures from the testing chapter.

| Isu / Issue | Lokasi / Location | Dipakai / Used |
|---|---|---|
| Contoh sisa anggaran Rp7.500.000 → Rp2.500.000 | BAB III, Algoritma & Manual Program | **Tidak** — digantikan data pengujian |
| Data pengujian: realisasi Rp8.500.000 → sisa Rp1.500.000 (85%) | BAB III 3.3 "Uji Coba Program" | **Ya** — acuan angka di seluruh spesifikasi |
| Tanggal E001 `10-10-2026` (normalisasi) vs `10-11-2026` (uji coba) | BAB III | Spesifikasi tidak mengunci tanggal |
| `kategori_biaya` ada di rancangan layar pengeluaran, tidak ada di tabel 3NF Pengeluaran | BAB III, Rancangan Layar vs Tabel Pengeluaran | Kategori diturunkan dari `Budget_Event` (lihat `09`) |
| **Alamat** — Report.md "Jl. Mustika Jaya No.2" vs situs berjalan "JL. Siti I No.40" dan "Jl. BKKBN" (Bekasi Mustikajaya) | Report.md vs sewatendaindonesia.com (24 Okt 2026) | Versi **Report.md** — butuh konfirmasi perusahaan |
| **Nomor kontak** — Pamphlet 0813-1473-1956 cocok dengan situs berjalan (GUNTUR, 24 jam); nomor lain di situs (0812-9270-0041; "SURYA" 0812-1846-4064 dengan aset dari domain `alatpestajaksel.top`) | Pamphlet.md vs situs berjalan | **0813-1473-1956** dipakai; nomor lain ditandai tak terpercaya (sisa templat), tidak dipakai |
| **Email resmi** — `tendaroderindonesia.id@gmail.com` (domain Gmail, bukan email domain sendiri) | sewatendaindonesia.com (24 Okt 2026) | Dipakai sementara; rekomendasi migrasi ke email domain saat build |
