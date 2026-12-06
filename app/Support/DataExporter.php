<?php

namespace App\Support;

use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Export the platform's non-business data as a JSON archive
 * (concept/pages/web-manager.md:158-159).
 *
 * The export carries four sections — settings, content, media metadata and
 * the redirect map — and carries **no** account, event, vendor or budget row.
 * The Web Manager's boundary is the platform, not the business data.
 *
 * The file is written first; the audit row follows in the controller's
 * transaction. A successful file without a row is acceptable (the archive
 * is the valuable artefact); a failed write leaves no audit row.
 */
class DataExporter
{
    /**
     * Build and write the export file, then return its facts.
     *
     * @return array{berkas: string, ukuran: int, bagian: list<string>}
     */
    public function run(): array
    {
        $timestamp = now()->format('Y-m-d-His');
        $filename = "exports/{$timestamp}.json";
        $disk = Storage::disk('local');

        $disk->makeDirectory('exports');

        $data = [
            'dibuat_pada' => now()->toIso8601String(),
            'aplikasi' => config('app.name'),
            'versi' => 1,
            'pengaturan' => $this->settings(),
            'konten' => $this->content(),
            'media' => $this->media(),
            'pengalihan' => SiteSetting::get('seo.redirects', []),
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $disk->put($filename, $json);

        return [
            'berkas' => $filename,
            'ukuran' => $disk->size($filename),
            'bagian' => ['pengaturan', 'konten', 'media', 'pengalihan'],
        ];
    }

    /**
     * The site settings: kunci, kelompok and nilai only.
     *
     * @return list<array{kunci: string, kelompok: string, nilai: mixed}>
     */
    private function settings(): array
    {
        return SiteSetting::query()
            ->orderBy('kelompok')
            ->orderBy('kunci')
            ->get(['kunci', 'kelompok', 'nilai'])
            ->map(fn (SiteSetting $s): array => [
                'kunci' => $s->kunci,
                'kelompok' => $s->kelompok->value,
                'nilai' => $s->nilai,
            ])
            ->all();
    }

    /**
     * The published content rows: all spec columns, plus the English fields,
     * plus the media path and public URL.
     *
     * @return list<array<string, mixed>>
     */
    private function content(): array
    {
        return KontenSitus::query()
            ->orderBy('jenis')
            ->orderBy('slug')
            ->get([
                'id',
                'jenis',
                'slug',
                'judul',
                'ringkasan',
                'isi',
                'jenis_artikel',
                'event_id',
                'parent_id',
                'status',
                'penulis_id',
                'media_id',
                'meta_title',
                'meta_description',
                'judul_en',
                'ringkasan_en',
                'isi_en',
                'meta_title_en',
                'meta_description_en',
                'disetujui_oleh',
                'disetujui_pada',
                'catatan_penolakan',
                'created_at',
                'updated_at',
            ])
            ->map(function (KontenSitus $k): array {
                $data = $k->toArray();
                // Add the media path and URL if a media row is attached.
                if ($k->media_id && $k->media) {
                    $data['media_path'] = $k->media->path;
                    $data['media_url'] = $k->media->url();
                } else {
                    $data['media_path'] = null;
                    $data['media_url'] = null;
                }

                return $data;
            })
            ->all();
    }

    /**
     * All media rows including soft-deleted ones: metadata only, no binary.
     *
     * @return list<array<string, mixed>>
     */
    private function media(): array
    {
        return Media::withTrashed()
            ->orderBy('folder')
            ->orderBy('nama')
            ->get([
                'id',
                'nama',
                'path',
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
                'deleted_at',
            ])
            ->map(function (Media $m): array {
                $data = $m->toArray();
                // The url() method calls Storage::disk() — resolve once.
                $data['url'] = $m->url();

                return $data;
            })
            ->all();
    }
}
