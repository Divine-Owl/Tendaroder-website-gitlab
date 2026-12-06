<?php

namespace Tests\Feature\Manager;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\Role;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The hero-photo editor (owner decision 2026-11-09): the Manager (and the
 * Web Manager through the site config) picks the homepage hero from the
 * media library, and the homepage honours the setting.
 */
class HeroControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_change_the_hero_photo(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $hero = Media::factory()->create(['folder' => MediaFolder::Hero, 'nama' => 'hero-utama.jpg']);
        $other = Media::factory()->create(['folder' => MediaFolder::Galeri, 'nama' => 'galeri-b.jpg']);

        $this->actingAs($manager)
            ->post(route('manager.hero.update'), ['hero_media_id' => $other->id])
            ->assertRedirect(route('manager.hero.edit'))
            ->assertSessionHas('notice');

        $this->assertSame($other->id, SiteSetting::get('identitas.hero_media_id'));
    }

    public function test_the_homepage_reads_the_hero_setting(): void
    {
        User::factory()->create(['peran' => Role::Manager]);

        $hero = Media::factory()->create(['folder' => MediaFolder::Hero, 'nama' => 'hero-a.jpg']);
        $chosen = Media::factory()->create(['folder' => MediaFolder::Galeri, 'nama' => 'galeri-b.jpg']);

        SiteSetting::put('identitas.hero_media_id', $chosen->id, \App\Enums\SettingGroup::Identitas);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee($chosen->url());
        $response->assertDontSee($hero->url());
    }

    public function test_a_non_manager_cannot_change_the_hero(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->get(route('manager.hero.edit'))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('manager.hero.update'), ['hero_media_id' => 1])
            ->assertForbidden();
    }

    public function test_the_hero_editor_previews_the_current_photo(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $hero = Media::factory()->create(['folder' => MediaFolder::Hero, 'nama' => 'hero-a.jpg']);

        SiteSetting::put('identitas.hero_media_id', $hero->id, \App\Enums\SettingGroup::Identitas);

        $response = $this->actingAs($manager)->get(route('manager.hero.edit'));

        $response->assertOk();
        $response->assertSee($hero->url());
    }
}
