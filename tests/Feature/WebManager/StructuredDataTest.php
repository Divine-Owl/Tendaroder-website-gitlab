<?php

namespace Tests\Feature\WebManager;

use App\Enums\SettingGroup;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Support\SchemaMarkup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The structured data and the hreflang pair
 * (concept/12-seo-content.md:95-117).
 *
 * The nodes are plain arrays: a partial renders them, and no screen
 * concatenates JSON by hand. Every field comes from the settings — an unset
 * field is omitted, never emitted as null and never guessed.
 */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_local_business_node_carries_the_settings_and_no_null_key(): void
    {
        SiteSetting::put('identitas.nama', 'PT Tenda Roder Indonesia', SettingGroup::Identitas);

        $node = SchemaMarkup::localBusiness();

        $this->assertSame('LocalBusiness', $node['@type'] ?? null, 'The node is not a LocalBusiness.');
        $this->assertSame('PT Tenda Roder Indonesia', $node['name'] ?? null, 'The node does not carry the name.');
        $this->assertSame('+6281314731956', $node['telephone'] ?? null, 'The phone number is not normalised.');
        $this->assertSame(url('/'), $node['url'] ?? null, 'The node does not carry the site address.');

        // No address is set, so there is no address.
        $this->assertArrayNotHasKey('address', $node, 'The node invents an address.');

        // No key carries a null value.
        foreach ($node as $key => $value) {
            $this->assertNotNull($value, "The key [{$key}] carries a null value.");
        }

        // With an address, the node carries the street address alone.
        SiteSetting::put('kontak.alamat', 'Jl. Raya No. 1, Jakarta', SettingGroup::Kontak);

        $node = SchemaMarkup::localBusiness();

        $this->assertSame('PostalAddress', $node['address']['@type'] ?? null, 'The address is not a PostalAddress.');
        $this->assertSame(
            'Jl. Raya No. 1, Jakarta',
            $node['address']['streetAddress'] ?? null,
            'The address does not carry the street address.',
        );
        $this->assertArrayNotHasKey('addressLocality', $node['address'], 'The node invents a city.');
        $this->assertArrayNotHasKey('postalCode', $node['address'], 'The node invents a postcode.');
    }

    public function test_the_service_and_faq_nodes_are_well_formed(): void
    {
        $graph = SchemaMarkup::graph([
            SchemaMarkup::localBusiness(),
            SchemaMarkup::service('Jakarta Selatan'),
            SchemaMarkup::faq([
                ['pertanyaan' => 'Berapa harga tenda roder?', 'jawaban' => 'Mulai Rp500.000.'],
            ]),
        ]);

        $json = json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $this->assertIsString($json, 'The graph is not encodable.');

        $decoded = json_decode($json, true);

        $this->assertIsArray($decoded, 'The graph is not decodable.');
        $this->assertSame('https://schema.org', $decoded['@context'] ?? null, 'The graph has no context.');

        $nodes = $decoded['@graph'] ?? [];

        $this->assertCount(3, $nodes, 'The graph does not hold three nodes.');

        // The service names the area and points at the business.
        $this->assertSame('Service', $nodes[1]['@type'] ?? null, 'The second node is not a Service.');
        $this->assertSame(
            'Sewa Tenda Roder — Jakarta Selatan',
            $nodes[1]['name'] ?? null,
            'The service does not name the area.',
        );
        $this->assertSame('Jakarta Selatan', $nodes[1]['areaServed'] ?? null, 'The service does not serve the area.');
        $this->assertSame(
            $nodes[0]['@id'] ?? null,
            $nodes[1]['provider']['@id'] ?? null,
            'The service does not point at the business.',
        );

        // The FAQ holds one question and its answer.
        $this->assertSame('FAQPage', $nodes[2]['@type'] ?? null, 'The third node is not a FAQPage.');
        $this->assertSame(
            'Berapa harga tenda roder?',
            $nodes[2]['mainEntity'][0]['name'] ?? null,
            'The question is missing.',
        );
        $this->assertSame(
            'Mulai Rp500.000.',
            $nodes[2]['mainEntity'][0]['acceptedAnswer']['text'] ?? null,
            'The answer is missing.',
        );

        // An empty list is no node at all.
        $this->assertSame([], SchemaMarkup::faq([]), 'An empty FAQ still produced a node.');
    }

    public function test_the_hreflang_pair_appears_only_with_an_english_title(): void
    {
        $withoutEnglish = KontenSitus::factory()->create(['judul_en' => null]);

        $html = $this->meta([
            'hreflang' => $this->pair($withoutEnglish),
        ]);

        $this->assertStringNotContainsString(
            'rel="alternate"',
            $html,
            'The alternate link appears without an English title.',
        );

        $withEnglish = KontenSitus::factory()->berbahasaInggris()->create();

        $html = $this->meta([
            'hreflang' => $this->pair($withEnglish),
        ]);

        $this->assertSame(
            2,
            substr_count($html, 'rel="alternate"'),
            'The hreflang pair is not rendered.',
        );
        $this->assertStringContainsString('hreflang="id"', $html, 'The Indonesian alternate is missing.');
        $this->assertStringContainsString('hreflang="en"', $html, 'The English alternate is missing.');
    }

    public function test_the_meta_partial_renders_the_canonical_and_the_open_graph_image(): void
    {
        $media = Media::factory()->create();

        $html = $this->meta([
            'canonical' => 'https://tendaroder.co.id/areas/jakarta-selatan',
            'gambar' => $media,
        ]);

        $this->assertStringContainsString(
            '<title>Sewa Tenda Roder Jakarta Selatan</title>',
            $html,
            'The title is missing.',
        );
        $this->assertStringContainsString(
            '<meta name="description" content="Deskripsi halaman.">',
            $html,
            'The description is missing.',
        );
        $this->assertStringContainsString(
            '<link rel="canonical" href="https://tendaroder.co.id/areas/jakarta-selatan">',
            $html,
            'The canonical is missing.',
        );
        $this->assertStringContainsString('<meta property="og:title"', $html, 'The Open Graph title is missing.');
        $this->assertStringContainsString('<meta property="og:description"', $html, 'The Open Graph description is missing.');
        $this->assertStringContainsString('<meta property="og:url"', $html, 'The Open Graph URL is missing.');
        $og = url($media->url());

        $this->assertStringContainsString(
            '<meta property="og:image" content="'.$og.'">',
            $html,
            'The Open Graph image is missing.',
        );

        $this->assertStringContainsString(
            '<meta name="twitter:card" content="summary_large_image">',
            $html,
            'The Twitter card is missing.',
        );

        // Without an image there is no image to share.
        $html = $this->meta(['gambar' => null]);

        $this->assertStringNotContainsString('og:image', $html, 'The Open Graph image is invented.');
        $this->assertStringNotContainsString('twitter:card', $html, 'The Twitter card is invented.');
    }

    /**
     * The hreflang pair of a content row: the two languages, each with its
     * own title.
     *
     * @return list<array{bahasa: string, url: string, judul: ?string}>
     */
    private function pair(KontenSitus $konten): array
    {
        return [
            [
                'bahasa' => 'id',
                'url' => url($konten->url()),
                'judul' => $konten->judul,
            ],
            [
                'bahasa' => 'en',
                'url' => url('/en'.$konten->url()),
                'judul' => $konten->judul_en,
            ],
        ];
    }

    /**
     * The meta partial, rendered on its own.
     *
     * @param  array<string, mixed>  $data
     */
    private function meta(array $data = []): string
    {
        return (string) view('public.partials.seo-meta', array_merge([
            'judul' => 'Sewa Tenda Roder Jakarta Selatan',
            'deskripsi' => 'Deskripsi halaman.',
            'canonical' => url('/areas/jakarta-selatan'),
            'gambar' => null,
            'hreflang' => [],
        ], $data))->render();
    }
}
