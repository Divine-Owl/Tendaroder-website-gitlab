<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WikiArticle;
use Illuminate\Database\Seeder;

/**
 * Per-role help-center starter articles (owner decision 2026-11-09).
 *
 * One short, practical, bilingual (Indonesian first, English second) article
 * per topic, for every audience: owner, manager, staff, vendor, client and
 * web_manager. Idempotent: upserts on the unique slug.
 */
class WikiArticleSeeder extends Seeder
{
    public function run(): void
    {
        // The Web Manager authors help content; fall back to null (the
        // column is nullable) when no account exists yet.
        $penulisId = User::where('email', 'developer@tendaroderindonesia.my.id')->value('id');

        foreach ($this->articles() as $article) {
            WikiArticle::updateOrCreate(
                ['slug' => $article['slug']],
                $article + ['penulis_id' => $penulisId ?? null],
            );
        }
    }

    /**
     * @return list<array{audience: string, slug: string, title_id: string, title_en: string, body_id: string, body_en: string, urutan: int}>
     */
    private function articles(): array
    {
        return [
            // ── Owner ──────────────────────────────────────────────────
            [
                'audience' => 'owner',
                'slug' => 'owner-membaca-laporan',
                'title_id' => 'Membaca laporan',
                'title_en' => 'Reading reports',
                'body_id' => 'Laporan tersedia di menu Laporan pada dashboard Owner. Di sini Anda melihat ringkasan pendapatan, pengeluaran, dan status acara. Gunakan tab per periode untuk melihat data bulanan atau tahunan. Untuk detail, klik nama baris untuk membuka rincian transaksi. Unduh laporan sebagai PDF jika perlu disimpan.',
                'body_en' => 'Reports are available under the Reports menu on the Owner dashboard. Here you see a summary of revenue, expenses, and event status. Use the period tabs to view monthly or yearly data. For details, click a row name to open the transaction breakdown. Download a report as PDF if you need to keep it.',
                'urutan' => 1,
            ],
            [
                'audience' => 'owner',
                'slug' => 'owner-menyetujui-anggaran',
                'title_id' => 'Menyetujui anggaran',
                'title_en' => 'Approving budgets',
                'body_id' => 'Anggaran yang menunggu persetujuan muncul di antrean persetujuan. Buka halaman Anggaran dan pilih status Menunggu Persetujuan. Tinjau rincian biaya terhadap anggaran acara. Klik Setujui untuk menyetujui atau Tolak untuk mengirim kembali dengan catatan. Pastikan Anda memeriksa total realisasi sebelum menyetujui.',
                'body_en' => 'Budgets awaiting approval appear in the approval queue. Open the Budgets page and select the Pending Approval status. Review the cost breakdown against the event budget. Click Approve to approve or Reject to send it back with a note. Make sure you check realized totals before approving.',
                'urutan' => 2,
            ],
            [
                'audience' => 'owner',
                'slug' => 'owner-mengelola-akun-manager',
                'title_id' => 'Mengelola akun Manager',
                'title_en' => 'Managing Manager accounts',
                'body_id' => 'Anda dapat membuat akun Manager baru dari menu Pengguna pada dashboard Owner. Isi nama, email, dan telepon, lalu tetapkan peran Manager. Akun baru hanya akan mulai dengan kata sandi sementara. Untuk menonaktifkan, ubah status akun menjadi Nonaktif. Tindakan ini dicatat di log audit.',
                'body_en' => 'You can create new Manager accounts from the Users menu on the Owner dashboard. Fill in the name, email, and phone, then assign the Manager role. New accounts start with a temporary password. To deactivate, set the account status to Inactive. These actions are recorded in the audit log.',
                'urutan' => 3,
            ],

            // ── Manager ────────────────────────────────────────────────
            [
                'audience' => 'manager',
                'slug' => 'manager-mengelola-vendor-dan-akunnya',
                'title_id' => 'Mengelola vendor dan akunnya',
                'title_en' => 'Managing vendors and their accounts',
                'body_id' => 'Daftar vendor dikelola pada menu Vendor. Untuk menambah vendor, klik Tambah dan isi profil serta kontaknya. Vendor yang bekerja sama dapat diberikan akses portal dengan akun khusus. Tinjau ulang status setiap vendor secara berkala. Gunakan filter untuk menemukan vendor sesuai jenis layanan.',
                'body_en' => 'The vendor list is managed under the Vendors menu. To add a vendor, click Add and fill in the profile and contact details. Partner vendors can be given portal access with a dedicated account. Review each vendor\'s status regularly. Use filters to find vendors by service type.',
                'urutan' => 1,
            ],
            [
                'audience' => 'manager',
                'slug' => 'manager-menyetujui-konten-katalog',
                'title_id' => 'Menyetujui konten katalog',
                'title_en' => 'Approving catalogue content',
                'body_id' => 'Konten katalog baru seperti item dan paket menunggu persetujuan Anda. Buka menu Katalog lalu pilih Menunggu Persetujuan. Periksa nama, harga, dan deskripsi sebelum menyetujui. Jika ada kekurangan, tolak dengan catatan perbaikan. Konten yang disetujui langsung tampil di situs publik.',
                'body_en' => 'New catalogue content such as items and packages awaits your approval. Open the Catalogue menu and select Pending Approval. Check the name, price, and description before approving. If something is missing, reject it with a correction note. Approved content appears immediately on the public site.',
                'urutan' => 2,
            ],
            [
                'audience' => 'manager',
                'slug' => 'manager-lengkapi-dokumen-legal',
                'title_id' => 'Lengkapi dokumen legal',
                'title_en' => 'Completing legal documents',
                'body_id' => 'Dokumen legal vendor dapat dilampirkan pada profil vendor. Buka kartu vendor lalu pilih tab Dokumen. Unggah file yang relevan dan beri label jenisnya. Dokumen kadaluarsa dapat diperbarui kapan saja. Pastikan masa berlaku dokumen selalu terpantau.',
                'body_en' => 'Vendor legal documents can be attached to the vendor profile. Open the vendor card and choose the Documents tab. Upload the relevant files and label their type. Expired documents can be renewed at any time. Keep track of document validity dates.',
                'urutan' => 3,
            ],

            // ── Staff ──────────────────────────────────────────────────
            [
                'audience' => 'staff',
                'slug' => 'staff-mengelola-event',
                'title_id' => 'Mengelola event',
                'title_en' => 'Managing events',
                'body_id' => 'Buat event baru dari menu Event kemudian klik Tambah Event. Isi nama, tanggal, lokasi, dan kebutuhan acara. Anda dapat menambahkan kebutuhan seperti tenda atau sound system pada event. Pantau status event melalui register. Pastikan data kebutuhan selalu lengkap sebelum dilakukan pengadaan.',
                'body_en' => 'Create a new event from the Events menu, then click Add Event. Fill in the name, date, location, and event needs. You can add needs such as tents or sound systems to an event. Track event status through the register. Keep needs data complete before procurement.',
                'urutan' => 1,
            ],
            [
                'audience' => 'staff',
                'slug' => 'staff-mengelola-anggaran',
                'title_id' => 'Mengelola anggaran',
                'title_en' => 'Managing budgets',
                'body_id' => 'Anggaran dapat diusulkan per event dari halaman Anggaran. Buat baris baru dengan kategori dan jumlah dana yang diperlukan. Setelah diajukan, anggaran masuk ke antrean persetujuan. Anda juga dapat mencatat pengeluaran yang sudah terjadi. Selalu bandingkan realisasi dengan rencana.',
                'body_en' => 'Budgets can be proposed per event from the Budgets page. Create a new line with a category and the funds needed. Once submitted, the budget enters the approval queue. You can also record expenses that have already occurred. Always compare realized amounts against the plan.',
                'urutan' => 2,
            ],

            // ── Vendor ─────────────────────────────────────────────────
            [
                'audience' => 'vendor',
                'slug' => 'vendor-mengonfirmasi-penugasan',
                'title_id' => 'Mengonfirmasi penugasan',
                'title_en' => 'Confirming assignments',
                'body_id' => 'Saat Anda ditugaskan pada sebuah event, Anda akan menerima undangan konfirmasi. Buka portal vendor lalu pilih Penugasan. Setujui penugasan jika Anda mampu memenuhinya. Jika tidak, tolak dengan alasan singkat. Konfirmasi Anda membantu koordinator menyusun jadwal.',
                'body_en' => 'When you are assigned to an event, you receive a confirmation invitation. Open the vendor portal and select Assignments. Accept the assignment if you can fulfill it. If not, decline it with a brief reason. Your confirmation helps coordinators build the schedule.',
                'urutan' => 1,
            ],
            [
                'audience' => 'vendor',
                'slug' => 'vendor-mengelola-item-katalog',
                'title_id' => 'Mengelola item katalog',
                'title_en' => 'Managing catalogue items',
                'body_id' => 'Item katalog milik usaha Anda dapat diperbarui di portal vendor. Buka menu Katalog untuk melihat daftar item dan paket. Ubah harga, deskripsi, atau ketersediaan sesuai keadaan. Perubahan yang diajukan menunggu persetujuan pengelola. Pastikan informasi selalu terkini.',
                'body_en' => 'Your business\'s catalogue items can be updated in the vendor portal. Open the Catalogue menu to see the list of items and packages. Change prices, descriptions, or availability as needed. Submitted changes await manager approval. Keep information current.',
                'urutan' => 2,
            ],

            // ── Client ────────────────────────────────────────────────
            [
                'audience' => 'client',
                'slug' => 'client-melihat-pemesanan',
                'title_id' => 'Melihat pemesanan',
                'title_en' => 'Viewing bookings',
                'body_id' => 'Setelah Anda melakukan pemesanan, statusnya dapat dilihat di dashboard Klien. Buka menu Pemesanan untuk melihat daftar semua pesanan. Setiap pesanan menunjukkan status seperti diajukan atau dikonfirmasi. Detail item dan total biaya tampil pada halaman pesanan.',
                'body_en' => 'After placing a booking, you can see its status on the Client dashboard. Open the Bookings menu to view the list of all orders. Each order shows a status such as submitted or confirmed. Item details and total cost appear on the order page.',
                'urutan' => 1,
            ],
            [
                'audience' => 'client',
                'slug' => 'client-melihat-ringkasan-anggaran',
                'title_id' => 'Melihat ringkasan anggaran',
                'title_en' => 'Viewing budget summaries',
                'body_id' => 'Ringkasan anggaran acara Anda tersedia pada dashboard Klien. Modul ini menampilkan estimasi biaya dan status pembayaran. Perbarui informasi kontak agar komunikasi berjalan lancar. Hubungi tim kami jika ada tagihan yang tidak sesuai.',
                'body_en' => 'A budget summary for your event is available on the Client dashboard. This module shows cost estimates and payment status. Keep your contact info updated for smooth communication. Contact our team if a bill does not match.',
                'urutan' => 2,
            ],

            // ── Web Manager ────────────────────────────────────────────
            [
                'audience' => 'web_manager',
                'slug' => 'web-manager-mengelola-media-dan-konten',
                'title_id' => 'Mengelola media & konten',
                'title_en' => 'Managing media & content',
                'body_id' => 'Media seperti foto dan video dikelola pada menu Media. Unggah file baru dan atur folder serta deskripsi. Konten situs seperti artikel dan area layanan dikelola pada menu Konten. Tinjau status publikasi setiap konten. Pastikan seluruh aset selalu diberi alt text.',
                'body_en' => 'Media such as photos and videos are managed in the Media menu. Upload new files and set the folder and description. Site content like articles and service areas is managed in the Content menu. Review the publication status of each item. Ensure all assets have alt text.',
                'urutan' => 1,
            ],
            [
                'audience' => 'web_manager',
                'slug' => 'web-manager-mengelola-pengguna',
                'title_id' => 'Mengelola pengguna',
                'title_en' => 'Managing users',
                'body_id' => 'Semua akun pengguna dikelola oleh Web Manager pada menu Pengguna. Anda dapat membuat, mengedit, dan menonaktifkan akun. Tentukan peran dan izin modul pada saat pembuatan. Akun yang tidak aktif tidak dapat masuk. Semua perubahan tersimpan dalam log audit.',
                'body_en' => 'All user accounts are managed by the Web Manager in the Users menu. You can create, edit, and deactivate accounts. Assign roles and module permissions at creation time. Inactive accounts cannot sign in. All changes are stored in the audit log.',
                'urutan' => 2,
            ],
            [
                'audience' => 'manager',
                'slug' => 'manager-mengunggah-foto-hero-dan-katalog',
                'title_id' => 'Mengunggah foto Hero & Katalog (Drag & Drop)',
                'title_en' => 'Uploading Hero & Catalogue photos (Drag & Drop)',
                'body_id' => 'Buka /manager/hero untuk mengganti foto utama beranda, atau /manager/items untuk foto produk katalog. Seret dan lepas (drag & drop) gambar langsung ke kotak unggahan atau klik untuk memilih berkas. Hanya format JPG dan WebP yang didukung (maksimal 5 MB) agar halaman tetap ringan — berkas PNG ditolak otomatis. Pada halaman Hero, Anda juga dapat memilih foto yang sudah ada dari grid Pustaka Media di bawahnya.',
                'body_en' => 'Open /manager/hero to update the homepage hero image, or /manager/items for catalogue product photos. Drag and drop an image directly into the upload zone or click to browse. Only JPG and WebP formats are accepted (up to 5 MB) to keep pages fast — PNG files are rejected automatically. On the Hero screen, you can also pick an existing photo from the Media Library thumbnail grid below.',
                'urutan' => 10,
            ],
            [
                'audience' => 'staff',
                'slug' => 'staff-mengunggah-album-galeri',
                'title_id' => 'Mengunggah foto ke Album Galeri',
                'title_en' => 'Uploading photos to Gallery Albums',
                'body_id' => 'Buka /content/gallery/create untuk membuat album galeri baru atau buka album yang ada untuk mengedit. Isi detail acara, lalu seret dan lepas hingga 20 foto JPG atau WebP (maksimal 5 MB per foto) ke kotak unggahan Foto Album Galeri. Saat mengedit, Anda dapat mengatur nomor urutan frame atau mencentang Hapus pada foto tertentu. Setiap perubahan galeri masuk antrean persetujuan Owner (status Menunggu) sebelum tayang di halaman publik.',
                'body_en' => 'Open /content/gallery/create to create a new gallery album or open an existing album to edit. Fill in the event details, then drag and drop up to 20 JPG or WebP photos (max 5 MB each) into the Gallery Album Photos dropzone. While editing, you can adjust frame order numbers or check Remove on individual photos. Every gallery update enters the Owner approval queue (Pending status) before appearing publicly.',
                'urutan' => 10,
            ],
            [
                'audience' => 'vendor',
                'slug' => 'vendor-mengunggah-foto-produk',
                'title_id' => 'Mengunggah foto produk katalog (JPG / WebP)',
                'title_en' => 'Uploading catalogue product photos (JPG / WebP)',
                'body_id' => 'Di portal Vendor (/vendor/items), buka form tambah atau edit barang lalu seret & lepas foto produk ke area unggahan. Gunakan format JPG atau WebP (maksimal 5 MB); format PNG tidak didukung karena ukurannya terlalu besar. Pratinjau foto akan langsung tampil sebelum Anda menekan Simpan.',
                'body_en' => 'In the Vendor portal (/vendor/items), open the add or edit item form and drag & drop your product photo into the upload zone. Use JPG or WebP format (max 5 MB); PNG is not supported due to large file sizes. A live preview appears immediately before you click Save.',
                'urutan' => 10,
            ],
            [
                'audience' => 'web_manager',
                'slug' => 'web-manager-format-gambar-jpeg-webp',
                'title_id' => 'Aturan format gambar Pustaka Media (JPG & WebP)',
                'title_en' => 'Media Library image format policy (JPG & WebP)',
                'body_id' => 'Pustaka Media (/admin/media/create dan ganti berkas) menggunakan area seret & lepas (drag & drop) dan hanya menerima berkas JPG atau WebP (maksimal 10 MB). Format PNG dinonaktifkan agar ukuran aset tetap ringan di jaringan seluler. Selalu isi teks alt yang deskriptif untuk aksesibilitas dan SEO.',
                'body_en' => 'The Media Library (/admin/media/create and replace) uses a drag & drop upload zone and accepts only JPG or WebP files (up to 10 MB). PNG uploads are disabled to keep assets lightweight on mobile networks. Always fill in descriptive alt text for accessibility and SEO.',
                'urutan' => 10,
            ],
        ];
    }
}
