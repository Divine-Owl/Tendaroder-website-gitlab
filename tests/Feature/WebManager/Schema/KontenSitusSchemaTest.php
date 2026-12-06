<?php

namespace Tests\Feature\WebManager\Schema;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\Event;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The content table's shape: the spec's Konten_Situs columns
 * (concept/09-data-model.md:105-135) plus this plan's `media_id` and the
 * five English columns that `hreflang` and the translation check need.
 */
class KontenSitusSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The columns the konten_situs table must carry.
     *
     * @var list<string>
     */
    private const SPEC_COLUMNS = [
        'id',
        'jenis',
        'slug',
        'judul',
        'ringkasan',
        'isi',
        'jenis_artikel',
        'event_id',
        'parent_id',
        'status',
        'penulis_id',
        'media_id',
        'meta_title',
        'meta_description',
        'judul_en',
        'ringkasan_en',
        'isi_en',
        'meta_title_en',
        'meta_description_en',
        'disetujui_oleh',
        'disetujui_pada',
        'catatan_penolakan',
        'created_at',
        'updated_at',
    ];

    public function test_the_content_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('konten_situs');
        sort($columns);

        $expected = self::SPEC_COLUMNS;
        sort($expected);

        $this->assertSame($expected, $columns);
    }

    public function test_a_content_row_carries_its_approval_record(): void
    {
        $model = new KontenSitus;

        foreach (['disetujui_oleh', 'disetujui_pada', 'catatan_penolakan'] as $column) {
            $this->assertTrue($model->isFillable($column), "{$column} must be fillable");
        }

        $owner = User::factory()->create();

        $konten = KontenSitus::factory()->create([
            'disetujui_oleh' => $owner->id,
            'disetujui_pada' => Carbon::parse('2026-10-27 09:30:00'),
            'catatan_penolakan' => 'Judulnya belum memuat detail acara.',
        ]);

        $stored = $konten->fresh();

        $this->assertSame($owner->id, $stored->disetujui_oleh);
        $this->assertInstanceOf(CarbonInterface::class, $stored->disetujui_pada);
        $this->assertSame('2026-10-27 09:30:00', $stored->disetujui_pada->toDateTimeString());
        $this->assertSame('Judulnya belum memuat detail acara.', $stored->catatan_penolakan);
    }

    public function test_the_two_meta_description_columns_share_one_width(): void
    {
        $columns = collect(Schema::getColumns('konten_situs'))->keyBy('name');

        $this->assertSame('varchar(320)', $columns['meta_description']['type']);
        $this->assertSame('varchar(320)', $columns['meta_description_en']['type']);
    }

    public function test_the_factory_slug_cannot_collide(): void
    {
        $slugs = [];

        for ($i = 0; $i < 8; $i++) {
            $slugs[] = KontenSitus::factory()->create()->slug;
        }

        $this->assertCount(8, array_unique($slugs));

        foreach ($slugs as $slug) {
            // The random suffix is what makes the slug collision-proof:
            // faker's unique() deduplicates the raw words, never their slug.
            $this->assertMatchesRegularExpression('/-[a-z0-9]{6}$/', $slug);
            $this->assertGreaterThanOrEqual(4, count(explode('-', $slug)));
        }
    }

    public function test_a_slug_is_unique_within_a_kind(): void
    {
        KontenSitus::factory()->create(['jenis' => KontenJenis::Area, 'slug' => 'jakarta-selatan']);

        // The same slug in the other kind is the other URL — /blog/… — so it
        // is allowed.
        KontenSitus::factory()->artikel()->create(['slug' => 'jakarta-selatan']);

        $this->assertSame(2, KontenSitus::query()->count());

        try {
            KontenSitus::factory()->create(['jenis' => KontenJenis::Area, 'slug' => 'jakarta-selatan']);
            $this->fail('a second area with the same slug must be refused');
        } catch (QueryException) {
            $this->assertSame(2, KontenSitus::query()->count());
        }
    }

    public function test_the_content_status_vocabulary_is_exactly_the_specs(): void
    {
        $this->assertSame(
            ['draf', 'menunggu', 'disetujui', 'ditolak'],
            array_column(KontenStatus::cases(), 'value'),
        );

        $this->assertSame(['id' => 'Disetujui', 'en' => 'Approved'], KontenStatus::Disetujui->label());
        $this->assertSame(['id' => 'Menunggu', 'en' => 'Pending'], KontenStatus::Menunggu->label());

        $this->assertSame(['area', 'artikel'], array_column(KontenJenis::cases(), 'value'));
        $this->assertSame(['studi_kasus', 'panduan', 'promo'], array_column(JenisArtikel::cases(), 'value'));
    }

    public function test_a_content_row_keeps_its_media_and_its_author(): void
    {
        $media = Media::factory()->create();
        $penulis = User::factory()->create();
        $event = Event::factory()->create();

        $konten = KontenSitus::factory()->artikel(JenisArtikel::StudiKasus)->create([
            'media_id' => $media->id,
            'penulis_id' => $penulis->id,
            'event_id' => $event->id,
        ]);

        $this->assertTrue($konten->media->is($media));
        $this->assertTrue($konten->penulis->is($penulis));
        $this->assertTrue($konten->event->is($event));
    }

    public function test_a_content_row_keeps_its_parent_and_children(): void
    {
        $induk = KontenSitus::factory()->create(['slug' => 'jabodetabek']);
        $anak = KontenSitus::factory()->create(['slug' => 'jakarta-selatan', 'parent_id' => $induk->id]);

        $this->assertTrue($anak->induk->is($induk));
        $this->assertTrue($induk->anak->contains($anak));
    }

    public function test_the_content_url_follows_the_kind(): void
    {
        $area = KontenSitus::factory()->create(['jenis' => KontenJenis::Area, 'slug' => 'jakarta-selatan']);
        $artikel = KontenSitus::factory()->artikel()->create(['slug' => 'memilih-ukuran-tenda']);

        $this->assertSame('/areas/jakarta-selatan', $area->url());
        $this->assertSame('/blog/memilih-ukuran-tenda', $artikel->url());
    }

    public function test_a_content_row_knows_whether_it_has_an_english_translation(): void
    {
        $this->assertFalse(KontenSitus::factory()->create()->punyaTerjemahan());
        $this->assertTrue(KontenSitus::factory()->berbahasaInggris()->create()->punyaTerjemahan());
    }
}
