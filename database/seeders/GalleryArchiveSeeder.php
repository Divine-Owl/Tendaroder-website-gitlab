<?php

namespace Database\Seeders;

use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The gallery built from the live site's job archives (owner decision
 * 2026-11-09).
 *
 * A small, curated set of real event photos — one per event type, spread
 * across 2023/2025/2026 — downloaded from sewatendaindonesia.com's archive
 * posts and filed under one approved, stand-alone gallery album.
 *
 * Idempotent: keyed on the album slug; a media row is reused if an image
 * with the same source filename already exists.
 */
class GalleryArchiveSeeder extends Seeder
{
    /**
     * The curated photos: file in the pool, the album's event type, and a
     * courtesy caption.
     *
     * @var list<array{file: string, jenis: JenisAcara, keterangan: string}>
     */
    private const PHOTOS = [
        ['file' => '2023-wedding-05.jpeg', 'jenis' => JenisAcara::PernikahanLamaran, 'keterangan' => 'Rangkaian tenda roder untuk resepsi pernikahan'],
        ['file' => '2023-logistik-12.jpeg', 'jenis' => JenisAcara::Event, 'keterangan' => 'Tenda roder untuk gudang / penyimpanan sementara'],
        ['file' => '2023-pesta-15.jpeg', 'jenis' => JenisAcara::PestaUlangTahun, 'keterangan' => 'Set lengkap tenda roder dan alat pesta'],
        ['file' => '2023-konser-19.jpeg', 'jenis' => JenisAcara::AcaraMusikKonser, 'keterangan' => 'Tenda roder dengan lampu hias untuk acara musik'],
        ['file' => '2023-bazar-22.jpeg', 'jenis' => JenisAcara::Bazaar, 'keterangan' => 'Tenda roder rangka aluminium untuk stan bazar'],
        ['file' => '2025-wedding-30.jpeg', 'jenis' => JenisAcara::PernikahanLamaran, 'keterangan' => 'Tenda roder transparan untuk resepsi pernikahan'],
        ['file' => '2025-pesta-37.jpeg', 'jenis' => JenisAcara::PestaUlangTahun, 'keterangan' => 'Tenda roder dekorasi kain untuk acara pesta'],
        ['file' => '2025-bazar-41.jpeg', 'jenis' => JenisAcara::Bazaar, 'keterangan' => 'Set tenda festival dan roder untuk bazar'],
        ['file' => '2025-ulangtahun-45.jpeg', 'jenis' => JenisAcara::PestaUlangTahun, 'keterangan' => 'Tenda roder untuk perayaan ulang tahun'],
        ['file' => '2025-outdoor-49.jpeg', 'jenis' => JenisAcara::Event, 'keterangan' => 'Tenda roder untuk acara outdoor / keagamaan'],
        ['file' => '2026-wedding-61.png', 'jenis' => JenisAcara::PernikahanLamaran, 'keterangan' => 'Tenda roder lengkap untuk pesta dan pernikahan'],
        ['file' => '2026-bazar-65.png', 'jenis' => JenisAcara::Bazaar, 'keterangan' => 'Tenda roder kerucut untuk bazar'],
        ['file' => '2026-pesta-69.png', 'jenis' => JenisAcara::PestaUlangTahun, 'keterangan' => 'Set alat pesta, meja dan kursi dengan tenda roder'],
        ['file' => '2026-outdoor-77.png', 'jenis' => JenisAcara::Event, 'keterangan' => 'Tenda roder dan sofa untuk acara outdoor'],
    ];

    public function run(): void
    {
        $authorId = User::where('email', 'owner@tendaroderindonesia.my.id')->value('id')
            ?? User::orderBy('id')->value('id');

        // A fresh build (or an isolated test) may have no users yet: the
        // album's author is required, so fall back to creating an owner.
        if ($authorId === null) {
            $authorId = User::factory()->create([
                'peran' => \App\Enums\Role::Owner,
            ])->id;
        }

        DB::transaction(function () use ($authorId): void {
            $album = GalleryAlbum::updateOrCreate(
                ['nama_acara' => 'Dokumentasi Acara — Tenda Roder'],
                [
                    'event_id' => null,
                    'jenis_acara' => JenisAcara::Lainnya,
                    'tanggal_acara' => now()->toDateString(),
                    'lokasi' => 'Jabodetabek & sekitarnya',
                    'keterangan' => 'Foto asli dari dokumentasi acara-acara kami.',
                    'status' => KontenStatus::Disetujui,
                    'penulis_id' => $authorId,
                    'disetujui_oleh' => $authorId,
                    'disetujui_pada' => now(),
                    'catatan_penolakan' => null,
                ],
            );

            foreach (self::PHOTOS as $i => $photo) {
                $media = $this->storePhoto($photo['file'], $photo['keterangan'], $authorId);

                if ($media === null) {
                    continue;
                }

                GalleryAlbumMedia::updateOrCreate(
                    ['gallery_album_id' => $album->id, 'media_id' => $media->getKey()],
                    ['urutan' => $i + 1, 'keterangan' => $photo['keterangan']],
                );
            }
        });
    }

    /**
     * Copy one curated photo into the media library under `galeri`.
     */
    private function storePhoto(string $file, string $caption, ?int $authorId): ?Media
    {
        $source = base_path('database/seeders/assets/gallery-archive/'.$file);

        if (! is_file($source)) {
            return null;
        }

        // Reuse a media row for the same source file, if present.
        $existing = Media::where('folder', MediaFolder::Galeri)
            ->where('nama', $file)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $extension = pathinfo($file, PATHINFO_EXTENSION) ?: 'jpeg';
        $path = 'media/galeri/'.Str::ulid().'.'.$extension;
        Storage::disk('media')->put($path, file_get_contents($source));

        [$lebar, $tinggi] = @getimagesize($source) ?: [null, null];

        return Media::create([
            'nama' => $file,
            'path' => $path,
            'disk' => 'media',
            'mime_type' => $extension === 'png' ? 'image/png' : 'image/jpeg',
            'ekstensi' => $extension,
            'ukuran' => filesize($source),
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Galeri,
            'alt_text' => $caption,
            'label_contoh' => false,
            'lebar' => $lebar,
            'tinggi' => $tinggi,
            'diunggah_oleh' => $authorId ?? null,
        ]);
    }
}
