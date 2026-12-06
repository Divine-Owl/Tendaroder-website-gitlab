<?php

namespace App\Http\Controllers\Public;

use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\KontenSitus;
use Illuminate\Http\Request;

/**
 * The service-area pages (concept/pages/areas.md).
 *
 * The index groups the approved areas under their region headings — the
 * `konten_situs` rows with `jenis = area` and no parent. An area without an
 * approved body is never listed and its URL answers 404: an unfinished page
 * is not a page (concept/pages/areas.md:103-104).
 *
 * The per-area page carries the title, the intro, the service summary, the
 * district list, the FAQ and **one** WhatsApp call to action. The phone
 * number appears in that button and nowhere else — never in a heading, a
 * title or the meta block (concept/pages/areas.md:87-88,
 * concept/12-seo-content.md:176).
 */
class AreaController extends PublicController
{
    /**
     * The bilingual copy of the area pages.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'index.title' => [
            'id' => 'Area Layanan',
            'en' => 'Service Areas',
        ],
        'index.subline' => [
            'id' => 'Wilayah yang kami layani di sekitar Jabodetabek.',
            'en' => 'The areas we serve around Jabodetabek.',
        ],
        'index.placeholder' => [
            'id' => 'Wilayah layanan kami yang terus bertumbuh.',
            'en' => 'Our service areas, still growing.',
        ],
        'index.empty' => [
            'id' => 'Belum ada area yang tayang.',
            'en' => 'No area is published yet.',
        ],
        'index.ungrouped' => [
            'id' => 'Wilayah lain',
            'en' => 'Other areas',
        ],
        'index.cta.title' => [
            'id' => 'Area Anda tidak tercantum?',
            'en' => 'Is your area not listed?',
        ],
        'index.cta.body' => [
            'id' => 'Tanyakan ketersediaan—kami tetap menerima permintaan di luar daftar ini.',
            'en' => 'Ask about availability — we still take requests from outside this list.',
        ],
        'index.cta.link' => [
            'id' => 'Tanyakan ketersediaan',
            'en' => 'Ask about availability',
        ],
        'show.title' => [
            'id' => 'Sewa Tenda Roder',
            'en' => 'Tenda Roder Rental',
        ],
        'show.services.title' => [
            'id' => 'Layanan di area ini',
            'en' => 'The services in this area',
        ],
        'show.gallery.link' => [
            'id' => 'Lihat galeri',
            'en' => 'See the gallery',
        ],
        'show.services.body' => [
            'id' => 'Paket dan ukuran yang tersedia dijelaskan di katalog.',
            'en' => 'The available packages and sizes are set out in the catalogue.',
        ],
        'show.services.link' => [
            'id' => 'Lihat katalog',
            'en' => 'See the catalogue',
        ],
        'show.districts.title' => [
            'id' => 'Kecamatan yang dilayani',
            'en' => 'Districts served',
        ],
        'show.districts.empty' => [
            'id' => 'Daftar kecamatan menyusul.',
            'en' => 'The district list follows.',
        ],
        'show.faq.title' => [
            'id' => 'Pertanyaan',
            'en' => 'Questions',
        ],
        'show.cta.whatsapp' => [
            'id' => 'Tanya ketersediaan via WhatsApp',
            'en' => 'Ask about availability on WhatsApp',
        ],
        'show.neighbours' => [
            'id' => 'Area lain',
            'en' => 'Other areas',
        ],
    ];

    /**
     * The service-area index — the approved areas under their regions.
     */
    public function index(Request $request)
    {
        // The region headings: the approved area rows with no parent
        // (ruling above; concept/09-data-model.md:115).
        $regions = KontenSitus::query()
            ->where('jenis', KontenJenis::Area)
            ->where('status', KontenStatus::Disetujui)
            ->whereNull('parent_id')
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        // The areas themselves: the approved children that carry a body.
        $areas = KontenSitus::query()
            ->where('jenis', KontenJenis::Area)
            ->where('status', KontenStatus::Disetujui)
            ->whereNotNull('parent_id')
            ->whereNotNull('isi')
            ->where('isi', '!=', '')
            ->orderBy('judul')
            ->orderBy('id')
            ->get();

        $groups = $regions->map(fn (KontenSitus $region): array => [
            'title' => $region->judul,
            'areas' => $areas->filter(fn (KontenSitus $area): bool => $area->parent_id === $region->id)->values(),
        ])->filter(fn (array $group): bool => $group['areas']->isNotEmpty())->values();

        // An approved area whose own region is not published is still an
        // area: it is listed under the neutral heading rather than hidden.
        $orphans = $areas->reject(
            fn (KontenSitus $area): bool => $regions->contains(fn (KontenSitus $region): bool => $region->id === $area->parent_id)
        )->values();

        return $this->publicView('public.areas.index', [
            'english' => self::COPY,
            'groups' => $groups,
            'orphans' => $orphans,
            'title' => 'Area Layanan — PT Tenda Roder Indonesia',
            'description' => 'Wilayah layanan sewa tenda roder PT Tenda Roder Indonesia di sekitar Jabodetabek.',
            'canonical' => route('areas.index'),
        ]);
    }

    /**
     * One approved area by its slug, or 404.
     */
    public function show(Request $request, string $slug)
    {
        $area = KontenSitus::query()
            ->where('jenis', KontenJenis::Area)
            ->where('status', KontenStatus::Disetujui)
            ->where('slug', $slug)
            ->whereNotNull('isi')
            ->where('isi', '!=', '')
            ->first();

        if ($area === null) {
            abort(404);
        }

        // The body carries the intro; its bullet lines are the districts.
        [$intro, $districts] = $this->bacaArea($area->isi);

        // The neighbouring areas: the approved siblings, this one excluded.
        $neighbours = KontenSitus::query()
            ->where('jenis', KontenJenis::Area)
            ->where('status', KontenStatus::Disetujui)
            ->where('parent_id', $area->parent_id)
            ->where('id', '!=', $area->id)
            ->whereNotNull('isi')
            ->where('isi', '!=', '')
            ->orderBy('judul')
            ->orderBy('id')
            ->take(3)
            ->get();

        // The one WhatsApp call to action: the prefilled message names the
        // area, and the area travels as the campaign parameter.
        $pesan = 'Halo, saya ingin sewa tenda di '.$area->judul;
        $whatsappUrl = $this->whatsappUrl($pesan);

        if ($whatsappUrl !== null) {
            $whatsappUrl .= '&utm_source=area&utm_campaign='.rawurlencode($area->slug);
        }

        return $this->publicView('public.areas.show', [
            'english' => self::COPY,
            'area' => $area,
            'intro' => $intro,
            'districts' => $districts,
            'neighbours' => $neighbours,
            'services' => $this->services(),
            'faq' => $this->faq(),
            'whatsappUrl' => $whatsappUrl,
            'title' => 'Sewa Tenda Roder '.$area->judul.' — PT Tenda Roder Indonesia',
            'description' => 'Sewa tenda roder dan perlengkapan event di '.$area->judul.' — '.($area->ringkasan ?: 'PT Tenda Roder Indonesia.'),
            'canonical' => route('areas.show', $area->slug),
        ]);
    }

    /**
     * The body of an area — the intro and the district list.
     *
     * The bullet lines are the districts; the paragraphs are the intro.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function bacaArea(string $isi): array
    {
        $intro = [];
        $districts = [];

        foreach (preg_split('/\R/', $isi) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '-') || str_starts_with($line, '*') || str_starts_with($line, '•')) {
                $districts[] = ltrim($line, '-*• ');

                continue;
            }

            $intro[] = $line;
        }

        return [implode("\n\n", $intro), $districts];
    }

    /**
     * The service summary — three or four lines that point at the catalogue.
     *
     * @return list<array{id: string, en: string}>
     */
    private function services(): array
    {
        return [
            [
                'id' => 'Tenda Roder 4x6 — cocok untuk acara kecil hingga menengah.',
                'en' => 'Tenda Roder tents 4x6 — for small to medium events.',
            ],
            [
                'id' => 'Tenda Roder 6x12 — untuk acara dengan area yang lebih luas.',
                'en' => 'Tenda Roder tents 6x12 — for events with a larger floor area.',
            ],
            [
                'id' => 'Panggung dan sound system — sebagai pelengkap acara.',
                'en' => 'Stage and sound system — as the event\'s supporting kit.',
            ],
            [
                'id' => 'Perlengkapan event lain — kelengkapan yang dibutuhkan acara.',
                'en' => 'Other event equipment — the equipment an event needs.',
            ],
        ];
    }

    /**
     * The area FAQ — the same three questions everywhere, asked locally.
     *
     * @return list<array{question: array{id: string, en: string}, answer: array{id: string, en: string}}>
     */
    private function faq(): array
    {
        return [
            [
                'question' => ['id' => 'Apakah layanan tenda tersedia di area ini?', 'en' => 'Is the tent service available in this area?'],
                'answer' => [
                    'id' => 'Ya, area ini dilayani. Ketersediaan setiap tanggal bergantung pada jadwal acara yang tercatat.',
                    'en' => 'Yes, this area is served. The availability of each date depends on the recorded event schedule.',
                ],
            ],
            [
                'question' => ['id' => 'Berapa lama proses pemesanan?', 'en' => 'How long does an order take?'],
                'answer' => [
                    'id' => 'Paket dan harga dikonfirmasi setelah Anda mengisi formulir pemesanan atau konsultasi.',
                    'en' => 'The package and its price are confirmed after you fill in the booking or consultation form.',
                ],
            ],
            [
                'question' => ['id' => 'Apakah tim datang ke lokasi acara?', 'en' => 'Does the crew come to the event site?'],
                'answer' => [
                    'id' => 'Ya, penyiapan dan pelaksanaan tenda dilakukan di lokasi acara.',
                    'en' => 'Yes — the tent is set up and run at the event site.',
                ],
            ],
        ];
    }
}
