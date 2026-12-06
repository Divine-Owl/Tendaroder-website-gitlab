# Arsitektur Sistem Website PT Tenda Roder Indonesia

Dokumen arsitektur — versi 2026-11-07, mencerminkan implementasi terkini pada cabang `main` (head `d508a94`).

## Daftar Isi

1. Ringkasan dan Tujuan Arsitektur
2. Tumpukan Teknologi
3. Struktur Repositori
4. Model Data
5. Model Izin dan Peran
6. Situs Publik: Routing, Lokal, dan Gerbang
7. Pipa Media dan Varian Tampilan
8. Alur Pemesanan
9. Pelaporan dan Audit
10. Deployment: Bundle cPanel Merged-Root
11. Build dan Pengujian
12. Catatan Keamanan
13. Pipeline Middleware dan Urutan Eksekusi
14. Kamus Data Terperinci
15. Perbedaan Spesifikasi vs Implementasi
16. Inventaris Pengujian dan Perintah Konsol
17. Variabel Lingkungan
18. Integrasi CI dan Toolchain
19. Inventaris Controller
20. Kamus Data Tambahan
21. Alur Persetujuan Terperinci
22. Tabel Pembatasan (Rate Limiting)
23. Peta File Kunci
24. Inventaris Rute Lengkap
25. Diagram Arsitektur Lapisan
26. Diagram Deployment cPanel
27. ERD Ringkas
28. Alur Hidup Permintaan
29. Indeks File Kunci
30. Glosarium
31. Studi Kasus Berjalan: Seminar Teknologi
32. Prinsip Desain
33. Panduan Menjalankan Lokal
34. FAQ Teknis Siswa

---

## 1. Ringkasan dan Tujuan Arsitektur

Situs PT Tenda Roder Indonesia adalah aplikasi web modular dengan satu tujuan: menyatukan tiga proses bisnis inti — Event Management, Vendor Management, dan Budgeting Event — ke dalam satu platform yang melayani publik (katalog, galeri, booking, konsultasi) sekaligus menjadi alat kerja internal (staff, manager, owner) dan platform teknis (web manager).

Prinsip arsitektur yang dianut:

- **Satu sumber kebenaran domain** — fakta bisnis bersumber dari `Report.md`; `concept/` berisi spesifikasi; kode adalah kebenaran implementasi terkini.
- **Peran dan izin terkunci** — matriks izin diberlakukan di sisi server pada setiap permintaan (policy + gate + middleware), bukan hanya dengan menyembunyikan menu.
- **Auditability penuh** — semua aksi penting tercatat dalam log audit append-only; semua persetujuan dibekukan dalam snapshot immutable.
- **Pemisahan data bisnis vs platform** — Web Manager mengelola platform (konten, media, akun, konfigurasi) tetapi tidak menulis data operasional; Owner read-only terhadap data operasional.
- **Tanpa pembayaran online** — booking menghasilkan inquiry (order) yang ditindaklanjuti tim; harga katalog bersifat contoh.

Arsitektur diimplementasikan sebagai aplikasi Laravel monolitik (satu aplikasi, banyak peran) dengan basis data MySQL/MariaDB, sesi berbasis database (tanpa Redis), dan media lokal yang dilayani lewat rute Laravel (bukan symlink storage).

## 2. Tumpukan Teknologi

| Lapisan | Teknologi | Keterangan |
| --- | --- | --- |
| Backend framework | **Laravel 13** (composer: `laravel/framework ^13.17`; terpasang v13.38.0) | PHP skeleton modern; routing, Eloquent, migration, testing, Blade |
| Bahasa | **PHP ≥ 8.3** (mesin dev: PHP 8.5.12) | Konstrain composer `^8.3`; deploy cPanel memilih PHP 8.3+ |
| Template | **Blade + Tailwind CSS** | Semua view Blade; Tailwind dirakit Vite; palet "Warm Sand" terkunci |
| Aset frontend | **Vite** (`vite.config.js`) | Build `npm run build` → `public/build/` |
| Basis data | **MySQL / MariaDB** | Koneksi default `mysql`; sesi/cache/queue berbasis database |
| Image processing | **GD** (PHP ext) | `DisplayVariant` memakai `imagecreatefromstring`/`imagejpeg`/`imagewebp` |
| 2FA | **pragmarx/google2fa** + bacon/bacon-qr-code | TOTP untuk akun Web Manager |
| Formatting & lint | **Laravel Pint** (PHP-CS-Fixer) | `vendor/bin/pint` |
| Testing | **PHPUnit 12** | 1030 pass / 4 skipped (2026-11-07) |
| Deploy | Bundle cPanel **merged-root tanpa shell** | `deploy/cpanel-root/`; `install.php` one-shot |

#### Contoh kode — `composer.json` (blok `require`)

```json
// composer.json
    "require": {
        "php": "^8.3",
        "bacon/bacon-qr-code": "^3.1",
        "laravel/framework": "^13.17",
        "laravel/tinker": "^3.0",
        "pragmarx/google2fa": "^9.1",
        "symfony/polyfill-iconv": "^1.43"
    },
```

Catatan: spesifikasi awal menyebut "Laravel 12"; repositori saat ini memakai Laravel 13 (v13.38.0). Dokumen ini mengikuti kode.

## 3. Struktur Repositori

```
Tendaroder/
├── Report.md                  # sumber kebenaran bisnis (laporan kerja praktik)
├── PRODUCT.md, Pamphlet.md, README.md
├── concept/                   # spesifikasi konsep (13 dokumen + pages/)
├── app/
│   ├── Audit/                 # AuditLogger, AuditLogBuilder
│   ├── Approvals/             # ApprovalSnapshotRecorder
│   ├── Budget/                # BudgetSummary (satu rumah aritmetika anggaran)
│   ├── Console/Commands/      # CreateOwnerCommand, DisplayVariantsCommand
│   ├── Content/               # ContentType map, ContentList
│   ├── Enums/                 # Role, Module, StaffSubclass, status, dll.
│   ├── Http/Controllers/      # Auth, Public, Client, Dashboard, Event, Vendor,
│   │                          #   Budget, Order, Content, Manager, Owner,
│   │                          #   Reports, WebManager, Locale, Theme
│   ├── Http/Middleware/       # Locale, SecurityHeaders, akses akun, idle dll.
│   ├── Http/Requests/         # validasi per aksi
│   ├── Models/                # Eloquent models (+ Concerns/GovernedContent)
│   ├── Policies/              # UserPolicy (guard per peran)
│   ├── Services/              # TwoFactorService, SessionTerminator
│   ├── Support/               # DisplayVariant, Rupiah, Tanggal, Sitemap,
│   │                          #   RedirectMap, DataExporter, BackupDumper, dll.
│   └── Providers/
├── routes/web.php             # seluruh rute web (terkomentar ekstensif)
├── database/
│   ├── migrations/            # 28+ migrasi (0001…2026_11_06)
│   ├── seeders/               # DemoSeeder (legacy), DemoOperationalSeeder,
│   │                          #   DemoPublicSeeder, DatabaseSeeder
│   ├── factories/
│   └── dumps/                 # sql.zip, database-backup.zip
├── resources/views/           # Blade views (public/, client/, staff/, web-manager/, …)
├── lang/{id,en}/              # string validasi/lokal
├── public/                    # index.php, aset build, img/, favicon
├── deploy/                    # bundle cPanel merged-root, install.php, docs
├── scripts/build-cpanel-bundle.sh
├── tests/                     # PHPUnit Feature/Unit
└── .env.example               # template produksi (tanpa secret)
```

## 4. Model Data

### 4.1 Daftar migrasi dan tabel

| # | Migrasi | Tabel | Isi utama |
| --- | --- | --- | --- |
| 0001 | `0001_01_01_000000_create_users_table` | `users`, `password_reset_tokens`, `sessions` | akun, peran, status, sub-kelas, izin modul |
| 0002 | `0001_01_01_000001_create_cache_table` | `cache`, `cache_locks` | cache database |
| 0003 | `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` | antrian database |
| 0004 | `0001_01_01_000003_create_audit_logs_table` | `audit_logs` | log audit append-only |
| 0005 | `0001_01_01_000004_add_two_factor_columns_to_users_table` | `users` (+) | `two_factor_secret` (terenkripsi), `two_factor_confirmed_at` |
| 0006 | `0001_01_01_000005_create_events_table` | `events` | event operasional |
| 0007 | `0001_01_01_000006_create_kebutuhan_events_table` | `kebutuhan_events` | kebutuhan per event |
| 0008 | `0001_01_01_000007_create_vendors_table` | `vendors` | vendor |
| 0009 | `0001_01_01_000008_create_event_vendors_table` | `event_vendors` | relasi event-vendor (3 status) |
| 0010 | `0001_01_01_000009_create_budget_events_table` | `budget_events` | baris anggaran |
| 0011 | `0001_01_01_000010_create_pengeluaran_table` | `pengeluaran` | pengeluaran |
| 0012 | `0001_01_01_000011_create_approval_snapshots_table` | `approval_snapshots` | snapshot persetujuan immutable |
| 0013 | `0001_01_01_000012_create_media_table` | `media` | pustaka media |
| 0014 | `0001_01_01_000013_create_konten_situs_table` | `konten_situs` | area layanan & artikel blog (bilingual) |
| 0015 | `0001_01_01_000014_create_site_settings_table` | `site_settings` | kunci/nilai konfigurasi |
| 0016 | `0001_01_01_000015_create_catalog_items_table` | `catalog_items` | item katalog (governed) |
| 0017 | `0001_01_01_000016_create_catalog_packages_table` | `catalog_packages` | ukuran paket |
| 0018 | `0001_01_01_000017_create_gallery_albums_table` | `gallery_albums` | album galeri (governed) |
| 0019 | `0001_01_01_000018_create_gallery_album_media_table` | `gallery_album_media` | join album-media |
| 0020 | `0001_01_01_000019_add_harus_ganti_password_to_users_table` | `users` (+) | `harus_ganti_password` |
| 0021 | `0001_01_01_000020_create_promotions_table` | `promotions` | promo (governed) |
| 0022 | `0001_01_01_000021_create_testimonials_table` | `testimonials` | testimoni (governed) |
| 0023 | `0001_01_01_000022_create_orders_table` | `orders` | inquiry booking/konsultasi |
| 0024 | `0001_01_01_000023_create_order_items_table` | `order_items` | baris order |
| 0025 | `2026_11_03_000000_add_is_aio_to_users_table` | `users` (+) | `is_aio` (flag dev review) |
| 0026 | `2026_11_05_000001_change_catalog_packages_tier_to_string` | `catalog_packages`, `order_items` | tier → string (ukuran sebagai tier) |
| 0027 | `2026_11_05_000002_add_harga_m2_to_catalog_items` | `catalog_items` (+) | `harga_m2` (rupiah/m²) |
| 0028 | `2026_11_06_000001_add_og_folder_to_media` | `media` (+) | folder `og` (gambar share OG) |

#### Contoh kode — migrasi `order_items` dan model `Media`

File `database/migrations/0001_01_01_000023_create_order_items_table.php` (baris order membekukan nama/tier/harga contoh yang dilihat client):

```php
// database/migrations/0001_01_01_000023_create_order_items_table.php
    public function up(): void
    {
        // spec schema — concept/pages/booking.md:20-23
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            // The line belongs to its order.
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // The checked line's package, when it is still there.
            $table->foreignId('catalog_package_id')->nullable()->constrained('catalog_packages')->nullOnDelete();
            // The snapshot of the item's name at submission: the line shows
            // what the Client saw, not what the catalogue says today.
            $table->string('nama_item');
            $table->enum('tier', ['Basic', 'Standard', 'Premium'])->nullable();
            // The snapshot of the example price the Client saw — a whole
            // rupiah amount.
            $table->unsignedBigInteger('harga_contoh')->nullable();
            // The queue sets the real quantity when it creates the event.
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->timestamps();
        });
    }
```

`app/Models/Media.php` — fillable (`#[Fillable]`) dan casts:

```php
// app/Models/Media.php
#[Fillable([
    'nama',
    'path',
    'disk',
    'mime_type',
    'ekstensi',
    'ukuran',
    'jenis',
    'folder',
    'alt_text',
    'label_contoh',
    'lebar',
    'tinggi',
    'diunggah_oleh',
])]
...
    protected function casts(): array
    {
        return [
            'jenis' => MediaKind::class,
            'folder' => MediaFolder::class,
            'ukuran' => 'integer',
            'label_contoh' => 'boolean',
            'lebar' => 'integer',
            'tinggi' => 'integer',
            'diunggah_oleh' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }
```

### 4.2 Model domain (dari Report.md) dan kolom kunci

- **Event** (`events`): `id`, `nama_event`, `tanggal_event` (index), `lokasi`, `deskripsi`, `status_event` (Direncanakan/Dalam Persiapan/Berlangsung/Selesai/Ditolak), `client_id` (nullable, FK users nullOnDelete), softDeletes. Relasi: hasMany `kebutuhan_events`, hasMany `budget_events`, belongsTo client.
- **Kebutuhan_Event** (`kebutuhan_events`): `id`, `event_id` (FK cascade), `nama_kebutuhan`, `jumlah` (unsigned int), `harga` (unsigned bigint, rupiah), softDeletes.
- **Vendor** (`vendors`): `id`, `nama_vendor`, `jenis_vendor`, `alamat`, `kontak`, `status_vendor` (Aktif/Nonaktif), softDeletes.
- **Event_Vendor** (`event_vendors`): `id`, `event_id`, `vendor_id`, `kebutuhan_event_id` (tiga FK restrict), `status_vendor` (Menunggu Persetujuan/Disetujui/Ditolak), `alasan_penolakan`, softDeletes. Relasi many-to-many event↔vendor melalui kebutuhan.
- **Budget_Event** (`budget_events`): `id`, `event_id` (FK cascade), `nama_anggaran`, `kategori_biaya`, `anggaran` (unsigned bigint), `keterangan`, `status_budget` (Menunggu Persetujuan/Disetujui/Ditolak), `catatan_penolakan`, softDeletes.
- **Pengeluaran** (`pengeluaran`): `id`, `budget_event_id` (FK cascade), `tanggal_pengeluaran`, `jumlah`, `keterangan`, softDeletes. Ringkasan dihitung oleh `BudgetSummary` (anggaran − realisasi = sisa; persentase dalam persepuluhan persen; status batas Dalam Batas/Melebihi).

### 4.3 Tabel pendukung sistem

- **audit_logs** (append-only): `id`, `timestamp`, `actor_id` (FK), `actor_role`, `action` (buat/ubah/hapus/setujui/tolak/revoke/daftar/masuk/keluar/impor/ekspor/backup), `entity` (event/vendor/budget/konten/media/akun/konfigurasi), `entity_id`, `before_value` (JSON), `after_value` (JSON). Model `AuditLog` menimpa semua jalur mutasi instance (update/save/delete/forceDelete/increment) dengan `LogicException`; builder `AuditLogBuilder` menutup operasi massal. Satu-satunya jalur tulis adalah `AuditLogger::record()`.
- **approval_snapshots** (immutable): `id`, `entity_type` ('budget'|'event_vendor'|'content'), `entity_id` (tanpa FK — menunjuk tiga tabel), `data_frozen` (JSON), `approved_at`, `approved_by` (FK restrict). Model menimpa update/delete; satu-satunya jalur tulis adalah `ApprovalSnapshotRecorder::record()`.
- **media**: `id`, `nama`, `path` (unik, `media/{folder}/{ulid}.{ext}`), `disk` ('media'), `mime_type`, `ekstensi`, `ukuran`, `jenis` (Gambar/Video/Dokumen), `folder` (hero/katalog/galeri/promo/og/tentang), `alt_text`, `label_contoh` (bool, default true), `lebar`, `tinggi`, `diunggah_oleh` (FK restrict), softDeletes.
- **catalog_items / catalog_packages**: item katalog (governed: `status`, `penulis_id`, `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`); paket adalah ukuran (tier string) dengan `harga` rupiah; `harga_m2` per m²; `urutan` untuk urutan editorial. Item adalah unit governance — paket mengikuti item.
- **gallery_albums / gallery_album_media**: album (governed; `event_id` untuk album terekam, atau field typed untuk album mandiri); join dengan `urutan` (0 = sampul) dan `keterangan`; unik per (album, media).
- **promotions**, **testimonials**: governed content, dengan `urutan`.
- **orders / order_items**: satu antrian berjenis `pemesanan`/`konsultasi`; status Diajukan/Dikonfirmasi/Ditolak/Selesai; `event_id` setelah order menjadi event; `order_items` membekukan nama/tier/harga contoh yang dilihat client. Tidak ada soft delete (antrian tidak dihapus).
- **konten_situs**: area layanan & artikel blog (jenis `area`/`artikel`); bilingual (judul/ringkasan/isi/meta ID + EN); `slug` unik per jenis (URL `/areas/{slug}` vs `/blog/{slug}`); `event_id` (studi kasus), `media_id` (hero/OG), `parent_id`; status draft/menunggu/disetujui/ditolak.
- **site_settings**: kunci/nilai (`kunci` unik, `kelompok` dari SettingGroup, `nilai` JSON). Default hidup di `SiteSetting::DEFAULTS`.

## 5. Model Izin dan Peran

### 5.1 Subsystem peran

- Enum `Role`: `client`, `staff`, `manager`, `owner`, `web_manager`.
- Enum `StaffSubclass`: `admin_event`, `keuangan`, `vendor`, `marketing`.
- Enum `Module`: `event`, `vendor`, `budgeting`, `content`.
- Kolom `users.izin_modul` (JSON) menyimpan toggle per modul per staff: `{event: {read, write}, vendor: {…}, budgeting: {…}, content: {…}, laporan: {read}}`.

### 5.2 Authorization

- **`User::moduleCapability(Module, 'read'|'write')`** — satu sumber kebenaran capability per modul, sesuai `match` peran: Manager = read+write semua modul; Owner = read saja; Web Manager = read semua modul + write hanya Content; Staff = ikuti toggle (write mengimplikasikan read); Client = false.
- **`User::reportAccess()`** — pintu masuk permukaan laporan: Manager/Owner/Web Manager via peran; Staff via `izin_modul['laporan']['read']`.
- **`UserPolicy`** (didaftarkan untuk `User`) — guard per peran:
  - `manageStaff`: hanya Manager, target harus Staff.
  - `manageManagers`: hanya Owner, target harus Manager.
  - `manageWebManager`: hanya Owner, target harus Web Manager.
  - `approve`: hanya Owner.
  - `managePlatform`: hanya Web Manager (atau `is_aio` — bend dev review, off default).
  - `manageAccounts`: hanya Web Manager, target Client/Staff/Manager (bukan Owner/Web Manager lain).
- **Gate di controller**: setiap aksi memanggil `Gate::authorize(...)` di sisi server — mis. `managePlatform` + `read-module`/`write-module` untuk panel `/admin`; `approve` untuk pusat persetujuan; `read-module`/`write-module` untuk modul operasional; `manageStaff`/`manageManagers`/`manageAccounts` untuk administrasi akun.

#### Contoh kode — `UserPolicy`

`app/Policies/UserPolicy.php` — guard per peran (metode `manageStaff`, `managePlatform`, `manageAccounts`):

```php
// app/Policies/UserPolicy.php
    public function manageStaff(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::Manager) {
            return false;
        }

        return $target === null || $target->role() === Role::Staff;
    }
...
    public function managePlatform(User $actor): bool
    {
        // The dev-review AIO flag deliberately lets a flagged account into the
        // platform console too (a recorded bend of the locked matrix for
        // review; off by default).
        return $actor->role() === Role::WebManager || $actor->is_aio;
    }
...
    public function manageAccounts(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::WebManager) {
            return false;
        }

        return $target === null
            || in_array($target->role(), [Role::Client, Role::Staff, Role::Manager], true);
    }
```

### 5.3 Aturan kunci

- Manager tidak dapat menyentuh akun Owner, akun Manager lain, atau Web Manager; tidak dapat memberi izin di atas levelnya sendiri (ditegakkan di `UserPolicy::manageStaff` dan pilihan sub-kelas).
- Owner read-only terhadap data operasional; perubahan hanya lewat persetujuan dan administrasi akun.
- Web Manager memegang platform; meskipun memegang write Content, permukaan `/admin` menuntut peran platform, sehingga Manager/Marketing dengan write konten tetap mendapat 403 di `/admin` (ruling R23).
- Setiap perubahan izin tercatat di audit log.

## 6. Situs Publik: Routing, Lokal, dan Gerbang

### 6.1 Routing

Semua rute web terdefinisi di `routes/web.php` (komentar ekstensif). Kategori:

- **Auth**: `GET/POST /signin` (rate limit 10/menit, nama rute `login`), `POST /logout`, `GET/POST /register` (rate limit 10/menit), `GET/POST /two-factor/enrol`, `GET/POST /two-factor/challenge` (masing-masing throttle sendiri), `GET/POST /password/awal`.
- **Role landing**: `/client` (ClientDashboardController; 401 guest / 403 non-Client), `/dashboard` (DashboardController; Staff+Manager), `/owner` (OwnerDashboardController), `/admin` (WebDashboardController).
- **Operasional** (auth + gate per aksi): `/events…` (CRUD event + kebutuhan + vendor relation), `/vendors…`, `/budgets…` (+ `/budgets/{budget}/pengeluaran…`), `/manager/budgets/{budget}/approve` (Manager+Owner setujui anggaran), `/inquiries…` (antrian order: confirm/reject/create-event/complete/notes), `/manager/staff…`, `/owner/managers…`, `/owner/web-manager…`, `/owner/approvals…` (vendor/budget/content approve+reject), `/owner/reports…` (+print/CSV), `/owner/audit`, `/reports…` (+print/CSV).
- **Workspace konten**: `/content/{type}…` (catalog, promotion, testimonial, gallery, area, artikel; + placeholder stakeholder/permit).
- **Web Manager**: `/admin/media…`, `/admin/content…` (+history/restore), `/admin/site`, `/admin/seo…` (robots/redirects), `/admin/users…` (+permissions/password/revoke/reactivate), `/admin/maintenance…` (cache/backup/export/mode), `/admin/audit`.
- **Publik**: `/`, `/catalogue`, `/gallery`, `/gallery/{album}`, `/promotions`, `/testimonials`, `/about`, `/contact`, `/terms`, `/privacy`, `/permits`, `/how`, `/faq`, `/areas`, `/areas/{slug}`, `/blog`, `/blog/{slug}`.
- **Pilihan**: `/set-locale/{locale}` (id|en, cookie), `/set-theme` (dark/light, cookie).
- **Gerbang**: `GET /booking`, `POST /booking` (throttle 10), `GET /consultation`, `POST /consultation` (throttle 10).
- **Teknis SEO**: `/sitemap.xml`, `/robots.txt`.
- **Media**: `GET /media/{path}` dan `GET /storage/{path}` — streaming satu fungsi `$streamMedia` yang melayani dari dua basis (`storage/app/public` dan `storage/app/public/media`) dengan MIME map dan `Cache-Control: public, max-age=86400`; menolak traversal (`..`, leading `/`).
- **Demo shortcuts**: `/staff.php`, `/manager.php`, `/owner.php` (redirect berdasarkan auth state).
- **Health**: `/up`.

### 6.2 Lokal dan tema

- `LocaleMiddleware` (web group): membaca cookie `tendaroder-locale`; jika `id`/`en`, memanggil `app()->setLocale()`; membagikan `$locale` ke view. Toggle publik adalah tautan no-JS `/set-locale/{locale}`.
- `ThemeController`: cookie tema dark/light; `?theme=dark|light`.
- Copy bilingual hidup di array `COPY` per controller (pasangan `id`/`en`); helper `tval()` memilih baris sesuai lokal; fail field menyimpan "stable rule key" agar teman Inggris bertahan saat pesan Indonesia diubah kata-katanya.

### 6.3 Gerbang booking/konsultasi

Gate adalah layar, bukan middleware: `GET /booking` tetap terbuka; controller menjawab `guest` dengan view gate (menyimpan `url.intended`), dan `role` (akun non-Client) dengan pesan khusus. `POST /booking` menolak guest dengan redirect ke sign-in, dan request authorization (StoreBookingRequest) menjawab 403 untuk non-Client.

#### Contoh kode — rute `routes/web.php`

Rute `set-locale`, gerbang `booking` dan `consultation`:

```php
// routes/web.php
Route::get('/set-locale/{locale}', [LocaleController::class, 'set'])
    ->whereIn('locale', ['id', 'en'])
    ->name('locale.set');

Route::get('/booking', [BookingController::class, 'create'])->name('booking');

Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:10,1,booking')
    ->name('booking.store');

Route::get('/consultation', [ConsultationController::class, 'create'])->name('consultation.create');

Route::post('/consultation', [ConsultationController::class, 'store'])
    ->middleware('throttle:10,1,consultation')
    ->name('consultation.store');
```

Closure streaming media `$streamMedia` (melayani `/media/{path}` dan `/storage/{path}`):

```php
// routes/web.php
$streamMedia = static function (string $path) {
    $path = str_replace('\\', '/', $path);
    if (str_contains($path, '..') || str_starts_with($path, '/')) {
        abort(404);
    }

    // Resolve against both candidate bases: app/public/{p} and
    // app/public/media/{p} (media paths carry a leading media/media/ tail).
    $bases = [storage_path('app/public'), storage_path('app/public/media')];
    $real = false;
    foreach ($bases as $base) {
        $candidate = realpath($base.'/'.$path);
        if ($candidate !== false && is_file($candidate) && str_starts_with($candidate, $base)) {
            $real = $candidate;
            break;
        }
    }

    if ($real === false) {
        abort(404);
    }

    $mime = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'pdf' => 'application/pdf',
        'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav', 'zip' => 'application/zip', 'csv' => 'text/csv',
    ];
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));

    return response()->file($real, [
        'Content-Type' => $mime[$ext] ?? 'application/octet-stream',
        'Cache-Control' => 'public, max-age=86400',
    ]);
};
```

Middleware lokal `LocaleMiddleware`:

```php
// app/Http/Middleware/LocaleMiddleware.php
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('tendaroder-locale');

        if (in_array($locale, ['id', 'en'], true)) {
            app()->setLocale($locale);
        }

        View::share('locale', app()->getLocale());

        return $next($request);
    }
```

## 7. Pipa Media dan Varian Tampilan

### 7.1 Folder dan kapsul

Enum `MediaFolder` mendefinisikan enam folder; masing-masing memiliki kapsul resolusi (long edge) yang didefinisikan pada `DisplayVariant::CAPS`:

| Folder | Kapsul (piksel) | Penggunaan |
| --- | --- | --- |
| `hero` | 1080 | gambar hero beranda |
| `katalog` | 720 | foto item katalog (4:5) |
| `og` | 1200 | gambar Open Graph share |
| `galeri` | 1080 | album galeri |
| `promo` | 1080 | promo |
| `tentang` | 1080 | halaman tentang |

### 7.2 Varian tampilan (`{stem}-display.{ext}`)

- Varian adalah file sibling `{stem}-display.{ext}` di folder yang sama; keberadaannya berbasis file (tanpa kolom DB).
- Konversi: sumber jpg/jpeg → JPEG kualitas 78; sumber png/webp → WebP kualitas 78; GIF/SVG tidak memiliki varian (fallback ke original).
- Skala proporsional: jika sisi panjang melebihi kapsul, kedua sisi diskalakan dengan faktor sama sehingga sisi panjang tepat di kapsul; sumber yang sudah di dalam kapsul tidak diubah; kedua dimensi di-floor ke minimal 1.
- `DisplayVariant::ensure(Media)` mengembalikan false (tanpa error keras) saat sumber tidak dapat didekode/dienkode; `Media::url()` memilih varian bila ada, jika tidak original.

### 7.3 Kontrak URL

- `Media::url()` = `/media/` + path baris verbatim (tidak ada strip). Varian: `/media/media/{folder}/{stem}-display.{ext}`; original: `/media/media/{folder}/{stem}.{ext}`.
- Rute stream `/media/{path}` menyelesaikan tail terhadap root disk media (dan fallback `storage/app/public` untuk path warisan).
- Unggahan & replace menulis varian dalam transaksi file di luar transaksi DB (kegagalan varian tidak menggagalkan simpan; dicatat log warning).
- Command **`media:display-variants`** melakukan backfill untuk semua baris gambar; `--force` menghapus varian lama sebelum menulis ulang.

### 7.4 Detail media

Layar detail media (`/admin/media/{media}`) menampilkan metadata, pratinjau, riwayat audit, dan tautan **"Berkas asli / Original file"** (original) — situs publik memakai varian terkompresi; tautan ini menuju file asli.

#### Contoh kode — pipa media

`DisplayVariant` — kapsul `CAPS`, `pathFor()`, `ensure()`:

```php
// app/Support/DisplayVariant.php
    public const CAPS = [
        'hero' => 1080,
        'katalog' => 720,
        'og' => 1200,
        'galeri' => 1080,
        'promo' => 1080,
        'tentang' => 1080,
    ];

    public static function pathFor(Media $media): string
    {
        return dirname($media->path)
            .'/'
            .pathinfo($media->path, PATHINFO_FILENAME)
            .'-display.'
            .self::targetExtension($media->ekstensi);
    }

    public static function ensure(Media $media): bool
    {
        $sourceExt = strtolower($media->ekstensi);

        if (! in_array($sourceExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return false;
        }

        $disk = Storage::disk('media');

        // The decode is @-guarded, so a corrupt or truncated file yields false
        // instead of a hard error; url() then falls back to the original.
        $source = @imagecreatefromstring(@file_get_contents($disk->path($media->path)));

        if ($source === false) {
            return false;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $cap = self::CAPS[$media->folder->value] ?? self::CAPS['hero'];

        [$targetW, $targetH] = self::targetDimensions($w, $h, $cap);

        if ($targetW === $w && $targetH === $h) {
            $canvas = $source;
        } else {
            $canvas = @imagecreatetruecolor($targetW, $targetH);

            if ($canvas === false) {
                imagedestroy($source);

                return false;
            }

            if ($sourceExt === 'png' || $sourceExt === 'webp') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
            }

            if (! @imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $w, $h)) {
                imagedestroy($canvas);
                imagedestroy($source);

                return false;
            }
        }

        $target = $disk->path(self::pathFor($media));

        $ok = match ($sourceExt) {
            'jpg', 'jpeg' => @imagejpeg($canvas, $target, 78),
            default => @imagewebp($canvas, $target, 78),
        };

        imagedestroy($source);

        if ($canvas !== $source) {
            imagedestroy($canvas);
        }

        return $ok;
    }
```

`Media` — kontrak URL (`url()`, `variantPath()`, `hasVariant()`, `normalizeUrl()`):

```php
// app/Models/Media.php
    public function url(): string
    {
        return $this->hasVariant() ? $this->variantUrl() : $this->originalUrl();
    }

    public function variantPath(): string
    {
        return DisplayVariant::pathFor($this);
    }

    public function hasVariant(): bool
    {
        return Storage::disk('media')->exists($this->variantPath());
    }

    private function normalizeUrl(string $path): string
    {
        return '/media/'.$path;
    }
```

Command backfill `media:display-variants`:

```php
// app/Console/Commands/DisplayVariantsCommand.php
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $written = 0;
        $skipped = 0;
        $failed = 0;

        Media::query()
            ->where('jenis', MediaKind::Gambar)
            ->chunkById(200, function ($rows) use ($force, &$written, &$skipped, &$failed): void {
                foreach ($rows as $media) {
                    if ($media->hasVariant()) {
                        if (! $force) {
                            $skipped++;

                            continue;
                        }

                        // Under --force a stale variant is removed before it is
                        // regenerated, so ensure() always starts from scratch.
                        Storage::disk('media')->delete($media->variantPath());
                    }

                    // A failed ensure() is counted, never raised.
                    if (DisplayVariant::ensure($media)) {
                        $written++;
                    } else {
                        $failed++;
                    }
                }
            });

        $this->info("{$written} varias ditulis, {$skipped} dilewati, {$failed} gagal.");
        $this->line("{$written} variants written, {$skipped} skipped, {$failed} failed.");

        return self::SUCCESS;
    }
```

`MediaController` — penulisan varian di luar transaksi DB (`store()` dan `replace()`):

```php
// app/Http/Controllers/WebManager/MediaController.php
        // The display variant is a file write like the upload itself, so it
        // stays outside the transaction: a variant that cannot be written
        // must not fail the store. The row keeps its original until the
        // variant exists, and the failure is logged.
        try {
            DisplayVariant::ensure($media);
        } catch (\Throwable $exception) {
            Log::warning('Could not write the display variant for a stored media.', [
                'media_id' => $media->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }
...
        // A replace can change the extension, so this version's display
        // variant may carry a different format than the previous one's. The
        // stale variant is removed while the row still names the old format,
        // and the new one is written after the row moves on.
        $variant = $media->variantPath();

        if ($disk->exists($variant)) {
            $disk->delete($variant);
        }
...
        // The variant rewrite follows the same policy as the store: it is a
        // file write outside the transaction, so a failure must not fail the
        // replace. The site falls back to the new original until the variant
        // exists, and the failure is logged.
        try {
            DisplayVariant::ensure($media);
        } catch (\Throwable $exception) {
            Log::warning('Could not rewrite the display variant for a replaced media.', [
                'media_id' => $media->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }
```

## 8. Alur Pemesanan

1. **Gate**: guest melihat layar gerbang (ID/EN). POST menolak guest; request authorization menolak non-Client (403).
2. **Form Client**: dropdown jenis acara (17 jenis), tanggal acara, lokasi, checklist paket katalog yang disetujui (nama + perkiraan total), keterangan opsional; email/telepon dibaca dari akun (tidak dari payload).
3. **Transaksi atomik**: `BookingController::store` (dan `ConsultationController::store`) membungkus dalam `DB::transaction`: buat `Order` (jenis, client_id, field), refresh, buat `OrderItem` per paket (membekukan nama/tier/harga contoh), dan tulis baris audit (`buat`/`event`) — semuanya commit bersama atau tidak sama sekali.
4. **Redirect**: ke dashboard client dengan flash `order_created` (toast menampilkan ID order); inquiry baru berstatus Diajukan.
5. **Penindaklanjutan**: `OrderController` (antrian `/inquiries`) — confirm, reject (dengan alasan), create-event (membuat Event dari order, menghubungkan `event_id`), complete, dan catatan internal (baris `ubah` dengan payload `catatan`).

#### Contoh kode — transaksi pemesanan

`BookingController::store()` — buat `Order`, refresh, baris `OrderItem` per paket, lalu baris audit; semua commit bersama dalam `DB::transaction`:

```php
// app/Http/Controllers/Public/BookingController.php
        $order = DB::transaction(function () use ($booking, $client): Order {
            $order = Order::create([
                // The kind comes from the route the request came through, and
                // the Client is the signed-in account: neither is ever read
                // from the payload.
                'jenis' => OrderKind::Pemesanan,
                'client_id' => $client->id,
                'jenis_acara' => JenisAcara::from((string) $booking->input('jenis_acara')),
                'tanggal_acara' => (string) $booking->input('tanggal_acara'),
                'lokasi' => (string) $booking->input('lokasi'),
                'keterangan' => $booking->input('keterangan'),
            ]);

            // The status is the column's own default, and a column default is
            // the database's: the model instance does not know it until the
            // row is read back. The audit row carries the stored status, so
            // the instance is refreshed before the payload is built.
            $order->refresh();

            foreach ($booking->packages() as $package) {
                // The line freezes what the Client saw: the name, the tier and
                // the price of the package as it stands now.
                $order->items()->create([
                    'catalog_package_id' => $package->id,
                    'nama_item' => $package->item->nama,
                    'tier' => $package->tier,
                    'harga_contoh' => $package->harga,
                    'jumlah' => 1,
                ]);
            }

            // The vocabulary is closed: a creation is `buat` on the `event`
            // entity, keyed by the order's own id.
            AuditLogger::record($client, 'buat', 'event', $order->id, null, $this->orderPayload($order));

            return $order;
        });
```

## 9. Pelaporan dan Audit

### 9.1 Laporan operasional

`ReportController` (`/reports`): tiga tab (event, vendor, budgeting) berbasis data terkini; pintu masuk toggle `laporan`; gate `read-module` per modul; filter status/periode; print view (`/reports/print`) dan CSV (`/reports/export.csv`) untuk seluruh himpunan terfilter (bukan satu halaman); setiap ekspor/cetak dicatat di audit.

### 9.2 Laporan Owner (snapshot)

`OwnerReportController` (`/owner/reports`): Owner-only (guard peran); membaca snapshot persetujuan (`approved_at` cutoff `?as_of=`), plus kolom variance terhadap data terkini; print view dan CSV serupa.

### 9.3 Audit log

- `AuditLogger::record(User, action, entity, entityId, before, after)` — satu-satunya jalur tulis; memvalidasi vocabular tertutup (aksi dan entitas dari konstanta `AuditLog`).
- `AuditLog` model: override `update`/`performUpdate`/`delete`/`forceDelete`/`incrementOrDecrement*` → `LogicException`; `AuditLogBuilder` menutup operasi massal; tidak ada kolom timestamps (pakai `timestamp`).
- Owner: `/owner/audit` (filter aktor/entitas/periode). Web Manager: `/admin/audit` (read-only; tidak ada rute POST).

### 9.4 Snapshot persetujuan

`ApprovalSnapshotRecorder::record(approver, entityType, entityId, dataFrozen)` — tulis hanya pada saat persetujuan, dalam transaksi yang sama dengan perubahan status. Snapshot immutable (override update/delete). Entity types: `budget`, `event_vendor`, `content`. Laporan Owner membaca snapshot.

#### Contoh kode — tulis audit dan snapshot

Satu-satunya jalur tulis audit — `AuditLogger::record()`:

```php
// app/Audit/AuditLogger.php
    public static function record(
        User $actor,
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        if (! in_array($action, AuditLog::ACTIONS, true)) {
            throw new InvalidArgumentException("Unknown audit action [{$action}].");
        }

        if (! in_array($entity, AuditLog::ENTITIES, true)) {
            throw new InvalidArgumentException("Unknown audit entity [{$entity}].");
        }

        return AuditLog::create([
            'timestamp' => now(),
            'actor_id' => $actor->getKey(),
            'actor_role' => $actor->role()->value,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'before_value' => $before,
            'after_value' => $after,
        ]);
    }
```

Tulis snapshot persetujuan — `ApprovalSnapshotRecorder::record()`:

```php
// app/Approvals/ApprovalSnapshotRecorder.php
    public const ENTITY_TYPES = ['budget', 'event_vendor', 'content'];

    public static function record(User $approver, string $entityType, int $entityId, array $dataFrozen): ApprovalSnapshot
    {
        if (! in_array($entityType, self::ENTITY_TYPES, true)) {
            throw new InvalidArgumentException("Unknown snapshot entity type [{$entityType}].");
        }

        return ApprovalSnapshot::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'data_frozen' => $dataFrozen,
            'approved_at' => now(),
            'approved_by' => $approver->getKey(),
        ]);
    }
```

Baca snapshot untuk laporan Owner — `OwnerBudgetReport::frozenRows()` / `latest()`:

```php
// app/Http/Controllers/Reports/Data/OwnerBudgetReport.php
    public function frozenRows(): array
    {
        $rows = [];

        foreach ($this->latest() as $snapshot) {
            $frozen = Snapshot::frozen($snapshot, self::DEFAULTS);

            if ($this->filters->event !== null && $this->eventId($snapshot, $frozen) !== $this->filters->event) {
                continue;
            }

            $rows[] = [
                'snapshot' => $snapshot,
                'event' => $this->eventName($snapshot, $frozen),
                'name' => (string) $frozen['nama_anggaran'],
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$a['event'], $a['name'], $a['snapshot']->entity_id]
            <=> [$b['event'], $b['name'], $b['snapshot']->entity_id]);

        return array_map(static fn (array $row): ApprovalSnapshot => $row['snapshot'], $rows);
    }

    private function latest(): array
    {
        return $this->latest ??= Snapshot::latestPerEntity('budget', $this->asOf);
    }
```

## 10. Deployment: Bundle cPanel Merged-Root

### 10.1 Struktur bundle

`scripts/build-cpanel-bundle.sh` merakit `deploy/cpanel-root/` (dan zip `deploy/Tendaroder-cpanel-ROOT.zip`):

- Semua kode aplikasi (app, bootstrap, config, routes, resources, database, lang, tests) minus artefak dev/docs.
- Aset publik dipindah ke root (`build/`, `img/`, `favicon.*`, index.php) — **merged root**: document root = root akun (tanpa subfolder `public/`).
- `vendor/` penuh; `storage/app/public/` berisi media demo (tanpa symlink).
- `.htaccess` root (menolak `.env`, `.git`, `*.sql`, `composer.*`, `vendor/`, `node_modules/`, private `storage/(framework|logs)/`) dan `.htaccess` storage (menolak semua kecuali `app/public`).
- `install.php` one-shot + `database/dumps/install.sql` (dump plain-SQL).
- `.env.example` saja — bundle **tidak pernah membawa `.env` dev** (aturan deploy).

### 10.2 Urutan deploy

1. **Backup** database live.
2. **Hapus folder media lama single-tree** `{hero, katalog, og}` di `storage/app/public` bila ada — folder ini menyimpan original berukuran besar (mis. 14 MB); jika tidak dihapus, situs akan menyajikan original alih-alih varian tampilan.
3. **Extract** bundle di root akun.
4. **Jalankan `install.php`** sekali: isi kredensial MySQL, impor SQL, tulis `DB_*` ke `.env`, lalu hapus diri sendiri.
5. Pilih PHP 8.3+, aktifkan HTTPS, verifikasi (per `.htaccess`, media, login per peran).

Catatan penting: jangan deploy `.env` dev (berisi URL ngrok, `APP_DEBUG` lokal, kredensial DB lokal, dan `DEMO_AUTO_LOGIN`); bundle menyediakan `.env.example` dan installer menulis nilai host asli. Akun dev (`prames…` AIO) dan seeder demo harus dihapus/nonaktifkan sebelum go-live.

#### Contoh kode — skrip bundle dan installer

`scripts/build-cpanel-bundle.sh` — array `EXCLUDES`, dump SQL, kebijakan `.env.example`:

```bash
# scripts/build-cpanel-bundle.sh
EXCLUDES=(
  --exclude=.git
  --exclude=node_modules
  --exclude=.env
  --exclude=Tendaroder.zip
  --exclude=vendor.zip
  --exclude=docs
  --exclude=.superpowers
  --exclude=deploy
  --exclude=storage/logs
  --exclude=storage/app/*            # re-add only public below
  --exclude=storage/framework/cache/data
  --exclude=.cache
  --exclude=vendor/vendor
  --exclude=/public                  # merged root: assets already moved up
  # --- dev/config/docs bloat (review F4) ---
  --exclude=concept
  --exclude=/Report.md
  --exclude=/AGENTS.md
  --exclude=/Pamphlet.md
  --exclude=/PRODUCT.md
  --exclude=/package.json
  --exclude=/package-lock.json
  --exclude=/vite.config.js
  --exclude=/phpunit.xml
  --exclude=tests
  --exclude=scripts
  --exclude=/README.md
)
...
export MYSQL_PWD="$(grep -E '^DB_PASSWORD=' "$ROOT/.env" | head -1 | cut -d= -f2-)"
DBUSER="$(grep -E '^DB_USERNAME=' "$ROOT/.env" | head -1 | cut -d= -f2-)"
mysqldump --no-tablespaces --single-transaction --default-character-set=utf8mb4 \
  -u "$DBUSER" -h 127.0.0.1 -P 3306 "$DB_NAME" > "$DEST/database/dumps/install.sql"
...
# 8) config template only: the bundle ships .env.example, never the repo .env
cp "$ROOT/.env.example" "$DEST/.env.example"
```

`deploy/install.php` — `envWrite()` dan koneksi/impor PDO:

```php
// deploy/install.php
function envWrite(string $file, array $env): void {
    $out = '';
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $line = rtrim($line);
        if ($line === '' || str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            $out .= $line . "\n";
            continue;
        }
        [$k] = explode('=', $line, 2);
        $k = trim($k);
        $out .= isset($env[$k]) ? $k . '=' . $env[$k] . "\n" : $line . "\n";
        unset($env[$k]);
    }
    foreach ($env as $k => $v) $out .= $k . '=' . $v . "\n";
    file_put_contents($file, $out);
}
...
    if (!$errors) {
        try {
            // connect server-level first so we can create the database if needed
            $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 10,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `" . str_replace('`', '', $name) . "`");
        } catch (Throwable $e) {
            $errors[] = 'Connection failed: ' . $e->getMessage();
        }
    }

    if (!$errors && is_file($SQL_FILE)) {
        try {
            $sql = file_get_contents($SQL_FILE);
            // Execute the dump in one call, exactly as phpMyAdmin would —
            // the dump's own SET FOREIGN_KEY_CHECKS=0 preamble then applies.
            $pdo->exec($sql);
            $applied = 1;
        } catch (Throwable $e) {
            $errors[] = 'Import failed: ' . $e->getMessage();
        }
    }
```

`deploy/cpanel-root-htaccess.txt` — blok deny:

```
# deploy/cpanel-root-htaccess.txt
    # Deny sensitive paths outright.
    RewriteRule ^\.env$ - [F,L]
    RewriteRule ^\.env\..+$ - [F,L]
    RewriteRule ^\.git(/|$) - [F,L]
    RewriteRule \.sql$ - [F,L]
    RewriteRule ^composer\.(json|lock)$ - [F,L]
    RewriteRule ^(vendor|node_modules|scripts)/ - [F,L]
    RewriteRule ^storage/(framework|logs)/ - [F,L]
    RewriteRule ^storage/\.htaccess$ - [F,L]
    RewriteRule ^artisan$ - [F,L]
    RewriteRule ^database/dumps/ - [F,L]
    RewriteRule ^(app|bootstrap|config|database|lang|resources|routes|tests|concept)/ - [F,L]

<FilesMatch "^(\.env|\.env\..+|.*\.sql|composer\.(json|lock))$">
    Require all denied
</FilesMatch>
```

## 11. Build dan Pengujian

- **Aset**: `npm run build` (Vite) → `public/build/`.
- **Tes**: `php artisan test` (PHPUnit 12). Jumlah: 1030 pass / 4 skipped (2026-11-07). Cakupan mencakup role matrix, audit, budget, media/display variant, 2FA, session security, content, deployment-related behavior.
- **Format**: `vendor/bin/pint` (Laravel Pint).
- **Migrasi/seeding**: `php artisan migrate --force`; seeder demo (`DemoOperationalSeeder`, `DemoPublicSeeder`) dijalankan pada DB preview (`DB_DATABASE=test_preview_main`); `DemoSeeder` adalah versi legacy.

#### Contoh kode — skrip npm (`package.json`)

```json
// package.json
    "scripts": {
        "build": "vite build",
        "dev": "vite"
    },
```

## 12. Catatan Keamanan

- **CSRF**: Laravel default; semua form POST memakai token CSRF.
- **Validasi**: form request per aksi; payload tidak pernah bisa mengatur kolom governance (status/disetujui/pembuat) atau kredensial (kolom `is_aio`, `two_factor_secret`, `harus_ganti_password` tidak fillable).
- **Rate limiting**: sign-in 10/menit/IP; register 10/menit; booking/consultation 10/menit; 2FA 5 tebakan/menit per (IP, akun) + backstop 20/menit per akun; pesan 429 bilingual.
- **Password**: hashing bcrypt (BCRYPT_ROUNDS=12) via cast `hashed`; sesi database; `SESSION_SECURE_COOKIE`; tanpa fitur lupa password email (reset hanya oleh Web Manager).
- **Sesi**: database driver; perpanjangan; pemutusan saat akun dinonaktifkan (`EnsureAccountIsActive` membaca status ulang per permintaan); idle timeout Web Manager 30 menit (`EnforceIdleTimeout`); regenerasi session id saat login.
- **2FA**: secret dienkripsi at rest (`encrypted` cast); enrolmen menghasilkan secret di halaman milik Web Manager; challenge rate-limited; pending state hanya menyimpan id pengguna.
- **Security headers** (global `SecurityHeaders`): `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: geolocation=(), microphone=(), camera=()`.
- **Media streaming**: traversal ditolak; MIME map tertutup; cache publik 86400 dtk.
- **Imutabilitas**: audit logs dan approval snapshots menolak mutasi di tingkat model/builder.
- **Maintenance mode**: berbasis `site_settings` (bukan `php artisan down`); akun masuk tetap dapat mengakses untuk mematikannya.

## 13. Pipeline Middleware dan Urutan Eksekusi

Pipeline dimulai dari `bootstrap/app.php`. Urutan efektif untuk permintaan web:

1. **Global (`$middleware->append`)** — berjalan untuk setiap respons, termasuk jalur yang tidak cocok rute:
   - `RedirectOldSite` — 301 untuk URL situs lama (GET/HEAD saja; path dengan ekstensi dan path terpesan dilewati; map dibaca dari cache).
   - `SecurityHeaders` — menyetel header keamanan pada setiap respons.
2. **Web group (`$middleware->web(append: …)`)** — ditambahkan setelah middleware bawaan Laravel (mulai sesi, decrypt cookie, Substitusi Binding, dsb.), dalam urutan:
   - `EnsureSiteIsNotUnderMaintenance` — blok tamu saat mode pemeliharaan aktif; akun masuk dan jalur `signin`/`two-factor/*`/`up`/`storage/*`/`build/*`/`favicon.ico` tetap terbuka.
   - `EnsureAccountIsActive` — baca ulang status akun dari DB per permintaan; akun nonaktif diakhiri sesinya.
   - `EnforceIdleTimeout` — khusus Web Manager: sesi berakhir setelah 30 menit tanpa aktivitas (`TIMEOUT_SECONDS = 1800`; kunci `last_activity_at` di payload sesi).
   - `ForceInitialPasswordChange` — akun berflag `harus_ganti_password` diarahkan ke `/password/awal`; rute `password.awal.*`, `logout`, `two-factor.*` dikecualikan.
   - `LocaleMiddleware` — terapkan cookie `tendaroder-locale`; bagikan `$locale` ke view.

Catatan urutan: maintenance dijalankan setelah sesi mulai (agar mode dapat dimatikan dari `/admin/maintenance`); `EnsureAccountIsActive` dijalankan sebelum `EnforceIdleTimeout` dan `ForceInitialPasswordChange`.

#### Contoh kode — registrasi middleware (`bootstrap/app.php`)

```php
// bootstrap/app.php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PORT,
        );

        // Maintenance → account-status → forced password change (urutan web).
        $middleware->web(append: [
            EnsureSiteIsNotUnderMaintenance::class,
            EnsureAccountIsActive::class,
            EnforceIdleTimeout::class,
            ForceInitialPasswordChange::class,
        ]);

        // Global: old-site redirect and security headers on every response.
        $middleware->append(RedirectOldSite::class);
        $middleware->append(SecurityHeaders::class);

        // Lokal dibaca dari cookie, jadi hidup di grup web (setelah sesi).
        $middleware->web(append: [
            LocaleMiddleware::class,
        ]);
    })
```

## 14. Kamus Data Terperinci

### 14.1 `users` (+) kolom tambahan

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | — |
| `nama` | string | nama tampilan |
| `email` | string unique | akun |
| `telepon` | string unique | kontak |
| `password` | string | hash bcrypt (cast `hashed`) |
| `two_factor_secret` | text nullable | secret 2FA terenkripsi (cast `encrypted`) |
| `two_factor_confirmed_at` | timestamp nullable | menandai enrolmen selesai |
| `peran` | enum | client/staff/manager/owner/web_manager |
| `status` | enum | aktif/nonaktif |
| `harus_ganti_password` | boolean | flag kata sandi awal |
| `is_aio` | boolean | flag dev review (off default, bukan fillable) |
| `sub_kelas_staff` | enum nullable | admin_event/keuangan/vendor/marketing |
| `izin_modul` | json nullable | toggle per modul |
| `created_at`/`updated_at` | timestamp | — |

### 14.2 `orders` dan `order_items`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `jenis` | enum | pemesanan/konsultasi |
| `client_id` | FK users | pemilik order |
| `status` | enum | Diajukan/Dikonfirmasi/Ditolak/Selesai |
| `jenis_acara`, `tanggal_acara`, `lokasi` | enum/date/string | fakta booking (nullable) |
| `topik`, `preferensi_waktu` | string | fakta konsultasi (nullable) |
| `keterangan` | text | informasi tambahan |
| `alasan_penolakan` | text | alasan tolak |
| `event_id` | FK events nullable | event hasil "Buat Event" |

`order_items`: `order_id` (FK cascade), `catalog_package_id` (nullable), `nama_item`, `tier`, `harga_contoh`, `jumlah`.

### 14.3 `media`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `path` | string unique | `media/{folder}/{ulid}.{ext}` |
| `disk` | string | `media` |
| `mime_type`, `ekstensi`, `ukuran` | string/string/bigint | fakta berkas |
| `jenis` | enum | gambar/video/dokumen |
| `folder` | enum | hero/katalog/galeri/promo/og/tentang |
| `alt_text` | string | teks alternatif |
| `label_contoh` | boolean | default true |
| `lebar`, `tinggi` | unsigned int | dimensi |
| `diunggah_oleh` | FK users | pengunggah |

### 14.4 `audit_logs` dan `approval_snapshots`

`audit_logs`: `timestamp`, `actor_id` (FK users), `actor_role`, `action` (12 nilai), `entity` (7 nilai), `entity_id`, `before_value`/`after_value` (JSON).

`approval_snapshots`: `entity_type` ('budget'/'event_vendor'/'content'), `entity_id` (tanpa FK), `data_frozen` (JSON), `approved_at`, `approved_by` (FK users restrict).

### 14.5 Relasi utama (ringkas)

- `events` 1—N `kebutuhan_events`; 1—N `budget_events`; N—N `vendors` melalui `event_vendors` (dengan `kebutuhan_event_id`).
- `budget_events` 1—N `pengeluaran`.
- `orders` 1—N `order_items`; N—1 `events` (setelah konversi).
- `konten_situs` self-referensi (`parent_id`) untuk hierarki area; N—1 `events` (studi kasus); N—1 `media` (hero/OG).
- `gallery_albums` N—N `media` melalui `gallery_album_media` (`urutan` = sampul).
- `catalog_items` 1—N `catalog_packages`.
- `media` 1—N skema konten (katalog, album, konten_situs) via `media_id`.

## 15. Perbedaan Spesifikasi vs Implementasi

Catatan penyimpangan/perkembangan antara spesifikasi (`concept/`) dan implementasi terkini:

- **Framework**: spesifikasi awal menyebut Laravel 12; kode memakai **Laravel 13** (v13.38.0) dengan PHP ≥ 8.3.
- **Tier katalog**: spesifikasi/lama memakai tier tetap Basic/Standard/Premium; keputusan pengguna 2026-11-05 mengubahnya — **ukuran adalah tier** (mis. 4×6, 6×12, 10×20), kolom `tier` menjadi string, dan ditambahkan `harga_m2` (Konvensional 45k, Serut 55k, Transparan 80k).
- **Email akun utama demo**: `@tendaroder.test` → `@tendaroderindonesia.my.id` (owner/manager/web manager); seeder `DemoOperationalSeeder` memiliki `reconcileLegacyEmails()` untuk memigrasi email lama.
- **Rahasia 2FA demo**: dokumen lama mencetak secret TOTP tetap; implementasi sekarang genera secret pada enrolmen pertama (tidak ada secret tetap).
- **Laporan**: toggle `laporan` menjadi pintu masuk permukaan laporan (mengoreksi drift spesifikasi `02:89` yang hanya mengandalkan baca modul).
- **Backdoor dev**: akun `prames…` (AIO, `is_aio=1`) hadir hanya pada dump deploy; bukan bagian matriks izin normal dan harus dihapus sebelum produksi.

## 16. Inventaris Pengujian dan Perintah Konsol

### 16.1 Suite pengujian

PHPUnit (1030 pass / 4 skipped, 2026-11-07). Topik utama:

- **Authz**: `RoleMatrixTest` — matriks peran×modul.
- **Auth**: `LoginTest`, `RegisterTest`, `TwoFactorTest`, `SessionSecurityTest`, `AccountCreationBackstopTest`.
- **Audit**: `AuditLoggerTest` — vocabular tertutup, append-only.
- **Budget**: `BudgetCalculationsTest`, `BudgetPlanTest`, `BudgetReportTest`, `BudgetSchemaTest`, `PengeluaranTest`, `EventBudgetTabTest`.
- **Event/Vendor**: `EventDomainTest`, `EventFormTest`, `EventDetailTest`, `EventDeleteTest`, `EventVendorTest`.
- **Client**: `ClientDashboardTest` — scoping per client.
- **Content**: `ContentControllerTest`, `LinkSweepTest`.
- **Media**: `MediaLibraryTest`, `MediaUploadTest`, `DisplayVariantTest`, `Console/DisplayVariantsCommandTest`.
- **Lainnya**: `DemoLoginTest`, `DashboardTest`, `CreateOwnerCommandTest`, dll.

#### Contoh kode — satu pengujian `DisplayVariantTest`

`tests/Feature/Media/DisplayVariantTest.php` — URL memilih varian bila ada:

```php
// tests/Feature/Media/DisplayVariantTest.php
    public function test_the_url_prefers_the_variant_when_one_exists(): void
    {
        $media = $this->rowWithImage(MediaFolder::Katalog, 2000, 1500);

        $this->assertTrue(DisplayVariant::ensure($media));

        $this->assertNotSame($media->originalUrl(), $media->url());
        $this->assertStringEndsWith('-display.jpg', $media->url());
        $this->assertStringContainsString('/media/katalog/', $media->url());
        // The original is still reachable at its own URL.
        $this->assertStringNotContainsString('-display', $media->originalUrl());
    }
```

### 16.2 Perintah konsol

| Perintah | Kegunaan |
| --- | --- |
| `php artisan media:display-variants` | Backfill varian tampilan; `--force` menulis ulang |
| `php artisan db:seed --class=DemoOperationalSeeder` | Data operasional demo |
| `php artisan db:seed --class=DemoPublicSeeder` | Data publik demo |
| `php artisan db:seed --class=DemoSeeder` | Seeder legacy (referensi `PackageTier` yang tidak lagi ada) |
| `php artisan create:owner` | Membuat akun Owner pertama |

### 16.3 Skrip composer

- `composer setup` — install, `.env`, key, migrate, npm build.
- `composer test` — `php artisan config:clear` + `php artisan test`.
- `composer dev` — `php artisan dev`.
- `vendor/bin/pint` — format kode.

### 16.4 Daftar periksa verifikasi deploy

1. `https://domain/` menampilkan situs ber-gaya (bukan judul Laravel).
2. `/signin` menampilkan formulir.
3. Gambar media dimuat (contoh: `/media/media/hero/…`) — pastikan yang dimuat adalah varian (ukuran kecil), bukan original.
4. `/.env` menolak akses (403/404).
5. Login per peran; backup + ekspor berfungsi.
6. `php artisan about` (bila shell tersedia) menunjukkan `Environment: production`.

## 17. Variabel Lingkungan

Variabel utama (`.env.example`):

| Variabel | Nilai/template | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `PT Tenda Roder Indonesia` | nama aplikasi |
| `APP_ENV` | `production` | lingkungan |
| `APP_KEY` | (diisi installer) | kunci aplikasi |
| `APP_DEBUG` | `false` | jangan true di produksi |
| `APP_URL` | `https://…` | kanonikal |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `id` / `en` | bahasa default |
| `APP_DEMO` | `false` (default) | label "contoh" pada mode demo |
| `DB_CONNECTION/DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD` | mysql/… | kredensial host |
| `SESSION_DRIVER` | `database` | sesi database |
| `CACHE_STORE` | `database` | cache database |
| `QUEUE_CONNECTION` | `database` | antrian database |
| `SESSION_LIFETIME` | `120` | menit |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS |
| `MAIL_MAILER` | `log` | mail log (sementara) |
| `BCRYPT_ROUNDS` | `12` | iterasi bcrypt |

## 18. Integrasi CI dan Toolchain

- **Git**: repositori Git lokal; cabang kerja `main`; alur mengikuti aturan proyek (tidak push otomatis dari sesi dokumentasi).
- **GitLab CI**: `.gitlab-ci.yml` menyiapkan SAST (keamanan aplikasi statis) — disiapkan sebagai langkah lanjutan.
- **Composer scripts**: `setup`, `dev`, `test` (menjalankan `php artisan config:clear` lalu `php artisan test`); `vendor/bin/pint` untuk format.
- **Vite**: `vite.config.js`; `npm run build` menghasilkan aset di `public/build/`.

## 19. Inventaris Controller

| Area | Controller | Tanggung jawab utama |
| --- | --- | --- |
| Auth | `LoginController`, `RegisterController`, `TwoFactorController`, `InitialPasswordController` | masuk/daftar, 2FA, ganti password awal |
| Publik | `HomeController`, `CatalogueController`, `GalleryController`, `PromotionController`, `TestimonialController`, `AreaController`, `BlogController`, `PageController`, `SitemapController`, `BookingController`, `ConsultationController` | situs publik, gerbang, SEO teknis |
| Client | `ClientDashboardController` | dashboard client (scoping per client) |
| Dashboard | `DashboardController` | dashboard Staff/Manager |
| Event | `EventController` | CRUD event + kebutuhan |
| Vendor | `VendorController`, `EventVendorController` | CRUD vendor + relasi |
| Budget | `BudgetController`, `PengeluaranController` | anggaran + pengeluaran + approve Manager |
| Order | `OrderController` | antrian inquiry (confirm/reject/create-event/complete/notes) |
| Content | `ContentController` | workspace usulan konten |
| Manager | `StaffController` | kelola akun staff |
| Owner | `OwnerDashboardController`, `ApprovalController`, `ManagerController`, `WebManagerController` | ringkasan, persetujuan, kelola Manager/Web Manager |
| Reports | `ReportController`, `OwnerReportController`, `AuditLogController` | laporan, print/CSV, audit |
| Web Manager | `DashboardController`, `MediaController`, `ContentController`, `SiteSettingController`, `SeoController`, `UserController`, `MaintenanceController`, `AuditController` | platform |
| Preferensi | `LocaleController`, `ThemeController` | bahasa/tema |

## 20. Kamus Data Tambahan

### 20.1 `events`, `kebutuhan_events`, `vendors`, `event_vendors`

`events`: `nama_event` (string), `tanggal_event` (date, index), `lokasi` (string), `deskripsi` (text), `status_event` (enum), `client_id` (FK users nullable, nullOnDelete), softDeletes.

`kebutuhan_events`: `event_id` (FK events, cascade), `nama_kebutuhan` (string), `jumlah` (unsignedInteger), `harga` (unsignedBigInteger), softDeletes.

`vendors`: `nama_vendor` (string), `jenis_vendor` (string), `alamat` (text), `kontak` (string), `status_vendor` (enum, index), softDeletes.

`event_vendors`: `event_id`, `vendor_id`, `kebutuhan_event_id` (tiga FK restrict), `status_vendor` (enum, default Menunggu Persetujuan), `alasan_penolakan` (text), softDeletes.

### 20.2 `budget_events`, `pengeluaran`

`budget_events`: `event_id` (FK cascade), `nama_anggaran`, `kategori_biaya`, `anggaran` (unsignedBigInteger), `keterangan` (text), `status_budget` (enum, default Menunggu Persetujuan), `catatan_penolakan` (text), softDeletes.

`pengeluaran`: `budget_event_id` (FK cascade), `tanggal_pengeluaran` (date, index), `jumlah` (unsignedBigInteger), `keterangan` (text), softDeletes.

### 20.3 Konten governance: `catalog_items`, `catalog_packages`, `gallery_albums`, `gallery_album_media`, `promotions`, `testimonials`

`catalog_items`: `nama`, `slug` (unik), `deskripsi`, `kapasitas`, `ketersediaan` (enum), `harga_m2` (unsignedBigInteger nullable), `media_id` (FK media nullable), `urutan` (unsignedSmallInteger), `status`, `penulis_id`, `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`, softDeletes.

`catalog_packages`: `catalog_item_id` (FK cascade), `tier` (string), `harga` (unsignedBigInteger), `keterangan`; unik (item, tier).

`gallery_albums`: `event_id` (nullable), `nama_acara`, `jenis_acara` (enum, index), `tanggal_acara`, `lokasi`, `keterangan`, `status`, `penulis_id`, `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`, softDeletes.

`gallery_album_media`: `gallery_album_id` (FK cascade), `media_id` (FK cascade), `urutan`, `keterangan`; unik (album, media).

`promotions`: `judul`, `potongan` (50), `keterangan`, `mulai`, `selesai` (date), `urutan`, `status`, `penulis_id`, `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`, softDeletes.

`testimonials`: `kutipan` (text), `pemberi` (string), `konteks` (string), `urutan`, `status`, `penulis_id`, `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`, softDeletes.

### 20.4 `konten_situs` dan `site_settings`

`konten_situs`: `jenis` (area/artikel), `slug` (unik per jenis), `judul`, `ringkasan`, `isi`, `jenis_artikel` (nullable), `event_id` (nullable), `parent_id` (self, nullable), `status`, `penulis_id`, `media_id` (nullable), meta ID/EN (judul/ringkasan/isi/meta_title/meta_description + _en), `disetujui_oleh`, `disetujui_pada`, `catatan_penolakan`, timestamps.

`site_settings`: `kunci` (unik), `kelompok` (SettingGroup), `nilai` (JSON), timestamps.

## 21. Alur Persetujuan Terperinci

### 21.1 Anggaran (budget)

1. Staff (dengan izin tulis budgeting) atau Manager membuat baris anggaran → status **Menunggu Persetujuan**.
2. Manager (`/manager/budgets/{budget}/approve`) atau Owner (`/owner/approvals/budget/{budget}/approve`) menyetujui → dalam satu transaksi: status menjadi **Disetujui**, `ApprovalSnapshotRecorder` membekukan data (`anggaran`, `realisasi`, `sisa`, `status_batas`, nama event), dan `AuditLogger` menulis aksi `setujui` (entity `budget`).
3. Penolakan: status **Ditolak** + `catatan_penolakan`; tidak ada snapshot (tidak ada status disetujui yang dibekukan).
4. Kondisi: baris harus masih berstatus Menunggu; snapshot kedua tidak pernah ditulis.

### 21.2 Kerja sama vendor (event_vendor)

1. Staff/Manager menghubungkan vendor ke kebutuhan event → status **Menunggu Persetujuan**.
2. Owner (`/owner/approvals/vendor/{eventVendor}/approve`) menyetujui → status **Disetujui**, snapshot entity `event_vendor` (membawa nama event, vendor, kebutuhan, status), audit `setujui` (entity `vendor`).
3. Penolakan: status **Ditolak** + alasan.

### 21.3 Konten (content)

1. Staff Marketing membuat usulan melalui workspace `/content/{type}` → status **Menunggu**.
2. Owner (`/owner/approvals/content/{type}/{id}/approve`) menyetujui → status **Disetujui**, field persetujuan diisi, audit `setujui` (entity `konten`); konten tayang di situs publik.
3. Penolakan: status **Ditolak** + alasan.

## 22. Tabel Pembatasan (Rate Limiting)

| Rute/aksi | Limit | Kunci limiter |
| --- | --- | --- |
| `POST /signin` | 10/menit/IP | `signin` |
| `POST /register` | 10/menit/IP | `register` |
| `POST /booking` | 10/menit/IP | `booking` |
| `POST /consultation` | 10/menit/IP | `consultation` |
| `POST /two-factor/enrol` | 6/menit/IP | `two-factor-enrol` |
| `POST /two-factor/challenge` | 6/menit/IP | `two-factor-challenge` |
| Tebakan kode 2FA | 5/menit per (IP, akun) | `two_factor:<ip>:<id>` |
| Backstop kode 2FA | 20/menit per akun | `two_factor_account:<id>` |

Pesan 429 ditangani secara global (bilingual ID/EN) melalui `ThrottleRequestsException` render hook.

## 23. Peta File Kunci

| Aspek | File |
| --- | --- |
| Rute | `routes/web.php` |
| Pipeline middleware | `bootstrap/app.php` |
| Keamanan akun | `app/Http/Middleware/{EnsureAccountIsActive,EnforceIdleTimeout,ForceInitialPasswordChange,EnsureSiteIsNotUnderMaintenance,SecurityHeaders,LocaleMiddleware}.php` |
| Model izin | `app/Models/User.php`, `app/Policies/UserPolicy.php`, `app/Enums/{Role,Module,StaffSubclass}.php` |
| Audit | `app/Audit/AuditLogger.php`, `app/Audit/AuditLogBuilder.php`, `app/Models/AuditLog.php` |
| Snapshot | `app/Approvals/ApprovalSnapshotRecorder.php`, `app/Models/ApprovalSnapshot.php` |
| Anggaran | `app/Budget/BudgetSummary.php`, `app/Http/Controllers/Budget/` |
| Media | `app/Support/DisplayVariant.php`, `app/Models/Media.php`, `app/Http/Controllers/WebManager/MediaController.php`, `app/Console/Commands/DisplayVariantsCommand.php` |
| Konten | `app/Content/ContentType.php`, `app/Http/Controllers/Content/ContentController.php` |
| Persetujuan Owner | `app/Http/Controllers/Owner/ApprovalController.php` |
| Deployment | `scripts/build-cpanel-bundle.sh`, `deploy/install.php`, `deploy/README-cpanel-root.md` |
| Data demo | `database/seeders/DemoOperationalSeeder.php`, `database/seeders/DemoPublicSeeder.php`, `database/seeders/DemoSeeder.php` |

## 24. Inventaris Rute Lengkap

Rute utama (nama rute di dalam tanda kurung):

**Auth & akun**
- `GET/POST /signin` (`login`), `POST /logout` (`logout`), `GET/POST /register` (`register`)
- `GET/POST /two-factor/enrol` (`auth.two-factor.enrol`), `GET/POST /two-factor/challenge` (`auth.two-factor.challenge`)
- `GET/POST /password/awal` (`password.awal.edit/update`)

**Role landing**
- `GET /client` (`client.dashboard`), `GET /dashboard` (`dashboard`), `GET /owner` (`owner.dashboard`), `GET /admin` (`admin.dashboard`)

**Event**
- `GET /events` (`events.index`), `GET/POST /events/create` (`events.create/store`), `GET /events/{event}` (`events.show`)
- `GET/POST /events/{event}/edit` (`events.edit/update`), `GET/POST /events/{event}/delete` (`events.delete/destroy`)
- `GET/POST /events/{event}/kebutuhan/create` (`events.kebutuhan.create/store`), `GET/POST /events/{event}/kebutuhan/{kebutuhan}/edit` (`events.kebutuhan.edit/update`), `POST /events/{event}/kebutuhan/{kebutuhan}/delete` (`events.kebutuhan.destroy`)
- `GET/POST /events/{event}/vendor/create` (`events.vendor.create/store`), `GET/POST /events/{event}/vendor/{eventVendor}/edit` (`events.vendor.edit/update`), `POST /events/{event}/vendor/{eventVendor}/delete` (`events.vendor.destroy`)

**Vendor**
- `GET /vendors` (`vendors.index`), `GET/POST /vendors/create` (`vendors.create/store`), `GET /vendors/{vendor}` (`vendors.show`), `GET/POST /vendors/{vendor}/edit` (`vendors.edit/update`), `POST /vendors/{vendor}/delete` (`vendors.destroy`)

**Anggaran**
- `GET /budgets` (`budgets.index`), `GET/POST /budgets/create` (`budgets.create/store`), `GET/POST /budgets/{budget}/edit` (`budgets.edit/update`), `POST /budgets/{budget}/delete` (`budgets.destroy`)
- `GET/POST /budgets/{budget}/pengeluaran/create` (`budgets.pengeluaran.create/store`), `GET/POST /budgets/{budget}/pengeluaran/{pengeluaran}/edit` (`budgets.pengeluaran.edit/update`), `POST /budgets/{budget}/pengeluaran/{pengeluaran}/delete` (`budgets.pengeluaran.destroy`)
- `POST /manager/budgets/{budget}/approve` (`manager.budgets.approve`)

**Antrian order**
- `GET /inquiries` (`inquiries.index`), `GET /inquiries/{order}` (`inquiries.show`)
- `POST /inquiries/{order}/confirm` (`inquiries.confirm`), `POST /inquiries/{order}/reject` (`inquiries.reject`), `POST /inquiries/{order}/create-event` (`inquiries.create-event`), `POST /inquiries/{order}/complete` (`inquiries.complete`), `POST /inquiries/{order}/notes` (`inquiries.notes`)

**Manager**
- `GET /manager/staff` (`manager.staff.index`), `GET/POST /manager/staff/create` (`manager.staff.create`), `POST /manager/staff/{user}/revoke` (`manager.staff.revoke`), `POST /manager/staff/{user}/reactivate` (`manager.staff.reactivate`), `GET/POST /manager/staff/{user}/permissions` (`manager.staff.permissions.edit/update`)

**Owner**
- `GET /owner/managers` (`owner.managers.index`), `GET/POST /owner/managers/create` (`owner.managers.create`), `POST /owner/managers/{user}/revoke` (`owner.managers.revoke`), `POST /owner/managers/{user}/reactivate` (`owner.managers.reactivate`)
- `GET /owner/web-manager` (`owner.web-manager.index`), `GET/POST /owner/web-manager/create` (`owner.web-manager.create`), `POST /owner/web-manager/{user}/revoke` (`owner.web-manager.revoke`)
- `GET /owner/approvals` (`owner.approvals.index`), `POST /owner/approvals/vendor/{eventVendor}/approve|reject`, `POST /owner/approvals/budget/{budget}/approve|reject`, `POST /owner/approvals/content/{type}/{id}/approve|reject`
- `GET /owner/reports` (`owner.reports.index`), `GET /owner/reports/print` (`owner.reports.print`), `GET /owner/reports/export.csv` (`owner.reports.export.csv`)
- `GET /owner/audit` (`owner.audit.index`)

**Laporan**
- `GET /reports` (`reports.index`), `GET /reports/print` (`reports.print`), `GET /reports/export.csv` (`reports.export.csv`)

**Workspace konten**
- `GET /content` (`content.index`), `GET/POST /content/{type}/create` (`content.create/store`), `GET/POST /content/{type}/{id}/edit` (`content.edit/update`), `GET/POST /content/{type}/{id}/delete` (`content.delete/destroy`)

**Web Manager**
- Media: `GET /admin/media` (`admin.media.index`), `GET/POST /admin/media/create`, `GET /admin/media/{media}` (`admin.media.show`), `GET/POST /admin/media/{media}/edit`, `GET/POST /admin/media/{media}/replace`, `GET/POST /admin/media/{media}/delete`
- Konten: `GET /admin/content`, `GET/POST /admin/content/create`, `GET /admin/content/{konten}`, `GET/POST /admin/content/{konten}/edit`, `GET /admin/content/{konten}/history`, `POST /admin/content/{konten}/restore/{log}`, `GET/POST /admin/content/{konten}/delete`
- Pengaturan: `GET/POST /admin/site` (`admin.site/update`); SEO: `GET /admin/seo`, `POST /admin/seo/robots`, redirects CRUD + impor/ekspor
- Pengguna: `GET /admin/users`, `GET/POST /admin/users/create`, `GET/POST /admin/users/{user}/permissions`, `GET/POST /admin/users/{user}/password`, `POST /admin/users/{user}/revoke|reactivate`
- Pemeliharaan: `GET /admin/maintenance`, `POST /admin/maintenance/cache|backup|export|mode`; audit: `GET /admin/audit`

**Publik & preferensi**
- `GET /` (`home`), `/catalogue` (`catalogue.index`), `/gallery` (`gallery.index`), `/gallery/{album}`, `/promotions`, `/testimonials`, `/about`, `/contact`, `/terms`, `/privacy`, `/permits`, `/how`, `/faq`, `/areas`, `/areas/{slug}`, `/blog`, `/blog/{slug}`
- `GET /booking` (`booking`), `POST /booking` (`booking.store`), `GET /consultation` (`consultation.create`), `POST /consultation` (`consultation.store`)
- `GET /set-locale/{locale}` (`locale.set`), `GET /set-theme` (`theme.set`)
- `GET /sitemap.xml` (`seo.sitemap`), `GET /robots.txt` (`seo.robots`)
- `GET /media/{path}` (`media.file`), `GET /storage/{path}` (`storage.file`)
- Demo shortcuts: `/staff.php`, `/manager.php`, `/owner.php`; health: `/up`

---

## 25. Diagram Arsitektur Lapisan

Satu permintaan web mengalir melewati lapisan-lapisan berikut: **Browser → Route → Middleware (grup web) → Controller → Model/Basis data dan Storage media**. Blade menghasilkan tampilan; aset CSS/JS tidak di-*bundle* dari build Vite (`public/build/`).

```mermaid
flowchart TB
    subgraph klien["Klien"]
        Browser([Peramban / Browser])
    end

    subgraph laravel["Aplikasi Laravel (server)"]
        direction TB
        route[/Route<br/>routes/web.php/]
        subgraph mw["Middleware — grup web"]
            mw_sec[SecurityHeaders]
            mw_sess[StartSession]
            mw_ck[EncryptCookies]
            mw_loc[LocaleMiddleware]
        end
        ctrl[Controller]
        model[Model Eloquent<br/>app/Models]
        db[(Basis data<br/>MySQL / MariaDB)]
        media[Storage media<br/>storage/app/public/media]
        blade[View Blade]
        asset[Aset Vite<br/>public/build]
    end

    Browser --> route
    route --> mw
    mw --> ctrl
    ctrl --> model
    model --> db
    ctrl --> media
    ctrl --> blade
    blade --> asset
```

Catatan: `SecurityHeaders` terpasang global; `StartSession` dan `EncryptCookies` adalah middleware bawaan Laravel; `LocaleMiddleware` ditambahkan ke grup web (lihat §13). Blade ikut saat controller meminta view; aset (`public/build/`) diminta oleh browser secara terpisah setelah HTML dimuat.

## 26. Diagram Deployment cPanel

Host cPanel memakai **merged root**: dokumen root sama dengan root akun, sehingga `index.php`, `.htaccess`, `build/`, `storage/app/public/media`, `bootstrap/`, dan `vendor/` hidup di satu tingkat. `install.php` (one-shot) menulis kredensial MySQL ke `.env` dan mengimpor SQL. `storage/framework` harus dapat ditulis; `.env` dan `vendor/` dilarang diakses lewat web.

```mermaid
flowchart TB
    subgraph host["Host cPanel — dokumen root = root akun (merged root)"]
        direction TB
        idx[index.php]
        hta[.htaccess]
        bld[build/ — aset Vite]
        med[storage/app/public/media — berkas & varian]
        bts[bootstrap/ — auto-loading]
        vend[vendor/ — dependensi Composer]
        frw[storage/framework — dapat ditulis (sesi/cache/views)]
        n1[.env — dilarang diakses web]
        n2[vendor/ — dilarang diakses web]
    end

    inst[install.php — one-shot]
    dbs[(MySQL Database)]

    idx --> inst
    inst --> dbs
    n1 -. "ditolak .htaccess (403)" .-> hta
    n2 -. "ditolak .htaccess (403)" .-> hta
```

## 27. ERD Ringkas

Entitas di bawah memakai **nama tabel sesuai kode**. Hanya relasi kunci yang ditampilkan; detail kolom ada di §4 dan §14.

```mermaid
erDiagram
    users ||--o{ orders : "memesan"
    users ||--o{ events : "sebagai client (nullable)"
    users ||--o{ media : "mengunggah (diunggah_oleh)"
    users ||--o{ audit_logs : "aktor"
    users ||--o{ approval_snapshots : "approver"
    orders ||--|{ order_items : "berisi baris"
    orders }o--o| events : "menjadi event"
    events ||--o{ kebutuhan_events : "memiliki kebutuhan"
    events ||--o{ budget_events : "memiliki anggaran"
    events ||--o{ event_vendors : "memakai vendor"
    vendors ||--o{ event_vendors : "terhubung ke event"
    kebutuhan_events ||--o{ event_vendors : "untuk kebutuhan ini"
    budget_events ||--o{ pengeluaran : "direalisasikan"
```

## 28. Alur Hidup Permintaan

### 28.1 Memuat halaman publik (`GET /`)

```mermaid
sequenceDiagram
    actor B as Browser
    participant R as Route
    participant M as Middleware (grup web)
    participant C as HomeController
    participant V as View Blade
    participant A as Aset (public/build)

    B->>R: GET /
    R->>M: teruskan permintaan
    M->>M: mulakan sesi, decrypt cookie, lokal, header aman
    M->>C: panggil controller
    C-->>V: render view (data beranda)
    V-->>B: HTML
    B->>A: minta CSS/JS
    A-->>B: berkas aset (Vite build)
```

### 28.2 Submit booking (`POST /booking`)

```mermaid
sequenceDiagram
    actor B as Browser (Client masuk)
    participant R as Route
    participant Q as StoreBookingRequest
    participant C as BookingController
    participant D as Database (transaksi)
    participant L as AuditLogger
    participant P as Dashboard Client

    B->>R: POST /booking (form)
    R->>Q: validasi & otorisasi (non-Client → 403)
    Q->>C: lolos validasi
    C->>D: mulai DB::transaction
    C->>D: buat Order (jenis, client_id, fakta)
    C->>D: buat OrderItem per paket (membekukan nama/tier/harga)
    C->>L: catat 'buat' entity 'event' (id order)
    D->>C: commit bersama
    C->>P: redirect + flash order_created
```

### 28.3 Unggah media (`POST /admin/media/create`)

```mermaid
sequenceDiagram
    actor W as Web Manager
    participant C as MediaController
    participant F as Disk media (storage/app/public/media)
    participant D as Database
    participant V as DisplayVariant
    participant L as AuditLogger

    W->>C: POST /admin/media/create (form)
    C->>F: simpan berkas asli (path media/{folder}/{ulid}.{ext})
    C->>D: buat baris Media
    C->>V: DisplayVariant::ensure(media)
    V->>F: tulis {stem}-display.{ext} (di luar transaksi DB)
    V-->>C: ok, atau false → dicatat warning
    C->>L: catat 'buat' entity 'media'
```

## 29. Indeks File Kunci

| Konsep | Jalur file | Tujuan |
| --- | --- | --- |
| Rute web | `routes/web.php` | Mendefinisikan semua URL, middleware per rute, throttle, gerbang |
| Pipeline aplikasi | `bootstrap/app.php` | Registrasi middleware global + grup web |
| Controller publik | `app/Http/Controllers/Public/` | Home, Catalogue, Gallery, Area, Blog, Booking, Consultation |
| Dashboard & role landing | `app/Http/Controllers/{Client,Owner,WebManager}/` | Landing per peran |
| Model media | `app/Models/Media.php` | Baris media; kontrak URL `/media/` |
| Varian tampilan | `app/Support/DisplayVariant.php` | Kapsul resolusi, konversi gambar (GD) |
| Perintah backfill varian | `app/Console/Commands/DisplayVariantsCommand.php` | `media:display-variants` |
| Middleware lokal | `app/Http/Middleware/LocaleMiddleware.php` | Mengaplikasikan cookie bahasa id/en |
| Middleware keamanan | `app/Http/Middleware/SecurityHeaders.php` | Header aman pada setiap respons |
| Audit | `app/Audit/AuditLogger.php` | Satu-satunya jalur tulis log audit |
| Snapshot persetujuan | `app/Approvals/ApprovalSnapshotRecorder.php` | Membekukan data saat approve |
| Ringkasan anggaran | `app/Budget/BudgetSummary.php` | Hitungan anggaran/realisasi/persen |
| Policy izin | `app/Policies/UserPolicy.php` | Guard per peran |
| Migrasi | `database/migrations/` | Skema tabel (`users` … `media`) |
| Seeder demo | `database/seeders/DemoOperationalSeeder.php`, `DemoPublicSeeder.php` | Data contoh |
| Dump SQL | `database/dumps/sql.zip` | Impor alternatif (tanpa artisan) |
| View publik | `resources/views/public/` | Blade situs publik |
| Aset build | `public/build/` | Hasil `npm run build` (Vite) |
| Konfigurasi disk | `config/filesystems.php` | Disk `media`, `local` |
| Installer deploy | `deploy/install.php` | One-shot: MySQL, `.env`, hapus diri |
| Skrip bundle | `scripts/build-cpanel-bundle.sh` | Merakit bundle cPanel merged-root |
| Template lingkungan | `.env.example` | Templat variabel lingkungan (tanpa secret) |
| Pengujian | `tests/Feature/` | PHPUnit (fitur per modul) |

## 30. Glosarium

| Istilah | Definisi |
| --- | --- |
| Route | Peta URL ke kode: "saat pengguna membuka `/events`, jalankan controller ini". |
| Controller | Kelas PHP yang mengatur satu permintaan: membaca input, memanggil model, memilih view. |
| Model | Perwakilan satu tabel database di kode (Eloquent); berisi aturan data dan relasi. |
| Migration | Skrip yang membuat/mengubah struktur tabel database secara terversi. |
| Seeder | Skrip pengisi data contoh (demo) ke database. |
| Blade | Mesin template Laravel: file view dengan sintaks `{{ }}`. |
| Middleware | Lapisan filter yang berjalan sebelum/sesudah controller (mis. sesi, header aman). |
| Session | Data sementara per pengguna (login) yang disimpan di server (di sini: database). |
| Cookie | Potongan data kecil yang disimpan browser (mis. pilihan bahasa). |
| `.env` | File konfigurasi lingkungan (kunci aplikasi, kredensial database) — tidak pernah dibagikan. |
| artisan | Perintah CLI Laravel (`php artisan …`) untuk tugas seperti migrasi dan serve. |
| Composer | Manajer paket PHP (menginstal Laravel dan dependensinya). |
| npm / Vite | Toolchain aset frontend: `npm run build` menghasilkan CSS/JS di `public/build/`. |
| DB / query | Basis data; pertanyaan untuk membaca/menulis data. |
| Transaksi | Blok operasi database yang commit bersama atau dibatalkan semua (atomik). |
| Kapsul (cap) | Batas piksel sisi panjang untuk varian gambar per folder. |
| Varian tampilan (display variant) | Salinan gambar terkompresi (`{stem}-display.{ext}`) untuk disajikan ke publik. |
| Kontrak URL | Aturan URL baku untuk media: stringmedia/` + path baris. |
| Gerbang (gate) | Layar penjelas sebelum login yang mengarahkan guest ke sign-in (mis. `/booking`). |
| Snapshot persetujuan | Data beku yang direkam saat persetujuan; tidak bisa diubah. |
| Audit log append-only | Catatan aksi yang hanya bisa ditambah, tidak pernah diubah/dihapus. |
| Dual-bahasa | Konten tersedia dalam Indonesia (id) dan Inggris (en); dipilih lewat cookie. |

## 31. Studi Kasus Berjalan: Seminar Teknologi

Contoh dari `Report.md`: event **E001 Seminar Teknologi** (`10-10-2026`, Tangerang) memiliki **anggaran Rp10.000.000**, **pengeluaran Rp8.500.000**, sisa **Rp1.500.000**, dan **persentase penggunaan 85%**. Berikut seluruh alurnya dalam sistem.

1. **Pembuatan event** — Staff (sub-kelas admin_event, dengan toggle tulis event) atau Manager membuat event E001: nama, tanggal, lokasi, deskripsi; status awal *Direncanakan*. Setiap aksi tercatat di audit log.
2. **Kebutuhan** — Staff menambahkan kebutuhan ke `kebutuhan_events`: tenda, sound system, kursi, meja, konsumsi. Masing-masing dengan jumlah dan harga perkiraan.
3. **Vendor** — Vendor dihubungkan ke kebutuhan lewat `event_vendors` (mis. CV Maju Jaya → tenda, Sound Pro → sound system, Catering Jaya → konsumsi, Dekorasi Indah → dekorasi). Relasi berstatus *Menunggu Persetujuan*; Owner menyetujui → status *Disetujui* + snapshot `event_vendor` + audit `setujui`.
4. **Anggaran & pengeluaran** — Manager/Staff membuat baris `budget_events` (anggaran per kategori) lalu mencatat `pengeluaran` (realisasi). **Ringkasan dihitung oleh `BudgetSummary` dari data, bukan hardcoded**: total anggaran = Σ anggaran baris = Rp10.000.000; total realisasi = Σ jumlah pengeluaran = Rp8.500.000; sisa = 10.000.000 − 8.500.000 = Rp1.500.000; persentase = (8.500.000 ÷ 10.000.000) × 100 = **85%**. Tambah pengeluaran baru → persentase berubah mengikuti data.
5. **Persetujuan** — Manager (`/manager/budgets/{budget}/approve`) atau Owner menyetujui baris anggaran. Dalam satu transaksi: status → *Disetujui*, `ApprovalSnapshotRecorder` **membekukan** data (`anggaran`, `realisasi`, `sisa`, `status_batas`, nama event), dan audit mencatat `setujui`.
6. **Laporan Owner** — `OwnerReportController` membaca **snapshot terbaru per entitas** (`approved_at` cutoff), bukan data hangat. Karena snapshot immutable, laporan Owner tetap menampilkan angka persetujuan yang disahkan meskipun data hangat kemudian diubah (mis. pengeluaran dihapus atau ditambah setelah approve).
7. **Audit** — seluruh langkah (buat/ubah/approve) membentuk jejak append-only; Owner/Web Manager bisa memeriksa di `/owner/audit` / `/admin/audit`.

**Angka 85% bukan nilai tersimpan.** Ia dihitung saat diminta dari data `budget_events` + `pengeluaran`. **Snapshot membuat laporan Owner kebal** terhadap perubahan data hangat: apa yang dilihat Owner adalah keadaan yang dibekukan pada saat persetujuan.

## 32. Prinsip Desain

- **Audit immutable** — log hanya bertambah; tidak ada jalur mengubah/menghapus. Alasannya: kepercayaan dan jejak pertanggungjawaban, bahkan terhadap admin sendiri.
- **Varian gambar + kapsul** — setiap folder punya batas piksel; situs publik menyajikan varian terkompresi, original tetap tersimpan. Alasannya: halaman cepat, hemat bandwidth.
- **Kontrak URL `/media/` + path** — URL media stabil dan deterministik tanpa symlink storage. Alasannya: mudah dicache, mudah diverifikasi.
- **Gerbang booking** — `/booking` terbuka untuk menjelaskan alur, tetapi `POST` menolak guest dan non-Client. Alasannya: menolak spam, memaksa login wajar.
- **Pemisahan MVC** — route/controller/model/view terpisah. Alasannya: mudah dicari, diuji, diganti.
- **Dual-bahasa** — copy per controller (array `COPY` id/en + helper `tval()`). Alasannya: melayani audiens Indonesia dan Inggris tanpa duplikasi view.
- **Placeholder jujur** — harga katalog dan label diberi tanda "contoh" (`label_contoh`, `APP_DEMO`). Alasannya: tidak menyesatkan calon client; situs bukan toko online.

## 33. Panduan Menjalankan Lokal

Prasyarat: **PHP ≥ 8.3**, **Composer**, **Node.js/npm**, dan **MySQL/MariaDB** berjalan di mesin Anda.

1. `composer install` — menginstal dependensi PHP (Laravel dan lainnya).
2. `cp .env.example .env` — salin templat lingkungan, lalu isi bagian `DB_*` (mis. `DB_DATABASE=tendaroder`, `DB_USERNAME=root`, `DB_PASSWORD=…`). Buat database `tendaroder` di MySQL bila belum ada.
3. `php artisan key:generate` — buat `APP_KEY` (perlu sebelum aplikasi berjalan).
4. `php artisan migrate --seed` — buat tabel lalu isi data contoh. Alternatif: impor `database/dumps/sql.zip` (unzip → impor `install.sql` via `mysql` atau phpMyAdmin).
5. `npm install` — menginstal dependensi frontend.
6. `npm run build` — merakit aset Vite ke `public/build/` (atau `npm run dev` selama pengembangan).
7. `php artisan serve` — server dev; buka `http://127.0.0.1:8000`.
8. `php artisan test` — verifikasi suite pengujian (1030 pass / 4 skipped).

Troubleshooting umum:

- **Error 500** — periksa `.env` (`APP_KEY` terisi? `DB_*` benar?) dan bersihkan cache bootstrap: `php artisan config:clear && php artisan route:clear && php artisan view:clear`.
- **Port sibuk** — `php artisan serve --port=8001`.
- **CSS ketinggalan/tidak bergaya** — jalankan ulang `npm run build`; pastikan memakai hasil build terbaru (bukan cache lama).

## 34. FAQ Teknis Siswa

**Apa bedanya route dan controller?**
Route menghubungkan URL ke aksi (mis. `GET /events` → `EventController@index`). Controller berisi logika aksi itu: membaca input, memanggil model, mengembalikan view.

**Kenapa audit tidak bisa diubah?**
Karena `AuditLog` menolak semua operasi `update`/`delete` di tingkat model dan builder; satu-satunya jalur tulis adalah `AuditLogger::record()`. Ini menjamin jejak aksi tidak bisa dipalsukan, bahkan oleh admin.

**Kenapa ada dua folder media?**
`storage/app/public` adalah basis storage warisan (mis. gambar lama), sedangkan `storage/app/public/media` adalah pustaka media baru. Rute `/media/{path}` dan `/storage/{path}` melayani keduanya lewat satu fungsi stream.

**Apa itu middleware?**
Lapisan filter yang berjalan sebelum controller: sesi, decrypt cookie, lokal, header keamanan, status akun, dll. Di sini ada di grup web (`bootstrap/app.php`).

**Bagaimana varian gambar bekerja?**
Saat unggah, `MediaController` menyimpan original lalu memanggil `DisplayVariant::ensure()`; file sibling `{stem}-display.{ext}` ditulis (resize ke kapsul folder, kualitas 78). `Media::url()` memilih varian bila ada, original jika tidak. Backfill: `php artisan media:display-variants`.

**Apa maksud snapshot?**
Snapshot adalah cuplikan data yang dibekukan saat persetujuan (`ApprovalSnapshotRecorder`). Setelah disetujui, isinya tidak berubah, sehingga laporan Owner memakai angka yang disahkan, bukan data yang berubah-ubah.

**Bagaimana bahasa Indonesia/Inggris diaktifkan?**
`LocaleMiddleware` membaca cookie `tendaroder-locale`; tautan `/set-locale/{locale}` (id|en) mengganti cookie. Copy hidup di array `COPY` per controller; `tval()` memilih baris sesuai lokal.

**Bagaimana cara menambahkan halaman baru?**
Tambahkan rute di `routes/web.php` → buat controller (atau metode baru di controller publik) → buat view Blade di `resources/views/`. Data dipakai lewat model/query; bila perlu izin, gunakan `Gate::authorize(...)` di controller.
