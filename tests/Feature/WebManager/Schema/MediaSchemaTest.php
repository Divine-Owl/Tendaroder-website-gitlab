<?php

namespace Tests\Feature\WebManager\Schema;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The media table, its enums and its model — the schema the Media Library
 * (Task 38) stands on. The Media table is the plan's amendment to
 * concept/09-data-model.md; the fields it stores are the ones
 * concept/pages/web-manager.md:79-102 lists.
 */
class MediaSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The columns the media table must carry.
     *
     * @var list<string>
     */
    private const SPEC_COLUMNS = [
        'id',
        'nama',
        'path',
        'disk',
        'mime_type',
        'ekstensi',
        'ukuran',
        'jenis',
        'folder',
        'alt_text',
        'label_contoh',
        'lebar',
        'tinggi',
        'diunggah_oleh',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function test_the_media_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('media');
        sort($columns);

        $expected = self::SPEC_COLUMNS;
        sort($expected);

        $this->assertSame($expected, $columns);

        // `path` is the public URL's tail and is claimed by one row only —
        // the stable path of ruling R4.
        $uniquePath = collect(Schema::getIndexes('media'))->contains(
            fn (array $index): bool => $index['columns'] === ['path'] && $index['unique'],
        );

        $this->assertTrue($uniquePath, 'media.path must carry a unique index');

        // A new upload is a placeholder until the Web Manager clears the
        // label (ruling R6), the alt text is nullable because the form —
        // not the column — requires it (ruling R7), and the soft delete
        // keeps the audit rows' referent (ruling R8).
        $user = User::factory()->create();

        $row = $this->row(['diunggah_oleh' => $user->id]);
        unset($row['label_contoh'], $row['alt_text'], $row['deleted_at']);

        DB::table('media')->insert($row);

        $stored = DB::table('media')->first();

        $this->assertTrue((bool) $stored->label_contoh);
        $this->assertNull($stored->alt_text);
        $this->assertNull($stored->deleted_at);
    }

    public function test_a_media_path_is_unique(): void
    {
        DB::table('media')->insert($this->row(['path' => 'media/hero/sama.jpg']));

        $this->expectException(QueryException::class);

        DB::table('media')->insert($this->row(['path' => 'media/hero/sama.jpg']));
    }

    public function test_the_media_factory_creates_a_valid_row(): void
    {
        $media = Media::factory()->create();

        $this->assertSame(MediaKind::Gambar, $media->jenis);
        $this->assertSame(MediaFolder::Hero, $media->folder);
        $this->assertSame('media', $media->disk);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame('jpg', $media->ekstensi);
        $this->assertSame(240000, $media->ukuran);
        $this->assertTrue($media->label_contoh);
        $this->assertSame(1600, $media->lebar);
        $this->assertSame(900, $media->tinggi);
        $this->assertStringStartsWith('media/hero/', $media->path);
        $this->assertInstanceOf(User::class, $media->diunggahOleh);

        $this->assertFalse(Media::factory()->asli()->create()->label_contoh);
        $this->assertNull(Media::factory()->tanpaAlt()->create()->alt_text);
    }

    public function test_the_size_formatter_reports_a_human_size(): void
    {
        $this->assertSame('512 B', Media::formatUkuran(512));
        $this->assertSame('234.4 KB', Media::formatUkuran(240000));
        $this->assertSame('1.2 MB', Media::formatUkuran(1258291));

        $this->assertSame('234.4 KB', Media::factory()->create(['ukuran' => 240000])->ukuranTeks());
    }

    public function test_the_size_formatter_promotes_the_unit_before_it_rounds(): void
    {
        // 1 048 575 bytes is 1023.999… KB — under a megabyte, but it rounds
        // to 1024.0 KB, so it must be shown as 1.0 MB.
        $this->assertSame('1.0 MB', Media::formatUkuran(1048575));
        $this->assertSame('1.0 MB', Media::formatUkuran(1048576));
        $this->assertSame('234.4 KB', Media::formatUkuran(240000));
    }

    public function test_the_media_kind_and_folder_vocabularies_are_exactly_the_specs(): void
    {
        $this->assertSame(['gambar', 'video', 'dokumen'], array_column(MediaKind::cases(), 'value'));
        $this->assertSame(
            ['hero', 'katalog', 'galeri', 'promo', 'og', 'tentang', 'bantuan'],
            array_column(MediaFolder::cases(), 'value'),
        );

        // Both labels live in the enum, never in a view.
        foreach ([...MediaKind::cases(), ...MediaFolder::cases()] as $case) {
            $label = $case->label();

            $this->assertNotSame('', $label['id']);
            $this->assertNotSame('', $label['en']);
        }
    }

    /**
     * Build a raw `media` row, generating a distinct path per call.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function row(array $overrides = []): array
    {
        static $sequence = 0;
        $sequence++;

        return array_merge([
            'nama' => 'hero-tenda.jpg',
            'path' => "media/hero/contoh-{$sequence}.jpg",
            'disk' => 'media',
            'mime_type' => 'image/jpeg',
            'ekstensi' => 'jpg',
            'ukuran' => 240000,
            'jenis' => MediaKind::Gambar->value,
            'folder' => MediaFolder::Hero->value,
            'alt_text' => 'Tenda roder di halaman acara',
            'label_contoh' => 1,
            'lebar' => 1600,
            'tinggi' => 900,
            'diunggah_oleh' => User::factory()->create()->id,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides);
    }
}
