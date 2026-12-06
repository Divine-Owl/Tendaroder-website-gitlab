<?php

namespace Tests\Feature\Console;

use App\Enums\MediaFolder;
use App\Support\DisplayVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesMediaRows;
use Tests\TestCase;

class DisplayVariantsCommandTest extends TestCase
{
    use CreatesMediaRows;
    use RefreshDatabase;

    public function test_the_backfill_writes_missing_variants(): void
    {
        Storage::fake('media');
        // two rows without variants (create as in the shared row helper)
        $a = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        $b = $this->rowWithImage(MediaFolder::Katalog, 1400, 1800, 'png');

        $this->artisan('media:display-variants')->assertSuccessful();

        $this->assertTrue($a->refresh()->hasVariant());
        $this->assertTrue($b->refresh()->hasVariant());
    }

    public function test_force_rebuilds_existing_variants(): void
    {
        Storage::fake('media');
        $media = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        DisplayVariant::ensure($media);
        $this->assertTrue($media->hasVariant());

        $this->artisan('media:display-variants', ['--force' => true])->assertSuccessful();

        $this->assertTrue($media->refresh()->hasVariant());
        $this->assertFileExists(Storage::disk('media')->path($media->variantPath()));
    }

    public function test_rows_that_cannot_be_decoded_are_skipped_without_failing(): void
    {
        Storage::fake('media');
        $bad = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        Storage::disk('media')->put($bad->path, 'corrupt');

        $this->artisan('media:display-variants')->assertSuccessful();

        $this->assertFalse($bad->refresh()->hasVariant());
    }
}
