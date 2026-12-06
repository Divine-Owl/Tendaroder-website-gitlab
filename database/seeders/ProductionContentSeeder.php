<?php

namespace Database\Seeders;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\SettingGroup;
use App\Models\Media;
use App\Models\SiteLegalDocument;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductionContentSeeder extends Seeder
{
    /**
     * Seed baseline site settings and legal docs (terms/privacy).
     * Promos and license are intentionally left empty for the manager/owner.
     */
    public function run(): void
    {
        $address = 'Jl. Mustika Jaya No.2, RT.003/RW.007, Kel. Mustika Jaya, Kec. Mustika Jaya, Kota Bekasi, Jawa Barat 17156';
        $maps = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address);

        $defaults = [
            ['identitas.nama', 'PT Tenda Roder Indonesia', SettingGroup::Identitas],
            ['identitas.tagline', ['id' => 'Setiap acara punya cerita.', 'en' => 'Every event has a story.'], SettingGroup::Identitas],
            ['kontak.whatsapp', '0813-1473-1956', SettingGroup::Kontak],
            ['kontak.email', 'tendaroderindonesia.id@gmail.com', SettingGroup::Kontak],
            ['kontak.alamat', $address, SettingGroup::Kontak],
            ['seo.judul', 'Sewa Tenda Roder Jabodetabek | PT Tenda Roder Indonesia', SettingGroup::Seo],
            ['seo.deskripsi', 'Sewa tenda roder, dekorasi, dan perlengkapan event untuk pernikahan, pameran, dan acara perusahaan di Jabodetabek. Hubungi kami untuk konsultasi dan penawaran.', SettingGroup::Seo],
        ];

        foreach ($defaults as [$key, $value, $group]) {
            $existing = SiteSetting::query()->where('kunci', $key)->first();
            if (! $existing || $existing->nilai === null || $existing->nilai === '') {
                SiteSetting::put($key, $value, $group);
            }
        }

        $sosial = SiteSetting::get('kontak.sosial', []);
        if (! is_array($sosial)) {
            $sosial = [];
        }
        if (empty($sosial['maps'])) {
            $sosial['maps'] = $maps;
            SiteSetting::put('kontak.sosial', $sosial, SettingGroup::Kontak);
        }

        $this->ensureHeroMedia();

        SiteLegalDocument::updateOrCreate(['doc_type' => 'terms'], [
            'title_id' => 'Syarat & Ketentuan',
            'title_en' => 'Terms & Conditions',
            'body_id' => $this->termsId(),
            'body_en' => $this->termsEn(),
        ]);

        SiteLegalDocument::updateOrCreate(['doc_type' => 'privacy'], [
            'title_id' => 'Kebijakan Privasi',
            'title_en' => 'Privacy Policy',
            'body_id' => $this->privacyId(),
            'body_en' => $this->privacyEn(),
        ]);

        // License intentionally left empty for manager/owner to fill.
    }


    private function ensureHeroMedia(): void
    {
        $source = public_path('img/hero.jpg');
        if (! is_file($source)) {
            return;
        }

        $authorId = User::where('email', 'developer@tendaroderindonesia.my.id')->value('id')
            ?? User::where('email', 'owner@tendaroderindonesia.my.id')->value('id')
            ?? User::orderBy('id')->value('id');

        $media = Media::where('folder', MediaFolder::Hero)->where('nama', 'hero.jpg')->first();
        if (! $media) {
            $path = 'media/hero/'.Str::ulid().'.jpg';
            Storage::disk('media')->put($path, file_get_contents($source));
            $dims = @getimagesize($source) ?: [null, null];
            $media = Media::create([
                'nama' => 'hero.jpg',
                'path' => $path,
                'disk' => 'media',
                'mime_type' => 'image/jpeg',
                'ekstensi' => 'jpg',
                'ukuran' => filesize($source) ?: 0,
                'jenis' => MediaKind::Gambar,
                'folder' => MediaFolder::Hero,
                'alt_text' => 'Tenda roder untuk acara',
                'label_contoh' => false,
                'lebar' => $dims[0],
                'tinggi' => $dims[1],
                'diunggah_oleh' => $authorId,
            ]);
        } elseif (! Storage::disk('media')->exists($media->path)) {
            // Re-copy the source file if the media row exists but file is missing.
            Storage::disk('media')->put($media->path, file_get_contents($source));
        }

        $current = SiteSetting::get('identitas.hero_media_id');
        $currentMedia = is_numeric($current) ? Media::find((int) $current) : null;
        if (! $currentMedia) {
            SiteSetting::put('identitas.hero_media_id', $media->getKey(), SettingGroup::Identitas);
        }
    }
    private function termsId(): string
    {
        return <<<'MD'
## Syarat & Ketentuan

Layanan ini disediakan oleh PT Tenda Roder Indonesia ("kami"). Dengan mengakses situs ini atau mengajukan pemesanan, Anda menyetujui ketentuan berikut.

**1. Layanan & Pemesanan.** Informasi katalog, harga, dan ketersediaan dapat berubah. Pemesanan dianggap sah setelah dikonfirmasi oleh tim kami.

**2. Harga & Pembayaran.** Harga yang tercantum adalah estimasi kecuali dinyatakan lain dalam penawaran resmi. Ketentuan pembayaran (uang muka/pelunasan) mengikuti penawaran atau invoice.

**3. Perubahan & Pembatalan.** Perubahan jadwal, lokasi, atau perlengkapan bergantung pada ketersediaan. Kebijakan pembatalan mengikuti kesepakatan pemesanan.

**4. Tanggung Jawab.** Kami berupaya menyediakan layanan sesuai kesepakatan. Kerusakan atau kehilangan perlengkapan akibat kelalaian penyewa dapat dikenakan biaya penggantian.

**5. Kontak.** Untuk pertanyaan, hubungi kami melalui WhatsApp atau email yang tercantum di situs.
MD;
    }

    private function termsEn(): string
    {
        return <<<'MD'
## Terms & Conditions

This service is provided by PT Tenda Roder Indonesia ("we"). By using this site or placing an order, you agree to these terms.

**1. Service & Orders.** Catalog information, prices, and availability may change. An order is confirmed only after our team confirms it.

**2. Pricing & Payment.** Listed prices are estimates unless stated otherwise in an official quotation. Payment terms (deposit/final payment) follow the quotation or invoice.

**3. Changes & Cancellation.** Changes to schedule, location, or equipment depend on availability. Cancellation policy follows the order agreement.

**4. Liability.** We strive to deliver services as agreed. Damage or loss caused by the renter may incur replacement charges.

**5. Contact.** For questions, contact us via the WhatsApp number or email listed on this site.
MD;
    }

    private function privacyId(): string
    {
        return <<<'MD'
## Kebijakan Privasi

PT Tenda Roder Indonesia menghargai privasi Anda.

**Data yang dikumpulkan.** Nama, email, nomor telepon, dan detail kebutuhan acara yang Anda kirim melalui formulir atau WhatsApp.

**Penggunaan data.** Untuk merespons permintaan, menyiapkan penawaran, mengelola pemesanan, dan komunikasi layanan.

**Penyimpanan & keamanan.** Data disimpan seperlunya dan dilindungi dengan langkah yang wajar. Kami tidak menjual data pribadi Anda.

**Hak Anda.** Anda dapat meminta koreksi atau penghapusan data dengan menghubungi kami.

**Kontak.** Gunakan WhatsApp atau email yang tercantum di situs untuk permintaan terkait privasi.
MD;
    }

    private function privacyEn(): string
    {
        return <<<'MD'
## Privacy Policy

PT Tenda Roder Indonesia respects your privacy.

**Data collected.** Name, email, phone number, and event details you submit through forms or WhatsApp.

**Use of data.** To respond to inquiries, prepare quotations, manage orders, and provide service communication.

**Storage & security.** Data is stored as needed and protected with reasonable safeguards. We do not sell personal data.

**Your rights.** You may request correction or deletion of your data by contacting us.

**Contact.** Use the WhatsApp number or email listed on this site for privacy requests.
MD;
    }
}
