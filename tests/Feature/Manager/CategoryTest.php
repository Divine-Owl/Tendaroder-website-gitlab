<?php

namespace Tests\Feature\Manager;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Manager — the catalogue's categories (owner decision 2026-11-09).
 *
 * The screens create, rename and retire the tabs the public catalogue
 * navigates by. A category is deactivated, never deleted, and every write
 * carries an audit row.
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_creates_a_category_with_a_derived_slug_and_an_audit_row(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->post(route('manager.categories.create'), [
            'nama' => 'Tenda Besar',
            'nama_en' => 'Large Tent',
            'urutan' => 3,
        ]);

        $response->assertRedirect(route('manager.categories.index'));

        $category = CatalogCategory::query()->sole();

        // The slug is derived from the name server-side.
        $this->assertSame('tenda-besar', $category->slug);
        $this->assertSame('Tenda Besar', $category->nama);
        $this->assertSame('Large Tent', $category->nama_en);
        $this->assertSame(3, $category->urutan);
        // A new category is live.
        $this->assertTrue($category->aktif);
        // The Manager who opened it is recorded on the row.
        $this->assertSame($manager->id, $category->created_by_id);

        // One `buat` row on the `konten` entity, in the same transaction.
        $log = AuditLog::query()->where('action', 'buat')->where('entity', 'konten')->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame($category->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'nama' => 'Tenda Besar',
            'nama_en' => 'Large Tent',
            'slug' => 'tenda-besar',
            'urutan' => 3,
            'aktif' => true,
        ], $log->after_value);
    }

    public function test_two_categories_that_slug_alike_get_distinct_slugs(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->post(route('manager.categories.create'), ['nama' => 'Tenda']);
        $this->actingAs($manager)->post(route('manager.categories.create'), ['nama' => 'tenda']);

        // The second derivation finds the first taken and appends a suffix;
        // the unique index is never violated.
        $this->assertSame(
            ['tenda', 'tenda-2'],
            CatalogCategory::query()->orderBy('id')->pluck('slug')->all(),
        );
        $this->assertSame(2, CatalogCategory::query()->count());
    }

    public function test_the_slug_is_never_taken_from_the_payload(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->post(route('manager.categories.create'), [
            'nama' => 'Tenda Besar',
            // A crafted slug is ignored: it is not in the rules.
            'slug' => 'crafted-slug',
        ]);

        $this->assertSame('tenda-besar', CatalogCategory::query()->sole()->slug);
    }

    public function test_edit_renames_the_category_and_leaves_the_slug_stable(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $category = CatalogCategory::factory()->create([
            'nama' => 'Tenda',
            'nama_en' => null,
            'slug' => 'tenda',
            'urutan' => 0,
        ]);

        $response = $this->actingAs($manager)->post(route('manager.categories.update', $category), [
            'nama' => 'Tenda Pesta',
            'nama_en' => 'Party Tent',
            'urutan' => 5,
        ]);

        $response->assertRedirect(route('manager.categories.index'));

        $category->refresh();

        $this->assertSame('Tenda Pesta', $category->nama);
        $this->assertSame('Party Tent', $category->nama_en);
        $this->assertSame(5, $category->urutan);
        // The slug is the public address and does not follow a rename.
        $this->assertSame('tenda', $category->slug);

        $log = AuditLog::query()->where('action', 'ubah')->where('entity', 'konten')->sole();

        $this->assertSame('Tenda', $log->before_value['nama']);
        $this->assertSame('Tenda Pesta', $log->after_value['nama']);
        // The before and after slugs agree: the rename did not move the URL.
        $this->assertSame('tenda', $log->before_value['slug']);
        $this->assertSame('tenda', $log->after_value['slug']);
    }

    public function test_deactivate_sets_aktif_false_and_keeps_the_row(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $category = CatalogCategory::factory()->create(['nama' => 'Tenda', 'aktif' => true]);

        $response = $this->actingAs($manager)->post(route('manager.categories.destroy', $category));

        $response->assertRedirect(route('manager.categories.index'));

        $category->refresh();

        $this->assertFalse($category->aktif);
        // The row survives: it is a deactivation, never a delete.
        $this->assertDatabaseHas('catalog_categories', ['id' => $category->id, 'aktif' => false]);

        $log = AuditLog::query()->where('action', 'ubah')->where('entity', 'konten')->sole();

        $this->assertTrue($log->before_value['aktif']);
        $this->assertFalse($log->after_value['aktif']);
    }

    public function test_the_index_counts_the_items_filed_under_a_category(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // Two tabs, in a deliberate editorial order, one of them empty.
        $sound = CatalogCategory::factory()->create(['nama' => 'Sound', 'urutan' => 1]);
        $tenda = CatalogCategory::factory()->create(['nama' => 'Tenda', 'urutan' => 2]);
        // A retired tab is listed too, with its state named.
        $retired = CatalogCategory::factory()->nonaktif()->create(['nama' => 'Sayur', 'urutan' => 3]);

        CatalogItem::factory()->count(3)->inCategory($tenda)->create();

        $response = $this->actingAs($manager)->get(route('manager.categories.index'));

        $response->assertOk();

        $categories = $response->viewData('categories');

        // The list follows `urutan`, then `nama`.
        $this->assertSame(['Sound', 'Tenda', 'Sayur'], $categories->pluck('nama')->all());

        // The count is the number of items filed under each tab, read in the
        // same query as the rows.
        $this->assertSame(3, $categories->firstWhere('id', $tenda->id)->items_count);
        $this->assertSame(0, $categories->firstWhere('id', $sound->id)->items_count);

        // The retired tab is present, not hidden, and its state is named.
        $response->assertSee('Sayur');
        $response->assertSee('Nonaktif');
        $this->assertFalse($categories->firstWhere('id', $retired->id)->aktif);
    }

    public function test_only_a_manager_may_open_the_screens_and_post_to_them(): void
    {
        // A guest is sent to the sign-in page.
        $this->get(route('manager.categories.index'))->assertRedirect(route('login'));

        $manager = User::factory()->create(['peran' => Role::Manager]);
        $category = CatalogCategory::factory()->create(['nama' => 'Tenda']);

        // The Manager reads the list and opens both forms.
        $this->actingAs($manager)->get(route('manager.categories.index'))->assertOk();
        $this->actingAs($manager)->get(route('manager.categories.create'))->assertOk();
        $this->actingAs($manager)->get(route('manager.categories.edit', $category))->assertOk();

        foreach ([Role::Staff, Role::Client] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            // Every screen refuses an account outside the Manager role...
            $this->actingAs($user)->get(route('manager.categories.index'))->assertForbidden();
            $this->actingAs($user)->get(route('manager.categories.create'))->assertForbidden();
            $this->actingAs($user)->get(route('manager.categories.edit', $category))->assertForbidden();

            // ...and so does every submit: a hidden button is never the
            // authority.
            $this->actingAs($user)->post(route('manager.categories.create'), ['nama' => 'Nope'])->assertForbidden();
            $this->actingAs($user)->post(route('manager.categories.update', $category), ['nama' => 'Nope'])->assertForbidden();
            $this->actingAs($user)->post(route('manager.categories.destroy', $category))->assertForbidden();
        }

        // The refused posts changed nothing and wrote no audit row.
        $this->assertSame('Tenda', $category->refresh()->nama);
        $this->assertTrue($category->aktif);
        $this->assertSame(1, CatalogCategory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }
}
