<?php

namespace App\Support;

use App\Models\Media;
use App\Models\SiteSetting;

/**
 * The structured data (concept/12-seo-content.md:100).
 *
 * The nodes are plain arrays: a partial renders them and no screen
 * concatenates JSON by hand.
 *
 * Every field comes from the settings. An unset field is **omitted**, never
 * emitted as null and never guessed: a schema that invents an address is
 * worse than a schema that says less.
 */
class SchemaMarkup
{
    /**
     * The business itself.
     *
     * The node carries an `@id`, so the `Service` node's `provider` points at
     * a node that exists.
     *
     * @return array<string, mixed>
     */
    public static function localBusiness(): array
    {
        $node = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#localbusiness',
        ];

        $name = SiteSetting::get('identitas.nama');

        if (filled($name)) {
            $node['name'] = (string) $name;
        }

        $telephone = self::telephone();

        if ($telephone !== null) {
            $node['telephone'] = $telephone;
        }

        $node['url'] = url('/');

        $alamat = SiteSetting::get('kontak.alamat');

        if (filled($alamat)) {
            // The street address alone: the city, the region and the
            // postcode stay absent rather than invented.
            $node['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => (string) $alamat,
            ];
        }

        $image = self::image();

        if ($image !== null) {
            $node['image'] = $image;
        }

        return $node;
    }

    /**
     * The service of one area.
     *
     * @return array<string, mixed>
     */
    public static function service(string $namaArea): array
    {
        return [
            '@type' => 'Service',
            'name' => 'Sewa Tenda Roder — '.$namaArea,
            'areaServed' => $namaArea,
            'provider' => [
                '@id' => url('/').'#localbusiness',
            ],
        ];
    }

    /**
     * The questions of one page.
     *
     * An empty list is no node at all: a FAQPage without a question is an
     * empty claim.
     *
     * @param  list<array{pertanyaan: string, jawaban: string}>  $pasangan
     * @return array<string, mixed>
     */
    public static function faq(array $pasangan): array
    {
        if ($pasangan === []) {
            return [];
        }

        $questions = [];

        foreach ($pasangan as $pair) {
            $questions[] = [
                '@type' => 'Question',
                'name' => (string) ($pair['pertanyaan'] ?? ''),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string) ($pair['jawaban'] ?? ''),
                ],
            ];
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $questions,
        ];
    }

    /**
     * The nodes as one graph.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    public static function graph(array $nodes): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => $nodes,
        ];
    }

    /**
     * The WhatsApp number in its international shape.
     *
     * The stored number is a national one: its digits only, with a leading
     * zero replaced by the country code.
     */
    private static function telephone(): ?string
    {
        $number = SiteSetting::get('kontak.whatsapp');

        if (! is_string($number) || trim($number) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return '+'.$digits;
    }

    /**
     * The absolute URL of the share image, when one is chosen.
     */
    private static function image(): ?string
    {
        $id = SiteSetting::get('seo.gambar_media_id');

        if ($id === null || $id === '') {
            return null;
        }

        return Media::query()->find((int) $id)?->url();
    }
}
