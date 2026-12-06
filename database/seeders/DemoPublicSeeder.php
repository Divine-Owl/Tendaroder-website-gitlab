<?php

namespace Database\Seeders;

use App\Enums\CatalogAvailability;
use App\Enums\JenisAcara;
use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\PackageTier;
use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\Promotion;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The demo PUBLIC content the preview instance serves: a real catalogue with
 * packages, a gallery with real photos, promotions, testimonials, blog
 * articles, service areas and the site's brand/SEO settings.
 *
 * This seeder is idempotent: it upserts by stable keys (slugs, tier/album
 * pairs, setting keys) and only downloads/stores a photo the first time its
 * Media row is created. It never touches the internal/operational data
 * (users, events, vendors, budgeting, orders) that DemoSeeder owns.
 *
 * Run with:
 *   DB_DATABASE=test_preview_main php artisan db:seed --class=DemoPublicSeeder --force
 */
final class DemoPublicSeeder extends Seeder
{
    /**
     * The Unsplash photo id (the tail of images.unsplash.com/photo-<id>)
     * behind each intended image, keyed by a short role.
     *
     * @var array<string, array{folder: string, photo: string, nama: string, alt: string}>
     */
    private const PHOTOS = [
        'hero' => [
            'folder' => 'hero',
            'photo' => '1519167758481-83f550bb49b3',
            'nama' => 'unsplash-1519167758481.jpg',
            'alt' => 'Tenda roder putih menjulang di halaman acara outdoor',
        ],
        'kat4x4' => [
            'folder' => 'katalog',
            'photo' => '1464366400600-7168b8af9bc3',
            'nama' => 'unsplash-1464366400600.jpg',
            'alt' => 'Dekorasi tenda roder dengan lampu hias untuk bazaar kecil',
        ],
        'kat4x6' => [
            'folder' => 'katalog',
            'photo' => '1505373877841-8d25f7d46678',
            'nama' => 'unsplash-1505373877841.jpg',
            'alt' => 'Panggung dan tata suara acara seminar di dalam tenda',
        ],
        'kat6x8' => [
            'folder' => 'katalog',
            'photo' => '1520854221256-17451cc331bf',
            'nama' => 'unsplash-1520854221256.jpg',
            'alt' => 'Lampu bintang dan tenda keluarga untuk acara santai',
        ],
        'kat6x12' => [
            'folder' => 'katalog',
            'photo' => '1492684223066-81342ee5ff30',
            'nama' => 'unsplash-1492684223066.jpg',
            'alt' => 'Pelaminan resepsi pernikahan di bawah tenda roder',
        ],
        'kat8x15' => [
            'folder' => 'katalog',
            'photo' => '1531058020387-3be344556be6',
            'nama' => 'unsplash-1531058020387.jpg',
            'alt' => 'Area tamu luas di dalam tenda acara perusahaan',
        ],
        'kat10x20' => [
            'folder' => 'katalog',
            'photo' => '1470229722913-7c0e2dbbafd3',
            'nama' => 'unsplash-1470229722913.jpg',
            'alt' => 'Tenda besar untuk konser atau bazar',
        ],
        'galSeminar1' => [
            'folder' => 'galeri',
            'photo' => '1540575467063-178a50c2df87',
            'nama' => 'unsplash-1540575467063.jpg',
            'alt' => 'Pembicara menyampaikan materi seminar teknologi',
        ],
        'galSeminar2' => [
            'folder' => 'galeri',
            'photo' => '1505373877841-8d25f7d46678',
            'nama' => 'unsplash-1505373877841-galeri.jpg',
            'alt' => 'Suasana seminar dengan layar proyektor',
        ],
        'galWedding1' => [
            'folder' => 'galeri',
            'photo' => '1469371670807-013ccf25f16a',
            'nama' => 'unsplash-1469371670807.jpg',
            'alt' => 'Dekorasi pelaminan bunga putih',
        ],
        'galWedding2' => [
            'folder' => 'galeri',
            'photo' => '1492684223066-81342ee5ff30',
            'nama' => 'unsplash-1492684223066-galeri.jpg',
            'alt' => 'Resepsi pernikahan di dalam tenda roder',
        ],
        'galBazaar1' => [
            'folder' => 'galeri',
            'photo' => '1511578314322-379afb476865',
            'nama' => 'unsplash-1511578314322.jpg',
            'alt' => 'Pengunjung ramai di acara bazaar',
        ],
        'galBazaar2' => [
            'folder' => 'galeri',
            'photo' => '1501281668745-f7f57925c3b4',
            'nama' => 'unsplash-1501281668745.jpg',
            'alt' => 'Sambutan meriah dengan konfeti di pembukaan acara',
        ],
        'galBazaar3' => [
            'folder' => 'galeri',
            'photo' => '1517457373958-b7bdd4587205',
            'nama' => 'unsplash-1517457373958.jpg',
            'alt' => 'Penataan meja stan bazaar kuliner',
        ],
    ];

    /**
     * The staging directory for the downloaded photos (kept outside the
     * project root). When the file is missing the seeder falls back to
     * fetching the photo over HTTP.
     */
    private const STAGED_DIR = '/tmp/opencode/unsplash';

    public function run(): void
    {
        $this->command?->info('DemoPublicSeeder: mulai');

        $authorId = $this->authorId();
        $ownerId = $this->ownerId();

        $this->settings();

        // Media first so catalogue/gallery can attach real images.
        $media = $this->seedMedia($authorId);

        $this->seedCatalogue($authorId, $ownerId, $media);
        $this->seedGallery($authorId, $ownerId, $media);
        $this->seedPromotions($authorId, $ownerId);
        $this->seedTestimonials($authorId, $ownerId);
        $this->seedArticles($authorId, $ownerId);
        $this->seedAreas($authorId, $ownerId);

        $this->command?->info('DemoPublicSeeder: selesai');
    }

    /**
     * The brand and SEO settings the public meta and CTAs read.
     */
    private function settings(): void
    {
        SiteSetting::put('identitas.nama', 'PT Tenda Roder Indonesia', SettingGroup::Identitas);
        SiteSetting::put('identitas.tagline', 'Setiap acara punya cerita.', SettingGroup::Identitas);
        SiteSetting::put('kontak.whatsapp', '0813-1473-1956', SettingGroup::Kontak);
        SiteSetting::put('kontak.email', 'tendaroderindonesia.id@gmail.com', SettingGroup::Kontak);
        SiteSetting::put(
            'kontak.alamat',
            'Jl. Mustika Jaya No.2, RT.003/RW.007, Kel. Mustika Jaya, Kec. Mustika Jaya, Kota Bekasi, Jawa Barat 17156',
            SettingGroup::Kontak,
        );
        SiteSetting::put(
            'seo.judul',
            'PT Tenda Roder Indonesia — Setiap acara punya cerita.',
            SettingGroup::Seo,
        );
        SiteSetting::put(
            'seo.deskripsi',
            'Sewa tenda roder dan perlengkapan event di Jabodetabek: katalog, galeri dokumentasi, promo, dan pemesanan.',
            SettingGroup::Seo,
        );
    }

    /**
     * The account that authors the public content — the Web Manager. No
     * demo Marketing staff account is created (owner decision 2026-11-09);
     * if the Web Manager is absent we fall back to the lowest-id real user
     * (the Owner), which is always present by the time public content seeds.
     */
    private function authorId(): int
    {
        $authorId = User::where('email', 'developer@tendaroderindonesia.my.id')->value('id')
            ?? User::orderBy('id')->value('id');

        if ($authorId === null) {
            throw new \RuntimeException('Cannot seed public content: no user exists.');
        }

        return (int) $authorId;
    }

    /**
     * The Owner account, used as the approver on approved content.
     */
    private function ownerId(): ?int
    {
        return User::where('peran', Role::Owner)->orderBy('id')->first()?->id;
    }

    /**
     * Create the Media rows and return them keyed by role.
     *
     * @return array<string, int>
     */
    private function seedMedia(int $uploaderId): array
    {
        $result = [];

        foreach (self::PHOTOS as $key => $spec) {
            $folder = MediaFolder::from($spec['folder']);
            $result[$key] = $this->mediaId($folder, $spec['photo'], $spec['nama'], $spec['alt'], $uploaderId);
        }

        // The home hero is the first hero row by id. Repurpose a leftover
        // placeholder hero (or create one) so the real photo wins.
        $result['hero'] = $this->ensureHero($result['hero'], $uploaderId);

        return $result;
    }

    /**
     * The id of an existing Media row for this folder/filename, or a fresh
     * download + row.
     */
    private function mediaId(MediaFolder $folder, string $photo, string $nama, string $alt, int $uploaderId): int
    {
        $existing = Media::where('folder', $folder)->where('nama', $nama)->first();

        if ($existing !== null) {
            return $existing->id;
        }

        $bytes = $this->readBytes($photo);

        return $this->storeMedia(
            $folder,
            $photo,
            $nama,
            $alt,
            $bytes,
            $uploaderId,
        );
    }

    /**
     * Ensure the hero is a real photo: repurpose the lowest-id hero row when
     * it is still a placeholder, otherwise leave the freshly created one.
     */
    private function ensureHero(int $fallbackId, int $uploaderId): int
    {
        $hero = Media::where('folder', MediaFolder::Hero)->orderBy('id')->first();

        if ($hero === null) {
            return $fallbackId;
        }

        if (! $hero->label_contoh && ! str_starts_with((string) $hero->nama, 'test-')) {
            return $hero->id;
        }

        $spec = self::PHOTOS['hero'];
        $bytes = $this->readBytes($spec['photo']);
        $oldPath = $hero->path;
        $newPath = 'media/hero/'.Str::ulid().'.jpg';
        Storage::disk('media')->put($newPath, $bytes);

        $dims = $this->dims($bytes);

        $hero->forceFill([
            'nama' => $spec['nama'],
            'path' => $newPath,
            'disk' => 'media',
            'mime_type' => 'image/jpeg',
            'ekstensi' => 'jpg',
            'ukuran' => strlen($bytes),
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Hero,
            'alt_text' => $spec['alt'],
            'label_contoh' => false,
            'lebar' => $dims['w'],
            'tinggi' => $dims['h'],
            'diunggah_oleh' => $uploaderId,
        ])->save();

        if ($oldPath !== $newPath) {
            Storage::disk('media')->delete($oldPath);
        }

        return $hero->id;
    }

    /**
     * Write a downloaded image into the media disk and record its row.
     */
    private function storeMedia(
        MediaFolder $folder,
        string $photo,
        string $nama,
        string $alt,
        string $bytes,
        int $uploaderId,
    ): int {
        $rel = 'media/'.$folder->value.'/'.Str::ulid().'.jpg';
        Storage::disk('media')->put($rel, $bytes);

        $dims = $this->dims($bytes);

        $media = Media::create([
            'nama' => $nama,
            'path' => $rel,
            'disk' => 'media',
            'mime_type' => 'image/jpeg',
            'ekstensi' => 'jpg',
            'ukuran' => strlen($bytes),
            'jenis' => MediaKind::Gambar,
            'folder' => $folder,
            'alt_text' => $alt,
            'label_contoh' => false,
            'lebar' => $dims['w'],
            'tinggi' => $dims['h'],
            'diunggah_oleh' => $uploaderId,
        ]);

        return $media->id;
    }

    /**
     * Read the photo's bytes: the staged local copy first, then HTTP.
     */
    private function readBytes(string $photo): string
    {
        $staged = rtrim(self::STAGED_DIR, '/').'/'.$photo.'.jpg';

        if (is_file($staged)) {
            $bytes = file_get_contents($staged);

            if ($bytes !== false && $bytes !== '') {
                return $bytes;
            }
        }

        $url = 'https://images.unsplash.com/photo-'.$photo.'?w=1600&q=80&fm=jpg';

        return (string) (new Client(['timeout' => 30]))->get($url)->getBody();
    }

    /**
     * The width/height of an image's bytes.
     *
     * @return array{w: ?int, h: ?int}
     */
    private function dims(string $bytes): array
    {
        $dims = @getimagesizefromstring($bytes);

        return [
            'w' => isset($dims[0]) ? (int) $dims[0] : null,
            'h' => isset($dims[1]) ? (int) $dims[1] : null,
        ];
    }

    /**
     * Six realistic Tenda Roder items, each with its three tiers.
     *
     * @param  int  $authorId
     * @param  int|null  $ownerId
     * @param  array<string, int>  $media
     */
    private function seedCatalogue(int $authorId, ?int $ownerId, array $media): void
    {
        $items = [
            [
                'slug' => 'tenda-roder-44-mini-bazaar',
                'nama' => 'Tenda Roder 4×4 — Mini / Bazaar',
                'deskripsi' => 'Tenda mungil untuk stan bazaar, UMKM, dan acara pameran kecil.',
                'kapasitas' => 'Kapasitas 25 orang',
                'ketersediaan' => CatalogAvailability::Terbatas,
                'media_key' => 'kat4x4',
                'urutan' => 1,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 900_000, 'keterangan' => 'Tenda 4×4, 25 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 1_400_000, 'keterangan' => 'Standar + karpet dan lampu hias'],
                    PackageTier::Premium->value => ['harga' => 2_100_000, 'keterangan' => 'Standard + banner depan dan dekorasi kain ringan'],
                ],
            ],
            [
                'slug' => 'tenda-roder-46-standar',
                'nama' => 'Tenda Roder 4×6 — Standar',
                'deskripsi' => 'Tenda standar untuk acara keluarga dan pertemuan kecil.',
                'kapasitas' => 'Kapasitas 40 orang',
                'ketersediaan' => CatalogAvailability::Tersedia,
                'media_key' => 'kat4x6',
                'urutan' => 2,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 1_500_000, 'keterangan' => 'Tenda 4×6, 40 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 2_400_000, 'keterangan' => 'Standar + pelaminan, karpet, lampu hias'],
                    PackageTier::Premium->value => ['harga' => 3_600_000, 'keterangan' => 'Standard + sound system dan panggung mini'],
                ],
            ],
            [
                'slug' => 'tenda-roder-68-keluarga',
                'nama' => 'Tenda Roder 6×8 — Keluarga',
                'deskripsi' => 'Tenda sedang untuk tasyakuran, khitanan, dan pertemuan keluarga.',
                'kapasitas' => 'Kapasitas 60 orang',
                'ketersediaan' => CatalogAvailability::Tersedia,
                'media_key' => 'kat6x8',
                'urutan' => 3,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 2_200_000, 'keterangan' => 'Tenda 6×8, 60 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 3_400_000, 'keterangan' => 'Standar + pelaminan, karpet, lampu hias'],
                    PackageTier::Premium->value => ['harga' => 5_000_000, 'keterangan' => 'Standard + sound system dan panggung mini'],
                ],
            ],
            [
                'slug' => 'tenda-roder-612-premium',
                'nama' => 'Tenda Roder 6×12 — Premium',
                'deskripsi' => 'Tenda sedang untuk resepsi pernikahan dan acara kantor.',
                'kapasitas' => 'Kapasitas 100 orang',
                'ketersediaan' => CatalogAvailability::Tersedia,
                'media_key' => 'kat6x12',
                'urutan' => 4,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 3_200_000, 'keterangan' => 'Tenda 6×12, 100 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 4_800_000, 'keterangan' => 'Standar + pelaminan, karpet, lampu hias'],
                    PackageTier::Premium->value => ['harga' => 6_500_000, 'keterangan' => 'Premium + sound system dan panggung'],
                ],
            ],
            [
                'slug' => 'tenda-roder-815-acara-besar',
                'nama' => 'Tenda Roder 8×15 — Acara Besar',
                'deskripsi' => 'Tenda luas untuk peresmian, acara komunitas, dan pertemuan besar.',
                'kapasitas' => 'Kapasitas 180 orang',
                'ketersediaan' => CatalogAvailability::Terbatas,
                'media_key' => 'kat8x15',
                'urutan' => 5,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 5_200_000, 'keterangan' => 'Tenda 8×15, 180 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 7_800_000, 'keterangan' => 'Standar + panggung rigging dasar'],
                    PackageTier::Premium->value => ['harga' => 11_000_000, 'keterangan' => 'Premium + panggung rigging dan sound system lengkap'],
                ],
            ],
            [
                'slug' => 'tenda-roder-1020-plaza',
                'nama' => 'Tenda Roder 10×20 — Plaza',
                'deskripsi' => 'Tenda luas untuk konser, bazar, dan acara besar.',
                'kapasitas' => 'Kapasitas 250 orang',
                'ketersediaan' => CatalogAvailability::Habis,
                'media_key' => 'kat10x20',
                'urutan' => 6,
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 7_500_000, 'keterangan' => 'Tenda 10×20, 250 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 10_500_000, 'keterangan' => 'Standar + panggung rigging dasar'],
                    PackageTier::Premium->value => ['harga' => 14_000_000, 'keterangan' => 'Premium + panggung rigging dan sound system lengkap'],
                ],
            ],
        ];

        foreach ($items as $data) {
            $item = CatalogItem::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'nama' => $data['nama'],
                    'deskripsi' => $data['deskripsi'],
                    'kapasitas' => $data['kapasitas'],
                    'ketersediaan' => $data['ketersediaan'],
                    'media_id' => $media[$data['media_key']],
                    'urutan' => $data['urutan'],
                    'penulis_id' => $authorId,
                ],
            );

            $item->forceFill(['status' => KontenStatus::Disetujui])->save();
            $item->forceFill(['disetujui_oleh' => $ownerId, 'disetujui_pada' => now()])->save();

            foreach ($data['packages'] as $tier => $package) {
                CatalogPackage::updateOrCreate(
                    ['catalog_item_id' => $item->id, 'tier' => $tier],
                    [
                        'harga' => $package['harga'],
                        'keterangan' => $package['keterangan'],
                    ],
                );
            }
        }
    }

    /**
     * Three gallery albums, each with real frames.
     *
     * @param  int  $authorId
     * @param  int|null  $ownerId
     * @param  array<string, int>  $media
     */
    private function seedGallery(int $authorId, ?int $ownerId, array $media): void
    {
        $albums = [
            [
                'nama_acara' => 'Seminar Teknologi',
                'jenis_acara' => JenisAcara::RapatPerusahaan,
                'tanggal_acara' => '2026-10-14',
                'lokasi' => 'Jakarta Selatan',
                'keterangan' => 'Seminar teknologi informasi tahunan dengan 250 peserta.',
                'frames' => [
                    ['media_key' => 'galSeminar1', 'keterangan' => 'Pembicara utama menyampaikan materi'],
                    ['media_key' => 'galSeminar2', 'keterangan' => 'Suasana ruang seminar'],
                    ['media_key' => 'kat8x15', 'keterangan' => 'Area peserta di dalam tenda'],
                ],
            ],
            [
                'nama_acara' => 'Resepsi Pernikahan Harmony',
                'jenis_acara' => JenisAcara::PernikahanLamaran,
                'tanggal_acara' => '2026-06-20',
                'lokasi' => 'Bekasi',
                'keterangan' => 'Resepsi pernikahan dengan pelaminan dan 300 tamu.',
                'frames' => [
                    ['media_key' => 'galWedding1', 'keterangan' => 'Dekorasi pelaminan'],
                    ['media_key' => 'galWedding2', 'keterangan' => 'Resepsi di dalam tenda roder'],
                    ['media_key' => 'kat6x8', 'keterangan' => 'Lampu bintang pelengkap suasana'],
                ],
            ],
            [
                'nama_acara' => 'Bazar Kuliner Kota',
                'jenis_acara' => JenisAcara::Bazaar,
                'tanggal_acara' => '2026-04-05',
                'lokasi' => 'Depok',
                'keterangan' => 'Bazar kuliner dengan 40 stan dan panggung hiburan.',
                'frames' => [
                    ['media_key' => 'galBazaar1', 'keterangan' => 'Pengunjung bazaar'],
                    ['media_key' => 'galBazaar2', 'keterangan' => 'Pembukaan dengan konfeti'],
                    ['media_key' => 'galBazaar3', 'keterangan' => 'Penataan stan kuliner'],
                ],
            ],
        ];

        foreach ($albums as $data) {
            $album = GalleryAlbum::updateOrCreate(
                ['nama_acara' => $data['nama_acara']],
                [
                    'event_id' => null,
                    'jenis_acara' => $data['jenis_acara'],
                    'tanggal_acara' => $data['tanggal_acara'],
                    'lokasi' => $data['lokasi'],
                    'keterangan' => $data['keterangan'],
                    'penulis_id' => $authorId,
                ],
            );

            $album->forceFill(['status' => KontenStatus::Disetujui])->save();
            $album->forceFill(['disetujui_oleh' => $ownerId, 'disetujui_pada' => now()])->save();

            foreach ($data['frames'] as $i => $frame) {
                GalleryAlbumMedia::updateOrCreate(
                    ['gallery_album_id' => $album->id, 'media_id' => $media[$frame['media_key']]],
                    [
                        'urutan' => $i,
                        'keterangan' => $frame['keterangan'],
                    ],
                );
            }
        }
    }

    /**
     * No promotions are seeded — the homepage band hides itself when the
     * promotion set is empty (user decision 2026-11-05).
     */
    private function seedPromotions(int $authorId, ?int $ownerId): void
    {
        // Intentionally empty: promotions are authored through the CMS only.
    }

    /**
     * Three approved testimonials.
     */
    private function seedTestimonials(int $authorId, ?int $ownerId): void
    {
        $testimonials = [
            [
                'pemberi' => 'Diah Karen Hassanah S.Sos',
                'kutipan' => 'Stand tenda untuk bazaar kantor dipasang tepat waktu dan rapi. Timnya sigap menangani penambahan kursi di menit terakhir.',
                'konteks' => 'HRD, PT Manufaktur Nusantara',
                'urutan' => 1,
            ],
            [
                'pemberi' => 'Asman Cakrajiya Iswahyudi',
                'kutipan' => 'Tenda roder 10×20 untuk pembukaan bazaar kuliner sangat luas dan kokoh. Sanggup menampung ribuan pengunjung.',
                'konteks' => 'Ketua Panitia Bazar Kuliner Kota',
                'urutan' => 2,
            ],
            [
                'pemberi' => 'Rina Maharani',
                'kutipan' => 'Paket premium resepsi pernikahan kami sangat memuaskan. Pelaminan dan dekorasi sesuai contoh, harga sesuai dengan yang ditawarkan.',
                'konteks' => 'Event Organizer Pernikahan',
                'urutan' => 3,
            ],
        ];

        foreach ($testimonials as $data) {
            $testimonial = Testimonial::firstOrNew(['pemberi' => $data['pemberi']]);
            $testimonial->kutipan = $data['kutipan'];
            $testimonial->konteks = $data['konteks'];
            $testimonial->urutan = $data['urutan'];
            $testimonial->penulis_id = $authorId;
            $testimonial->forceFill(['status' => KontenStatus::Disetujui])->save();
            $testimonial->forceFill(['disetujui_oleh' => $ownerId, 'disetujui_pada' => now()])->save();
        }
    }

    /**
     * Two guides and one case study, all approved and with full bodies.
     */
    private function seedArticles(int $authorId, ?int $ownerId): void
    {
        $articles = [
            [
                'slug' => 'panduan-memilih-tenda',
                'judul' => 'Panduan Memilih Tenda Roder yang Tepat',
                'ringkasan' => 'Ukuran tenda, jumlah tamu, dan kebutuhan dekorasi — begini cara menentukan paket tenda roder yang pas untuk acara Anda.',
                'isi' => implode("\n\n", [
                    'Memilih tenda roder bukan sekadar memilih ukuran terbesar. Mulailah dari jumlah tamu dan jenis acaranya: resepsi pernikahan, acara kantor, bazaar, atau pertemuan keluarga.',
                    'Sebagai patokan, Tenda Roder 4×6 nyaman untuk sekitar 40 tamu, 6×12 untuk 100 tamu, dan 10×20 untuk hingga 250 tamu. Tambahkan ruang untuk pelaminan, panggung, dan lorong antar kursi.',
                    'Perhatikan juga paketnya. Paket Basic mencakup tenda, kursi, meja, dan instalasi listrik. Paket Standard menambahkan karpet, lampu hias, dan pelaminan. Paket Premium melengkapinya dengan sound system dan panggung.',
                    'Hubungi tim kami untuk konsultasi kebutuhan, dan kami akan mengonfirmasi paket serta harga final secara tertulis.',
                ]),
                'jenis_artikel' => JenisArtikel::Panduan,
                'meta_title' => 'Panduan Memilih Tenda Roder yang Tepat',
                'meta_description' => 'Cara memilih ukuran dan paket tenda roder berdasarkan jumlah tamu dan jenis acara.',
                'judul_en' => 'How to Choose the Right Tenda Roder Tent',
                'ringkasan_en' => 'Tent size, guest count, and decor needs — how to pick the Tenda Roder package that fits your event.',
                'isi_en' => implode("\n\n", [
                    'Choosing a Tenda Roder tent is not just about picking the biggest one. Start with the guest count and event type: wedding receptions, corporate events, bazaars, or family gatherings.',
                    'As a rule of thumb, a 4×6 Tenda Roder comfortably seats about 40 guests, a 6×12 holds 100, and a 10×20 up to 250. Add room for the bridal stage, a stage, and aisles between chairs.',
                    'Also consider the package. Basic includes the tent, chairs, tables, and electrical setup. Standard adds carpet, decorative lighting, and a bridal stage. Premium completes it with a sound system and stage.',
                    'Contact our team for a consultation and we will confirm the package and final price in writing.',
                ]),
                'meta_title_en' => 'How to Choose the Right Tenda Roder Tent',
                'meta_description_en' => 'How to choose Tenda Roder tent size and package based on guest count and event type.',
                'parent_id' => null,
                'media_id' => null,
            ],
            [
                'slug' => 'panduan-merawat-tenda-roder',
                'judul' => 'Panduan Merawat Tenda Roder',
                'ringkasan' => 'Perawatan sederhana membuat tenda roder awet dan tetap layak dipakai untuk banyak acara.',
                'isi' => implode("\n\n", [
                    'Tenda roder yang dirawat dengan baik bisa bertahan untuk puluhan acara. Kebersihan kain, rangka, dan aksesori adalah kuncinya.',
                    'Setelah acara, pastikan tenda kering sebelum dilipat untuk mencegah jamur. Kain dekorasi dan karpet dicuci dengan sikat lembut dan air sabun, lalu dijemur.',
                    'Rangka besi dicek sambungannya secara berkala. Pelumas ringan di engsel dan baut mencegah karat dan bunyi berdecit ketika dipasang.',
                    'Tim kami juga menyediakan layanan pembersihan dan perbaikan tenda untuk penyewa jangka panjang.',
                ]),
                'jenis_artikel' => JenisArtikel::Panduan,
                'meta_title' => 'Panduan Merawat Tenda Roder',
                'meta_description' => 'Tips sederhana merawat tenda roder agar awet dan layak dipakai untuk banyak acara.',
                'judul_en' => 'How to Care for a Tenda Roder Tent',
                'ringkasan_en' => 'Simple care keeps a Tenda Roder tent durable and event-ready for years.',
                'isi_en' => implode("\n\n", [
                    'A well-maintained Tenda Roder tent can last through dozens of events. Cleanliness of the fabric, frame, and accessories is key.',
                    'After an event, make sure the tent is dry before folding to prevent mould. Wash decor fabric and carpet with a soft brush and soapy water, then air-dry.',
                    'Inspect the steel frame connections regularly. Light lubricant on hinges and bolts prevents rust and squeaking during setup.',
                    'We also offer tent cleaning and repair services for long-term renters.',
                ]),
                'meta_title_en' => 'How to Care for a Tenda Roder Tent',
                'meta_description_en' => 'Simple tips to keep a Tenda Roder tent durable and event-ready.',
                'parent_id' => null,
                'media_id' => null,
            ],
            [
                'slug' => 'studi-kasus-seminar-teknologi',
                'judul' => 'Studi Kasus: Seminar Teknologi 2026',
                'ringkasan' => 'Bagaimana Tenda Roder 8×15 dan perlengkapan staging menampung seminar teknologi untuk 250 peserta.',
                'isi' => implode("\n\n", [
                    'Sebuah perusahaan teknologi menyelenggarakan seminar tahunan untuk 250 peserta pada Oktober 2026. Kebutuhannya meliputi tenda utama, panggung, sound system, dan kursi penonton.',
                    'Kami memasang Tenda Roder 8×15 dengan paket Premium: panggung rigging, sound system lengkap, dan instalasi listrik. Panggung diletakkan di sisi depan agar pembicara terlihat jelas.',
                    'Penyiapan dilakukan sehari sebelum acara, dan tim kami standby selama acara berlangsung. Evaluasi klien menyebut ketepatan waktu dan kerapian sebagai nilai utamanya.',
                    'Untuk acara serupa, kami merekomendasikan paket Premium agar kebutuhan tahap dan rest mudah ditangani.',
                ]),
                'jenis_artikel' => JenisArtikel::StudiKasus,
                'meta_title' => 'Studi Kasus: Seminar Teknologi 2026',
                'meta_description' => 'Tenda Roder 8×15 dan staging untuk seminar teknologi 250 peserta.',
                'judul_en' => 'Case Study: Technology Seminar 2026',
                'ringkasan_en' => 'How an 8×15 Tenda Roder and staging supported a 250-attendee technology seminar.',
                'isi_en' => implode("\n\n", [
                    'A technology company hosted its annual seminar for 250 attendees in October 2026. The requirements covered the main tent, a stage, sound system, and audience seating.',
                    'We installed an 8×15 Tenda Roder on the Premium package: stage rigging, a full sound system, and electrical setup. The stage was placed at the front so speakers were clearly visible.',
                    'Setup was completed the day before, and our team was on standby throughout. The client praised the punctuality and neatness.',
                    'For similar events we recommend the Premium package so stage and sound needs are handled with ease.',
                ]),
                'meta_title_en' => 'Case Study: Technology Seminar 2026',
                'meta_description_en' => 'An 8×15 Tenda Roder and staging for a 250-attendee technology seminar.',
                'parent_id' => null,
                'media_id' => null,
            ],
        ];

        foreach ($articles as $data) {
            $slug = $data['slug'];

            KontenSitus::updateOrCreate(
                ['jenis' => KontenJenis::Artikel, 'slug' => $slug],
                [
                    'judul' => $data['judul'],
                    'ringkasan' => $data['ringkasan'],
                    'isi' => $data['isi'],
                    'jenis_artikel' => $data['jenis_artikel'],
                    'parent_id' => $data['parent_id'],
                    'media_id' => $data['media_id'],
                    'status' => KontenStatus::Disetujui,
                    'penulis_id' => $authorId,
                    'disetujui_oleh' => $ownerId,
                    'disetujui_pada' => now(),
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'judul_en' => $data['judul_en'],
                    'ringkasan_en' => $data['ringkasan_en'],
                    'isi_en' => $data['isi_en'],
                    'meta_title_en' => $data['meta_title_en'],
                    'meta_description_en' => $data['meta_description_en'],
                ],
            );
        }
    }

    /**
     * A region with two child service areas (all approved, with bodies).
     */
    private function seedAreas(int $authorId, ?int $ownerId): void
    {
        $region = KontenSitus::updateOrCreate(
            ['jenis' => KontenJenis::Area, 'slug' => 'jabodetabek'],
            [
                'judul' => 'Jabodetabek',
                'ringkasan' => 'Wilayah inti layanan sewa tenda roder di sekitar Jakarta dan sekitarnya.',
                'isi' => 'Layanan tenda roder untuk seluruh wilayah Jabodetabek, mencakup kota dan kabupaten di sekitarnya.',
                'parent_id' => null,
                'status' => KontenStatus::Disetujui,
                'penulis_id' => $authorId,
                'disetujui_oleh' => $ownerId,
                'disetujui_pada' => now(),
            ],
        );

        $areas = [
            [
                'slug' => 'jakarta-selatan',
                'judul' => 'Jakarta Selatan',
                'ringkasan' => 'Tenda roder dan perlengkapan event untuk acara di Jakarta Selatan.',
                'isi' => implode("\n", [
                    'Melayani sewa tenda roder dan perlengkapan event untuk acara di Jakarta Selatan: pernikahan, acara kantor, dan pertemuan keluarga.',
                    'Ketersediaan setiap tanggal bergantung pada jadwal acara yang tercatat. Hubungi kami untuk mengecek tanggal Anda.',
                    '- Kebayoran Baru',
                    '- Tebet',
                    '- Pancoran',
                    '- Mampang Prapatan',
                    '- Jagakarsa',
                    '- Setiabudi',
                ]),
            ],
            [
                'slug' => 'depok',
                'judul' => 'Depok',
                'ringkasan' => 'Tenda roder dan perlengkapan event untuk acara di Depok dan sekitarnya.',
                'isi' => implode("\n", [
                    'Melayani sewa tenda roder dan perlengkapan event untuk acara di Depok: tasyakuran, khitanan, dan bazaar.',
                    'Tim kami siap memasang dan mendampingi acara di seluruh kecamatan Depok.',
                    '- Pancoran Mas',
                    '- Beji',
                    '- Sukmajaya',
                    '- Cimanggis',
                    '- Tapos',
                    '- Sawangan',
                ]),
            ],
        ];

        foreach ($areas as $data) {
            KontenSitus::updateOrCreate(
                ['jenis' => KontenJenis::Area, 'slug' => $data['slug']],
                [
                    'judul' => $data['judul'],
                    'ringkasan' => $data['ringkasan'],
                    'isi' => $data['isi'],
                    'parent_id' => $region->id,
                    'status' => KontenStatus::Disetujui,
                    'penulis_id' => $authorId,
                    'disetujui_oleh' => $ownerId,
                    'disetujui_pada' => now(),
                ],
            );
        }
    }
}
