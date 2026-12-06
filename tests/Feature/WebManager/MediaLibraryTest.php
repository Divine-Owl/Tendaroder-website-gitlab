<?php

namespace Tests\Feature\WebManager;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\Media;
use App\Models\User;
use App\Support\DisplayVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Media Library's grid (concept/pages/web-manager.md:79-102).
 *
 * The grid lists the media rows, narrows them by the three filters the
 * specification names, and pages at twenty-five. It is a screen of the
 * platform role: a Manager and a Marketing Staff account hold the Content
 * module's write and still get 403, and a Client and a guest get nothing at
 * all.
 */
class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_media_grid_lists_the_rows(): void
    {
        Storage::fake('media');

        // The two rows carry their own upload time, so the grid's order is
        // the one the specification names and not the order the rows happen
        // to be written in: the newest first.
        $asli = Media::factory()->create([
            'nama' => 'katalog-paket.png',
            'folder' => MediaFolder::Katalog,
            'label_contoh' => false,
            'alt_text' => 'Daftar paket tenda',
            'created_at' => now()->subMinute(),
        ]);

        $contoh = Media::factory()->create([
            'nama' => 'tenda-senja.jpg',
            'folder' => MediaFolder::Hero,
            'label_contoh' => true,
            'alt_text' => 'Tenda roder putih di halaman acara',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->webManager())->get(route('admin.media.index'));

        $response->assertOk();

        $tiles = $this->tiles($response->getContent());

        $this->assertCount(2, $tiles, 'The grid does not hold the two recorded rows.');

        // The first tile is the newest row: it names its file, its folder and
        // carries the "contoh" chip, because the row is still labelled as a
        // placeholder.
        $this->assertStringContainsString($contoh->nama, $tiles[0], 'The grid does not name the media row.');
        $this->assertStringContainsString('Hero', $tiles[0], 'The grid does not name the folder.');
        $this->assertStringContainsString('>contoh<', $tiles[0], 'The placeholder row carries no "contoh" chip.');

        // The second tile is proven photography: no chip, and its own folder.
        $this->assertStringContainsString($asli->nama, $tiles[1], 'The grid does not name the media row.');
        $this->assertStringContainsString('Katalog', $tiles[1], 'The grid does not name the folder.');
        $this->assertStringNotContainsString('>contoh<', $tiles[1], 'A proven photograph carries the "contoh" chip.');
    }

    public function test_the_three_filters_narrow_the_grid(): void
    {
        Storage::fake('media');

        $gambar = Media::factory()->create([
            'nama' => 'gambar-hero.jpg',
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Hero,
            'label_contoh' => true,
        ]);

        $video = Media::factory()->create([
            'nama' => 'video-rekap.mp4',
            'jenis' => MediaKind::Video,
            'folder' => MediaFolder::Galeri,
            'label_contoh' => false,
        ]);

        $dokumen = Media::factory()->create([
            'nama' => 'dokumen-biaya.pdf',
            'jenis' => MediaKind::Dokumen,
            'folder' => MediaFolder::Promo,
            'label_contoh' => false,
        ]);

        $webManager = $this->webManager();

        // The kind filter.
        $jenis = $this->actingAs($webManager)->get(route('admin.media.index', ['jenis' => 'video']));

        $jenis->assertOk();

        $tiles = $this->tiles($jenis->getContent());

        $this->assertCount(1, $tiles, 'The kind filter did not narrow the grid to one row.');
        $this->assertStringContainsString($video->nama, $tiles[0], 'The kind filter lost the matching row.');

        // The label filter.
        $label = $this->actingAs($webManager)->get(route('admin.media.index', ['label' => 'contoh']));

        $label->assertOk();

        $tiles = $this->tiles($label->getContent());

        $this->assertCount(1, $tiles, 'The label filter did not narrow the grid to one row.');
        $this->assertStringContainsString($gambar->nama, $tiles[0], 'The label filter lost the matching row.');

        // The folder filter.
        $folder = $this->actingAs($webManager)->get(route('admin.media.index', ['folder' => 'promo']));

        $folder->assertOk();

        $tiles = $this->tiles($folder->getContent());

        $this->assertCount(1, $tiles, 'The folder filter did not narrow the grid to one row.');
        $this->assertStringContainsString($dokumen->nama, $tiles[0], 'The folder filter lost the matching row.');

        // An unknown value is not a filter: the grid widens instead of
        // failing, so a crafted URL never breaks the screen.
        $unknown = $this->actingAs($webManager)->get(route('admin.media.index', [
            'jenis' => 'wat',
            'label' => 'wat',
            'folder' => 'wat',
        ]));

        $unknown->assertOk();

        $this->assertCount(3, $this->tiles($unknown->getContent()), 'An unknown filter value hid the rows.');
    }

    public function test_the_grid_paginates_at_twenty_five(): void
    {
        Storage::fake('media');

        Media::factory()->count(26)->create();

        $webManager = $this->webManager();

        $first = $this->actingAs($webManager)->get(route('admin.media.index'));

        $first->assertOk();

        $this->assertCount(25, $this->tiles($first->getContent()), 'The first page does not hold 25 tiles.');

        $this->assertStringContainsString(
            'page=2',
            $this->html($first->getContent()),
            'The paginator does not offer a second page.',
        );

        $second = $this->actingAs($webManager)->get(route('admin.media.index', ['page' => 2]));

        $second->assertOk();

        $this->assertCount(1, $this->tiles($second->getContent()), 'The second page does not hold the remaining row.');
    }

    public function test_the_empty_and_filtered_empty_states(): void
    {
        Storage::fake('media');

        $webManager = $this->webManager();

        $empty = $this->actingAs($webManager)->get(route('admin.media.index'));

        $empty->assertOk();

        $html = $this->html($empty->getContent());

        $this->assertStringContainsString('Belum ada media.', $html, 'The Indonesian empty state is missing.');

        // The empty library offers the drop-zone guidance and the way to fill
        // it. The assertion is made on the block that follows the empty-state
        // marker, so the header's own button cannot satisfy it.
        $emptyState = substr($html, (int) strpos($html, 'Belum ada media.'));

        $this->assertStringContainsString(
            'maksimal 10 MB per gambar',
            $emptyState,
            'The empty state carries no size guidance.',
        );

        $this->assertStringContainsString(
            'href="'.route('admin.media.create').'"',
            $emptyState,
            'The empty state offers no way to upload the first file.',
        );

        // A filter that matches nothing is a different condition, and it says
        // so: the reset link is the way back.
        Media::factory()->create(['nama' => 'tenda-senja.jpg']);

        $filtered = $this->actingAs($webManager)->get(route('admin.media.index', ['jenis' => 'video']));

        $filtered->assertOk();

        $html = $this->html($filtered->getContent());

        $this->assertStringContainsString(
            'Tidak ada media yang cocok dengan filter ini.',
            $html,
            'The Indonesian filtered empty state is missing.',
        );

        $filteredState = substr($html, (int) strpos($html, 'Tidak ada media yang cocok dengan filter ini.'));

        $this->assertStringContainsString(
            'href="'.route('admin.media.index').'"',
            $filteredState,
            'The filtered empty state offers no reset link.',
        );
    }

    public function test_the_media_screens_are_closed_to_a_manager_and_a_marketing_staff(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create();

        $manager = User::factory()->create(['peran' => Role::Manager]);

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Content->value => ['read' => true, 'write' => true],
            ],
        ]);

        foreach ([$manager, $staff] as $actor) {
            $this->actingAs($actor)->get(route('admin.media.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.media.show', $media))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.media.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.media.edit', $media))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.media.replace', $media))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.media.delete', $media))->assertForbidden();

            // The POSTs are refused on their own account: a hidden control is
            // never the authority, and a crafted POST is refused before the
            // rules run.
            $this->actingAs($actor)
                ->post(route('admin.media.store'), ['berkas' => UploadedFile::fake()->image('tenda.jpg')])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('admin.media.update', $media), ['alt_text' => 'Teks alt baru'])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('admin.media.replace', $media), [
                    'berkas' => UploadedFile::fake()->image('tenda-baru.jpg'),
                    'alt_text' => 'Teks alt baru',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('admin.media.destroy', $media))
                ->assertForbidden();
        }

        // Nothing was changed by any of the refused requests.
        $this->assertSame(1, Media::query()->count(), 'A refused request changed the media rows.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_client_and_a_guest_are_refused(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create();

        // A guest is sent to the sign-in page: the `auth` middleware answers
        // before the gate does.
        $this->get(route('admin.media.index'))->assertRedirect(route('login'));
        $this->get(route('admin.media.show', $media))->assertRedirect(route('login'));

        // An authenticated account outside the platform role gets a 403.
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.media.show', $media))->assertForbidden();
    }

    public function test_every_media_url_is_a_public_url(): void
    {
        Storage::fake('media');

        $media = Media::factory()->create();

        // The public URL is the Laravel-served media route: `/media/…`.
        $this->assertStringContainsString(
            '/media/',
            $media->url(),
            'The media URL is not a public media URL.',
        );

        $this->assertStringContainsString(
            $media->path,
            $media->url(),
            'The media URL does not carry the row\'s path.',
        );

        $response = $this->actingAs($this->webManager())->get(route('admin.media.show', $media));

        $response->assertOk();

        $this->assertStringContainsString(
            'src="'.$media->url().'"',
            $this->html($response->getContent()),
            'The detail screen does not show the media at its public URL.',
        );
    }

    public function test_the_detail_screen_links_the_untouched_original(): void
    {
        Storage::fake('media');

        // Same shape as this file's existing rows: a factory row with a real
        // file at its path, then a display variant capped beside it. The
        // screen serves the variant, so the original URL only appears on the
        // "Original file" link.
        $media = Media::factory()->create(['folder' => MediaFolder::Katalog, 'ekstensi' => 'jpg']);

        // Keep the fake upload alive while reading it (the UploadedFile holds a
        // tmpfile() stream which is deleted when the object is dropped).
        $image = UploadedFile::fake()->image('tenda.jpg', 2000, 1500);
        Storage::disk('media')->put($media->path, file_get_contents($image->getPathname()));
        DisplayVariant::ensure($media);

        $response = $this->actingAs($this->webManager())->get(route('admin.media.show', $media));

        $response->assertOk();
        $response->assertSee($media->originalUrl());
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
     * The rendered grid tiles, one string per media row.
     *
     * The grid is isolated from the rest of the page because the filter bar
     * renders the same words as the rows: a presence assertion on the whole
     * page could be satisfied by a filter option instead of a media row.
     *
     * @return list<string>
     */
    private function tiles(string $content): array
    {
        preg_match_all('/<li[^>]*>(.*?)<\/li>/s', $this->html($content), $matches);

        return $matches[1] ?? [];
    }
}
