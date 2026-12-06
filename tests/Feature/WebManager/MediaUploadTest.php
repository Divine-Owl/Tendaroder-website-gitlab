<?php

namespace Tests\Feature\WebManager;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * The Media Library's upload and its edit form
 * (concept/pages/web-manager.md:83-88).
 *
 * An upload lands on the media disk at `media/{folder}/{ulid}.{ext}`, with its
 * mime, size and dimensions read from the file itself, and it is labelled
 * "contoh" until the Web Manager clears the label. The alt text is required
 * before the row is written, and the row and its audit row commit together
 * or not at all.
 */
class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_upload_is_stored_on_the_media_disk_and_audited(): void
    {
        Storage::fake('media');

        $webManager = $this->webManager();

        $file = UploadedFile::fake()->image('tenda-senja.jpg', 800, 600);
        $size = $file->getSize();

        $response = $this->actingAs($webManager)->post(route('admin.media.store'), [
            'berkas' => $file,
            'alt_text' => 'Tenda roder putih di halaman acara',
            'folder' => MediaFolder::Hero->value,
            'label_contoh' => '1',
        ]);

        $media = Media::query()->sole();

        $response->assertRedirect(route('admin.media.show', $media));
        // The path is written once: the folder, then a ULID, then the
        // extension. The uploaded name never reaches the path.
        $this->assertMatchesRegularExpression(
            '/^media\/hero\/[0-9A-HJKMNP-TV-Z]{26}\.jpg$/',
            $media->path,
            'The stored path is not the specified shape.',
        );

        // The name is the uploaded file's own name, kept for display.
        $this->assertSame('tenda-senja.jpg', $media->nama);

        // The facts the server derives from the file itself.
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame('jpg', $media->ekstensi);
        $this->assertSame($size, $media->ukuran);
        $this->assertSame(800, $media->lebar);
        $this->assertSame(600, $media->tinggi);

        // An upload is always an image, and it is labelled "contoh" until the
        // Web Manager clears the label (ruling R6).
        $this->assertSame(MediaKind::Gambar, $media->jenis);
        $this->assertSame(MediaFolder::Hero, $media->folder);
        $this->assertTrue($media->label_contoh);
        $this->assertSame('Tenda roder putih di halaman acara', $media->alt_text);
        $this->assertSame($webManager->id, $media->diunggah_oleh);

        // The file is on the disk, at the path the row names.
        Storage::disk('media')->assertExists($media->path);

        // The audit row: a creation is `buat` on the `media` entity, and the
        // actor is the signed-in account.
        $log = AuditLog::query()->where('entity', 'media')->sole();

        $this->assertSame('buat', $log->action);
        $this->assertSame($media->id, $log->entity_id);
        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertNull($log->before_value);
        $this->assertSame('tenda-senja.jpg', $log->after_value['nama']);
        $this->assertSame($media->path, $log->after_value['path']);
        $this->assertSame('gambar', $log->after_value['jenis']);
        $this->assertSame('hero', $log->after_value['folder']);
        $this->assertSame('Tenda roder putih di halaman acara', $log->after_value['alt_text']);
        $this->assertTrue($log->after_value['label_contoh']);
        $this->assertSame($size, $log->after_value['ukuran']);
    }

    public function test_an_upload_also_writes_a_display_variant(): void
    {
        Storage::fake('media');

        $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => UploadedFile::fake()->image('tenda.jpg', 2400, 1600),
            'alt_text' => 'Teks alt',
            'folder' => MediaFolder::Hero->value,
        ]);

        $media = Media::query()->sole();

        $this->assertTrue($media->hasVariant());
        $this->assertStringEndsWith('-display.jpg', $media->url());

        [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
        $this->assertLessThanOrEqual(1080, max($w, $h)); // hero cap
    }

    public function test_replacing_the_picture_rewrites_the_display_variant(): void
    {
        Storage::fake('media');

        $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => UploadedFile::fake()->image('tenda.png', 2000, 1500),
            'alt_text' => 'Teks alt',
            'folder' => MediaFolder::Katalog->value,
        ]);

        $media = Media::query()->sole();
        $oldVariant = $media->variantPath();
        $this->assertStringEndsWith('-display.webp', $oldVariant);

        // Replace with a jpg: the stale webp variant must not survive.
        $this->actingAs($this->webManager())->post(route('admin.media.replace', $media), [
            'berkas' => UploadedFile::fake()->image('tenda-baru.jpg', 1600, 2000),
            'alt_text' => 'Teks alt baru',
        ]);

        $media->refresh();

        $this->assertFalse(Storage::disk('media')->exists($oldVariant), 'The stale variant was left behind.');
        $this->assertTrue($media->hasVariant());
        $this->assertStringEndsWith('-display.jpg', $media->variantPath());

        [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
        $this->assertLessThanOrEqual(720, max($w, $h)); // katalog cap
    }

    public function test_the_alt_text_is_required(): void
    {
        Storage::fake('media');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => UploadedFile::fake()->image('tenda.jpg'),
            'folder' => MediaFolder::Hero->value,
        ]);

        $response->assertRedirect(route('admin.media.create'));

        $response->assertSessionHasErrors(['alt_text' => 'Teks alt wajib diisi']);

        // No row and no audit row: a refused upload leaves nothing behind.
        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        Storage::disk('media')->assertCount('media', 0);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('admin.media.create'))
            ->assertOk()
            ->assertSeeInOrder(['Teks alt wajib diisi', 'The alt text is required']);
    }

    public function test_only_jpg_png_and_webp_are_accepted(): void
    {
        Storage::fake('media');

        $webManager = $this->webManager();

        $files = [
            UploadedFile::fake()->image('animasi.gif'),
            UploadedFile::fake()->create('catatan.txt', 10),
        ];

        foreach ($files as $file) {
            $response = $this->actingAs($webManager)->post(route('admin.media.store'), [
                'berkas' => $file,
                'alt_text' => 'Teks alt',
                'folder' => MediaFolder::Hero->value,
            ]);

            $response->assertRedirect(route('admin.media.create'));

            $response->assertSessionHasErrors([
                'berkas' => 'Format harus JPG, PNG, atau WebP',
            ]);
        }

        // The refusal is shown inline, in both languages. The redirect is
        // followed so the flashed errors render on the returned form.
        $this->actingAs($webManager)
            ->followingRedirects()
            ->post(route('admin.media.store'), [
                'berkas' => UploadedFile::fake()->create('buruk.txt', 1, 'text/plain'),
                'alt_text' => 'Teks alt',
                'folder' => MediaFolder::Hero->value,
            ])
            ->assertOk()
            ->assertSeeInOrder([
                'Format harus JPG, PNG, atau WebP',
                'The format must be JPG, PNG or WebP',
            ]);

        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_file_over_ten_megabytes_is_refused(): void
    {
        Storage::fake('media');

        // 10 MB and one kilobyte over the limit.
        $file = UploadedFile::fake()->create('besar.jpg', 10241, 'image/jpeg');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => $file,
            'alt_text' => 'Teks alt',
            'folder' => MediaFolder::Hero->value,
        ]);

        $response->assertRedirect(route('admin.media.create'));

        $response->assertSessionHasErrors([
            'berkas' => 'Ukuran maksimal 10 MB',
        ]);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('admin.media.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Ukuran maksimal 10 MB',
                'The size may be at most 10 MB',
            ]);

        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_folder_must_be_one_of_the_five(): void
    {
        Storage::fake('media');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => UploadedFile::fake()->image('tenda.jpg'),
            'alt_text' => 'Teks alt',
            'folder' => 'lain',
        ]);

        $response->assertRedirect(route('admin.media.create'));

        $response->assertSessionHasErrors([
            'folder' => 'Folder harus salah satu dari Hero, Katalog, Galeri, Promo, OG, atau Tentang',
        ]);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('admin.media.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Folder harus salah satu dari Hero, Katalog, Galeri, Promo, OG, atau Tentang',
                'The folder must be one of Hero, Catalogue, Gallery, Promo, OG or About',
            ]);

        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_upload_and_its_audit_row_roll_back_together(): void
    {
        Storage::fake('media');

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the media row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($this->webManager())->post(route('admin.media.store'), [
                'berkas' => UploadedFile::fake()->image('tenda.jpg'),
                'alt_text' => 'Teks alt',
                'folder' => MediaFolder::Hero->value,
            ]);

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The row and its audit row commit together or not at all: a media
        // row whose creation was never audited is exactly what the audit log
        // exists to prevent.
        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // And the file that was written for the row is gone: a file on disk
        // with no row is the other half of the same divergence.
        Storage::disk('media')->assertCount('media', 0);
    }

    public function test_the_alt_text_the_folder_and_the_label_can_be_changed(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create([
            'alt_text' => 'Teks alt lama',
            'folder' => MediaFolder::Hero,
            'label_contoh' => true,
        ]);

        $response = $this->actingAs($this->webManager())->post(route('admin.media.update', $media), [
            'alt_text' => 'Teks alt baru',
            'folder' => MediaFolder::Galeri->value,
            'label_contoh' => '0',
        ]);

        $response->assertRedirect(route('admin.media.show', $media));

        $media->refresh();

        $this->assertSame('Teks alt baru', $media->alt_text);
        $this->assertSame(MediaFolder::Galeri, $media->folder);
        $this->assertFalse($media->label_contoh);

        // The change and its audit row: the row carries the real prior state.
        $log = AuditLog::query()->where('entity', 'media')->where('entity_id', $media->id)->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('Teks alt lama', $log->before_value['alt_text']);
        $this->assertSame('Teks alt baru', $log->after_value['alt_text']);
        $this->assertSame('hero', $log->before_value['folder']);
        $this->assertSame('galeri', $log->after_value['folder']);
        $this->assertTrue($log->before_value['label_contoh']);
        $this->assertFalse($log->after_value['label_contoh']);
    }

    public function test_an_image_uploaded_to_the_og_folder_is_saveable(): void
    {
        Storage::fake('media');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.store'), [
            'berkas' => UploadedFile::fake()->image('artboard.jpg'),
            'alt_text' => 'Ads artboard',
            'folder' => MediaFolder::Og->value,
        ]);

        $media = Media::query()->sole();

        $response->assertRedirect(route('admin.media.show', $media));

        $this->assertSame(MediaFolder::Og, $media->folder);
        $this->assertSame('artboard.jpg', $media->nama);

        // The folder is recorded in the change, never the file bytes.
        $log = AuditLog::query()->where('entity', 'media')->where('entity_id', $media->id)->sole();

        $this->assertSame('buat', $log->action);
        $this->assertSame('og', $log->after_value['folder']);
    }

    public function test_clearing_the_contoh_label_is_audited(): void
    {
        Storage::fake('media');

        $media = Media::factory()->contoh()->create();

        $response = $this->actingAs($this->webManager())->post(route('admin.media.update', $media), [
            'alt_text' => $media->alt_text,
            'folder' => $media->folder->value,
            'label_contoh' => '0',
        ]);

        $response->assertRedirect(route('admin.media.show', $media));

        $media->refresh();

        $this->assertFalse($media->label_contoh, 'The label was not cleared.');

        $log = AuditLog::query()->where('entity', 'media')->where('entity_id', $media->id)->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertTrue($log->before_value['label_contoh']);
        $this->assertFalse($log->after_value['label_contoh']);

        // The chip and the placeholder marker disappear from the preview. The
        // assertion is made on the preview block, so the page's own wording
        // cannot satisfy it.
        $show = $this->actingAs($this->webManager())->get(route('admin.media.show', $media));

        $show->assertOk();

        $preview = $this->preview($show->getContent());

        $this->assertStringNotContainsString('data-placeholder="contoh"', $preview, 'The preview is still marked as a placeholder.');
        $this->assertStringNotContainsString('>contoh<', $preview, 'The preview still carries the "contoh" chip.');
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's flashed failures back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }

    /**
     * The rendered preview block, from the figure to its caption.
     */
    private function preview(string $content): string
    {
        preg_match('/<figure[^>]*>.*?<\/figure>/s', $this->html($content), $matches);

        return $matches[0] ?? '';
    }
}
