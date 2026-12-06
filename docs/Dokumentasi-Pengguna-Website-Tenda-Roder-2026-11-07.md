# Dokumentasi Pengguna Website PT Tenda Roder Indonesia

Panduan lengkap peran, autentikasi, dan alur kerja — versi 2026-11-07.

Disiapkan untuk klien PT Tenda Roder Indonesia. Dokumen ini mendampingi aplikasi yang sedang berjalan (lingkungan demo), sehingga setiap perilaku yang dijelaskan mencerminkan sistem yang sebenarnya.

## Daftar Isi

1. Pendahuluan
2. Peran dan Hak Akses
3. Autentikasi dan Keamanan Akun
4. Peta Navigasi
5. Situs Publik
6. Alur Klien (Client)
7. Alur Staff
8. Alur Manager
9. Alur Owner
10. Web Manager
11. Pelaporan dan Audit
12. Akun Demo dan Kredensial
13. FAQ dan Penanganan Masalah
14. Glosarium
15. Lampiran A — Peta Rute per Peran
16. Lampiran B — Data Contoh dan Ringkasan Anggaran
17. Catatan Aksesibilitas dan Responsif
18. Lampiran C — Contoh Copy Bilingual
19. Lampiran D — Spesifikasi Formulir
20. Skenario Terpandu per Peran
21. Lampiran E — Perubahan terhadap Versi Sebelumnya

---

## Bab 1 — Pendahuluan

### 1.1 Tujuan dokumen ini

Dokumen ini adalah panduan pengguna (user manual) untuk situs web PT Tenda Roder Indonesia. Tujuannya menjelaskan cara kerja sistem dari sisi pengguna: siapa saja yang memakai situs ini, hak apa yang dimiliki setiap peran, bagaimana mendaftar dan masuk, halaman apa saja yang tersedia, dan bagaimana setiap peran menjalankan pekerjaannya sehari-hari.

Dokumen ini bukan dokumen teknis. Detail implementasi (kode, struktur basis data, konfigurasi server) dibahas dalam dokumen terpisah, *Arsitektur Sistem*. Fakta bisnis bersumber dari laporan kerja praktik (Report.md) yang menjadi sumber kebenaran proses bisnis perusahaan, dan diperluas sesuai perilaku aplikasi yang telah diimplementasikan.

### 1.2 Tentang PT Tenda Roder Indonesia

PT Tenda Roder Indonesia adalah perusahaan penyedia jasa dan perlengkapan pendukung acara (event support). Perusahaan didirikan pada tahun 2023 dan berkedudukan di Kota Bekasi, Jawa Barat, melayani wilayah Jabodetabek. Layanan utama adalah penyewaan tenda roder beserta perlengkapan pendukung acara: panggung (stage rigging), sound system, dekorasi, pelaminan, perlengkapan pesta, serta perlengkapan event lain untuk acara perusahaan, acara pemerintahan, gathering, pernikahan, bazaar, dan kegiatan keluarga.

Sebelum situs ini ada, informasi layanan dan pemesanan berjalan manual dan tersebar. Situs ini berfungsi sebagai media promosi, katalog, sarana pemesanan, sekaligus alat bantu pengelolaan internal.

### 1.3 Tiga modul utama

Sistem dibangun di atas tiga modul yang saling terhubung:

- **Event Management** — mengelola seluruh data kegiatan: pencatatan event, perencanaan kebutuhan, hingga pemantauan status.
- **Vendor Management** — menyimpan data vendor secara terpusat dan menghubungkan vendor dengan kebutuhan setiap event melalui relasi Event_Vendor. Vendor adalah catatan (record), bukan pengguna sistem — vendor tidak memiliki akun untuk masuk.
- **Budgeting Event** — mencatat rencana anggaran per event, realisasi pengeluaran, sisa dana, dan persentase penggunaan.

Ketiga modul saling bergantung: data event menjadi dasar kebutuhan; kebutuhan menentukan vendor; keduanya menjadi dasar anggaran. Contoh data pengujian: event E001 Seminar Teknologi memiliki anggaran Rp10.000.000 dengan realisasi Rp8.500.000, sehingga tersisa Rp1.500.000 (85% anggaran terpakai).

### 1.4 Ringkasan teknologi

Situs dikembangkan sebagai aplikasi web menggunakan framework Laravel (PHP) dengan basis data MySQL, antarmuka Blade + Tailwind CSS, dan aset dirakit dengan Vite. Autentikasi berbasis sesi di sisi server; kata sandi disimpan sebagai hash. Setiap tindakan penting tercatat dalam log audit yang hanya dapat ditambahkan (append-only), dan setiap persetujuan Owner dibekukan dalam snapshot agar laporan tidak dapat diubah secara diam-diam. Akun Web Manager dilindungi autentikasi dua faktor (2FA) dan sesinya berakhir setelah 30 menit tanpa aktivitas. Situs tidak memiliki pembayaran online; pemesanan menghasilkan inquiry yang ditindaklanjuti oleh tim.

### 1.5 Lingkungan demo

Proyek menyertakan lingkungan demo: aplikasi yang berjalan dengan data contoh dan akun untuk setiap peran — Client, Staff (Admin Event, Keuangan, Vendor, Marketing), Manager, Owner, dan Web Manager. Semua akun masuk melalui halaman `/signin` dengan alamat email dan kata sandi (lihat Bab 12 untuk daftar lengkap). Lingkungan demo juga memperlihatkan mekanisme keamanan: kata sandi awal wajib diganti saat login pertama melalui `/password/awal`, akun Web Manager mewajibkan 2FA, dan tidak ada tautan lupa kata sandi berbasis email — reset hanya dilakukan oleh Web Manager.

---

## Bab 2 — Peran dan Hak Akses

### 2.1 Enam peran pengguna

Sistem mengenali enam peran. Lima peran operasional ditambah satu peran teknis:

| Peran | Ringkasan |
| --- | --- |
| **Guest** | Pengunjung yang belum masuk. Dapat melihat seluruh situs publik dan mendaftar, tetapi tidak dapat memesan tanpa akun. |
| **Client** | Pelanggan yang mendaftar dengan nama, email, telepon, dan kata sandi. Dapat memesan dan berkonsultasi online, dan hanya melihat data miliknya sendiri beserta ringkasan anggaran. |
| **Staff** | Karyawan internal, terbagi menjadi empat sub-kelas (Admin Event, Keuangan, Vendor, Marketing) dengan izin per modul yang diatur oleh Manager. |
| **Manager** | Memegang kendali operasional penuh: membuat dan mencabut akun staff, mengelola event, vendor, dan anggaran, menyetujui anggaran, serta mengusulkan konten. Manager tidak dapat menyentuh akun Owner dan tidak dapat memberi izin di atas levelnya sendiri. |
| **Owner** | Melakukan tinjauan read-only terhadap data operasional, mengelola akun Manager, menyetujui anggaran, kerja sama vendor, dan perubahan konten, serta mengekspor laporan. |
| **Web Manager** | Peran teknis yang merawat platform: konten, media, akun, konfigurasi, dan backup, tanpa wewenang mengubah data operasional, snapshot, atau log audit. |

Pembagian ini memastikan setiap pengguna hanya mengakses data yang sesuai dengan tanggung jawabnya (least privilege).

### 2.2 Sub-kelas Staff

| Sub-kelas | Fokus kerja |
| --- | --- |
| **Admin Event** | Mengelola data event dan kebutuhan event. |
| **Keuangan** | Mengelola anggaran dan pengeluaran. |
| **Vendor** | Mengelola data vendor dan kaitan event-vendor. |
| **Marketing** | Mengelola konten publik (katalog, galeri, promo, testimoni, area layanan, blog) melalui mekanisme usulan perubahan. |

Saat membuat akun staff, Manager memilih sub-kelas dan mengatur sakelar baca/tulis per modul. Dua staff pada sub-kelas yang sama dapat memiliki cakupan akses berbeda sesuai tugasnya. Staff hanya melihat dan menggunakan modul yang dinyalakan Manager; jika modul tidak aktif, menu tidak muncul dan akses ditolak di sisi server. Setiap perubahan izin tercatat di audit log.

### 2.3 Matriks izin per modul

Matriks berikut menunjukkan hak baca/tulis untuk setiap peran pada empat modul operasional, plus hak terkait laporan, pengguna, dan persetujuan.

| Peran | Event | Vendor | Anggaran (Budgeting) | Konten | Laporan | Pengguna | Persetujuan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Guest | — | — | — | Baca (katalog & konten publik) | — | — | — |
| Client | — | — | Baca (ringkasan milik sendiri) | — | — | — | — |
| Staff | Per izin (baca/tulis dari sakelar) | Per izin | Per izin | Per izin (usulan) | Per izin (toggle *laporan*) | — | — |
| Manager | Baca/Tulis | Baca/Tulis | Baca/Tulis (setujui anggaran) | Baca/Tulis (usulan) | Baca/Tulis | Kelola staff | Setujui anggaran |
| Owner | Baca saja | Baca saja | Baca saja | Baca saja | Baca (snapshot) | Kelola Manager & Web Manager | Setujui budget/vendor/konten |
| Web Manager | Baca saja | Baca saja | Baca saja | Baca/Tulis (platform) | Baca | Kelola akun Client/Staff/Manager | — |

Catatan penting:

- **Staff**: untuk setiap modul, sakelar menentukan `read` dan/atau `write`. Hak tulis mengimplikasikan hak baca. Modul yang tidak dinyalakan tidak muncul di menu dan menolak akses.
- **Laporan**: pintu masuk halaman laporan adalah toggle tersendiri bernama *laporan* (bukan baca modul). Manager, Owner, dan Web Manager memegang permukaan laporan melalui perannya.
- **Web Manager**: modul Konten dapat ditulis, tetapi hanya dari dalam panel `/admin` yang juga menuntut peran platform. Manager dan staff Marketing yang memegang tulis konten tetap mendapat 403 di `/admin` (pemisahan *capability* platform).
- **Owner**: read-only terhadap data operasional; perubahan hanya melalui persetujuan dan pengelolaan akun.
- **Web Manager** tidak memiliki wewenang persetujuan bisnis; keputusan anggaran dan kerja sama tetap di tangan Owner (anggaran juga dapat disetujui Manager).

### 2.4 Aturan pemberian izin

1. Buat akun staff dari halaman kelola staff, lalu pilih sub-kelas sebagai dasar izin.
2. Atur sakelar baca/tulis per modul sesuai lingkup tugas, dan jangan memberi izin di atas level Anda sendiri.
3. Simpan pengaturan; setiap pemberian/perubahan izin tercatat di audit log.
4. Jangan mengubah atau mencabut akun Owner, akun Manager lain, atau akun Web Manager — ketiganya berada di luar kewenangan Manager.
5. Tinjau izin staff secara berkala; matikan modul yang tidak lagi dibutuhkan.
6. Nonaktifkan (revoke) akun staff yang tidak lagi bekerja; status nonaktif langsung memutus kemampuannya untuk masuk.

---

## Bab 3 — Autentikasi dan Keamanan Akun

### 3.1 Mendaftar akun (register)

1. Buka halaman `/register` dari situs publik. Isi nama lengkap, email valid dan unik, serta nomor telepon unik.
2. Buat kata sandi minimal 8 karakter dan ketik ulang pada kolom konfirmasi.
3. Pastikan kedua kata sandi cocok; sistem menampilkan pesan kesalahan bila validasi gagal.
4. Klik **Daftar**; akun dibuat otomatis dengan peran Client.
5. Setelah berhasil, Anda langsung masuk dan dialihkan ke halaman tujuan (biasanya halaman booking). Pendaftaran tercatat di audit log.

### 3.2 Masuk (sign-in) dan tombol Tampilkan password

1. Buka halaman `/signin`; masukkan email dan kata sandi.
2. Gunakan tombol **Tampilkan/Hide** untuk melihat teks kata sandi agar pengetikan dapat diperiksa.
3. Klik **Masuk**; sistem memvalidasi kecocokan email/kata sandi serta status aktif akun.
4. Bila berhasil, Anda dialihkan ke dashboard sesuai peran. Bila gagal, muncul pesan generik *"Email atau password salah"* atau *"Akun Anda dinonaktifkan"* — pesan sengaja generik agar sistem tidak membocorkan apakah sebuah email terdaftar.

Percobaan masuk dibatasi: maksimal 10 percobaan per menit per alamat IP (rate limiting). Jika melewati batas, sistem menampilkan pesan *"Terlalu banyak percobaan masuk. Silakan coba lagi nanti."* (bilingual ID/EN).

### 3.3 Keluar (sign-out)

1. Arahkan kursor ke menu akun di bagian atas dashboard setelah masuk.
2. Klik **Keluar** (sign-out).
3. Sistem mengakhiri sesi dan mengembalikan Anda ke `/signin`; keluar tercatat di audit log.

### 3.4 Ganti password awal saat login pertama

Akun yang dibuat oleh Manager/Web Manager (dan akun utama demo) membawa kata sandi awal yang wajib diganti pada login pertama.

1. Setelah masuk pertama kali, sistem mengarahkan Anda ke `/password/awal`.
2. Isi kata sandi baru (minimal 8 karakter) beserta konfirmasinya.
3. Kirim formulir; sistem memperbarui kata sandi dan menandai akun tidak lagi berstatus kata sandi awal, lalu Anda dapat mengakses dashboard.

### 3.5 Reset password oleh Web Manager

Sistem tidak memiliki fitur "lupa password via email". Reset hanya dilakukan oleh Web Manager:

1. Web Manager membuka `/admin/users` dan memilih pengguna.
2. Menggunakan tautan **password** pada baris pengguna (halaman `/admin/users/{id}/password`).
3. Menetapkan kata sandi baru lalu menyimpan.
4. Pengguna diberi tahu kata sandi baru; pada login berikutnya, pengguna wajib menggantinya melalui `/password/awal`.

### 3.6 Mengaktifkan 2FA (enrolment) — khusus Web Manager

Autentikasi dua faktor berbasis TOTP hanya diwajibkan pada akun Web Manager.

1. Pada login pertama akun Web Manager, sistem menampilkan halaman pendaftaran 2FA (`/two-factor/enrol`) dengan QR code dan secret key.
2. Pindai QR code dengan aplikasi authenticator (Google Authenticator, Authy, dsb.), atau masukkan secret key manual.
3. Simpan kode cadangan di tempat aman.
4. Masukkan kode 6 digit dari aplikasi untuk memverifikasi pengaturan; setelah itu enrolmen selesai.
5. Pada setiap login berikutnya, sistem menampilkan halaman verifikasi kode (`/two-factor/challenge`). Sesi baru selesai setelah kode benar.

Catatan: secret 2FA dihasilkan pada saat enrolmen pertama kali, di halaman milik Web Manager sendiri. Tidak ada secret demo tetap yang dicetak di dokumen ini — jika dokumen lama menampilkan nilai secret tertentu, nilai itu adalah data historis dan tidak berlaku lagi. Di produksi, secret tidak boleh dibagikan lewat saluran tidak aman.

### 3.7 Pembatasan percobaan (throttling)

- **Masuk**: 10 percobaan per menit per alamat IP.
- **Verifikasi kode 2FA**: maksimal 5 tebakan per menit per pasangan alamat IP + akun, dengan backstop 20 tebakan per menit per akun (agar pergantian IP tidak dapat meloloskan serangan).
- **Penggantian kata sandi awal**: dibatasi serupa.

Pesan kesalahan dibuat generik. Selain itu: sesi Web Manager berakhir otomatis setelah 30 menit tanpa aktivitas; pencabutan akun langsung memutus semua sesi aktif (status akun diperiksa ulang dari basis data pada setiap permintaan terautentikasi); kata sandi disimpan sebagai hash; semua aksi akun tercatat di audit log yang tidak dapat diubah.

---

## Bab 4 — Peta Navigasi

### 4.1 Menu situs publik

Menu publik melayani Guest dan Client. Navigasi utama: **Beranda, Katalog, Galeri, Tentang, Promo, Testimoni, Area, Blog, Kontak**. Beranda adalah satu halaman scroll vertikal. Footer menyediakan tautan hukum (Syarat & Ketentuan, Privasi, Izin & Lisensi) serta tautan ke Galeri, Area, Blog, Kontak, Konsultasi, dan Pesan.

Tombol **Masuk/Daftar** menghubungkan ke `/signin` dan `/register`. Halaman yang memerlukan akun (Pemesanan dan Konsultasi Online) bersifat gerbang login: Guest melihat layar gerbang, bukan formulir. Sakelar bahasa ID/EN tersedia di seluruh situs, dan menu beradaptasi dengan ukuran layar.

### 4.2 Navigasi internal per peran

| Peran | Halaman utama | Modul yang terlihat setelah masuk |
| --- | --- | --- |
| Client | `/client` (Dashboard Client) | Pemesanan milik sendiri, event milik sendiri, ringkasan anggaran |
| Staff Admin Event | `/dashboard` | Event, kebutuhan event, laporan operasional |
| Staff Keuangan | `/dashboard` | Anggaran, pengeluaran, laporan operasional |
| Staff Vendor | `/dashboard` | Vendor, kaitan event, laporan operasional |
| Staff Marketing | `/dashboard` | Konten publik (usulan), katalog, galeri, blog, area layanan |
| Manager | `/dashboard` | Event, vendor, anggaran, permintaan booking, laporan, kelola staff, usulan konten |
| Owner | `/owner` (Ringkasan Owner) | Persetujuan, laporan snapshot, audit log, kelola Manager & Web Manager |
| Web Manager | `/admin` | Konten, media, pengguna, pengaturan situs, SEO, pemeliharaan, audit sistem |

### 4.3 Pengalihan bahasa dan tema

1. Klik sakelar bahasa di bilah navigasi untuk beralih antara Bahasa Indonesia dan Inggris (`/set-locale/id` atau `/set-locale/en`).
2. Seluruh label, menu, dan pesan ikut berubah; pilihan bahasa disimpan sebagai cookie dan tetap berlaku saat berpindah halaman atau masuk kembali.
3. Gunakan sakelar tema untuk mengganti mode terang/gelap (`/set-theme?theme=dark|light`); preferensi disimpan dan tetap berlaku.

---

## Bab 5 — Situs Publik

### 5.1 Beranda

Beranda adalah halaman arahan utama, terbuka untuk semua pengunjung. Satu halaman scroll vertikal dengan bagian:

1. **Hero** — foto full-bleed, satu baris judul, tombol CTA utama (**Pesan Sekarang**) dan tautan layanan. Di bawah CTA terdapat baris ekspektasi: *"Pemesanan memerlukan akun Client — daftar gratis."* (ID) / *"Booking needs a Client account — free to register."* (EN), sehingga pengunjung tahu sebelum mengklik bahwa pemesanan memerlukan akun Client. Ada juga strip kontak WhatsApp.
2. **Strip promosi** — promo aktif teratas (maksimal tiga), hanya tampil bila ada promo disetujui.
3. **Ringkasan katalog** — tiga item pertama yang disetujui sebagai "spec plate" (foto 4:5, nama, kapasitas, paket beserta harga contoh).
4. **Tentang** — paragraf intro dan tag layanan (Tenda Roder, Sound System, Panggung Rigging, Perlengkapan Event).
5. **Trust band** — menyatakan fakta yang dapat diverifikasi: *"Kami melayani se-Jabodetabek sejak 2023."* — tidak ada logo rekaan atau klaim sosial yang tidak beralasan.
6. **Kemampuan** — empat kolom: Event Management, Vendor Network, Anggaran Transparan, Konsultasi Online.
7. **Testimoni** — satu kutipan per tampilan dengan counter dan tautan prev/next (`?quote=N`).
8. **CTA booking** dan footer.

Konten yang belum disetujui Owner tidak tampil; pada mode demo, data contoh diberi label *"contoh / sample"* dan *"(harga contoh / sample price)"*.

### 5.2 Katalog tenda dan paket

Halaman `/catalogue` menampilkan semua item sewa yang disetujui sebagai grid kartu. Setiap kartu memuat: foto 4:5 (dari pustaka media, disajikan sebagai variant tampilan terkompresi), nama item, kapasitas, status ketersediaan (**Tersedia / Terbatas / Habis**), harga per meter persegi bila tersedia (mis. Rp45.000/m²), dan daftar ukuran paket dengan harga contoh (mis. Tenda Roder 4×6, 6×12, 10×20). Tombol **Pesan** pada setiap kartu membuka formulir booking dan otomatis mencentang item tersebut pada kebutuhan layanan.

Halaman katalog juga memuat bagian **Dekorasi Tenda Roder** (model dan warna kain dekorasi) dan **Sewa Jangka Panjang** (harian, mingguan, bulanan; paket jangka panjang melalui hubungi kami). Harga bersifat contoh; harga final melalui konsultasi. Perubahan item atau paket hanya berlaku setelah disetujui Owner.

### 5.3 Galeri acara

Halaman `/gallery` menampilkan dokumentasi foto/video event yang pernah ditangani. Indeks menyediakan filter berdasarkan jenis acara serta grid album; setiap album menampilkan sampul, nama event, jenis, tanggal, dan jumlah media. Saat dibuka, album menampilkan *event plate*: nama, jenis, tanggal, lokasi, daftar item yang dipasok (diambil otomatis dari data event tercatat untuk event terekam, atau dari keterangan untuk album mandiri), grid media, dan lightbox (CSS `:target`) untuk melihat media berukuran penuh. Media yang belum disetujui berlabel *"contoh"*; album tidak boleh mengklaim event yang tidak tercatat.

### 5.4 Promosi dan testimoni

- **Promosi** (`/promotions`): kartu promo dengan baris potongan (mis. "10%"), judul, periode berlaku, dan status **Aktif / Berakhir**. Tiga promo aktif teratas muncul di strip Beranda; promo yang berakhir tetap terlihat di halaman ini.
- **Testimoni** (`/testimonials`): daftar satu kolom berisi kutipan klien, nama, dan konteks peran penulis (mis. "HRD, perusahaan swasta"). Semua kutipan pada mode demo adalah placeholder berlabel; sistem tidak membolehkan mengklaim testimoni asli sebelum data disediakan.

### 5.5 Blog dan wilayah layanan

- **Blog** (`/blog`): indeks menampilkan satu artikel unggulan di atas dan daftar artikel berbentuk baris dengan filter jenis (Studi Kasus, Panduan, Promo). Halaman artikel menyajikan judul, jenis, tanggal, penulis, gambar utama, dan isi. Studi kasus memuat rekap acara (nama, lokasi, tanggal, item yang dipasok) dan tautan ke album galeri terkait. Artikel hanya tayang setelah disetujui; tidak ada komentar publik.
- **Wilayah layanan** (`/areas`): memetakan area inti Jabodetabek. Setiap area memiliki halaman khusus dengan intro lokal, layanan inti, cakupan kecamatan, FAQ, dan satu CTA WhatsApp. Nomor telepon muncul hanya pada tombol WhatsApp, tidak pernah di judul atau meta.

### 5.6 Halaman informasi

- **Tentang** (`/about`): profil, visi/misi, event dan stakeholder. Pada mode demo, bagian yang belum memiliki data asli berlabel placeholder sampai disetujui Owner.
- **Cara kerja** (`/how`): proses penyewaan dalam empat langkah: daftar akun → ajukan kebutuhan (booking/konsultasi) → konfirmasi paket dan harga oleh tim → pelaksanaan acara.
- **Izin & Lisensi** (`/permits`): legalitas perusahaan (Akta Pendirian, SK Kemenkumham, NIB, NPWP). Nomor ditampilkan sebagai placeholder; dilarang memalsukan status.
- **FAQ** (`/faq`): pertanyaan umum seputar cara memesan, status harga katalog, dan wilayah layanan.
- **Privasi** (`/privacy`): selaras dengan UU PDP; mencakup data yang dikumpulkan, tujuan, penyimpanan, dan hak subjek data.
- **Syarat & Ketentuan** (`/terms`): cakupan layanan, proses pemesanan, pembayaran (di luar lingkup situs), pembatalan, tanggung jawab, dan hukum Indonesia.

### 5.7 Kontak dan gerbang booking/konsultasi

Halaman kontak (`/contact`) menyediakan dua jalur utama: tombol **WhatsApp** (melalui tautan wa.me ke nomor resmi) dan jalur email. Situs tidak menyediakan formulir kirim pesan karena WhatsApp adalah jalur utama komunikasi.

Formulir booking dan konsultasi bersifat *login-gated*:

- Saat Guest yang belum masuk membuka `/booking` atau `/consultation`, sistem menampilkan layar gerbang dengan pesan bilingual: *"Pemesanan tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu."* (EN: *"Booking is for registered Client accounts — sign in, or register first."*) untuk booking, dan padanannya untuk konsultasi. Terdapat tautan **Masuk** dan **Daftar** yang mengembalikan pengunjung ke halaman semula setelah masuk.
- Akun yang sudah masuk tetapi bukan Client (mis. Staff/Manager) melihat pesan *"Formulir pemesanan hanya untuk akun Client."* beserta tautan ke dashboard.

Sistem tidak memiliki pembayaran online; pengiriman formulir menghasilkan inquiry yang ditindaklanjuti staff/manager, dan statusnya dapat dipantau client di dashboard miliknya.

---

## Bab 6 — Alur Klien (Client)

### 6.1 Dashboard klien

Dashboard klien (`/client`) adalah halaman pribadi yang hanya menampilkan data milik client yang sedang masuk (scoping ketat). Halaman memuat sapaan dan email akun, lalu dua bagian:

1. **Pemesanan saya** — semua inquiry milik client (booking dan konsultasi) dengan ID, tanggal diajukan, tanggal/lokasi acara, dan badge status: **Diajukan, Dikonfirmasi, Ditolak, Selesai**. Detail kebutuhan layanan tampil read-only.
2. **Ringkasan anggaran** — untuk setiap event milik client: total anggaran, realisasi, sisa anggaran, dan persentase penggunaan dalam bentuk progress bar.

Tidak ada aksi tulis di halaman ini. Jika belum ada pemesanan, halaman menampilkan empty state dengan CTA menuju halaman booking.

### 6.2 Mengirim permintaan booking

1. Masuk ke akun Client (atau daftar dulu).
2. Buka halaman booking melalui navigasi atau tombol **Pesan** pada katalog.
3. Pilih jenis acara dari dropdown (17 jenis, mis. Pernikahan/Lamaran, Rapat Perusahaan, Bazaar, Lainnya).
4. Isi **tanggal acara** dan **lokasi acara** (wajib).
5. Centang kebutuhan layanan dari daftar paket katalog yang disetujui; setiap item menampilkan nama dan perkiraan total (estimate) dari paket yang dipilih.
6. Tambahkan informasi tambahan (opsional). Email dan telepon terisi otomatis dari akun — formulir tidak menerimanya dari payload.
7. Tinjau isi formulir lalu kirim. Sistem menampilkan toast sukses berisi ID inquiry dan mengalihkan ke dashboard client; inquiry baru berstatus **Diajukan**.

### 6.3 Mengirim permintaan konsultasi

1. Masuk ke akun Client.
2. Buka `/consultation`; isi **topik**, preferensi tanggal/waktu (opsional), dan kebutuhan singkat (opsional).
3. Kirim permintaan; konsultasi tercatat di dashboard sebagai inquiry berjenis Konsultasi.

Konsultasi tidak meminta tanggal/lokasi/isi — ia adalah percakapan, dan mendarat di antrian yang sama dengan booking namun berjenis tersendiri.

### 6.4 Membaca ringkasan anggaran acara

1. Buka dashboard client dan cari bagian **Ringkasan anggaran**.
2. Pilih event dari daftar ringkasan per event milik Anda.
3. Baca empat angka utama: total anggaran, realisasi, sisa anggaran, dan persentase penggunaan; gunakan progress bar untuk melihat proporsi secara visual.

---

## Bab 7 — Alur Staff

### 7.1 Dashboard staff

Dashboard (`/dashboard`) adalah halaman pertama setelah masuk untuk Staff dan Manager. Menampilkan sapaan, peran, dan secara opsional sub-kelas, plus kartu ringkasan per modul yang boleh dibaca akun: jumlah event, jumlah vendor terhubung, total anggaran aktif, dan total pengeluaran tercatat. Isi dashboard menyesuaikan diri dengan izin yang diberikan Manager; modul yang tidak dinyalakan tidak muncul di menu. Terdapat pula antrian tindakan tertunda dan lima event terdekat.

### 7.2 Mengelola event

1. Buka **Event** dari menu utama; daftar menampilkan ID, nama, tanggal, lokasi, status, dan aksi.
2. Klik **Tambah Event**; isi nama event, tanggal, dan lokasi (wajib), plus deskripsi, status awal, dan klien terkait (opsional). Simpan.
3. Klik **Lihat** untuk membuka detail event dengan tab **Kebutuhan**, **Vendor**, dan **Anggaran**.
4. Klik **Edit** untuk mengubah event; simpan perubahan.
5. Klik **Hapus** → layar konfirmasi; sistem menandai event beserta data terkaitnya.

Status event mengikuti alur: Direncanakan → Dalam Persiapan → Berlangsung → Selesai; Ditolak adalah status terminal.

### 7.3 Mengelola kebutuhan event

Kebutuhan event dikelola dari tab **Kebutuhan** pada detail event:

1. Klik **Tambah Kebutuhan**; isi nama kebutuhan, jumlah, dan harga satuan. Simpan.
2. Ubah lewat **Edit**; hapus lewat **Hapus** (menonaktifkan kebutuhan beserta relasi vendor yang menunjuknya).
3. Setiap aksi tercatat di audit log.

### 7.4 Mengelola vendor dan kaitan event

1. Buka **Vendor**; daftar menampilkan ID, nama, jenis layanan, alamat, kontak, status, dan aksi.
2. Klik **Tambah Vendor**; isi nama dan jenis layanan (wajib), plus alamat, kontak, dan status. Simpan.
3. Untuk menghubungkan vendor ke event: buka tab **Vendor** pada detail event, pilih event, kebutuhan, dan vendor pada formulir hubungkan, lalu simpan. Relasi masuk status **Menunggu Persetujuan** sampai Owner menyetujui atau menolaknya.
4. Ubah relasi lewat **Edit**; hapus lewat **Hapus**.

### 7.5 Anggaran dan pengeluaran

1. Buka **Anggaran** (`/budgets`); daftar menampilkan nama event, nama anggaran, kategori biaya, anggaran, realisasi, sisa, status, dan aksi.
2. Staff Admin Event hanya dapat membaca daftar ini; staff Keuangan (dengan izin tulis) dapat menambah anggaran: pilih event, ketik nama anggaran, pilih kategori, masukkan jumlah, tambahkan keterangan, lalu simpan. Anggaran baru masuk status **Menunggu Persetujuan**.
3. Untuk mencatat pengeluaran: buka detail anggaran, klik **Tambah Pengeluaran**, isi tanggal, jumlah, dan keterangan. Sistem menjumlahkan realisasi dan memperbarui sisa serta persentase penggunaan otomatis.
4. Ubah pengeluaran yang keliru lewat **Edit**; hapus lewat **Hapus**.

### 7.6 Mengajukan usulan konten (staff Marketing)

1. Buka `/content`; daftar menampilkan semua usulan (ID, jenis, ringkasan, status).
2. Klik **Buat Usulan**; pilih jenis konten (Katalog, Promo, Testimoni, Galeri Album, Area Layanan, Artikel Blog), isi field sesuai jenis, lampirkan media bila perlu.
3. Simpan; usulan masuk status **Menunggu** dan tidak langsung tayang.
4. Pantau status sampai disetujui/ditolak Owner; usulan yang disetujui diterapkan pada konten publik (untuk jenis yang didukung penerapan otomatis) atau menjadi bahan Web Manager.

### 7.7 Laporan operasional staff

Halaman `/reports` tersedia sesuai izin *laporan*. Terdapat tiga tab laporan inti: **Event**, **Vendor**, dan **Budgeting** (dengan angka terkini per event per kategori: anggaran, realisasi, sisa, persentase, status batas). Laporan bersifat read-only, dapat difilter per status/periode, dan dapat dicetak (print view) atau diekspor CSV.

### 7.8 Sakelar baca/tulis per modul

Manager mengatur akses setiap akun staff melalui sakelar baca/tulis per modul (Event, Vendor, Budgeting, Konten) plus toggle *laporan*. Jika modul tidak dinyalakan, staff tidak melihat menu maupun mencapai halamannya; sistem menampilkan layar akses ditolak dengan opsi kembali ke dashboard. Setiap perubahan sakelar tercatat di audit log.

---

## Bab 8 — Alur Manager

### 8.1 Dashboard manager

Dashboard Manager menampilkan sapaan, ringkasan operasional terkini (jumlah event berjalan, vendor aktif, total anggaran, realisasi), dan sorotan item yang menunggu tindakan: anggaran pending, permintaan booking yang belum ditindaklanjuti, dan usulan konten. Dari dashboard, Manager dapat menavigasi ke Event, Vendor, Budgeting, Inquiries, Laporan, dan Kelola Staff. Dashboard bersifat read-only terhadap angka operasional.

### 8.2 Membuat dan mengubah event

1. Buka modul **Event**; lihat daftar seluruh event beserta statusnya.
2. Klik **Tambah Event**; isi nama, tanggal, lokasi, dan kebutuhan. Simpan.
3. Untuk mengubah event, klik baris event, edit field yang diperlukan, lalu simpan.
4. Kelola vendor pendukung lewat tab vendor di dalam detail event (tautkan vendor, atur keterlibatan, simpan).
5. Untuk menghapus event, buka detail event → **Hapus** → konfirmasi.

### 8.3 Mengelola akun staff

1. Buka **Akun Staff** (`/manager/staff`); lihat daftar akun staff beserta status aktif/nonaktif.
2. Klik **Buat Akun**; isi nama, email, kata sandi awal, dan pilih sub-kelas (Admin Event, Keuangan, Vendor, Marketing).
3. Atur sakelar izin baca/tulis per modul sesuai kebutuhan posisi, lalu simpan akun.
4. Tinjau izin agar tidak melampaui level Manager; sistem mencegah pemberian akses di atas kewenangan Manager dan tidak mengizinkan Manager mengubah akun Owner.
5. Untuk menonaktifkan sementara, gunakan **Cabut** (revoke) sehingga staff tidak dapat masuk; **Aktifkan kembali** untuk memulihkan.

Akun staff yang dibuat Manager wajib mengganti kata sandi awal pada login pertama.

### 8.4 Menyetujui anggaran (approve)

1. Buka daftar anggaran; lihat setiap baris beserta statusnya, termasuk item **Menunggu Persetujuan**.
2. Buka halaman edit anggaran untuk memeriksa rincian sebelum memutuskan.
3. Klik **Setujui**; sistem membekukan snapshot angka saat persetujuan (dan mencatat audit).
4. Untuk menolak, klik **Tolak** dan tulis alasan; alasan ditampilkan kepada staff pengaju.
5. Pastikan tidak ada item yang menggantung tanpa keputusan.

Anggaran juga dapat disetujui Owner melalui pusat persetujuan (lihat Bab 9).

### 8.5 Menindaklanjuti permintaan booking

1. Buka **Permintaan Booking** (`/inquiries`); lihat semua inquiry dari client beserta statusnya.
2. Buka detail; baca data pemesan, jenis event, tanggal, lokasi, dan catatan.
3. Klik **Terima** (confirm) untuk menerima permintaan; **Tolak** dengan alasan jika tidak dapat dipenuhi; **Buat Event** untuk mengubah permintaan menjadi event nyata; **Selesai** untuk menandai selesai.
4. Tambahkan catatan internal lewat **Catatan** (tersimpan sebagai baris `ubah` pada audit order).
5. Pastikan setiap permintaan mendapat status akhir.

### 8.6 Laporan dan ekspor (CSV, cetak)

1. Buka `/reports` untuk melihat laporan Event, Vendor, dan Budgeting berbasis data terkini.
2. Gunakan filter per status/periode.
3. Klik **Cetak** untuk membuka print view (siap dicetak/diunduh PDF); klik **Ekspor CSV** untuk mengunduh CSV.
4. Tinjau usulan laporan/usulan konten yang diajukan staff dan beri keputusan.

---

## Bab 9 — Alur Owner

### 9.1 Ringkasan owner

Ringkasan Owner (`/owner`) adalah dashboard read-only: kartu ringkasan jumlah event, jumlah vendor, total anggaran, total pengeluaran, dan jumlah item yang menunggu persetujuan (anggaran, kerja sama vendor, perubahan konten). Semua angka hanya dapat dibaca; perubahan hanya terjadi lewat persetujuan dan pengelolaan akun. Navigasi menuju **Persetujuan**, **Laporan**, dan **Audit**.

### 9.2 Pusat persetujuan (budget, vendor, konten)

1. Buka **Pusat Persetujuan** (`/owner/approvals`); lihat tiga antrian menunggu: anggaran, kerja sama vendor, dan konten.
2. Pilih tab/filter jenis item.
3. Buka detail untuk memeriksa angka/usulan sebelum memutuskan.
4. Klik **SETUJU** — untuk anggaran dan vendor, sistem membekukan snapshot; untuk konten, perubahan diterapkan pada status publik (disetujui). Semua keputusan tercatat di audit.
5. Klik **TOLAK** dan tulis alasan; alasan dikirimkan kembali kepada pengaju.
6. Pastikan setiap item mendapat keputusan akhir.

### 9.3 Laporan snapshot

Laporan Owner (`/owner/reports`) dibangun dari snapshot persetujuan yang dibekukan, ditambah kolom selisih (variance) bila data berubah setelah persetujuan. Berbeda dengan laporan operasional (data terkini), laporan ini menjamin angka stabil dan tidak dapat diubah siapa pun. Tersedia tiga laporan inti (event, vendor, budgeting) dengan filter status/periode, print view, dan ekspor CSV.

### 9.4 Catatan audit (append-only)

Catatan audit (`/owner/audit`) merekam seluruh aksi penting: buat, ubah, hapus, setujui, tolak, revoke, daftar, masuk, keluar, impor, ekspor, dan backup. Setiap entri menyimpan timestamp, aktor beserta peran, jenis aksi, entitas terdampak, dan nilai sebelum/sesudah. Log bersifat immutable — tidak ada pengguna, termasuk Owner, yang dapat mengubah atau menghapus entri. Owner dapat memfilter berdasarkan aktor, entitas, atau periode. Bersama snapshot persetujuan, ini adalah mekanisme yang memberlakukan janji bahwa Manager tidak dapat mengubah persetujuan secara diam-diam.

### 9.5 Mengelola akun manager dan web manager

1. Buka **Akun Manager** (`/owner/managers`); lihat daftar akun manager beserta statusnya.
2. Klik **Buat Akun**; isi nama, email, dan kata sandi awal untuk manager baru. Manager baru wajib mengganti kata sandi pada login pertama.
3. Cabut/aktifkan kembali akun manager pada daftar; hanya Owner yang dapat melakukan ini.
4. Buka **Akun Web Manager** (`/owner/web-manager`) untuk mengelola satu-satunya akun teknis yang boleh aktif; buat hanya bila belum ada, atau cabut bila tidak lagi diperlukan.
5. Pastikan keputusan persetujuan anggaran dan kerja sama tetap di tangan Owner.

---

## Bab 10 — Web Manager

### 10.1 Dashboard web manager

Dashboard (`/admin`) menampilkan status situs: jumlah usulan konten menunggu, jumlah berkas di pustaka media, akun aktif, dan kondisi sistem. Ada pintasan ke tugas teknis (bersihkan cache, backup, mode pemeliharaan). Dashboard bersifat administratif-teknis — Web Manager tidak melihat data bisnis operasional (anggaran acara, dsb.), karena data itu read-only dan dikelola Manager/Owner.

### 10.2 Moderasi dan pengelolaan konten

1. Buka **Konten** (`/admin/content`); daftar konten situs (area layanan dan artikel blog) beserta statusnya.
2. Buat konten baru (area atau artikel) dengan field termasuk versi Indonesia dan Inggris (judul, ringkasan, isi, meta), gambar hero/OG dari pustaka media, dan label slug.
3. Buka detail untuk melihat riwayat perubahan (`/admin/content/{id}/history`); pulihkan versi lama lewat **Restore** (menulis baris audit baru).
4. Ubah / hapus konten; hapus memerlukan konfirmasi.

Catatan: konten yang ditulis langsung oleh Web Manager bersifat live (disetujui). Usulan dari staff Marketing melewati antrian persetujuan Owner.

### 10.3 Pustaka media

1. Buka **Media** (`/admin/media`); grid menampilkan berkas dengan filter jenis (Gambar/Video/Dokumen), label (contoh/asli), dan folder (Hero, Katalog, Galeri, Promo, OG, Tentang).
2. Unggah media baru melalui formulir unggah (gambar: jpg/jpeg/png/webp); sistem menyimpan berkas di `media/{folder}/{ulid}.{ext}` dan menulis varian tampilan terkompresi.
3. Klik sebuah berkas untuk membuka detail: metadata, pratinjau, riwayat, dan tautan **Berkas asli / Original file** — varian tampilan yang ditampilkan situs adalah versi terkompresi; tautan ini menuju file asli sesuai unggahan.
4. **Ganti berkas** (replace): ganti dengan versi baru tanpa mengubah URL; versi lama disalin ke riwayat.
5. **Hapus** media yang tidak terpakai (soft delete); media yang masih dipakai konten tidak dapat dihapus.

### 10.4 Manajemen pengguna dan reset password

1. Buka **Pengguna** (`/admin/users`); lihat daftar akun Client/Staff/Manager.
2. Buat akun baru (nama, email, peran, kata sandi awal); untuk Staff, atur sub-kelas dan toggle izin modul.
3. Ubah izin staff (sub-kelas + toggle per modul).
4. Reset kata sandi pengguna yang lupa di `/admin/users/{id}/password`; pengguna wajib menggantinya pada login berikutnya.
5. Nonaktifkan (revoke) / aktifkan kembali akun.

Web Manager tidak dapat mengelola akun Owner atau Web Manager lain (ditolak oleh policy).

### 10.5 Pengaturan situs

Halaman pengaturan (`/admin/site`) mengelola identitas dasar: nama situs, tagline, logo, kontak (email, WhatsApp), alamat (struktur per bidang), navigasi (urutan/label menu), bahasa, SEO dasar, tampilan, dan pesan pemeliharaan. Setiap perubahan disimpan dengan tombol Simpan dan tercatat di audit. Data ini bersifat teknis-presentasi.

### 10.6 Pengaturan SEO

Halaman SEO (`/admin/seo`) mencakup:

- **robots.txt** — teks yang dapat diedit; baris `Sitemap:` ditambahkan otomatis bila belum ada.
- **Sitemap** — dihasilkan dari halaman statis dan konten yang disetujui (`/sitemap.xml`).
- **Redirect lama** — peta 301 dari URL situs lama ke halaman baru (CRUD + impor CSV/JSON + ekspor). Middleware global melayani 301 sebelum router.

### 10.7 Pemeliharaan: cache, backup, mode

1. Buka **Pemeliharaan** (`/admin/maintenance`).
2. **Bersihkan cache** — setelah mengganti konten/desain agar pengunjung melihat versi terbaru.
3. **Buat backup** — menghasilkan berkas .sql (dump database) yang dapat diunduh; riwayat backup + pemeriksaan integritas tersedia.
4. **Mode pemeliharaan** — aktifkan saat perubahan besar; pengunjung melihat halaman 503 dengan pesan yang dapat diatur, sedangkan akun masuk tetap dapat mengakses untuk mematikannya.
5. **Ekspor data** (JSON) untuk kebutuhan dukungan.

### 10.8 Audit sistem (read-only)

Halaman `/admin/audit` menyajikan catatan aktivitas sistem (masuk, aksi admin, perubahan pengaturan, media, konten, backup) — read-only, dengan filter waktu/pengguna/jenis. Tidak ada rute POST di bawah `/admin/audit`, sehingga log tidak dapat diubah.

---

## Bab 11 — Pelaporan dan Audit

### 11.1 Laporan operasional (staff dan manager)

Laporan operasional adalah alat kerja harian staff dan Manager. Staff melihat laporan sesuai izin *laporan*; tab Event, Vendor, Budgeting menampilkan data terkini. Manager menerima dan meninjau laporan/usulan; setiap aksi tercatat dengan penulis dan waktu.

### 11.2 Ekspor dan pencetakan

1. Buka modul/laporan yang ingin diekspor; klik tombol ekspor.
2. Pilih **CSV** untuk berkas yang dapat diolah di spreadsheet.
3. Pilih tampilan **cetak** (print view) untuk dokumen rapi (cetak fisik atau simpan PDF via dialog peramban).
4. Periksa periode dan filter sebelum menyimpan.

### 11.3 Catatan audit yang tidak bisa diubah

Log audit mencatat setiap perubahan penting dengan aktor, entitas, jenis aksi, serta nilai sebelum/sesudah. Log bersifat append-only; tidak ada peran (termasuk Manager dan Owner) yang dapat mengedit atau menghapus entri. Ini jaminan utama bahwa Manager tidak bisa mengubah jejak persetujuan anggaran/keputusan kerja sama.

### 11.4 Snapshot persetujuan

Snapshot adalah salinan kondisi data pada saat persetujuan (misalnya saat anggaran disetujui Manager/Owner atau kerja sama vendor disetujui Owner). Snapshot dibuat otomatis di dalam transaksi persetujuan dan disimpan immutable; isinya tidak dapat diubah siapa pun setelah terbentuk. Owner membaca laporan snapshot + variance; snapshot menjadi titik rujukan yang sah untuk membandingkan keadaan saat keputusan dibuat dengan keadaan sekarang.

---

## Bab 12 — Akun Demo dan Kredensial

### 12.1 Daftar akun demo

Akun demo di lingkungan demo (semua kata sandi: `password`; akun utama Owner/Manager/Web Manager wajib mengganti kata sandi pada login pertama):

| Email | Nama | Peran | Password | Catatan |
| --- | --- | --- | --- | --- |
| `owner@tendaroderindonesia.my.id` | Ratna Kusuma | Owner | `password` | Wajib ganti di login pertama |
| `manager@tendaroderindonesia.my.id` | Dedi Pratama | Manager | `password` | Wajib ganti di login pertama |
| `staff.event@tendaroder.test` | Sari Wulandari | Staff Admin Event | `password` | Event baca/tulis; vendor/budgeting baca |
| `staff.keuangan@tendaroder.test` | Bayu Santoso | Staff Keuangan | `password` | Budgeting baca/tulis |
| `staff.vendor@tendaroder.test` | Rina Maharani | Staff Vendor | `password` | Vendor baca/tulis; event baca |
| `staff.marketing@tendaroder.test` | Teguh Pamungkas | Staff Marketing | `password` | Konten baca/tulis |
| `client@tendaroder.test` | Andini Larasati | Client | `password` | — |
| `client2@tendaroder.test` | Bagas Prabowo | Client | `password` | — |
| `developer@tendaroderindonesia.my.id` | Fajar Nugroho | Web Manager | `password` (2FA) | Wajib ganti di login pertama + enrol 2FA |

Catatan historis: pada versi awal demo, email akun utama adalah `owner@tendaroder.test`, `manager@tendaroder.test`, dan `webmanager@tendaroder.test`. Sesuai keputusan pengguna, alamat tersebut dipindahkan ke domain `@tendaroderindonesia.my.id` (dengan migrasi yang mengubah email lama secara otomatis). Akun staff dan client tetap memakai `@tendaroder.test`.

### 12.2 Akun backdoor pengembangan (AIO) — peringatan

Selain daftar di atas, dump basis data deploy berisi satu akun pengembangan tambahan:

| Email | Nama | Peran | Password | Catatan |
| --- | --- | --- | --- | --- |
| `prameswaramulyaputra@gmail.com` | Prames Waramulya Putra | Owner | `prames912` | Flag `is_aio = 1` (dev-only) |

Akun ini adalah akun review "all-in-one" (AIO) milik pengembang: kolom `is_aio` mengizinkan akun (yang perannya Owner) untuk juga melewati permukaan `/dashboard` dan `/admin` yang biasanya digerbangi peran. Ini adalah penyimpangan yang disengaja dan tercatat dari matriks izin untuk keperluan review — **bukan backdoor global** (flag per-akun, nonaktif secara default, dan tidak dapat diisi lewat payload). Akun ini **hanya untuk pengembangan**, tidak boleh dibiarkan aktif di produksi; pedoman deploy secara eksplisit meminta menghapus akun `prames…` (AIO) dan seeder demo sebelum go-live.

### 12.3 Catatan 2FA untuk akun Web Manager demo

Akun Web Manager demo menggunakan 2FA TOTP. Secret dihasilkan pada saat enrolmen pertama kali (login pertama); pindai QR code dengan aplikasi authenticator. Tidak ada secret demo tetap yang dicetak pada dokumen ini. Jika kode tidak cocok, periksa sinkronisasi waktu perangkat dengan jam server.

### 12.4 Peringatan keamanan

- Semua akun dan kata sandi pada tabel di atas hanya untuk demo dan pengujian fitur.
- Kata sandi `password` yang sama dipakai untuk memudahkan evaluasi; **jangan pernah** menggunakan nilai yang sama di produksi.
- Tidak ada fitur "lupa password via email"; reset hanya oleh Web Manager di `/admin/users/{id}/password`.
- Jangan membagikan kredensial demo kepada pihak luar; nonaktifkan atau ubah kata sandi akun demo setelah selesai diuji; jaga kerahasiaan data klien dan data internal.

---

## Bab 13 — FAQ dan Penanganan Masalah

### 13.1 Lupa password

1. Hubungi Web Manager dan minta reset kata sandi.
2. Web Manager melakukan reset di `/admin/users/{id}/password` dan menerbitkan kata sandi baru.
3. Masuk dengan kata sandi baru; ganti dengan kata sandi pribadi pada login pertama (`/password/awal`).
4. Simpan kata sandi baru di tempat aman.

### 13.2 Kehilangan akses 2FA

1. Kabari Web Manager bahwa kode TOTP tidak dapat dihasilkan.
2. Web Manager menonaktifkan/mereset 2FA pada akun Web Manager sesuai prosedur.
3. Masuk kembali dengan kata sandi; enrol ulang 2FA (QR code/secret baru).
4. Pastikan kode 6 digit muncul di aplikasi authenticator sebelum menutup halaman.

### 13.3 Halaman 403 / tidak bisa mengakses modul

- 403 berarti akun tidak memiliki izin untuk halaman/modul tersebut. Penyebab paling umum: toggle modul belum dinyalakan Manager untuk akun staff.
- Hubungi Manager untuk mengaktifkan hak akses (Bab 8.3). Periksa juga apakah Anda masuk dengan akun yang benar — peran berbeda memiliki lingkup berbeda.
- Jika hak sudah aktif tetapi 403 tetap muncul, kemungkinan halaman memang dikhususkan untuk peran lain, atau sedang dalam pemeliharaan.

### 13.4 Halaman data kosong

- Halaman kosong biasanya berarti belum ada data yang diinput; sistem hanya menampilkan data yang tercatat.
- Masukkan data melalui menu terkait (buat event, tambah vendor, dsb.). Untuk laporan, periksa periode dan filter.
- Jika setelah memasukkan data halaman masih kosong, muat ulang halaman atau hubungi Web Manager untuk memeriksa cache.

### 13.5 Menghubungi Web Manager

Web Manager adalah penghubung teknis antara tim dan sistem. Untuk kendala teknis (tidak bisa masuk, laman error, masalah tampilan), hubungi Web Manager melalui saluran internal perusahaan; sertakan langkah yang Anda lakukan, pesan error, dan tangkapan layar. Untuk masalah hak akses atau data, hubungi Manager terlebih dahulu — Web Manager tidak mengelola data bisnis operasional.

### 13.6 Laporan tidak sesuai angka

- Laporan operasional (staff/Manager) memakai **data terkini**, sedangkan laporan Owner memakai **snapshot persetujuan** — kedua angka dapat berbeda bila data berubah setelah persetujuan. Periksa sumber laporan yang Anda baca.
- Untuk Owner, kolom selisih (variance) menampilkan beda antara snapshot dan nilai terkini. Jika selisih besar, telusuri audit log untuk menemukan perubahan yang terjadi setelah persetujuan.

### 13.7 Formulir tidak terkirim / validasi gagal

- Periksa pesan kesalahan di atas formulir; kolom yang salah disorot.
- Untuk booking, pastikan jenis acara, tanggal acara, dan lokasi terisi. Minimal 8 karakter untuk kata sandi.
- Jika Anda mengisi email/telepon, ketahuilah bahwa kedua field itu terisi otomatis dari akun dan tidak dapat diubah dari formulir.
- Jika halaman tidak merespons, periksa koneksi; percobaan kirim dibatasi (10 per menit) — tunggu sebentar bila terkena pembatasan.

### 13.8 Situs dalam mode pemeliharaan

- Saat mode pemeliharaan aktif, pengunjung (tamu) melihat halaman 503 dengan pesan dari Web Manager.
- Akun yang sudah masuk tetap dapat mengakses, sehingga Web Manager dapat mematikan mode dari `/admin/maintenance`.

### 13.9 Perbedaan data "contoh / sample" dan data asli

- Pada mode demo, konten yang masih berupa data contoh diberi label *"contoh / sample"*, *"(harga contoh / sample price)"*, atau *"Contoh — ganti dengan data asli"*.
- Konten yang sudah disetujui Owner tidak diberi label contoh. Jika Anda melihat label contoh pada item yang seharusnya asli, hubungi Web Manager untuk memeriksa status persetujuan/label media.

---

## Bab 14 — Glosarium

| Istilah | Arti |
| --- | --- |
| **Append-only** | Hanya dapat ditambahkan; tidak dapat diubah atau dihapus. Berlaku untuk log audit dan snapshot. |
| **Booking gate** | Layar yang dilihat Guest saat membuka halaman pemesanan/konsultasi; berisi tautan Masuk dan Daftar. |
| **Client** | Peran pelanggan terdaftar; dapat memesan, berkonsultasi, dan melihat data miliknya. |
| **Display variant** | Salinan gambar terkompresi (mis. `{stem}-display.jpg`) yang disajikan situs publik; berkas asli tetap tersimpan. |
| **Event plate** | Kepala album galeri yang menampilkan nama, jenis, tanggal, lokasi, dan daftar item yang dipasok. |
| **Guest** | Pengunjung yang belum masuk. |
| **Inquiry** | Permintaan booking atau konsultasi yang dikirim Client; ditindaklanjuti tim. |
| **Manager** | Peran pengelola operasional penuh; membuat akun staff, menyetujui anggaran, mengelola data operasional. |
| **Owner** | Pemilik; read-only terhadap data operasional; menyetujui anggaran/vendor/konten; mengelola Manager & Web Manager. |
| **Snapshot** | Salinan kondisi data pada saat persetujuan, dibekukan dan tidak dapat diubah. |
| **Staff** | Karyawan internal dengan sub-kelas: Admin Event, Keuangan, Vendor, Marketing. |
| **Web Manager** | Peran teknis perawat platform: konten, media, akun, konfigurasi, backup, SEO. |
| **2FA (TOTP)** | Autentikasi dua faktor berbasis kode 6 digit yang berubah berkala; diwajibkan pada akun Web Manager. |

---

## Bab 15 — Lampiran A: Peta Rute per Peran

### 15.1 Publik (semua pengunjung)

| Rute | Halaman |
| --- | --- |
| `/` | Beranda |
| `/catalogue` | Katalog |
| `/gallery` | Galeri |
| `/gallery/{album}` | Detail album |
| `/promotions` | Promosi |
| `/testimonials` | Testimoni |
| `/about` | Tentang |
| `/contact` | Kontak |
| `/terms`, `/privacy`, `/permits`, `/how`, `/faq` | Halaman informasi |
| `/areas`, `/areas/{slug}` | Area layanan |
| `/blog`, `/blog/{slug}` | Blog |
| `/signin`, `/register` | Masuk / Daftar |
| `/booking`, `/consultation` | Gerbang / formulir (tergantung login) |
| `/set-locale/{locale}`, `/set-theme` | Preferensi bahasa/tema |

### 15.2 Client

| Rute | Halaman |
| --- | --- |
| `/client` | Dashboard Client (pemesanan + ringkasan anggaran) |
| `/booking` | Formulir booking |
| `/consultation` | Formulir konsultasi |

### 15.3 Staff dan Manager

| Rute | Halaman |
| --- | --- |
| `/dashboard` | Dashboard Staff/Manager |
| `/events` (+ create/edit/delete/kebutuhan/vendor) | Manajemen event |
| `/vendors` (+ create/edit/delete) | Manajemen vendor |
| `/budgets` (+ create/edit/pengeluaran) | Manajemen anggaran |
| `/inquiries` | Antrian booking/konsultasi |
| `/content` | Workspace usulan konten |
| `/reports` | Laporan operasional (+ print/CSV) |
| `/manager/staff` | Kelola akun staff (khusus Manager) |

### 15.4 Owner

| Rute | Halaman |
| --- | --- |
| `/owner` | Ringkasan Owner |
| `/owner/approvals` | Pusat persetujuan |
| `/owner/reports` | Laporan snapshot (+ print/CSV) |
| `/owner/audit` | Catatan audit |
| `/owner/managers` | Kelola Manager |
| `/owner/web-manager` | Kelola Web Manager |

### 15.5 Web Manager

| Rute | Halaman |
| --- | --- |
| `/admin` | Dashboard Web Manager |
| `/admin/media` | Pustaka media |
| `/admin/content` | Konten situs (area/artikel) |
| `/admin/site` | Pengaturan situs |
| `/admin/seo` | SEO (robots, sitemap, redirect) |
| `/admin/users` | Manajemen pengguna |
| `/admin/maintenance` | Pemeliharaan (cache, backup, mode) |
| `/admin/audit` | Audit sistem (read-only) |

---

## Bab 16 — Lampiran B: Data Contoh dan Ringkasan Anggaran

Data contoh di lingkungan demo (dari seeder operasional) membantu eksplorasi fitur:

| Event | Status | Klien | Lokasi |
| --- | --- | --- | --- |
| Pernikahan Adit & Sari | Dalam Persiapan | client@tendaroder.test | Bandung |
| Seminar Kewirausahaan SMK | Direncanakan | client2@tendaroder.test | Jakarta |
| Festival UMKM Kota Tangerang | Selesai | client2@tendaroder.test | Tangerang |
| Halal Bihalal PT Maju Bersama | Direncanakan | client@tendaroder.test | Bekasi |

Kebutuhan contoh: tenda roder 6×12, pelaminan & dekorasi, paket konsumsi, sound system utama.

Vendor contoh: PT Roder Utama (Tenda), CV Sinar Audio (Sound System), Dapur Berkah Catering (Konsumsi), Rumah Dekor Pelaminan (Dekorasi). Beberapa relasi event-vendor berstatus Menunggu Persetujuan (mengisi antrian Owner), lainnya Disetujui (dengan snapshot).

Anggaran contoh (event 1): "Penyewaan Tenda & Panggung" Rp15.000.000 dengan realisasi Rp12.000.000; "Konsumsi Tamu" Rp8.000.000 dengan realisasi Rp9.500.000 (melebihi batas); "Dekorasi Pelaminan" Rp5.000.000 menunggu persetujuan. Contoh klasik E001 Seminar Teknologi: anggaran Rp10.000.000, realisasi Rp8.500.000 (85%).

Order contoh: booking terkonfirmasi milik Andini (event Pernikahan Adit & Sari), konsultasi Diajukan milik Bagas, dan booking Ditolak dengan alasan "Tanggal acara sudah lewat."

---

## Bab 17 — Catatan Aksesibilitas dan Responsif

### 17.1 Responsif

- Seluruh halaman mengikuti tata letak responsif untuk lima jenis perangkat (ponsel, tablet, laptop, desktop, layar lebar). Menu publik menyesuaikan diri dengan ukuran layar.
- Grid katalog/galeri dirapikan ulang pada breakpoint; formulir melebar dalam kolom tunggal di layar sempit.

### 17.2 Aksesibilitas dasar

- Target sentuh minimal 44px untuk tautan/tombol utama.
- Status (disetujui/ditolak/menunggu) selalu membawa teks, bukan hanya warna — warna bukan satu-satunya sinyal.
- Lightbox galeri dapat dibuka/ditutup dengan target CSS `:target` (URL berubah) sehingga dapat dinavigasi keyboard, dan menyediakan kontrol tutup/sebelumnya/berikutnya.
- Teks alternatif (`alt_text`) tersedia untuk media; gambar placeholder berlabel.
- Kontras dijaga oleh palet terkunci (tinta/paper); mode gelap tersedia sebagai preferensi.

---

## Bab 18 — Lampiran C: Contoh Copy Bilingual

Copy utama disimpan sebagai pasangan Indonesia/Inggris. Contoh yang dipakai sistem:

| Konteks | Indonesia | Inggris |
| --- | --- | --- |
| Hero — CTA booking | Pemesanan memerlukan akun Client — daftar gratis. | Booking needs a Client account — free to register. |
| Gerbang booking (guest) | Pemesanan tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu. | Booking is for registered Client accounts — sign in, or register first. |
| Gerbang konsultasi (guest) | Konsultasi tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu. | Consultation is for registered Client accounts — sign in, or register first. |
| Gerbang (role non-Client) | Formulir pemesanan hanya untuk akun Client. | The booking form belongs to Client accounts. |
| Trust band | Kami melayani se-Jabodetabek sejak 2023. | Serving the Jabodetabek area since 2023. |
| Tentang | PT Tenda Roder Indonesia adalah perusahaan pendukung acara yang menyediakan tenda roder dan perlengkapan event di Jabodetabek sejak 2023. | PT Tenda Roder Indonesia is an event support company providing Tenda Roder tents and event equipment in the Jabodetabek area since 2023. |
| Katalog — subline | Harga bersifat contoh; harga final melalui konsultasi. | These prices are examples; the final price is set through consultation. |
| Throttle | Terlalu banyak percobaan masuk. Silakan coba lagi nanti. | Too many sign-in attempts. Please try again later. |

---

## Bab 19 — Lampiran D: Spesifikasi Formulir

### 19.1 Daftar akun (`/register`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Nama lengkap | Ya | string |
| Email | Ya | valid, unik |
| Telepon | Ya | unik |
| Kata sandi | Ya | minimal 8 karakter |
| Konfirmasi kata sandi | Ya | harus cocok |

### 19.2 Booking (`/booking`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Jenis acara | Ya | dropdown 17 jenis |
| Tanggal acara | Ya | tanggal valid |
| Lokasi acara | Ya | string |
| Kebutuhan layanan | Tidak | checklist paket katalog (opsional) |
| Informasi tambahan | Tidak | teks opsional |
| Email / Telepon | (terisi otomatis) | tidak dapat diubah dari formulir |

### 19.3 Konsultasi (`/consultation`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Topik | Ya | string |
| Preferensi tanggal/waktu | Tidak | string |
| Kebutuhan singkat | Tidak | teks opsional |

### 19.4 Event (`/events/create`, `/events/{event}/edit`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Nama event | Ya | string |
| Tanggal event | Ya | tanggal valid |
| Lokasi | Ya | string |
| Deskripsi | Tidak | teks |
| Status awal | Tidak | pilihan status (transisi valid) |
| Klien terkait | Tidak | pilih Client |

### 19.5 Kebutuhan (`/events/{event}/kebutuhan`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Nama kebutuhan | Ya | string |
| Jumlah | Ya | bilangan bulat positif |
| Harga satuan | Ya | rupiah (bilangan bulat positif) |

### 19.6 Vendor (`/vendors/create`, `/vendors/{vendor}/edit`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Nama vendor | Ya | string |
| Jenis layanan | Ya | string |
| Alamat | Tidak | teks |
| Kontak | Tidak | string |
| Status | Tidak | Aktif/Nonaktif |

### 19.7 Anggaran (`/budgets/create`, `/budgets/{budget}/edit`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Event | Ya | pilih event |
| Nama anggaran | Ya | string |
| Kategori biaya | Ya | string |
| Jumlah anggaran | Ya | rupiah (bilangan bulat positif) |
| Keterangan | Tidak | teks |

### 19.8 Pengeluaran (`/budgets/{budget}/pengeluaran`)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Tanggal pengeluaran | Ya | tanggal valid |
| Jumlah | Ya | rupiah (bilangan bulat positif) |
| Keterangan | Tidak | teks |

### 19.9 Akun staff (Manager) dan akun pengguna (Web Manager)

| Field | Wajib | Ketentuan |
| --- | --- | --- |
| Nama | Ya | string |
| Email | Ya | valid, unik |
| Telepon | Ya | unik |
| Kata sandi awal | Ya | minimal 8 karakter |
| Peran / sub-kelas | Ya | peran; sub-kelas untuk Staff |
| Izin per modul | Tidak | toggle read/write per modul |

---

## Bab 20 — Skenario Terpandu per Peran

### 20.1 Skenario Guest

1. Buka beranda; jelajahi katalog, galeri, blog, area layanan, dan halaman info.
2. Klik **Pesan Sekarang** — muncul layar gerbang booking, bukan formulir. Klik **Daftar** untuk membuat akun Client.
3. Setelah daftar, Anda masuk otomatis dan diarahkan ke halaman booking.

### 20.2 Skenario Client

1. Masuk sebagai `client@tendaroder.test` / `password`.
2. Dashboard `/client` menampilkan sapaan, pemesanan, dan ringkasan anggaran per event.
3. Buka `/booking`; pilih jenis acara, tanggal, lokasi, centang kebutuhan, kirim. Toast sukses menampilkan ID; pada dashboard, inquiry baru berstatus **Diajukan**.
4. Buka `/consultation`; isi topik; kirim. Inquiry konsultasi tampil di antrian yang sama.

### 20.3 Skenario Staff Admin Event

1. Masuk sebagai `staff.event@tendaroder.test` / `password`.
2. Dashboard menampilkan kartu event, kebutuhan, anggaran (baca), dan laporan.
3. Buka `/events`; buat event baru; tambah kebutuhan; hubungkan vendor (relasi menunggu persetujuan).
4. Buka `/reports`; filter; cetak atau unduh CSV.

### 20.4 Skenario Staff Keuangan

1. Masuk sebagai `staff.keuangan@tendaroder.test` / `password`.
2. Dashboard menampilkan ringkasan anggaran/pengeluaran.
3. Buka `/budgets`; tambah anggaran (status Menunggu Persetujuan); buka detail; catat pengeluaran; amati sisa dan persentase berubah otomatis.
4. Coba buka `/events` — akses ditolak (403), karena modul Event tidak dinyalakan.

### 20.5 Skenario Staff Vendor

1. Masuk sebagai `staff.vendor@tendaroder.test` / `password`.
2. Buka `/vendors`; tambah vendor; buka detail event → tab Vendor → hubungkan vendor ke kebutuhan.
3. Pantau status relasi (menunggu → disetujui/ditolak setelah keputusan Owner).

### 20.6 Skenario Staff Marketing

1. Masuk sebagai `staff.marketing@tendaroder.test` / `password`.
2. Buka `/content`; buat usulan (mis. area layanan baru atau artikel). Usulan berstatus **Menunggu**.
3. Setelah Owner menyetujui, konten tayang di situs publik (untuk jenis yang didukung); pantau status pada daftar usulan.

### 20.7 Skenario Manager

1. Masuk sebagai `manager@tendaroderindonesia.my.id` / `password` (ganti kata sandi awal).
2. `/dashboard` menampilkan antrian: anggaran pending, inquiry, usulan konten.
3. Buka `/manager/staff`; buat akun staff baru dengan sub-kelas dan toggle izin.
4. Buka `/inquiries`; tinjau; confirm/reject/buat event.
5. Buka `/budgets`; setujui baris anggaran pending (snapshot terbentuk).

### 20.8 Skenario Owner

1. Masuk sebagai `owner@tendaroderindonesia.my.id` / `password` (ganti kata sandi awal).
2. `/owner` menampilkan kartu dan antrian menunggu.
3. Buka `/owner/approvals`; setujui/tolak anggaran, relasi vendor, dan konten.
4. Buka `/owner/reports`; baca laporan snapshot + variance; cetak/unduh.
5. Buka `/owner/audit`; filter jejak menurut aktor/entitas/periode.

### 20.9 Skenario Web Manager

1. Masuk sebagai `developer@tendaroderindonesia.my.id` / `password` (ganti kata sandi awal; enrol 2FA).
2. `/admin` menampilkan status situs.
3. Unggah media di `/admin/media`; edit konten di `/admin/content`; perbarui pengaturan di `/admin/site`; kelola SEO di `/admin/seo`.
4. Bersihkan cache atau buat backup di `/admin/maintenance`; periksa `/admin/audit`.

---

## Bab 21 — Lampiran E: Perubahan terhadap Versi Sebelumnya

Panduan ini memperbarui dokumen lama (`docs/Dokumentasi-Website-Tenda-Roder.pdf`, versi 1.0, 2026-11-04). Perubahan paling penting terhadap perilaku yang didokumentasikan:

| Topik | Dokumen lama | Perilaku saat ini (2026-11-07) |
| --- | --- | --- |
| Email akun utama demo | `owner@tendaroder.test`, `manager@tendaroder.test`, `webmanager@tendaroder.test` | `owner@tendaroderindonesia.my.id`, `manager@tendaroderindonesia.my.id`, `developer@tendaroderindonesia.my.id` (Web Manager) — staff/client tetap `@tendaroder.test` |
| Kata sandi awal akun utama | langsung bisa dipakai | wajib diganti di login pertama (`harus_ganti_password`) |
| Secret 2FA demo | nilai tetap tercetak (mis. `RFGZH6MFD65XFUZDQ4WKLNQEOKWXUSE4`) | secret dihasilkan saat enrolmen pertama; tidak ada secret tetap — nilai lama historis, tidak berlaku |
| Tier katalog | Basic / Standard / Premium | ukuran sebagai tier (mis. 4×6, 6×12, 10×20) + `harga_m2` |
| Gerbang booking/konsultasi | "harus masuk" | pesan eksplisit: *"Pemesanan tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu."* (+ EN) |
| Hero | tanpa baris ekspektasi | baris ekspektasi di bawah CTA: *"Pemesanan memerlukan akun Client — daftar gratis."* |
| Trust band | placeholder | fakta nyata: *"Kami melayani se-Jabodetabek sejak 2023."* |
| Gambar situs publik | original besar | varian tampilan terkompresi (`{stem}-display.{ext}`); detail media menyediakan tautan **Berkas asli / Original file** |
| Akun backdoor dev | tidak didokumentasikan | didokumentasikan dan diberi peringatan: `prameswaramulyaputra@gmail.com` / `prames912` (Owner, `is_aio=1`, dev-only) |

---

## Bab 22 — Lampiran F: Status dan Empty State

### 22.1 Alur status event

| Status | Dapat berpindah ke |
| --- | --- |
| Direncanakan | Dalam Persiapan, Ditolak |
| Dalam Persiapan | Berlangsung, Ditolak |
| Berlangsung | Selesai |
| Selesai / Ditolak | (terminal — tidak ada transisi) |

### 22.2 Status order (inquiry)

| Status | Arti | Aksi sistem |
| --- | --- | --- |
| Diajukan | baru dikirim Client | menunggu keputusan |
| Dikonfirmasi | diterima tim | dapat diubah menjadi event |
| Ditolak | ditolak dengan alasan | alasan dikirimkan |
| Selesai | ditandai selesai | terminal |

### 22.3 Status approval

- **Anggaran**: Menunggu Persetujuan → Disetujui / Ditolak (keputusan Manager atau Owner; snapshot saat setujui).
- **Relasi vendor**: Menunggu Persetujuan → Disetujui / Ditolak (keputusan Owner).
- **Konten (usulan)**: Menunggu → Disetujui / Ditolak (keputusan Owner); konten Web Manager ditulis langsung sebagai disetujui.

### 22.4 Empty state per halaman

| Halaman | Saat kosong |
| --- | --- |
| Beranda — promo | strip promo tidak ditampilkan |
| Beranda — katalog | pesan "Belum ada item yang tayang." |
| Katalog | pesan kosong bila belum ada item disetujui |
| Galeri | "Belum ada dokumentasi yang tayang." + CTA Hubungi kami |
| Blog | "Belum ada artikel yang tayang." + CTA Lihat galeri |
| Area | "Belum ada area yang tayang." |
| Promosi | "Belum ada promo aktif." |
| Testimoni | "Belum ada testimoni." |
| Dashboard client | empty state dengan CTA menuju booking |
| Antrian/daftar internal | daftar kosong sampai data dimasukkan |
