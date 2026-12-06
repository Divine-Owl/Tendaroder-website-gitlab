<?php

namespace Tests\Feature\WebManager;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The content editor (concept/pages/web-manager.md:104-117).
 *
 * The Web Manager writes the site's own pages and articles, and what it
 * writes goes live at once: there is no pending state for this role
 * (ruling R17). The screen refuses the two titles the specification
 * forbids — a phone number and an all-caps line — and the history is the
 * row's own `ubah` audit rows, so a restore writes a new row instead of
 * rewriting the log (ruling R5).
 */
class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_content_list_shows_the_rows_and_filters_by_kind(): void
    {
        // The article is written first, so the area is the newer row: the
        // list is ordered newest first, and the order of the two rows is
        // part of what the screen promises.
        $artikel = KontenSitus::factory()->artikel()->create([
            'judul' => 'Panduan Memilih Ukuran Tenda',
            'slug' => 'panduan-memilih-ukuran-tenda',
        ]);

        $area = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'slug' => 'jakarta-selatan',
        ]);

        $webManager = $this->webManager();

        $semua = $this->actingAs($webManager)->get(route('admin.content.index'));

        $semua->assertOk();

        $rows = $this->rows($semua->getContent());

        $this->assertCount(2, $rows, 'The list does not hold the two recorded rows.');
        $this->assertStringContainsString($area->judul, $rows[0], 'The list does not name the area row first.');
        $this->assertStringContainsString($area->slug, $rows[0], 'The list does not name the slug.');
        $this->assertStringContainsString($artikel->judul, $rows[1], 'The list does not name the article row.');

        // The kind is named in the row, in both languages.
        $this->assertStringContainsString('Area Layanan', $rows[0], 'The list does not name the kind of the row.');

        // The status is a chip that carries its text: colour is never the
        // only signal.
        $this->assertStringContainsString('Disetujui', $rows[0], 'The status chip carries no text.');

        // The filter narrows the list to one kind.
        $artikelSaja = $this->actingAs($webManager)->get(route('admin.content.index', ['jenis' => 'artikel']));

        $artikelSaja->assertOk();

        $rows = $this->rows($artikelSaja->getContent());

        $this->assertCount(1, $rows, 'The kind filter did not narrow the list to one row.');
        $this->assertStringContainsString($artikel->judul, $rows[0], 'The kind filter lost the matching row.');
    }

    public function test_the_content_list_paginates_at_twenty_five(): void
    {
        KontenSitus::factory()->count(26)->create();

        $webManager = $this->webManager();

        $first = $this->actingAs($webManager)->get(route('admin.content.index'));

        $first->assertOk();

        $this->assertCount(25, $this->rows($first->getContent()), 'The first page does not hold 25 rows.');

        $this->assertStringContainsString(
            'page=2',
            $this->html($first->getContent()),
            'The paginator does not offer a second page.',
        );

        $second = $this->actingAs($webManager)->get(route('admin.content.index', ['page' => 2]));

        $second->assertOk();

        $this->assertCount(1, $this->rows($second->getContent()), 'The second page does not hold the remaining row.');
    }

    public function test_the_content_empty_and_filtered_empty_states(): void
    {
        $webManager = $this->webManager();

        $empty = $this->actingAs($webManager)->get(route('admin.content.index'));

        $empty->assertOk();

        $html = $this->html($empty->getContent());

        $this->assertStringContainsString('Belum ada konten.', $html, 'The Indonesian empty state is missing.');

        // The empty state offers the way to fill it. The assertion is made
        // on the block that follows the empty-state marker, so the header's
        // own button cannot satisfy it.
        $emptyState = substr($html, (int) strpos($html, 'Belum ada konten.'));

        $this->assertStringContainsString(
            'href="'.route('admin.content.create').'"',
            $emptyState,
            'The empty state offers no way to write the first page.',
        );

        // A filter that matches nothing is a different condition, and it
        // says so: the reset link is the way back.
        KontenSitus::factory()->create(['jenis' => KontenJenis::Area]);

        $filtered = $this->actingAs($webManager)->get(route('admin.content.index', ['jenis' => 'artikel']));

        $filtered->assertOk();

        $html = $this->html($filtered->getContent());

        $this->assertStringContainsString(
            'Tidak ada konten dengan jenis ini.',
            $html,
            'The Indonesian filtered empty state is missing.',
        );

        $filteredState = substr($html, (int) strpos($html, 'Tidak ada konten dengan jenis ini.'));

        $this->assertStringContainsString(
            'href="'.route('admin.content.index').'"',
            $filteredState,
            'The filtered empty state offers no reset link.',
        );
    }

    public function test_an_area_can_be_created_and_is_published(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'ringkasan' => 'Layanan tenda untuk acara di Jakarta Selatan.',
            'isi' => 'Paragraf pembuka area Jakarta Selatan.',
        ]);

        $this->assertDatabaseCount('konten_situs', 1);

        $konten = KontenSitus::query()->firstOrFail();

        // The store ends on the row it wrote, so the visitor sees what was
        // saved.
        $response->assertRedirect(route('admin.content.show', $konten));

        // The Web Manager's own write goes live at once (ruling R17).
        $this->assertSame(KontenStatus::Disetujui, $konten->status, 'The content was not published.');
        $this->assertSame($webManager->id, $konten->penulis_id, 'The content has no author.');
        $this->assertSame('jakarta-selatan', $konten->slug, 'The slug was not stored as it was written.');

        // One creation row, on the `konten` entity.
        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('buat', $log->action, 'The creation was not audited as a creation.');
        $this->assertSame('konten', $log->entity, 'The creation was audited on the wrong entity.');
        $this->assertSame($konten->id, $log->entity_id, 'The audit row does not point at the content row.');
        $this->assertNull($log->before_value, 'A creation carries a before state.');
        $this->assertSame(
            ['jenis', 'slug', 'judul', 'status', 'penulis_id'],
            array_keys($log->after_value ?? []),
            'The creation payload does not carry the fields the specification names.',
        );
    }

    public function test_an_article_requires_its_article_type(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'panduan-memilih-ukuran-tenda',
            'judul' => 'Panduan Memilih Ukuran Tenda',
            'ringkasan' => 'Ringkasan panduan.',
            'isi' => 'Isi panduan.',
        ]);

        $response->assertSessionHasErrors('jenis_artikel');

        $this->assertDatabaseCount('konten_situs', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The failure is shown in both languages.
        $form = $this->withSessionCookie()->get(route('admin.content.create'));

        $form->assertOk();

        $form->assertSeeInOrder([
            'Jenis artikel wajib diisi',
            'The article type is required',
        ]);
    }

    public function test_an_area_refuses_an_article_type(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
            'jenis_artikel' => JenisArtikel::Panduan->value,
        ]);

        $response->assertSessionHasErrors('jenis_artikel');

        $this->assertDatabaseCount('konten_situs', 0);
    }

    public function test_a_case_study_must_name_a_recorded_event(): void
    {
        $webManager = $this->webManager();

        // A case study without an event is refused.
        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'studi-kasus-acra',
            'judul' => 'Studi Kasus Acra',
            'ringkasan' => 'Ringkasan studi kasus.',
            'isi' => 'Isi studi kasus.',
            'jenis_artikel' => JenisArtikel::StudiKasus->value,
        ])->assertSessionHasErrors('event_id');

        $this->assertDatabaseCount('konten_situs', 0);

        // A trashed event is not a recorded event either.
        $trashed = Event::factory()->create();
        $trashed->delete();

        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'studi-kasus-acra',
            'judul' => 'Studi Kasus Acra',
            'ringkasan' => 'Ringkasan studi kasus.',
            'isi' => 'Isi studi kasus.',
            'jenis_artikel' => JenisArtikel::StudiKasus->value,
            'event_id' => $trashed->id,
        ])->assertSessionHasErrors('event_id');

        $this->assertDatabaseCount('konten_situs', 0);

        // A recorded event is accepted.
        $event = Event::factory()->create();

        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'studi-kasus-acra',
            'judul' => 'Studi Kasus Acra',
            'ringkasan' => 'Ringkasan studi kasus.',
            'isi' => 'Isi studi kasus.',
            'jenis_artikel' => JenisArtikel::StudiKasus->value,
            'event_id' => $event->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('konten_situs', [
            'jenis' => KontenJenis::Artikel->value,
            'event_id' => $event->id,
        ]);
    }

    public function test_only_one_case_study_per_event(): void
    {
        $event = Event::factory()->create();

        $pertama = KontenSitus::factory()->artikel(JenisArtikel::StudiKasus)->create([
            'event_id' => $event->id,
            'slug' => 'studi-kasus-acra',
        ]);

        $webManager = $this->webManager();

        // The second case study of the same event is refused, with its own
        // rule key.
        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'studi-kasus-acra-lagi',
            'judul' => 'Studi Kasus Acra Kedua',
            'ringkasan' => 'Ringkasan studi kasus kedua.',
            'isi' => 'Isi studi kasus kedua.',
            'jenis_artikel' => JenisArtikel::StudiKasus->value,
            'event_id' => $event->id,
        ]);

        $response->assertSessionHasErrors('event_id');

        $this->assertDatabaseCount('konten_situs', 1);

        // A guide is still allowed: the rule is one case study per event,
        // not one article per event. A guide names no event at all — the
        // event belongs to the case study alone.
        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'panduan-acra',
            'judul' => 'Panduan Acra',
            'ringkasan' => 'Ringkasan panduan.',
            'isi' => 'Isi panduan.',
            'jenis_artikel' => JenisArtikel::Panduan->value,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('konten_situs', [
            'slug' => 'panduan-acra',
            'jenis_artikel' => JenisArtikel::Panduan->value,
            'event_id' => null,
        ]);

        // The row being edited is ignored by the rule.
        $this->actingAs($webManager)->post(route('admin.content.update', $pertama), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => $pertama->slug,
            'judul' => 'Studi Kasus Acra',
            'ringkasan' => 'Ringkasan yang diperbarui.',
            'isi' => 'Isi studi kasus.',
            'jenis_artikel' => JenisArtikel::StudiKasus->value,
            'event_id' => $event->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_a_slug_is_unique_within_its_kind(): void
    {
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
        ]);

        $webManager = $this->webManager();

        // The same slug in the same kind is refused.
        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
        ])->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('konten_situs', 1);

        // The same slug in the other kind is a different URL family and is
        // accepted.
        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Artikel->value,
            'slug' => 'jakarta-selatan',
            'judul' => 'Panduan Jakarta Selatan',
            'ringkasan' => 'Ringkasan panduan.',
            'isi' => 'Isi panduan.',
            'jenis_artikel' => JenisArtikel::Panduan->value,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('konten_situs', 2);
    }

    public function test_a_title_with_a_phone_number_is_refused(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'sewa-tenda-jakarta',
            'judul' => 'Sewa Tenda 0813-1473-1956 Jakarta',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
        ]);

        $response->assertSessionHasErrors('judul');

        $this->assertDatabaseCount('konten_situs', 0);

        $form = $this->withSessionCookie()->get(route('admin.content.create'));

        $form->assertOk();

        $form->assertSeeInOrder([
            'Judul tidak boleh memuat nomor telepon',
            'The title may not carry a phone number',
        ]);
    }

    public function test_an_all_caps_title_is_refused(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'sewa-tenda-roder-jakarta',
            'judul' => 'SEWA TENDA RODER JAKARTA',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
        ]);

        $response->assertSessionHasErrors('judul');

        $this->assertDatabaseCount('konten_situs', 0);

        $form = $this->withSessionCookie()->get(route('admin.content.create'));

        $form->assertOk();

        $form->assertSeeInOrder([
            'Judul tidak boleh ditulis dengan huruf kapital semua',
            'The title may not be written in all caps',
        ]);
    }

    public function test_a_parent_must_be_an_area_and_never_a_descendant(): void
    {
        $webManager = $this->webManager();

        $induk = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta',
            'judul' => 'Sewa Tenda Jakarta',
        ]);

        $anak = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'parent_id' => $induk->id,
        ]);

        // A parent that is not an area is refused.
        $artikel = KontenSitus::factory()->artikel()->create(['slug' => 'panduan-jakarta']);

        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'jakarta-barat',
            'judul' => 'Sewa Tenda Jakarta Barat',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
            'parent_id' => $artikel->id,
        ])->assertSessionHasErrors('parent_id');

        $this->assertDatabaseCount('konten_situs', 3);

        // A row may not be its own parent.
        $this->actingAs($webManager)->post(route('admin.content.update', $anak), [
            'jenis' => KontenJenis::Area->value,
            'slug' => $anak->slug,
            'judul' => $anak->judul,
            'ringkasan' => $anak->ringkasan,
            'isi' => $anak->isi,
            'parent_id' => $anak->id,
        ])->assertSessionHasErrors('parent_id');

        // A row may not hang under its own descendant: the chain would
        // never end.
        $this->actingAs($webManager)->post(route('admin.content.update', $induk), [
            'jenis' => KontenJenis::Area->value,
            'slug' => $induk->slug,
            'judul' => $induk->judul,
            'ringkasan' => $induk->ringkasan,
            'isi' => $induk->isi,
            'parent_id' => $anak->id,
        ])->assertSessionHasErrors('parent_id');

        $this->assertNull($induk->fresh()->parent_id, 'The refused edit changed the parent.');
        $this->assertSame($induk->id, $anak->fresh()->parent_id, 'The refused edit changed the child.');
    }

    public function test_a_trashed_media_cannot_be_the_hero(): void
    {
        $media = Media::factory()->create();
        $media->delete();

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.store'), [
            'jenis' => KontenJenis::Area->value,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
            'media_id' => $media->id,
        ])->assertSessionHasErrors('media_id');

        $this->assertDatabaseCount('konten_situs', 0);
    }

    public function test_an_edit_writes_one_ubah_row_with_the_changed_fields(): void
    {
        $konten = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'ringkasan' => 'Ringkasan area.',
            'isi' => 'Isi area.',
        ]);

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.update', $konten), [
            'jenis' => KontenJenis::Area->value,
            'slug' => $konten->slug,
            'judul' => 'Sewa Tenda Jakarta Selatan dan Sekitarnya',
            'ringkasan' => $konten->ringkasan,
            'isi' => $konten->isi,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            'Sewa Tenda Jakarta Selatan dan Sekitarnya',
            $konten->fresh()->judul,
            'The edit was not applied.',
        );

        // One change row, carrying only what changed.
        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('ubah', $log->action, 'The edit was not audited as a change.');
        $this->assertSame('konten', $log->entity, 'The edit was audited on the wrong entity.');
        $this->assertSame($konten->id, $log->entity_id, 'The audit row does not point at the content row.');
        $this->assertSame(
            ['judul' => 'Sewa Tenda Jakarta Selatan'],
            $log->before_value,
            'The before state carries more than the changed field.',
        );
        $this->assertSame(
            ['judul' => 'Sewa Tenda Jakarta Selatan dan Sekitarnya'],
            $log->after_value,
            'The after state carries more than the changed field.',
        );
    }

    public function test_the_history_lists_the_changes_with_the_actor(): void
    {
        $konten = KontenSitus::factory()->create([
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'slug' => 'jakarta-selatan',
        ]);

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.update', $konten), [
            'jenis' => $konten->jenis->value,
            'slug' => $konten->slug,
            'judul' => 'Sewa Tenda Jakarta Selatan dan Sekitarnya',
            'ringkasan' => $konten->ringkasan,
            'isi' => $konten->isi,
        ]);

        $response = $this->actingAs($webManager)->get(route('admin.content.history', $konten));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The actor is named, not numbered.
        $this->assertStringContainsString(
            $webManager->nama,
            $html,
            'The history does not name the actor.',
        );

        // The change is named, and the time of it.
        $this->assertStringContainsString('judul', $html, 'The history does not name the changed field.');
        $this->assertStringContainsString(
            now()->format('d/m/Y'),
            $html,
            'The history does not carry the time of the change.',
        );
    }

    public function test_a_restore_writes_a_new_ubah_row_and_applies_the_old_values(): void
    {
        $konten = KontenSitus::factory()->create([
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'slug' => 'jakarta-selatan',
        ]);

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.update', $konten), [
            'jenis' => $konten->jenis->value,
            'slug' => $konten->slug,
            'judul' => 'Sewa Tenda Jakarta Selatan dan Sekitarnya',
            'ringkasan' => $konten->ringkasan,
            'isi' => $konten->isi,
        ]);

        $log = AuditLog::query()->where('action', 'ubah')->firstOrFail();

        $response = $this->actingAs($webManager)->post(route('admin.content.restore', [$konten, $log->id]));

        $response->assertRedirect(route('admin.content.show', $konten));

        // The old value is back.
        $this->assertSame(
            'Sewa Tenda Jakarta Selatan',
            $konten->fresh()->judul,
            'The restore did not apply the old value.',
        );

        // The restore is a change of its own: the log grows by one row.
        $this->assertDatabaseCount('audit_logs', 2);

        $terakhir = AuditLog::query()->orderByDesc('id')->firstOrFail();

        $this->assertSame('ubah', $terakhir->action, 'The restore was not audited as a change.');
        $this->assertSame(
            ['judul' => 'Sewa Tenda Jakarta Selatan dan Sekitarnya'],
            $terakhir->before_value,
            'The restore does not carry the state it replaced.',
        );
        $this->assertSame(
            ['judul' => 'Sewa Tenda Jakarta Selatan'],
            $terakhir->after_value,
            'The restore does not carry the state it applied.',
        );
    }

    public function test_a_restore_is_refused_when_the_old_media_is_gone(): void
    {
        $media = Media::factory()->create();

        $konten = KontenSitus::factory()->create([
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'slug' => 'jakarta-selatan',
            'media_id' => $media->id,
        ]);

        $webManager = $this->webManager();

        // The hero is removed: the change is audited with the old media id.
        $this->actingAs($webManager)->post(route('admin.content.update', $konten), [
            'jenis' => $konten->jenis->value,
            'slug' => $konten->slug,
            'judul' => $konten->judul,
            'ringkasan' => $konten->ringkasan,
            'isi' => $konten->isi,
            'media_id' => null,
        ]);

        $log = AuditLog::query()->where('action', 'ubah')->firstOrFail();

        // The media row is gone for good.
        $media->forceDelete();

        $response = $this->actingAs($webManager)->post(route('admin.content.restore', [$konten, $log->id]));

        $response->assertSessionHas('web_manager_notice', 'konten_gagal_dipulihkan');

        // Nothing changed.
        $this->assertNull($konten->fresh()->media_id, 'The refused restore changed the hero image.');
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_a_restore_of_another_contents_log_row_is_refused(): void
    {
        $konten = KontenSitus::factory()->create(['slug' => 'jakarta-selatan']);
        $lain = KontenSitus::factory()->create(['slug' => 'jakarta-barat']);

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.update', $lain), [
            'jenis' => $lain->jenis->value,
            'slug' => $lain->slug,
            'judul' => 'Judul yang Berubah',
            'ringkasan' => $lain->ringkasan,
            'isi' => $lain->isi,
        ]);

        $log = AuditLog::query()->where('action', 'ubah')->firstOrFail();

        // The log row belongs to another content row: the restore is
        // refused with a 404, not with a silent no-op.
        $this->actingAs($webManager)
            ->post(route('admin.content.restore', [$konten, $log->id]))
            ->assertNotFound();

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_a_delete_refuses_a_row_with_children(): void
    {
        $induk = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta',
            'judul' => 'Sewa Tenda Jakarta',
        ]);

        $anak = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'parent_id' => $induk->id,
        ]);

        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.content.destroy', $induk));

        // The refusal is a 303 back to the screen that names the children.
        $this->assertSame(303, $response->getStatusCode(), 'The refusal is not a 303 back.');
        $this->assertSame(
            route('admin.content.delete', $induk),
            $response->headers->get('Location'),
            'The refusal does not go back to the delete screen.',
        );

        // Nothing was deleted.
        $this->assertDatabaseHas('konten_situs', ['id' => $induk->id]);
        $this->assertDatabaseCount('audit_logs', 0);

        // The screen names the children.
        $screen = $this->actingAs($webManager)->get(route('admin.content.delete', $induk));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString($anak->judul, $html, 'The refusal does not name the child page.');
        $this->assertStringContainsString(
            'tidak dapat dihapus',
            $html,
            'The refusal does not say that the row cannot be deleted.',
        );
    }

    public function test_a_delete_keeps_the_text_in_the_audit_log(): void
    {
        $konten = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'judul' => 'Sewa Tenda Jakarta Selatan',
            'isi' => 'Paragraf pembuka area Jakarta Selatan.',
        ]);

        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.content.destroy', $konten));

        $this->assertDatabaseMissing('konten_situs', ['id' => $konten->id]);

        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('hapus', $log->action, 'The delete was not audited as a delete.');
        $this->assertSame('konten', $log->entity, 'The delete was audited on the wrong entity.');
        $this->assertSame($konten->id, $log->entity_id, 'The audit row does not point at the deleted row.');
        $this->assertNull($log->after_value, 'A delete carries an after state.');

        // The full text stays in the log: the record the specification wants
        // is the one the delete leaves behind.
        $this->assertSame(
            'Sewa Tenda Jakarta Selatan',
            $log->before_value['judul'] ?? null,
            'The audit row does not keep the title of the deleted row.',
        );
        $this->assertSame(
            'Paragraf pembuka area Jakarta Selatan.',
            $log->before_value['isi'] ?? null,
            'The audit row does not keep the text of the deleted row.',
        );
    }

    public function test_the_screens_are_closed_to_every_role_but_the_web_manager(): void
    {
        $konten = KontenSitus::factory()->create();

        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $client = User::factory()->create(['peran' => Role::Client]);

        // A Marketing Staff account holds the content module's write and
        // still may not touch the platform screens (ruling R23).
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Content->value => ['read' => true, 'write' => true],
            ],
        ]);

        foreach ([$owner, $manager, $staff, $client] as $actor) {
            $this->actingAs($actor)->get(route('admin.content.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.content.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.content.show', $konten))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.content.edit', $konten))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.content.history', $konten))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.content.delete', $konten))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.site'))->assertForbidden();

            // The POSTs are refused on their own account: a hidden control
            // is never the authority.
            $this->actingAs($actor)->post(route('admin.content.store'), [
                'jenis' => 'area',
                'slug' => 'jakarta-selatan',
                'judul' => 'Sewa Tenda Jakarta Selatan',
                'ringkasan' => 'Ringkasan area.',
                'isi' => 'Isi area.',
            ])->assertForbidden();

            $this->actingAs($actor)->post(route('admin.content.update', $konten), [
                'jenis' => 'area',
                'slug' => $konten->slug,
                'judul' => 'Judul Baru',
                'ringkasan' => $konten->ringkasan,
                'isi' => $konten->isi,
            ])->assertForbidden();

            $this->actingAs($actor)->post(route('admin.content.destroy', $konten))->assertForbidden();

            $this->actingAs($actor)->post(route('admin.site'), [
                'nama' => 'PT Tenda Roder Indonesia',
                'whatsapp' => '0813-1473-1956',
                'bahasa_default' => 'id',
                'seo_judul' => 'Sewa Tenda Roder',
                'seo_deskripsi' => 'Deskripsi situs.',
            ])->assertForbidden();
        }

        // Nothing was changed by any of the refused requests.
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('site_settings', 0);

        // The Web Manager reaches both screens.
        $webManager = $this->webManager();

        $this->actingAs($webManager)->get(route('admin.content.index'))->assertOk();
        $this->actingAs($webManager)->get(route('admin.content.create'))->assertOk();
        $this->actingAs($webManager)->get(route('admin.content.show', $konten))->assertOk();
        $this->actingAs($webManager)->get(route('admin.content.edit', $konten))->assertOk();
        $this->actingAs($webManager)->get(route('admin.content.history', $konten))->assertOk();
        $this->actingAs($webManager)->get(route('admin.content.delete', $konten))->assertOk();
        $this->actingAs($webManager)->get(route('admin.site'))->assertOk();
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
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
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * The table rows of the content list, one string per row.
     *
     * The list is isolated from the rest of the page because the filter bar
     * renders the same words as the rows: a presence assertion on the whole
     * page could be satisfied by a filter option instead of a content row.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $this->html($content), $table);
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $table[1] ?? '', $matches);

        return $matches[1] ?? [];
    }
}
