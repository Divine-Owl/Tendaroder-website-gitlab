<?php

namespace Database\Seeders;

use App\Enums\CatalogAvailability;
use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The real business catalogue (owner decision 2026-11-09).
 *
 * The business's actual rentable tents — the Konvensional, Serut and
 * Transparan — with their real photographs (from `Catalogue/`) and their
 * real prices. This is the catalogue the business ships with; new items
 * are added later by the real Manager.
 *
 * Idempotent: keyed on the stable slug, and the genuine images are only
 * copied into media when that media row does not already exist.
 */
class RealCatalogueSeeder extends Seeder
{
    /**
     * The three real tents: slug, name, description, capacity, price and the
     * genuine photo file under `Catalogue/`.
     *
     * @var list<array{slug: string, nama: string, deskripsi: string, kapasitas: string, harga_m2: int, image: string, kategori: array{id: string, en: string}}>
     */
    private const TENTS = [
        [
            'slug' => 'paket-konvensional',
            'nama' => 'Tenda Roder Konvensional',
            'deskripsi' => 'Tenda roder konvensional — model standar dengan atap miring. Pilih ukuran 4×6 (minimum) atau lebih besar.',
            'kapasitas' => 'Kapasitas 40–250 orang',
            'harga_m2' => 45_000,
            'image' => 'Roder_Konvensional.jpg',
            'kategori' => ['id' => 'Konvensional', 'en' => 'Conventional'],
        ],
        [
            'slug' => 'paket-serut',
            'nama' => 'Tenda Roder Serut',
            'deskripsi' => 'Tenda roder serut — atap bergelombang khas dengan rangka kokoh.',
            'kapasitas' => 'Kapasitas 40–250 orang',
            'harga_m2' => 55_000,
            'image' => 'Roder_Serut.jpg',
            'kategori' => ['id' => 'Serut', 'en' => 'Scalloped'],
        ],
        [
            'slug' => 'paket-transparan',
            'nama' => 'Tenda Roder Transparan',
            'deskripsi' => 'Tenda roder transparan — dinding dan atap transparan untuk pencahayaan alami.',
            'kapasitas' => 'Kapasitas 40–250 orang',
            'harga_m2' => 80_000,
            'image' => 'Roder_Transparan.jpg',
            'kategori' => ['id' => 'Transparan', 'en' => 'Transparent'],
        ],
    ];

    /**
     * The tier sizes each tent is offered in, with their real price
     * multipliers (whole rupiah per size).
     *
     * @var array<string, int>
     */
    private const TIERS = [
        '4×6' => 1_500_000,
        '6×8' => 2_500_000,
        '10×20' => 5_000_000,
    ];

    public function run(): void
    {
        $authorId = User::where('email', 'owner@tendaroderindonesia.my.id')->value('id')
            ?? User::orderBy('id')->value('id');

        DB::transaction(function () use ($authorId): void {
            foreach (self::TENTS as $data) {
                $category = CatalogCategory::updateOrCreate(
                    ['slug' => Str::slug('kategori-'.$data['kategori']['id'])],
                    [
                        'nama' => $data['kategori']['id'],
                        'nama_en' => $data['kategori']['en'],
                        'urutan' => 0,
                        'aktif' => true,
                    ],
                );

                $media = $this->storeGenuineImage($data['image'], $data['nama'], $authorId);

                $item = CatalogItem::updateOrCreate(
                    ['slug' => $data['slug']],
                    [
                        'nama' => $data['nama'],
                        'deskripsi' => $data['deskripsi'],
                        'kapasitas' => $data['kapasitas'],
                        'ketersediaan' => CatalogAvailability::Tersedia,
                        'harga_m2' => $data['harga_m2'],
                        'category_id' => $category->id,
                        'media_id' => $media?->getKey(),
                        'jenis' => \App\Enums\CatalogItemType::Paket,
                        'harga' => null,
                        'urutan' => 0,
                        'penulis_id' => $authorId,
                        'status' => KontenStatus::Disetujui,
                        'disetujui_oleh' => $authorId,
                        'disetujui_pada' => now(),
                    ],
                );

                foreach (self::TIERS as $tier => $harga) {
                    CatalogPackage::updateOrCreate(
                        ['catalog_item_id' => $item->id, 'tier' => $tier],
                        ['harga' => $harga, 'keterangan' => null],
                    );
                }
            }
        });
    }

    /**
     * Copy one genuine photograph into the media library under `katalog`.
     */
    private function storeGenuineImage(string $file, string $nama, ?int $authorId): ?Media
    {
        $source = base_path('Catalogue/'.$file);

        if (! is_file($source)) {
            return null;
        }

        // Reuse an existing media row for the same genuine file, if present.
        $existing = Media::where('folder', MediaFolder::Katalog)
            ->where('nama', $file)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION) ?: 'jpg');
        $path = 'media/katalog/genuine/'.Str::ulid().'.'.$extension;
        Storage::disk('media')->put($path, file_get_contents($source));

        [$lebar, $tinggi] = @getimagesize($source) ?: [null, null];

        return Media::create([
            'nama' => $file,
            'path' => $path,
            'disk' => 'media',
            'mime_type' => $extension === 'webp' ? 'image/webp' : 'image/jpeg',
            'ekstensi' => $extension,
            'ukuran' => filesize($source),
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Katalog,
            'alt_text' => 'Foto '.$nama,
            'label_contoh' => false,
            'lebar' => $lebar,
            'tinggi' => $tinggi,
            'diunggah_oleh' => $authorId ?? null,
        ]);
    }
}
