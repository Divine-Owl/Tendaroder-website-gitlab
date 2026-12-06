# Panduan Penyusunan Laporan — Perbandingan Laporan dengan Sistem

**Untuk:** tim penyusun / penulis laporan Kerja Praktek.
**Tanggal:** 8 November 2026 (diperbarui 9 November 2026).
**Repositori:** sistem Tenda Roder (`https://gitlab.com/tenda-roder-indonesia/website`).

Dokumen ini berdiri sendiri: seluruh isi sistem dirangkum di sini, semua kalimat
pengganti sudah siap pakai, dan setiap butir menyebut di bagian mana laporan
harus diubah. **Laporan tidak diubah oleh pihak sistem** — dokumen ini adalah
instruksi bagi penulis laporan.

---

## 0 · Ringkasan

Empat puluh butir dibandingkan antara `Laporan.md` (2.107 baris) dan sistem yang
sudah dibangun.

| Kategori | Jumlah | Tindakan penulis laporan |
|---|---|---|
| ✓ **Tetap** | 23 | Tidak ada. Sudah cocok. |
| ✎ **Ubah teks** | 9 | Ganti kalimat sesuai Bagian 3 (teks pengganti sudah tersedia) |
| + **Tambahkan** | 9 | Salin paragraf di Bagian 4 ke BAB III |
| ✕ **Jangan diklaim** | 2 | Belum ada di sistem — masukkan ke "Saran Pengembangan" |

**Inti pesannya:** sistem yang dibangun **lebih lengkap** daripada yang tertulis
di laporan. Yang perlu dikerjakan adalah menyesuaikan laporan agar sesuai dengan
sistem, bukan sebaliknya.

---

## 1 · Sistem yang dibangun (inventaris)

Bahan mentah untuk menulis. Semua yang disebut di sini bisa dibuktikan di
repositori.

### 1.1 Tiga modul inti
1. **Event Management** — catat, ubah, hapus, cari event; kebutuhan per event;
   status event.
2. **Vendor Management** — data vendor, hubungkan vendor ke kebutuhan event,
   persetujuan kerja sama, portal vendor (konfirmasi ketersediaan + kelola item
   katalog miliknya).
3. **Budgeting Event** — rencana anggaran per event, pencatatan pengeluaran,
   sisa dan persentase otomatis.

### 1.2 Tujuh peran pengguna

| Peran | Hak utama |
|---|---|
| **Guest** | Situs publik, katalog, galeri, kirim pemesanan/konsultasi (tanpa akun) |
| **Client** | Mendaftar sendiri; dasbor pemesanan & ringkasan anggaran miliknya |
| **Staff** | Tiga sub-kelas: Admin Event, Keuangan, Marketing. Izin baca/tulis **per modul**, diatur Manager |
| **Manager** | CRUD operasional penuh; membuat/mencabut akun Staff; menetapkan izin modul; mengelola katalog (kategori + item, setujui/tolak); mengelola testimoni (tambah/ubah/publikasikan/arsipkan); mengubah foto hero |
| **Owner** | Baca-saja seluruh data; menyetujui anggaran, kerja sama vendor, konten; membuat akun Manager & Web Manager; ekspor laporan; audit log; menulis dokumen legal |
| **Web Manager** | Peran teknis: konten situs, media, akun, konfigurasi, cadangan. Data operasional hanya-baca. Maksimal satu akun aktif, wajib 2FA |
| **Vendor** | Akun pemasok, dibuat Manager dari data vendor. Melihat **penugasannya sendiri** di `/vendor`, mengonfirmasi ketersediaan, dan **mengelola item katalog miliknya** |

Guest bukan akun. Vendor **memiliki akun** sejak 2026-11-09; sebelumnya vendor
hanya data. Jawaban vendor (tersedia / tidak bisa) berdampingan dengan
persetujuan staff/Owner, bukan menggantikannya.

Sub-kelas Staff **Vendor sudah dihapus** (keputusan 2026-11-09). Pekerjaan
koordinasi vendor tidak lagi punya label sendiri: Manager cukup memberi izin
modul Vendor kepada akun staff mana pun. Bagian Vendor pada struktur organisasi
di laporan tetap benar — yang berubah hanya penamaan di dalam sistem.

### 1.3 Status yang dikenal sistem

| Entitas | Status |
|---|---|
| Event | `Direncanakan`, `Dalam Persiapan`, `Berlangsung`, `Selesai`, `Ditolak` |
| Pemesanan (Order) | `Diajukan`, `Dikonfirmasi`, `Ditolak`, `Selesai` |
| Anggaran | `Menunggu Persetujuan`, `Disetujui`, `Ditolak` |
| Kerja sama vendor | `Menunggu Persetujuan`, `Disetujui`, `Ditolak` |
| Konten situs | `draf`, `menunggu`, `disetujui`, `ditolak` |
| Vendor | `Aktif`, `Nonaktif` |

### 1.4 Basis data (tabel yang benar-benar ada)

**Inti laporan:** `events`, `vendors`, `kebutuhan_events`, `event_vendors`,
`budget_events`, `pengeluaran`.

**Akun & pengendalian:** `users` (peran, sub-kelas staff, `izin_modul`,
`harus_ganti_password`, 2FA), `audit_logs` (append-only),
`approval_snapshots` (bukti persetujuan yang tidak bisa diubah),
`sessions`.

**Pemesanan:** `orders`, `order_items` (snapshot item saat dipesan).

**Situs publik:** `catalog_items`, `catalog_packages`, `catalog_categories`,
`gallery_albums`, `gallery_album_media`, `media`, `promotions`, `testimonials`,
`konten_situs`, `site_settings`.

**Dokumen & bantuan:** `site_legal_documents` (syarat/privasi/lisensi),
`wiki_articles`, `wiki_article_steps` (pusat bantuan per peran).

### 1.5 Layar publik

`/` beranda · `/catalogue` katalog + paket · `/gallery` galeri album ·
`/about` tentang · `/promotions` promosi · `/testimonials` testimoni ·
`/areas` area layanan (SEO) · `/blog` artikel · `/faq` · `/contact` ·
`/permits`, `/privacy`, `/terms`, `/license` · `/kalkulator` kalkulator tenda ·
`/booking` pemesanan · `/consultation` konsultasi · `/signin`, `/register`.
`/bantuan` pusat bantuan per peran (halaman yang dilindungi login).

### 1.6 Layar internal

`/dashboard` (Staff & Manager) · `/client` · `/owner` · `/admin` —
ditambah `/events`, `/vendors`, `/budgets`, `/inquiries` (kelola pemesanan),
`/reports`, `/owner/approvals`, `/owner/audit`, `/admin/{media|konten|pengguna|
seo|pemeliharaan|audit|site}`, `/manager/{kategori|item|testimoni|hero|legal}`.

### 1.7 Teknologi

Laravel 13 (PHP 8.3+), MySQL/MariaDB, Blade + Tailwind CSS v4, Vite, GD untuk
olah gambar. XAMPP hanya untuk pengembangan lokal. Tidak memakai framework
JavaScript; interaksi memakai JavaScript kecil tanpa dependensi.

### 1.8 Keamanan & pengendalian

- Password di-hash, CSRF pada semua form, pembatasan percobaan login,
  sesi berbasis database.
- Akun baru wajib mengganti password saat login pertama.
- Web Manager memakai 2FA (TOTP) dan batas idle 30 menit.
- **Audit log append-only** dan **snapshot persetujuan**: laporan Owner dibaca
  dari snapshot, bukan dari data yang masih bisa berubah.
- **Mode tinjauan**: Web Manager dapat membuka dasbor Owner/Manager/Client
  dengan data disamarkan (nama → "Event A", nominal → "Rp ••••••"),
  sehingga UI bisa dianalisis tanpa membocorkan data.

### 1.9 Pengujian otomatis

1.215 pengujian otomatis lulus, 4 dilewati (angka berubah seiring penambahan
fitur). Letaknya di `tests/`, mencakup peran, perizinan, alur pemesanan,
anggaran, audit, media, dan tampilan publik.

### 1.10 Media & dua bahasa

- Setiap gambar unggahan disimpan aslinya dan dibuatkan **varian tampilan**
  (hero 1080 px, katalog 720 px, OG 1200 px, lainnya 1080 px; JPEG kualitas 78,
  WebP bila sumbernya transparan). Halaman menampilkan varian; berkas asli tetap
  tersedia lewat tautan "Berkas asli".
- Seluruh situs **dua bahasa** (Indonesia utama, Inggris), dipilih lewat cookie.
- Kalkulator tenda: kepadatan ruang 0,8 / 1,8 / 3,0 m² per tamu (berdiri /
  banquet / booth), tenda modular tumbuh dalam kelipatan bay (Serut 12×12,
  Transparan 10×10).

---

## 2 · Yang sudah sesuai — jangan diubah

Dua puluh tiga butir. Tidak perlu tindakan apa pun.

| # | Butir | Bukti |
|---|---|---|
| 1 | Tiga modul: Event, Vendor, Budgeting | tabel & layar ketiganya ada |
| 2 | Tabel inti hasil normalisasi (Event, Vendor, Kebutuhan, Event_Vendor) | nama tabel & kolom hampir identik |
| 3 | Atribut Event: nama, tanggal, lokasi, deskripsi, status | sesuai |
| 4 | Atribut Vendor: nama, jenis, alamat, kontak, status | sesuai (`Aktif`/`Nonaktif` sama dengan contoh laporan) |
| 5 | Kebutuhan: nama, jumlah, harga | sesuai |
| 6 | Vendor dihubungkan ke event lewat tabel penghubung | sesuai |
| 7 | Anggaran + pengeluaran, sisa dihitung | sesuai |
| 8 | CRUD di ketiga modul | sesuai |
| 9 | Pencarian data event & vendor | sesuai |
| 10 | Layar Login, Dashboard, Event, Vendor, Budgeting, Laporan | sesuai |
| 11 | Alur login → dashboard → modul → keluar | sesuai |
| 12 | Contoh angka Rp10.000.000 / Rp8.500.000 / 85% | dihitung benar oleh sistem |
| 13 | Proses bisnis Event → Kebutuhan → Vendor → Anggaran | sesuai urutan |
| 14 | Vendor bukan pengguna sistem | tidak ada peran vendor |
| 15 | Perubahan vendor saat persiapan | relasi bisa diubah/dihapus |
| 16 | Daftar vendor yang pernah digunakan | ada di detail vendor (lihat Bagian 5, butir D2) |
| 17 | Vendor mana yang dipakai satu event | tab Vendor di detail event |
| 18 | Tanpa payment gateway | sesuai |
| 19 | Tanpa keuangan perusahaan menyeluruh | sesuai |
| 20 | Metode Waterfall | sesuai |
| 21 | Use case, activity, sequence, ERD, flowchart | sudah ada |
| 22 | Normalisasi UNF → 1NF → 2NF | hasil sama dengan migrasi |
| 23 | Pemisahan halaman publik dan admin | sesuai |

---

## 3 · Sembilan teks laporan yang harus diubah

Format setiap butir: **lokasi** → **teks sekarang** → **kenyataan sistem** →
**teks pengganti** (siap salin) → **alasan**.

### 3.1 Login memakai email, bukan username

- **Lokasi:** BAB III — Rancangan Layar Login; Sequence Diagram Login.
- **Sekarang:** "Pengguna memasukkan **username** dan password".
- **Kenyataan:** form login meminta **email** dan password.
- **Teks pengganti:**

> "Pengguna memasukkan **email** dan password pada halaman login. Sistem
> memvalidasi kredensial tersebut; bila sesuai pengguna diarahkan ke dasbor
> sesuai perannya, bila tidak sesuai sistem menampilkan pesan kesalahan."

- **Alasan:** sistem memakai email sebagai identitas akun; menulis "username"
  membuat verifikasi laporan gagal.

### 3.2 Aktor: dari dua menjadi enam peran

- **Lokasi:** BAB III — Use Case Diagram, Sequence Diagram, dan tabel hak akses.
- **Sekarang:** "Admin atau Staff Event" dan "Pimpinan".
- **Kenyataan:** enam peran (lihat Bagian 1.2). Padanannya: **Admin = Manager**,
  **Pimpinan = Owner**.
- **Teks pengganti (tambahkan setelah paragraf aktor):**

> "Sistem mengenali tujuh peran pengguna. Guest adalah pengunjung tanpa akun yang
> dapat melihat situs publik dan mengirim pemesanan. Client adalah pelanggan
> yang mendaftar dan hanya melihat data miliknya. Staff terbagi menjadi empat
> sub-kelas — Admin Event, Keuangan, dan Marketing — dengan izin
> baca/tulis per modul yang diatur oleh Manager. Manager menjalankan operasional
> penuh dan mengelola akun Staff. Owner bertindak sebagai pimpinan: membaca
> seluruh data, menyetujui anggaran dan kerja sama vendor, serta mengelola akun
> Manager. Web Manager adalah peran teknis yang memelihara situs tanpa mengubah
> data operasional. Vendor adalah akun pemasok yang dibuat Manager dari data
> vendor; ia hanya melihat penugasan miliknya sendiri dan mengonfirmasi
> ketersediaan, tanpa akses ke anggaran maupun modul internal."

- **Alasan:** use case dengan dua aktor tidak menggambarkan sistem yang dinilai.

### 3.3 ID record: kode dokumen, bukan kunci basis data

- **Lokasi:** BAB III — tabel contoh data; rancangan layar (kolom "ID Event",
  "ID Vendor").
- **Sekarang:** `E001`, `V001`, `K001`.
- **Kenyataan:** basis data memakai `id` numerik; kolom "ID" di layar menampilkan
  angka itu.
- **Teks pengganti (satu kalimat, di bawah tabel contoh data):**

> "Kode E001/V001 pada tabel di atas adalah penomoran dokumen untuk keperluan
> ilustrasi; pada sistem, setiap record diberi id numerik otomatis oleh basis
> data."

- **Alasan:** pilihan paling murah — tidak perlu mengubah gambar/screenshot yang
  sudah memakai E001.

### 3.4 Status event: satu di laporan, lima di sistem

- **Lokasi:** BAB III — tabel uji coba data event.
- **Sekarang:** hanya "Direncanakan".
- **Kenyataan:** `Direncanakan`, `Dalam Persiapan`, `Berlangsung`, `Selesai`,
  `Ditolak`.
- **Teks pengganti:**

> "Status event yang dikenal sistem ada lima: Direncanakan, Dalam Persiapan,
> Berlangsung, Selesai, dan Ditolak. Setiap perubahan status tercatat pada audit
> log."

- **Alasan:** tabel uji coba sebaiknya memuat status yang benar-benar tersedia.

### 3.5 Pengujian: bukan hanya black-box manual

- **Lokasi:** BAB I (metode pengembangan) dan BAB III (pengujian sistem).
- **Sekarang:** hanya "Black-Box Testing" secara manual.
- **Kenyataan:** tersedia 1.215 pengujian otomatis yang lulus.
- **Teks pengganti (paragraf baru setelah pengujian manual):**

> "Selain pengujian manual dengan metode Black-Box, sistem dilengkapi pengujian
> otomatis. Pengujian ini memeriksa perizinan setiap peran, alur pemesanan,
> perhitungan anggaran dan sisa, penulisan audit log, pengelolaan media, serta
> tampilan halaman publik. Dari 1.219 pengujian yang dijalankan, 1.215 lulus dan
> 4 dilewati."

- **Alasan:** menambah kredibilitas laporan tanpa mengubah sistem.

### 3.6 Teknologi: sebutkan versi dan alat yang sebenarnya

- **Lokasi:** BAB I dan BAB II (perangkat lunak).
- **Sekarang:** "PHP/Laravel dan MySQL" tanpa versi.
- **Kenyataan:** Laravel 13, PHP 8.3+, MySQL/MariaDB, Blade, Tailwind CSS v4,
  Vite, GD.
- **Teks pengganti:**

> "Sistem dibangun dengan Laravel 13 di atas PHP 8.3 atau lebih baru, basis data
> MySQL/MariaDB, antarmuka Blade dengan Tailwind CSS v4, serta Vite untuk
> pengemasan aset. Pengolahan gambar menggunakan pustaka GD. Lingkungan XAMPP
> digunakan hanya pada pengembangan lokal."

- **Alasan:** versi menentukan reproduksibilitas.

### 3.7 Batasan "vendor tidak dibahas mendalam" sudah tidak tepat

- **Lokasi:** Batasan Masalah (dua tempat: daftar batasan pelanggan dan bagian
  sistem).
- **Sekarang:** "Sistem tidak membahas pengelolaan vendor secara mendalam."
- **Kenyataan:** ada alur persetujuan kerja sama vendor, alasan penolakan, dan
  audit.
- **Teks pengganti:**

> "Sistem mengelola data vendor dan persetujuan kerja sama vendor, tetapi belum
> mencakup kontrak, SLA, riwayat harga, maupun evaluasi kinerja vendor."

- **Alasan:** batasan tetap ada, tetapi jujur dan tidak merendahkan sistem.

### 3.8 Vendor bukan aktor pada sequence diagram

- **Lokasi:** BAB III — Sequence Diagram Vendor Management.
- **Sekarang:** "interaksi antara Admin/Staff, sistem, database, dan **vendor**".
- **Kenyataan:** vendor tidak punya akun; mereka data yang dikelola.
- **Teks pengganti:**

> "Sequence diagram menggambarkan interaksi antara Admin/Staff, sistem, dan
> basis data. Vendor tidak memiliki akun; data vendor merupakan objek yang
> dikelola, bukan aktor yang berinteraksi."

### 3.9 Login pertama & 2FA belum ada di alur

- **Lokasi:** BAB III — Sequence Diagram Login; BAB III — Penggunaan Program.
- **Kenyataan:** akun baru wajib mengganti password saat login pertama; Web
  Manager wajib 2FA.
- **Teks pengganti (satu langkah tambahan di sequence):**

> "Setelah kredensial valid, sistem memeriksa status akun. Bila akun masih
> memakai password awal, pengguna diarahkan ke layar ganti password sebelum
> dapat membuka dasbor. Untuk akun Web Manager, sistem meminta kode 2FA sebelum
> dasbor dapat diakses."

---

## 4 · Enam bagian yang harus ditambahkan ke laporan

Sistem sudah punya; laporan belum menuliskannya. Setiap butir memuat paragraf
siap salin.

### 4.1 Matriks peran dan izin (BAB III)

> "Hak akses diatur per peran dan, untuk Staff, per sub-kelas. Setiap sub-kelas
> memiliki izin baca dan tulis yang terpisah untuk modul Event, Vendor,
> Anggaran, Laporan, dan Konten. Izin tersebut ditetapkan oleh Manager pada layar
> Kelola Staff. Manager tidak dapat mengubah akun Owner maupun memberikan izin
> melebihi izinnya sendiri; Owner tidak dapat diubah oleh peran lain."

**Tabel yang bisa disalin:** lihat Bagian 1.2 (enam peran) dan 1.3 (status).

### 4.2 Alur persetujuan, snapshot, dan audit log (BAB III — sub-bab baru)

> "Anggaran, kerja sama vendor, dan konten situs tidak langsung berlaku. Ketiganya
> berstatus Menunggu Persetujuan sampai Owner menyetujui atau menolak. Setiap
> keputusan disertai alasan penolakan bila ditolak.
>
> Setiap persetujuan menghasilkan **snapshot**: salinan angka pada saat
> disetujui. Laporan yang dibaca Owner diambil dari snapshot tersebut, bukan dari
> data yang masih dapat berubah, sehingga Manager tidak dapat mengubah laporan
> yang sudah dilihat Owner.
>
> Seluruh perubahan data tercatat pada **audit log** yang bersifat append-only —
> baris yang sudah ditulis tidak dapat diubah atau dihapus oleh peran mana pun,
> termasuk Web Manager. Audit log mencatat pelaku, aksi, entitas, dan waktu."

### 4.3 Modul kelola pemesanan (BAB III)

> "Pemesanan dari halaman publik masuk ke modul Kelola Pemesanan dengan status
> Diajukan. Manager dapat mengonfirmasi, menolak, atau menandai selesai, serta
> menambahkan catatan internal. Pemesanan yang dikonfirmasi dapat dijadikan
> event, sehingga data pelanggan tidak perlu diketik ulang."

### 4.4 Pustaka media dan kompresi gambar (BAB III — implementasi)

> "Setiap gambar yang diunggah disimpan dalam bentuk asli dan dibuatkan varian
> tampilan agar halaman cepat dimuat: hero 1080 px, katalog 720 px, gambar
> pratinjau 1200 px, dan 1080 px untuk kebutuhan lain. Format keluaran JPEG
> kualitas 78, atau WebP bila gambar sumber memiliki transparansi. Berkas asli
> tetap tersimpan dan dapat diunduh melalui tautan 'Berkas asli'."

### 4.5 Situs publik yang lebih lengkap (BAB III — daftar layar)

> "Selain katalog dan galeri, situs publik memuat halaman promosi, testimoni,
> artikel (blog), area layanan untuk keperluan SEO, FAQ, halaman legal (syarat,
> privasi, izin, lisensi), kalkulator perkiraan tenda, formulir pemesanan, dan
> formulir konsultasi. Seluruh halaman tersedia dalam dua bahasa, Indonesia dan
> Inggris. Halaman legal bersumber dari basis data dan ditulis oleh Owner/Manager;
> pengunjung yang masuk juga mendapat pusat bantuan per peran."

### 4.7 Portal vendor (BAB III)

> "Vendor tidak lagi dihubungi melalui WhatsApp atau telepon. Ketika sebuah event
> membutuhkan vendor, penugasan itu muncul pada portal vendor miliknya. Pada
> halaman `/vendor`, vendor melihat nama event, tanggal, lokasi, dan kebutuhan
> yang ditugaskan kepadanya, lalu menekan Konfirmasi atau Tidak bisa beserta
> alasannya. Jawaban vendor ditampilkan berdampingan dengan persetujuan
> staff/Owner, bukan menggantikannya.
>
> Akun vendor dibuat oleh Manager dari data vendor dengan email, nomor telepon,
> dan password awal; vendor wajib mengganti password pada login pertama. Portal
> hanya menampilkan penugasan milik vendor tersebut — tidak ada anggaran, tidak
> ada vendor lain, dan tidak ada modul internal.
>
> Selain penugasan, vendor **mengelola item katalog miliknya** dari portal yang
> sama (`/vendor/items`): membuat, mengubah, dan menonaktifkan item yang ia
> pasok. Item buatan vendor langsung tayang dan ditinjau kemudian. Katalog
> publik memakai tab kategori, dan setiap kartu menyebut vendor pemiliknya
> (item tanpa vendor adalah milik perusahaan)."

### 4.6 Mode tinjauan untuk Web Manager (BAB III — nilai tambah)

> "Web Manager dapat membuka dasbor Owner, Manager, dan Client dalam mode
> tinjauan. Pada mode ini data disamarkan: nama entitas diganti label netral
> (Event A, Vendor A) dan seluruh nominal diganti tanda masking, sementara
> persentase, jumlah, dan proporsi grafik tetap ditampilkan. Dengan demikian
> antarmuka dapat dievaluasi tanpa membuka data operasional."

### 4.8 Dokumen legal bersumber dari basis data (BAB III — implementasi)

> "Halaman legal — syarat & ketentuan, kebijakan privasi, dan lisensi —
> tidak lagi berupa teks placeholder. Isinya disimpan pada tabel basis data dan
> ditulis oleh Owner atau Manager melalui layar admin. Halaman publik
> menampilkan isi tersebut saat sudah diterbitkan; sebelum itu halaman
> menunjukkan status 'belum diterbitkan'."

### 4.9 Pusat bantuan per peran (BAB III — nilai tambah)

> "Setiap peran memiliki pusat bantuan sendiri (`/bantuan`) yang memuat
> panduan singkat untuk pekerjaan-pekerjaan khas peran itu. Artikel dapat
> disertai tangkapan layar antarmuka asli. Manajer dan Web Manager dapat
> mengelola artikel bantuan."

### 4.10 Kelola testimoni oleh Manager (BAB III)

> "Testimoni pada situs publik dikelola oleh Manager: menambahkan ulasan
> (misalnya dari Google), mengubah, memublikasikan ke situs, menarik kembali,
> atau mengarsipkan. Halaman publik hanya menampilkan testimoni yang telah
> dipublikasikan."

---

## 5 · Dua hal yang **belum ada** di sistem — jangan diklaim

Penting. Bila laporan menyebut dua hal ini sebagai fitur yang sudah jadi,
laporan tidak akan lolos verifikasi.

### 5.1 Harga per vendor
Sistem mencatat harga pada **kebutuhan event**, bukan pada vendor. Relasi vendor
ke event tidak menyimpan nominal. Konsekuensinya: dua vendor dengan penawaran
berbeda untuk kebutuhan yang sama belum punya tempat penyimpanan.
**Cara menyebut di laporan:** masukkan ke "Saran Pengembangan" — "sistem dapat
dikembangkan agar mencatat harga penawaran dari masing-masing vendor pada relasi
vendor–event".

### 5.2 Kolom pemakaian vendor di daftar vendor
Jumlah event tempat vendor dipakai **bisa** dilihat, tetapi harus membuka detail
vendor satu per satu (bagian "Event terkait"). Belum ada kolom ringkas di daftar.
**Cara menyebut:** "daftar vendor yang pernah digunakan tersedia pada halaman
detail vendor".

---

## 6 · Pemetaan model data

| Tabel di laporan | Di sistem | Verdict |
|---|---|---|
| Event (ID_Event, Nama, Tanggal, Lokasi, Deskripsi) | `events` (+ `status_event`) | ✓ cocok; sistem menambah status |
| Vendor (ID_Vendor, Nama, Jenis, Kontak) | `vendors` (+ `alamat`, `status_vendor`) | ✓ cocok; sistem menambah dua kolom |
| Kebutuhan (ID_Kebutuhan, ID_Event, nama, Jumlah, Harga) | `kebutuhan_events` | ✓ cocok |
| Event_Vendor | `event_vendors` (+ status, alasan) | ✓ cocok; sistem menambah persetujuan |
| Budget_Event | `budget_events` (+ kategori, status) | ✓ cocok |
| Pengeluaran | `pengeluaran` | ✓ cocok |
| — | `approval_snapshots`, `audit_logs` | + tambahan sistem (Bagian 4.2) |
| — | `orders`, `order_items` | + tambahan sistem (Bagian 4.3) |
| — | `media`, `konten_situs`, `site_settings`, `catalog_items`, `gallery_albums`, `promotions`, `testimonials`, `users` | + tambahan sistem (situs & akun) |
| — | `catalog_categories`, `site_legal_documents`, `wiki_articles`, `wiki_article_steps` | + tambahan sistem (kategori katalog, dokumen legal, pusat bantuan) |

---

## 7 · Pemetaan layar

| Layar di laporan | Rute sistem | Verdict |
|---|---|---|
| Login | `/signin` | ✓ (email, lihat 3.1) |
| Dashboard | `/dashboard`, `/client`, `/owner`, `/admin` | ✓ empat dasbor per peran |
| Event Management | `/events` | ✓ |
| Tambah/Edit Event | `/events/create`, `/events/{id}/edit` | ✓ |
| Vendor Management | `/vendors` | ✓ |
| Tambah/Edit Vendor | `/vendors/create`, `/vendors/{id}/edit` | ✓ |
| Budgeting Event | `/budgets` | ✓ |
| Tambah/Edit Anggaran | `/budgets/create` | ✓ |
| Pencatatan Pengeluaran | `/budgets/{id}/pengeluaran/create` | ✓ |
| Laporan | `/reports`, `/owner/reports` | ✓ (+ ekspor CSV, cetak) |
| — | `/inquiries` | + Bagian 4.3 |
| — | `/admin/*` | + pengelolaan situs |
| — | `/kalkulator`, `/booking`, `/consultation`, `/faq`, `/areas`, `/blog` | + Bagian 4.5 |
| — | `/license` | + Bagian 4.8 |
| — | `/bantuan` | + Bagian 4.9 |
| — | `/manager/testimonials` | + Bagian 4.10 |
| — | `/manager/categories`, `/manager/items`, `/manager/hero`, `/manager/legal` | + katalog, hero, dokumen legal |

---

## 8 · Angka dan screenshot

- Laporan memakai contoh **Rp10.000.000 / Rp8.500.000 / 85%**.
- Data demo di sistem memakai **Rp80.000.000 / Rp48.000.000 / 60%**.

Keduanya benar — yang satu contoh domain, yang lain data demo — tetapi
screenshot yang diambil dari sistem akan berbeda dari teks laporan.

**Saran:** sebelum mengambil screenshot, masukkan satu event dengan angka contoh
laporan (anggaran Rp10.000.000, pengeluaran Rp8.500.000), lalu ambil gambar dari
event itu. Dengan begitu teks dan gambar konsisten.

---

## 9 · Checklist untuk penulis laporan

- [ ] 3.1 Ganti "username" → "email" (dua tempat).
- [ ] 3.2 Tambahkan paragraf enam peran + padanan Admin/Pimpinan.
- [ ] 3.3 Tambahkan kalimat penjelasan kode E001/V001.
- [ ] 3.4 Tambahkan lima status event.
- [ ] 3.5 Tambahkan paragraf pengujian otomatis (1.215 lulus).
- [ ] 3.6 Perbarui daftar teknologi dengan versi.
- [ ] 3.7 Persempit batasan vendor.
- [ ] 3.8 Hapus vendor dari daftar aktor sequence diagram.
- [ ] 3.9 Tambahkan langkah ganti password awal dan 2FA.
- [ ] 4.1 Matriks peran dan izin.
- [ ] 4.2 Alur persetujuan + snapshot + audit log.
- [ ] 4.3 Modul kelola pemesanan.
- [ ] 4.4 Pustaka media dan kompresi.
- [ ] 4.5 Daftar situs publik yang lengkap (termasuk /license & /bantuan).
- [ ] 4.6 Mode tinjauan Web Manager.
- [ ] 4.7 Portal vendor (konfirmasi ketersediaan + kelola item katalog lewat akun vendor).
- [ ] 4.8 Dokumen legal (syarat/privasi/lisensi) bersumber dari basis data, ditulis Owner/Manager.
- [ ] 4.9 Pusat bantuan per peran.
- [ ] 4.10 Kelola testimoni oleh Manager (tambah/ubah/publikasikan/arsipkan).
- [ ] 5.1 & 5.2 Pindahkan harga-per-vendor dan kolom pemakaian ke "Saran
      Pengembangan" — jangan diklaim sebagai fitur.
- [ ] 8 Samakan angka contoh sebelum screenshot.
- [ ] Periksa ulang: setiap angka di laporan dapat ditunjukkan di sistem.

---

## 10 · Bila butuh bukti saat presentasi

| Yang ditanyakan penguji | Yang ditunjukkan |
|---|---|
| "Mana bukti audit tidak bisa diubah?" | `audit_logs`, dan tidak ada aksi ubah/hapus untuk peran mana pun |
| "Bagaimana laporan Owner terlindungi?" | `approval_snapshots` + halaman laporan Owner |
| "Mana pembatasan hak akses?" | layar Kelola Staff (izin per modul) + 403 saat peran salah mengakses |
| "Mana bukti pengujian?" | `php artisan test` → 1.215 lulus |
| "Mana pemesanan dari pelanggan?" | `/booking` → muncul di `/inquiries` |
| "Mana kompresi gambar?" | berkas varian di folder media + tautan "Berkas asli" |
| "Mana versi dua bahasa?" | tombol ID/EN di header, seluruh halaman berubah |
| "Mana bukti vendor bisa konfirmasi sendiri?" | masuk sebagai akun vendor → `/vendor` → Konfirmasi |
