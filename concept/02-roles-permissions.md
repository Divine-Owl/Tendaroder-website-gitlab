# 02 — Roles & Permissions / Peran & Izin

## Peran / Roles

Lima peran operasional, ditambah satu peran teknis.
(Five operational roles, plus one technical role.)

| Peran / Role | Ringkasan / Summary |
|---|---|
| **Guest** | Pengunjung belum login. Melihat seluruh situs publik (beranda, katalog, tentang, promo, testimoni, kontak, dll) dan dapat **mendaftar**. Tidak dapat memesan tanpa akun. |
| **Client** | Pelanggan (login, didaftarkan dengan email/telepon/password). Memesan & konsultasi online, melihat pemesanan & event miliknya sendiri + ringkasan anggaran. |
| **Staff** | Karyawan internal. Sub-kelas dengan akses per-modul (lihat bawah). Marketing dapat mengusulkan perubahan konten. |
| **Manager** | CRUD operasional penuh; membuat/revoke akun staff; mengusulkan perubahan konten; mengelola katalog (`manage-catalog`: kategori + item; menyetujui/menolak item); tidak boleh menyentuh akun Owner. |
| **Owner** | Tinjauan read-only, mengelola akun Manager, menyetujui anggaran/kerja sama/**perubahan konten**, ekspor laporan. |
| **Vendor** | Akun pemasok, dibuat Manager dari data vendor. Melihat penugasan dan **item katalognya sendiri** di `/vendor`, mengonfirmasi ketersediaan, dan mengarsipkan itemnya. Tanpa akses anggaran, vendor lain, atau modul internal. |
| **Web Manager** | Peran teknis (pemeliharaan situs): konten/media, akun, konfigurasi, backup. Tidak mengubah data operasional, snapshot, atau audit log. Dibuat/dicabut Owner. |

| Role | Summary |
|---|---|
| Guest | Not logged in. Views the whole public site (home, catalogue, about, promos, testimonials, contact, etc.) and can **register**. Cannot book without an account. |
| Client | Customer (logged in, registered with email/phone/password). Books & consults online, views only their own bookings/events + budget summary. |
| Staff | Internal employee. Sub-classes with per-module access (below). Marketing can propose content changes. |
| Manager | Full operational CRUD; creates/revokes staff accounts; proposes content changes; manages the catalogue (`manage-catalog`: categories + items; approves/rejects items); cannot touch Owner account. |
| Owner | Read-only review, administers Manager accounts, approves budgets/cooperation/**content changes**, exports reports. |
| Vendor | Supplier account, created by the Manager from the vendor record. Sees its own assignments and **catalogue items** on `/vendor`, confirms availability, and files its items. No budget, no other vendor, no internal module. |
| Web Manager | Technical role (site maintenance): content/media, accounts, configuration, backups. Cannot change operational data, snapshots, or the audit log. Created/revoked by the Owner. |

**Catatan (keputusan pemilik, 9 Nov 2026):** **Manager** memiliki editor foto hero
(`/manager/hero`); setiap peran memiliki pusat bantuan sendiri di `/bantuan` —
artikel ber-langkah yang ditulis Web Manager, dengan tautan peluncuran "Buka
panduan peran Anda" di dashboard perannya.

**Note (owner decision, 9 Nov 2026):** the **Manager** has a hero-photo editor
(`/manager/hero`); every role has its own help center at `/bantuan` —
step-by-step articles authored by the Web Manager, with a "Buka panduan peran
Anda" launchpad link on each role's dashboard.

## Peran Teknis — Web Manager / Technical Role

Akun pemeliharaan yang dipekerjakan pemilik usaha. Wewenangnya penuh atas
**platform situs**, tetapi tidak atas **data bisnis**.

A maintenance account hired by the business owner. Full authority over the
**site platform**, none over **business data**.

| Wewenang / Authority | Web Manager |
|---|---|
| Media Library (unggah/ganti/hapus, label "contoh") | ✅ |
| Konten publik langsung (tanpa usulan Owner) | ✅ |
| Akun Client, Staff, Manager | ✅ |
| Konfigurasi situs, tema, menu, SEO | ✅ |
| Backup, cache, mode pemeliharaan, ekspor data | ✅ |
| Baca audit log & snapshot | 👁 |
| Data operasional (Event, Vendor, Budget, Pengeluaran) | 👁 baca saja / read-only |
| Persetujuan anggaran/kerja sama/konten | ❌ |
| Ubah/hapus `Audit_Log` atau `Approval_Snapshot` | ❌ (append-only di lapisan basis data) |
| Buat/cabut akun Owner atau Web Manager lain | ❌ (hanya Owner) |

Detail layan: `pages/web-manager.md`. Pembuatan akun: `03-account-system.md`.

**Pemetaan kosakata modul Web Manager:** Web Manager **menulis** modul *Konten*
(media, konten, konfigurasi, SEO) dan **membaca** modul *Event*, *Vendor* dan
*Budgeting*. Ini kejelasan atas tabel di atas, bukan kewenangan baru.

Screen details: `pages/web-manager.md`. Account creation: `03-account-system.md`.

**The Web Manager's module-vocabulary mapping:** the Web Manager **writes** the
*Konten* module (media, content, configuration, SEO) and **reads** the *Event*,
*Vendor* and *Budgeting* modules. This is a clarification of the table above,
not a new power.

## Sub-kelas Staff / Staff Sub-classes

Staff dibagi menjadi sub-kelas tetap; Manager memilih sub-kelas saat membuat
akun dan mengatur sakelar baca/tulis per modul.

Staff is divided into fixed sub-classes; the Manager picks a sub-class when
creating an account and sets per-module read/write toggles.

| Sub-kelas / Sub-class | Fokus / Focus |
|---|---|
| Admin Event | Kelola data event & kebutuhan |
| Keuangan | Kelola anggaran & pengeluaran |
| Vendor | Kelola data vendor & kaitan event |
| Marketing | Kelola konten publik (katalog, galeri, blog, area layanan) |

## Matriks Izin / Permission Matrix

Akses modul per peran. ✅ = dapat, 👁 = read-only, ❌ = tanpa akses.
Web Manager tidak termasuk matriks operasional ini — lihat tabel peran teknis
di atas.

Module access per role. ✅ = allowed, 👁 = read-only, ❌ = no access.
The Web Manager is not part of this operational matrix — see the technical-role
table above.

### Modul Operasional / Operational Modules

| Modul / Module | Guest | Client | Staff | Manager | Owner |
|---|---|---|---|---|---|
| Katalog publik / Public catalog | ✅ | ✅ | ✅ | ✅ | 👁 |
| Pemesanan milik sendiri / Own bookings | ❌ | ✅ | ❌ | ❌ | ❌ |
| Event | ❌ | ❌ | per sub-kelas | ✅ | 👁 |
| Vendor | ❌ | ❌ | per sub-kelas | ✅ | 👁 |
| Budgeting | ❌ | 👁 (ringkasan) | per sub-kelas | ✅ | 👁 |
| Konten publik & SEO (katalog/galeri/blog/area) / Public & SEO content | ❌ | ❌ | per sub-kelas (propose) | ✅ (propose) | 👁 + persetujuan |
| Kelola katalog (kategori + item) / Manage catalogue (categories + items) | ❌ | ❌ | ❌ | ✅ (`manage-catalog`) | 👁 |
| Akun staff / Staff accounts | ❌ | ❌ | ❌ | ✅ | ❌ |
| Akun manager / Manager accounts | ❌ | ❌ | ❌ | ❌ | ✅ |
| Persetujuan anggaran/kerja sama/konten / Approval | ❌ | ❌ | ❌ | ❌ | ✅ |
| Laporan operasional (data terkini) / Operational reports (live data) | ❌ | ❌ | 👁 (per izin) | 👁 | 👁 |
| Laporan snapshot & audit log / Snapshot reports & audit log | ❌ | ❌ | ❌ | ❌ | 👁 + ekspor |

Web Manager membaca audit log (tanpa tulis) melalui `/admin/audit`;
`/owner/audit` hanya untuk Owner.

The Web Manager reads the audit log (no write) through `/admin/audit`;
`/owner/audit` is the Owner's.

### Mode tinjauan / Review mode

Web Manager dapat membuka tiga dashboard operasional — `/owner`, `/dashboard`
(Manager/Staff), dan `/client` — dalam **mode tinjauan**, yaitu mode yang
menyala **otomatis dari peran**, bukan tombol dan bukan parameter URL. Tidak
ada route, query string, atau header yang mematikan mode ini: penyamaran
diterapkan di server sebelum view menerima data, jadi HTML-nya sendiri tidak
pernah memuat fakta aslinya. Yang disamarkan: **nama** (event, vendor, klien,
kategori, item) menjadi label deterministik `Event A`, `Event B`, `Vendor A`,
… — baris yang sama memakai label yang sama di seluruh blok halaman — dan
**nilai uang** menjadi `Rp ••••••` (`—` bila kosong), termasuk di `aria-label`,
tabel cadangan `<details>`, dan atribut `title`. Yang tetap tampil:
persentase, jumlah, status, dan tanggal, karena bentuk layar harus tetap bisa
dinilai. Dashboard Client menampilkan satu klien representative yang deterministik
(akun klien ber-id terkecil), atau keadaan kosong bila belum ada klien. Peran
lain tidak berubah: Owner/Staff/Manager/Client melihat datanya sendiri apa
adanya, Guest tetap ke halaman masuk, dan peran lain tetap 403.

Portal vendor `/vendor` dan daftar itemnya `/vendor/items` dibuka dengan aturan
yang sama: Web Manager membaca **satu vendor representative yang deterministik**
(vendor ber-id terkecil) dengan nama-nama tersamar dan nilai uang tersamar.
Tidak ada tombol jawab, tidak ada tombol tambah/ubah/nonaktifkan, dan seluruh
POST portal (konfirmasi, tolak, simpan item) tetap menjawab **403** — Web
Manager membaca data operasional, tidak pernah menulisnya.

In English: the Web Manager may open the three operational dashboards
(`/owner`, `/dashboard`, `/client`) in **review mode**, which is **on by role
alone** — never a toggle, a query parameter, a route or a header. The
redaction happens on the server before the view is handed anything, so the
real facts are never in the HTML to be hidden by CSS. Names (events, vendors,
clients, categories, items) become deterministic labels — `Event A`,
`Vendor A`, … with the same row keeping the same label across every block —
and money amounts become `Rp ••••••` (`—` when absent), in the visible text,
in `aria-label`, in a chart's `<details>` fallback table and in `title`.
Percentages, counts, statuses and dates stay: the shape of the screen must
still be reviewable. The Client dashboard renders one deterministic
representative client (the lowest-id client account), or its empty state when
there is none. Every other role is unchanged: Owner, Staff, Manager and Client
see their own data as before, a guest still reaches the sign-in screen, and
any other role still answers 403.

The vendor portal `/vendor` and its item list `/vendor/items` open under the
same rule: the Web Manager reads **one deterministic representative vendor**
(the lowest-id vendor) with the names redacted and the money masked. There is
no answer button, no add/edit/deactivate control, and every portal POST
(confirm, decline, file an item) still answers **403** — the Web Manager reads
operational data, it never writes it.

### Aturan kunci / Key Rules

1. **Manager** tidak dapat mengubah/mencabut akun Owner, dan tidak dapat
   memberi izin lebih tinggi dari levelnya sendiri.
2. **Owner** read-only terhadap data operasional; hanya bertindak lewat
   persetujuan dan pengelolaan akun Manager.
3. **Vendor** memegang akun yang dibuat Manager dari data vendor (keputusan
   dibalik 2026-11-09). Ia hanya melihat penugasan dan item katalognya sendiri di
   `/vendor`, mengonfirmasi/menolak ketersediaan di sana, dan tidak punya akses
   ke anggaran, vendor lain, atau modul internal mana pun. Jawaban vendor
   berdampingan dengan persetujuan staff/Owner; tidak pernah menggantikannya.
4. Staff hanya melihat/memakai modul yang dinyalakan oleh Manager.
5. Laporan operasional (data terkini) dapat dibaca staff (sesuai izin) dan
   Manager; laporan berbasis snapshot, kolom varians, dan audit log hanya
   untuk Owner — lihat `01` butir 9 dan `08`.
6. **Web Manager** bukan peran operasional: ia merawat platform, bukan
   menjalankan bisnis. Data operasional read-only; audit log dan snapshot
   tidak dapat diubah oleh siapa pun.
7. Hanya **Owner** yang membuat/mencabut akun Web Manager (maksimal satu
   aktif).

English:

1. **Manager** cannot modify/revoke the Owner account and cannot grant
   permissions above its own level.
2. **Owner** is read-only over operational data; acts only via approvals and
   Manager-account administration.
3. **Vendor** holds an account created by the Manager from the vendor record
   (decision reversed 2026-11-09). It sees only its own assignments and catalogue
   items on `/vendor`, confirms or declines availability there, and has no access
   to budgets, other vendors, or any internal module. The vendor’s answer sits
   beside the staff/owner approval; it never replaces it.
4. Staff only see/use modules the Manager enables.
5. Live-data operational reports are readable by staff (per permission) and
   the Manager; snapshot reports, the variance column, and the audit log are
   Owner-only — see `01` item 9 and `08`.
6. The **Web Manager** is not an operational role: it maintains the platform,
   it does not run the business. Operational data is read-only; the audit log
   and snapshots are immutable for everyone.
7. Only the **Owner** creates/revokes the Web Manager account (max one
   active).
