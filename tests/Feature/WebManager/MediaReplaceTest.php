<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The Media Library's replace (concept/pages/web-manager.md:87-88, :99-100).
 *
 * A replace writes a new picture over the old one **at the same path**, so
 * every public page that already shows the image follows the change at once,
 * and it copies the previous file into the row's history before it does.
 */
class MediaReplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_replace_keeps_the_path_and_records_the_old_version(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create([
            'nama' => 'tenda-lama.jpg',
            'path' => 'media/hero/'.Str::ulid().'.jpg',
            'alt_text' => 'Teks alt lama',
            'ukuran' => 1000,
            'lebar' => 1600,
            'tinggi' => 900,
        ]);

        Storage::disk('media')->put($media->path, 'berkas lama');

        $path = $media->path;

        $response = $this->actingAs($this->webManager())->post(route('admin.media.replace', $media), [
            'berkas' => UploadedFile::fake()->image('tenda-baru.jpg', 1200, 800),
            'alt_text' => 'Teks alt baru',
        ]);

        $response->assertRedirect(route('admin.media.show', $media));

        $media->refresh();

        // The path never changes: the public URL is the same one the pages
        // already point at.
        $this->assertSame($path, $media->path, 'The replace moved the file.');

        // The row describes the new picture.
        $this->assertSame('tenda-baru.jpg', $media->nama);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame('jpg', $media->ekstensi);
        $this->assertSame(1200, $media->lebar);
        $this->assertSame(800, $media->tinggi);
        $this->assertSame('Teks alt baru', $media->alt_text);
        $this->assertNotSame(1000, $media->ukuran);

        // The old file is kept in the row's history, under its own name.
        $versions = Storage::disk('media')->allFiles('media/versions/'.$media->id);

        $this->assertCount(1, $versions, 'The previous version was not kept.');
        $this->assertStringStartsWith('media/versions/'.$media->id.'/', $versions[0]);
        $this->assertStringEndsWith('-tenda-lama.jpg', $versions[0]);

        // And the audit row names it, with the size the row used to carry.
        $log = AuditLog::query()->where('entity', 'media')->where('entity_id', $media->id)->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame($versions[0], $log->before_value['path_versi']);
        $this->assertSame(1000, $log->before_value['ukuran']);

        // The detail screen lists the previous version.
        $show = $this->actingAs($this->webManager())->get(route('admin.media.show', $media));

        $show->assertOk();

        $this->assertStringContainsString(
            $versions[0],
            $this->html($show->getContent()),
            'The history does not list the previous version.',
        );
    }

    public function test_a_replace_requires_an_alt_text(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create([
            'nama' => 'tenda-lama.jpg',
            'alt_text' => 'Teks alt lama',
            'ukuran' => 1000,
        ]);

        Storage::disk('media')->put($media->path, 'berkas lama');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.replace', $media), [
            'berkas' => UploadedFile::fake()->image('tenda-baru.jpg'),
        ]);

        $response->assertRedirect(route('admin.media.replace', $media));

        $response->assertSessionHasErrors(['alt_text' => 'Teks alt wajib diisi']);

        // Nothing changed: the row keeps its name, its size and its alt text.
        $media->refresh();

        $this->assertSame('tenda-lama.jpg', $media->nama);
        $this->assertSame('Teks alt lama', $media->alt_text);
        $this->assertSame(1000, $media->ukuran);

        $this->assertDatabaseCount('audit_logs', 0);
        Storage::disk('media')->assertCount('media/versions', 0);

        // The refusal is shown inline, in both languages, on the screen the
        // failed submit returns to.
        $this->withSessionCookie()
            ->get(route('admin.media.replace', $media))
            ->assertOk()
            ->assertSeeInOrder(['Teks alt wajib diisi', 'The alt text is required']);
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
}
