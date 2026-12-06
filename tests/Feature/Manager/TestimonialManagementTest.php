<?php

namespace Tests\Feature\Manager;

use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Manager's testimonials (`/manager/testimonials`).
 *
 * The Manager curates the reviews on the public testimonials page (owner
 * decision 2026-11-09): it adds a review (e.g. from Google), edits it, posts
 * it to the website, pulls it back, or archives it. Posting is the Manager's
 * own decision — there is no separate Owner approval step. Every action is
 * behind the `write-module` gate on the Content module.
 */
class TestimonialManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_create_a_testimonial_as_a_draft(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('manager.testimonials.create'), $this->payload())
            ->assertRedirect(route('manager.testimonials.index'));

        $testimonial = Testimonial::query()->sole();

        $this->assertSame('Pelayanan sangat baik.', $testimonial->kutipan);
        $this->assertSame('Bapak Andi', $testimonial->pemberi);
        $this->assertSame('Pernikahan', $testimonial->konteks);
        $this->assertSame('Google', $testimonial->sumber);
        $this->assertSame(2, $testimonial->urutan);
        $this->assertSame(KontenStatus::Draf, $testimonial->status);
        $this->assertSame($manager->id, $testimonial->penulis_id);

        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'testimonial',
            'action' => 'buat',
            'entity_id' => $testimonial->id,
            'actor_id' => $manager->id,
        ]);
    }

    public function test_a_manager_can_edit_a_testimonial(): void
    {
        $manager = $this->manager();
        $testimonial = Testimonial::factory()->create([
            'status' => KontenStatus::Draf,
            'kutipan' => 'Pelayanan sangat baik.',
            'pemberi' => 'Bapak Andi',
        ]);

        $this->actingAs($manager)->post(route('manager.testimonials.update', $testimonial), $this->payload([
            'kutipan' => 'Ulasan yang diubah.',
        ]))->assertRedirect(route('manager.testimonials.index'));

        $testimonial->refresh();
        $this->assertSame('Ulasan yang diubah.', $testimonial->kutipan);
        $this->assertSame(KontenStatus::Draf, $testimonial->status);

        $log = AuditLog::query()->where('entity', 'testimonial')->where('action', 'ubah')->sole();
        $this->assertSame('Pelayanan sangat baik.', $log->before_value['kutipan']);
        $this->assertSame('Ulasan yang diubah.', $log->after_value['kutipan']);
        $this->assertSame($manager->id, $log->actor_id);
    }

    public function test_a_manager_can_post_a_testimonial_and_it_shows_on_the_public_page(): void
    {
        $manager = $this->manager();
        $testimonial = Testimonial::factory()->create([
            'status' => KontenStatus::Draf,
            'kutipan' => 'Tenda yang dipasang rapi.',
            'pemberi' => 'Ibu Sari',
        ]);

        $this->actingAs($manager)->post(route('manager.testimonials.post', $testimonial))
            ->assertRedirect(route('manager.testimonials.index'))
            ->assertSessionHas('notice');

        $testimonial->refresh();
        $this->assertSame(KontenStatus::Disetujui, $testimonial->status);
        $this->assertSame($manager->id, $testimonial->disetujui_oleh);
        $this->assertNotNull($testimonial->disetujui_pada);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertSee('Tenda yang dipasang rapi.')
            ->assertSee('Ibu Sari');
    }

    public function test_a_manager_can_unpost_a_testimonial_and_it_leaves_the_public_page(): void
    {
        $manager = $this->manager();
        $testimonial = Testimonial::factory()->create([
            'status' => KontenStatus::Disetujui,
            'kutipan' => 'Komunikasi yang lancar.',
            'disetujui_oleh' => $manager->id,
            'disetujui_pada' => now(),
        ]);

        $this->actingAs($manager)->post(route('manager.testimonials.unpost', $testimonial))
            ->assertRedirect(route('manager.testimonials.index'))
            ->assertSessionHas('notice');

        $testimonial->refresh();
        $this->assertSame(KontenStatus::Draf, $testimonial->status);
        $this->assertNull($testimonial->disetujui_oleh);
        $this->assertNull($testimonial->disetujui_pada);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertDontSee('Komunikasi yang lancar.');
    }

    public function test_a_manager_can_archive_a_testimonial_and_it_leaves_the_public_page(): void
    {
        $manager = $this->manager();
        $testimonial = Testimonial::factory()->create([
            'status' => KontenStatus::Disetujui,
            'kutipan' => 'Harga yang jujur.',
            'disetujui_oleh' => $manager->id,
            'disetujui_pada' => now(),
        ]);

        $this->actingAs($manager)->post(route('manager.testimonials.archive', $testimonial))
            ->assertRedirect(route('manager.testimonials.index'))
            ->assertSessionHas('notice');

        $this->assertSoftDeleted('testimonials', ['id' => $testimonial->id]);
        $this->assertDatabaseHas('testimonials', ['id' => $testimonial->id]);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertDontSee('Harga yang jujur.');
    }

    public function test_a_staff_account_without_content_write_is_refused_on_every_manager_route(): void
    {
        $testimonial = Testimonial::factory()->create(['status' => KontenStatus::Draf]);

        $staff = User::factory()->create(['peran' => Role::Staff]);

        $this->actingAs($staff)->get(route('manager.testimonials.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('manager.testimonials.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('manager.testimonials.create'), $this->payload())->assertForbidden();
        $this->actingAs($staff)->get(route('manager.testimonials.edit', $testimonial))->assertForbidden();
        $this->actingAs($staff)->post(route('manager.testimonials.update', $testimonial), $this->payload())->assertForbidden();
        $this->actingAs($staff)->post(route('manager.testimonials.post', $testimonial))->assertForbidden();
        $this->actingAs($staff)->post(route('manager.testimonials.unpost', $testimonial))->assertForbidden();
        $this->actingAs($staff)->post(route('manager.testimonials.archive', $testimonial))->assertForbidden();

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_a_client_account_is_refused_on_every_manager_route(): void
    {
        $testimonial = Testimonial::factory()->create(['status' => KontenStatus::Draf]);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->get(route('manager.testimonials.index'))->assertForbidden();
        $this->actingAs($client)->get(route('manager.testimonials.create'))->assertForbidden();
        $this->actingAs($client)->post(route('manager.testimonials.create'), $this->payload())->assertForbidden();
        $this->actingAs($client)->get(route('manager.testimonials.edit', $testimonial))->assertForbidden();
        $this->actingAs($client)->post(route('manager.testimonials.update', $testimonial), $this->payload())->assertForbidden();
        $this->actingAs($client)->post(route('manager.testimonials.post', $testimonial))->assertForbidden();
        $this->actingAs($client)->post(route('manager.testimonials.unpost', $testimonial))->assertForbidden();
        $this->actingAs($client)->post(route('manager.testimonials.archive', $testimonial))->assertForbidden();

        $testimonial->refresh();
        $this->assertSame(KontenStatus::Draf, $testimonial->status);
        $this->assertNull($testimonial->deleted_at);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_public_page_only_shows_approved_testimonials(): void
    {
        Testimonial::factory()->create([
            'status' => KontenStatus::Disetujui,
            'kutipan' => 'Disetujui — tampil.',
        ]);
        Testimonial::factory()->create([
            'status' => KontenStatus::Draf,
            'kutipan' => 'Draf — tidak tampil.',
        ]);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertSee('Disetujui — tampil.')
            ->assertDontSee('Draf — tidak tampil.');
    }

    /**
     * The testimonial payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'kutipan' => 'Pelayanan sangat baik.',
            'pemberi' => 'Bapak Andi',
            'konteks' => 'Pernikahan',
            'sumber' => 'Google',
            'urutan' => 2,
        ], $overrides);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }
}
