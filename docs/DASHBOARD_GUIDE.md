# Panduan Penggunaan Dashboard / Dashboard User Guide

Panduan praktis bagi seluruh peran pengguna (**Owner**, **Manager**, **Staff**, **Web Manager**, **Vendor**, dan **Client**) dalam mengelola konten, katalog, galeri, dan aset foto pada aplikasi Tenda Roder Indonesia.

---

## 1. Masuk & Navigasi Peran / Sign-In & Role Landing

Setiap akun diarahkan otomatis ke dashboard sesuai perannya setelah masuk melalui `/login`:

| Peran / Role | Halaman Utama / Landing | Area Utama / Key Modules |
| :--- | :--- | :--- |
| **Owner** | `/owner` | Persetujuan konten & anggaran, laporan, manajemen pengguna, log audit |
| **Manager** | `/dashboard` | Foto Hero (`/manager/hero`), Katalog (`/manager/items`), Vendor, Acara, Anggaran |
| **Staff** | `/dashboard` | Ruang Konten (`/content`), Galeri (`/content/gallery/create`), Acara, Inquiry |
| **Web Manager** | `/admin` | Pustaka Media (`/admin/media`), Konten Situs (`/admin/content`), Pengaturan Situs, SEO |
| **Vendor** | `/vendor` | Portal Produk Vendor (`/vendor/items`), Penugasan Acara |
| **Client** | `/client` | Status Pemesanan, Konsultasi, Ringkasan Anggaran |

---

## 2. Aturan Format Foto (JPG & WebP — Tanpa PNG)

Untuk menjaga kecepatan muat landing page dan katalog pada perangkat seluler:
- **Format yang diterima:** **JPEG (`.jpg`, `.jpeg`)** dan **WebP (`.webp`)**.
- **Format PNG (`.png`) ditolak otomatis** baik di browser maupun di server karena ukuran berkasnya terlalu besar.
- **Batas ukuran berkas:**
  - Foto Hero, Katalog, Vendor, dan Galeri: maksimal **5 MB** per berkas.
  - Pustaka Media (`/admin/media`): maksimal **10 MB** per berkas.
- **Cara unggah (Drag & Drop):** Seret berkas dari komputer/HP langsung ke kotak garis putus-putus, atau klik kotak tersebut untuk memilih berkas. Pratinjau gambar langsung tampil beserta tombol **Hapus / Remove** sebelum formulir disimpan.

> **Tips konversi dari PNG ke WebP/JPG:** Simpan ulang gambar di Preview (macOS), Photos/Paint (Windows), atau alat konversi WebP/JPEG sebelum diunggah.

---

## 3. Mengganti Foto Hero Beranda (`/manager/hero`)

1. Buka menu **Foto Hero** (`/manager/hero`).
2. Pilih salah satu cara:
   - **Unggah langsung (Drag & Drop):** Seret foto JPG/WebP (maks. 5 MB) ke kotak **Unggah foto hero baru**. Foto akan otomatis tersimpan ke folder `Hero` di Pustaka Media dan langsung dipasang.
   - **Pilih dari Pustaka Media:** Klik salah satu kartu pratinjau pada grid **Pustaka Media** (atau pilih dari dropdown).
3. Klik **Simpan / Save**. Perubahan foto Hero langsung tayang di beranda.

---

## 4. Mengelola Produk Katalog (`/manager/items` & `/vendor/items`)

1. Buka `/manager/items` (Manager) atau `/vendor/items` (Vendor), lalu klik **Tambah** atau pilih item untuk **Edit**.
2. Isi nama produk, deskripsi, kapasitas, kategori, dan harga (satuan atau paket tier seperti `4×6`, `6×8`, `10×20`).
3. Pada bagian **Foto Produk**, seret & lepas foto JPG/WebP (maks. 5 MB) ke kotak unggahan. Saat mengedit, foto saat ini tetap tampil sebagai pembanding hingga Anda memilih foto pengganti.
4. Klik **Simpan / Save**.

---

## 5. Membuat & Mengedit Album Galeri (`/content/gallery/create`)

1. Buka **Ruang Konten** (`/content`) → pilih jenis **Galeri** → klik **Tambah** (atau langsung ke `/content/gallery/create`).
2. Isi nama acara, jenis acara, tanggal, lokasi, dan keterangan.
3. Pada bagian **Foto Album Galeri**, seret & lepas satu atau beberapa foto sekaligus (**maksimal 20 foto JPG/WebP**, maks. 5 MB per foto).
4. **Saat mengedit album (`/content/gallery/{id}/edit`):**
   - Anda dapat menambahkan foto baru lewat kotak drag & drop.
   - Ubah angka urutan (`#`) pada foto tersimpan untuk mengatur posisi tampil.
   - Centang **Hapus / Remove** pada foto yang ingin dikeluarkan dari album.
5. Klik **Simpan / Save**.
   - *Catatan tata kelola:* Setiap pembuatan atau perubahan album galeri (termasuk penambahan/penghapusan foto) otomatis berstatus **Menunggu (`menunggu`)** dan perlu disetujui **Owner** di antrean persetujuan agar tampil di halaman publik.

---

## 6. Pustaka Media & Konten Situs (`/admin/media` & `/content`)

- **Pustaka Media (`/admin/media/create`):** Unggah aset global (Hero, Katalog, Galeri, Promo, OG, Tentang, Bantuan) dengan drag & drop JPG/WebP (maks. 10 MB). Wajib mengisi **Teks Alt** untuk aksesibilitas dan SEO.
- **Ganti Berkas Media (`/admin/media/{id}/replace`):** Bandingkan pratinjau **Saat ini** dan **Pratinjau baru** berdampingan sebelum mengganti berkas tanpa memutus tautan media yang sudah dipakai.
- **Promo, Testimoni, Area & Artikel (`/content`):** Dropdown pemilihan Media dan Event kini menampilkan nama media, pratinjau foto langsung, dan nama acara yang jelas.

---

## 7. Antrean Persetujuan Owner (`/owner`)

1. Owner membuka antrean persetujuan pada dashboard `/owner`.
2. Tinjau usulan konten (katalog, galeri, promo, testimoni, artikel/area) yang berstatus **Menunggu**.
3. Klik **Setujui** untuk menayangkan ke situs publik, atau **Tolak** disertai catatan perbaikan agar staf dapat merevisi.

---

## 8. Pemecahan Masalah Singkat / Troubleshooting

- **Error "Format PNG tidak didukung":** Konversi gambar ke `.jpg` atau `.webp` lalu seret ulang ke kotak unggahan.
- **Error "Melebihi batas ukuran maksimal":** Kompres gambar hingga di bawah 5 MB (atau 10 MB di Pustaka Media).
- **Perubahan galeri belum muncul di halaman publik:** Pastikan Owner sudah menyetujui usulan album di antrean persetujuan (`/owner`).
