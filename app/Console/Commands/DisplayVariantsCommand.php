<?php

namespace App\Console\Commands;

use App\Enums\MediaKind;
use App\Models\Media;
use App\Support\DisplayVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Backfill the display variant for every image media row.
 *
 * Uploads and replacements write a capped display variant as they happen; this
 * one-shot command walks the pre-existing catalogue so no page is left serving
 * an uncapped original. `--force` rebuilds rows that already have a variant,
 * replacing any stale or mismatched one.
 */
#[Signature('media:display-variants {--force}')]
#[Description('Mengisi variant tampilan gambar yang hilang / Backfills missing image display variants')]
class DisplayVariantsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $written = 0;
        $skipped = 0;
        $failed = 0;

        Media::query()
            ->where('jenis', MediaKind::Gambar)
            ->chunkById(200, function ($rows) use ($force, &$written, &$skipped, &$failed): void {
                foreach ($rows as $media) {
                    if ($media->hasVariant()) {
                        if (! $force) {
                            $skipped++;

                            continue;
                        }

                        // Under --force a stale variant is removed before it is
                        // regenerated, so ensure() always starts from scratch.
                        Storage::disk('media')->delete($media->variantPath());
                    }

                    // A failed ensure() is counted, never raised.
                    if (DisplayVariant::ensure($media)) {
                        $written++;
                    } else {
                        $failed++;
                    }
                }
            });

        $this->info("{$written} varias ditulis, {$skipped} dilewati, {$failed} gagal.");
        $this->line("{$written} variants written, {$skipped} skipped, {$failed} failed.");

        return self::SUCCESS;
    }
}
