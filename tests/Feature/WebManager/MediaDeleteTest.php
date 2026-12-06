<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Models\AuditLog;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\MediaUsage;
use App\Support\WebManagerNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Media Library's delete (concept/pages/web-manager.md:89-90).
 *
 * A media row that is still in use is not deleted: the confirmation screen
 * names the places it is used and offers no delete button, and the POST
 * refuses while the count is above zero. An unused row is soft-deleted and
 * audited, and its file stays on disk.
 */
class MediaDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_unused_media_soft_deletes_it_and_audits(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create();

        Storage::disk('media')->put($media->path, 'isi berkas');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.destroy', $media));

        $response->assertRedirect(route('admin.media.index'));

        // The row is soft-deleted, so its audit rows keep their referent.
        $this->assertSoftDeleted('media', ['id' => $media->id]);
        $this->assertNull(Media::query()->find($media->id));
        $this->assertNotNull(Media::withTrashed()->find($media->id));

        $log = AuditLog::query()->where('entity', 'media')->where('entity_id', $media->id)->sole();

        $this->assertSame('hapus', $log->action);
        $this->assertSame($media->nama, $log->before_value['nama']);
        $this->assertNull($log->after_value);

        // The file stays on disk: the row is recoverable and the file is not
        // the audit log's business.
        Storage::disk('media')->assertExists($media->path);
    }

    public function test_deleting_media_in_use_is_refused(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create();

        // One place uses the image: the hero of a content row.
        $konten = KontenSitus::factory()->create([
            'media_id' => $media->id,
            'judul' => 'Area Bandung',
        ]);

        // And one more: the site's logo.
        SiteSetting::put('identitas.logo_media_id', $media->id, SettingGroup::Identitas);

        $this->assertSame(2, MediaUsage::count($media), 'The usage count does not see both places.');

        $response = $this->actingAs($this->webManager())->post(route('admin.media.destroy', $media));

        $response->assertRedirect(route('admin.media.delete', $media));

        $response->assertSessionHas(WebManagerNotice::KEY, WebManagerNotice::MEDIA_DIPAKAI);

        // Nothing changed: the row is live and no audit row was written.
        $this->assertNotSoftDeleted('media', ['id' => $media->id]);
        $this->assertDatabaseCount('audit_logs', 0);

        // The confirmation screen names both places and offers no delete
        // button at all.
        $screen = $this->actingAs($this->webManager())->get(route('admin.media.delete', $media));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString(
            'Media dipakai di 2 tempat',
            $html,
            'The screen does not name the number of places the media is used.',
        );

        $this->assertStringContainsString(
            'Konten: Area Bandung',
            $html,
            'The screen does not name the content row that uses the media.',
        );

        $this->assertStringContainsString(
            'Konfigurasi: logo',
            $html,
            'The screen does not name the setting that uses the media.',
        );

        $this->assertStringNotContainsString(
            'action="'.route('admin.media.destroy', $media).'"',
            $html,
            'The screen offers a delete button for media that is in use.',
        );

        // The content row still points at the live media.
        $this->assertSame($media->id, $konten->refresh()->media_id);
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
}
