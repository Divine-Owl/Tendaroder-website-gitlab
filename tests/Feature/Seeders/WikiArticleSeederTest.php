<?php

namespace Tests\Feature\Seeders;

use App\Models\WikiArticle;
use Database\Seeders\WikiArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WikiArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_starter_articles_for_every_audience(): void
    {
        (new WikiArticleSeeder)->run();

        $this->assertCount(14, WikiArticle::all());

        foreach (['owner', 'manager', 'staff', 'vendor', 'client', 'web_manager'] as $audience) {
            $this->assertGreaterThan(0, WikiArticle::query()->where('audience', $audience)->count(), "No articles for {$audience}");
        }
    }

    public function test_every_article_is_bilingual_ordered_and_active(): void
    {
        (new WikiArticleSeeder)->run();

        WikiArticle::all()->each(function (WikiArticle $article): void {
            $this->assertNotEmpty($article->title_id);
            $this->assertNotEmpty($article->title_en);
            $this->assertNotEmpty($article->body_id);
            $this->assertNotEmpty($article->body_en);
            $this->assertGreaterThan(0, $article->urutan);
            $this->assertTrue($article->aktif);
        });
    }
}
