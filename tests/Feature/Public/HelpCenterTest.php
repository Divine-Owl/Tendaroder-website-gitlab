<?php

namespace Tests\Feature\Public;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\Role;
use App\Models\Media;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WikiArticle;
use App\Models\WikiArticleStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The per-role help center and its illustrated step screenshots
 * (owner decision 2026-11-09).
 */
class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_in_user_sees_articles_for_their_role(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $article = WikiArticle::factory()->create([
            'audience' => 'client',
            'slug' => 'client-melihat-pemesanan',
            'title_id' => 'Melihat pemesanan',
        ]);

        $response = $this->actingAs($client)->get(route('help.index'));

        $response->assertOk();
        $response->assertSee('Melihat pemesanan');
    }

    public function test_an_article_renders_its_illustrated_steps(): void
    {
        $vendorAccount = Vendor::factory()->create(['nama_vendor' => 'CV Contoh Vendor']);
        $vendor = User::factory()->create(['peran' => Role::Vendor, 'vendor_id' => $vendorAccount->id]);

        $media = Media::factory()->create([
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Bantuan,
            'alt_text' => 'Tangkapan layar portal vendor',
        ]);

        $article = WikiArticle::factory()->create(['audience' => 'vendor', 'slug' => 'vendor-mengonfirmasi-penugasan']);
        WikiArticleStep::factory()->create([
            'wiki_article_id' => $article->id,
            'urutan' => 1,
            'text_id' => 'Portal vendor membuka daftar penugasan Anda.',
            'media_id' => $media->id,
        ]);

        $response = $this->actingAs($vendor)->get(route('help.show', $article));

        $response->assertOk();
        $response->assertSee('Portal vendor membuka daftar penugasan Anda.');
        // The step number and the image are rendered.
        $response->assertSee('<img', false);
        $response->assertSee($media->url());
    }

    public function test_an_article_from_another_role_is_refused(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $managerArticle = WikiArticle::factory()->create(['audience' => 'manager', 'slug' => 'manager-mengelola-vendor']);

        $this->actingAs($client)->get(route('help.show', $managerArticle))->assertNotFound();
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('help.index'))->assertRedirect(route('login'));
    }
}
