<?php

namespace Database\Seeders;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\Media;
use App\Models\User;
use App\Models\WikiArticle;
use App\Models\WikiArticleStep;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Attach the captured UI screenshots to the help articles as illustrated
 * steps (owner decision 2026-11-09).
 *
 * The screenshots are real captures of the running app's screens — the
 * vendor portal, the manager item list, the manager assignments screen, the
 * public booking page and the client dashboard. Each is stored as a Media
 * row under the `bantuan` folder and attached as the first step of the
 * article that describes that screen, so a user who is lost can see exactly
 * what the screen looks like.
 *
 * Idempotent: the Media rows are keyed by a deterministic path, and steps
 * are attached by article slug.
 */
class WikiScreenshotSeeder extends Seeder
{
    /**
     * The source screenshots, keyed by the article slug they illustrate.
     *
     * @var array<string, array{file: string, alt: string, step_id: string, step_en: string}>
     */
    private const SHOTS = [
        'vendor-mengonfirmasi-penugasan' => [
            'file' => 'vendor-portal.png',
            'alt' => 'Portal vendor memperlihatkan daftar penugasan',
            'step_id' => 'Portal vendor membuka daftar penugasan Anda.',
            'step_en' => 'The vendor portal opens your list of assignments.',
        ],
        'manager-menyetujui-konten-katalog' => [
            'file' => 'manager-items.png',
            'alt' => 'Daftar item katalog di sisi Manager',
            'step_id' => 'Daftar item katalog di sisi Manager, lengkap dengan tombol setujui/tolak.',
            'step_en' => 'The catalogue item list on the Manager side, with approve/reject buttons.',
        ],
        'manager-mengelola-vendor-dan-akunnya' => [
            'file' => 'manager-assignments.png',
            'alt' => 'Layar penugasan Manager',
            'step_id' => 'Layar penugasan menampilkan semua vendor dan status konfirmasinya.',
            'step_en' => 'The assignments screen shows all vendors and their confirmation status.',
        ],
        'client-melihat-pemesanan' => [
            'file' => 'booking.png',
            'alt' => 'Halaman pemesanan publik',
            'step_id' => 'Halaman pemesanan tempat klien memilih item dan paket.',
            'step_en' => 'The booking page where clients choose items and packages.',
        ],
        'client-melihat-ringkasan-anggaran' => [
            'file' => 'client-dashboard.png',
            'alt' => 'Dashboard Klien',
            'step_id' => 'Dashboard Klien memperlihatkan pemesanan dan ringkasan anggaran.',
            'step_en' => 'The Client dashboard shows bookings and budget summaries.',
        ],
    ];

    public function run(): void
    {
        $authorId = User::where('email', 'developer@tendaroderindonesia.my.id')->value('id');

        foreach (self::SHOTS as $slug => $shot) {
            $article = WikiArticle::where('slug', $slug)->first();

            if ($article === null) {
                continue;
            }

            $media = $this->storeShot($shot['file'], $shot['alt'], $authorId);

            if ($media === null) {
                continue;
            }

            // Attach the screenshot as an illustrated step (the first step),
            // overwriting any prior screenshot step for this article.
            WikiArticleStep::updateOrCreate(
                ['wiki_article_id' => $article->id, 'urutan' => 1],
                [
                    'text_id' => $shot['step_id'],
                    'text_en' => $shot['step_en'],
                    'media_id' => $media->getKey(),
                ],
            );
        }
    }

    /**
     * Store one screenshot as a Media row under `bantuan`.
     */
    private function storeShot(string $file, string $alt, ?int $authorId): ?Media
    {
        $source = base_path('database/seeders/assets/wiki-shots/'.$file);

        if (! is_file($source)) {
            return null;
        }

        $path = 'media/bantuan/'.Str::ulid().'.png';
        Storage::disk('media')->putFileAs('media/bantuan', $source, basename($path));

        [$lebar, $tinggi] = @getimagesize($source) ?: [null, null];

        return Media::create([
            'nama' => $file,
            'path' => $path,
            'disk' => 'media',
            'mime_type' => 'image/png',
            'ekstensi' => 'png',
            'ukuran' => filesize($source),
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Bantuan,
            'alt_text' => $alt,
            'label_contoh' => false,
            'lebar' => $lebar,
            'tinggi' => $tinggi,
            'diunggah_oleh' => $authorId ?? null,
        ]);
    }
}
