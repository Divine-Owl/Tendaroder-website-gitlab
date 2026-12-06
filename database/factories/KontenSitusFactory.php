<?php

namespace Database\Factories;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\KontenSitus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KontenSitus>
 */
class KontenSitusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * An approved service-area page: no article type, no event, no parent —
     * the shape the sitemap reads (ruling R12).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => KontenJenis::Area,
            // Three random words plus a random suffix: faker's unique() state
            // deduplicates the raw words, never their slug, so two cities
            // that slug alike would break the unique (jenis, slug) index.
            'slug' => Str::slug(fake()->words(3, true)).'-'.Str::lower(Str::random(6)),
            'judul' => fake()->sentence(4),
            'ringkasan' => fake()->sentence(12),
            'isi' => fake()->paragraphs(3, true),
            'jenis_artikel' => null,
            'event_id' => null,
            'parent_id' => null,
            'status' => KontenStatus::Disetujui,
            'penulis_id' => User::factory(),
            'media_id' => null,
            'meta_title' => null,
            'meta_description' => null,
            'judul_en' => null,
            'ringkasan_en' => null,
            'isi_en' => null,
            'meta_title_en' => null,
            'meta_description_en' => null,
            'disetujui_oleh' => null,
            'disetujui_pada' => null,
            'catatan_penolakan' => null,
        ];
    }

    /**
     * A blog article of one of the three types
     * (concept/12-seo-content.md:67-84).
     */
    public function artikel(JenisArtikel $jenis = JenisArtikel::Panduan): static
    {
        return $this->state(fn (): array => [
            'jenis' => KontenJenis::Artikel,
            'jenis_artikel' => $jenis,
        ]);
    }

    /**
     * A draft: the proposal flow's first state.
     */
    public function draf(): static
    {
        return $this->state(fn (): array => ['status' => KontenStatus::Draf]);
    }

    /**
     * Waiting for the Owner's approval.
     */
    public function menunggu(): static
    {
        return $this->state(fn (): array => ['status' => KontenStatus::Menunggu]);
    }

    /**
     * The English second half: all five `_en` columns filled, so the
     * `hreflang` pair and the translation check have something to read
     * (concept/12-seo-content.md:102, concept/pages/web-manager.md:155).
     */
    public function berbahasaInggris(): static
    {
        return $this->state(fn (): array => [
            'judul_en' => fake()->sentence(4),
            'ringkasan_en' => fake()->sentence(12),
            'isi_en' => fake()->paragraphs(3, true),
            'meta_title_en' => fake()->sentence(3),
            'meta_description_en' => fake()->sentence(10),
        ]);
    }
}
