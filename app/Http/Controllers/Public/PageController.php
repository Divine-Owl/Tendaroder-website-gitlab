<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaFolder;
use App\Models\GalleryAlbum;
use App\Models\Media;
use App\Models\SiteLegalDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The static bilingual pages and the contact page
 * (concept/04-public-site.md, concept/pages/about.md, concept/pages/contact.md).
 */
class PageController extends PublicController
{
    /**
     * The bilingual copy of the five static pages.
     *
     * The legal trio, the four steps and the three questions are copy, not
     * data: there is no document to govern yet, and the specification forbids
     * fabricating a permit number or a legal claim
     * (concept/pages/permits.md:20-21, concept/pages/terms.md:19). Each page
     * reads its own slice of this map, so no two pages share a title key.
     *
     * @var array<string, array<string, mixed>>
     */
    private const COPY = [
        'permits' => [
            'title' => [
                'id' => 'Izin & Lisensi',
                'en' => 'Permits & Licenses',
            ],
            'subline' => [
                'id' => 'Dokumen legalitas perusahaan, tampilannya masih berupa placeholder.',
                'en' => 'The company\'s legal documents, still shown as placeholders.',
            ],
            'placeholder' => [
                'id' => 'Dokumen legalitas akan dilampirkan di sini.',
                'en' => 'Legal documents will be attached here.',
            ],
            'rows' => [
                [
                    'name' => [
                        'id' => 'Akta Pendirian & SK Kemenkumham',
                        'en' => 'Deed of Establishment & Ministry of Law Approval',
                    ],
                    'number' => 'XXXX-XXXX-XXXX',
                    'status' => ['id' => 'Berlaku', 'en' => 'Valid'],
                ],
                [
                    'name' => [
                        'id' => 'NIB — Nomor Induk Berusaha',
                        'en' => 'NIB — Business Identification Number',
                    ],
                    'number' => 'XXXX-XXXX-XXXX',
                    'status' => ['id' => 'Berlaku', 'en' => 'Valid'],
                ],
                [
                    'name' => [
                        'id' => 'NPWP Perusahaan',
                        'en' => 'NPWP — Company Tax ID',
                    ],
                    'number' => 'XXXX-XXXX-XXXX',
                    'status' => ['id' => 'Berlaku', 'en' => 'Valid'],
                ],
            ],
        ],
        'how' => [
            'title' => [
                'id' => 'Cara Kerja',
                'en' => 'How It Works',
            ],
            'subline' => [
                'id' => 'Sembilan langkah dari permintaan acara sampai event selesai.',
                'en' => 'Nine steps from the event request until the event is complete.',
            ],
            'steps' => [
                [
                    'title' => ['id' => 'Permintaan event', 'en' => 'Event request'],
                    'body' => [
                        'id' => 'Pelanggan mengajukan permintaan acara, baik melalui pemesanan maupun konsultasi.',
                        'en' => 'The client submits an event request, through either booking or consultation.',
                    ],
                ],
                [
                    'title' => ['id' => 'Pencatatan data event', 'en' => 'Event data is recorded'],
                    'body' => [
                        'id' => 'Tim kami mencatat data acara: nama, tanggal, lokasi, dan kebutuhan awal.',
                        'en' => 'Our team records the event data: name, date, location, and initial needs.',
                    ],
                ],
                [
                    'title' => ['id' => 'Perencanaan event', 'en' => 'Event planning'],
                    'body' => [
                        'id' => 'Rencana acara disusun, termasuk anggaran dan struktur pelaksanaan.',
                        'en' => 'The event plan is prepared, including the budget and execution structure.',
                    ],
                ],
                [
                    'title' => ['id' => 'Menentukan kebutuhan event', 'en' => 'Event needs are defined'],
                    'body' => [
                        'id' => 'Kebutuhan perlengkapan dan jasa untuk acara ditentukan dan dicatat.',
                        'en' => 'The equipment and service needs for the event are defined and recorded.',
                    ],
                ],
                [
                    'title' => ['id' => 'Menentukan vendor', 'en' => 'Vendors are selected'],
                    'body' => [
                        'id' => 'Vendor yang sesuai dipilih dan dihubungkan dengan kebutuhan acara.',
                        'en' => 'Suitable vendors are selected and linked to the event needs.',
                    ],
                ],
                [
                    'title' => ['id' => 'Persiapan event', 'en' => 'Event preparation'],
                    'body' => [
                        'id' => 'Penyiapan tenda dan perlengkapan dilakukan sebelum hari-H.',
                        'en' => 'Tents and equipment are prepared ahead of the day.',
                    ],
                ],
                [
                    'title' => ['id' => 'Pelaksanaan event', 'en' => 'The event runs'],
                    'body' => [
                        'id' => 'Acara dilaksanakan sesuai rencana, didukung tim lapangan.',
                        'en' => 'The event runs as planned, supported by the field team.',
                    ],
                ],
                [
                    'title' => ['id' => 'Monitoring event', 'en' => 'Event monitoring'],
                    'body' => [
                        'id' => 'Jalannya acara dan pengeluaran dipantau agar sesuai rencana.',
                        'en' => 'The course of the event and its spending are monitored against the plan.',
                    ],
                ],
                [
                    'title' => ['id' => 'Event selesai', 'en' => 'Event completed'],
                    'body' => [
                        'id' => 'Acara ditutup, laporan direkap, dan dokumentasi diperbarui.',
                        'en' => 'The event is closed, reports are compiled, and documentation is updated.',
                    ],
                ],
            ],
        ],
        'faq' => [
            'title' => [
                'id' => 'Pertanyaan Umum',
                'en' => 'Frequently Asked Questions',
            ],
            'subline' => [
                'id' => 'Pertanyaan yang paling sering masuk tentang layanan kami.',
                'en' => 'The questions we are asked most often about our service.',
            ],
            'questions' => [
                [
                    'question' => ['id' => 'Bagaimana cara memesan?', 'en' => 'How do I place an order?'],
                    'answer' => [
                        'id' => 'Daftar akun, isi formulir pemesanan, lalu tim kami menghubungi Anda untuk mengonfirmasi.',
                        'en' => 'Register an account, fill in the booking form, and our team will call you back to confirm.',
                    ],
                ],
                [
                    'question' => ['id' => 'Apakah harga katalog final?', 'en' => 'Are the catalogue prices final?'],
                    'answer' => [
                        'id' => 'Harga katalog adalah perkiraan; harga final ditentukan melalui konsultasi.',
                        'en' => 'The catalogue prices are approximate; the final price is settled through a consultation.',
                    ],
                ],
                [
                    'question' => ['id' => 'Daerah mana yang dilayani?', 'en' => 'Which areas do you serve?'],
                    'answer' => [
                        'id' => 'Kami melayani se-Jabodetabek.',
                        'en' => 'We serve the whole Jabodetabek area.',
                    ],
                ],
                [
                    'question' => ['id' => 'Bagaimana data event dicatat dan dipantau?', 'en' => 'How is event data recorded and monitored?'],
                    'answer' => [
                        'id' => 'Setiap event dicatat lengkap: data acara, kebutuhan, vendor, dan anggaran. Semua tercatat terpusat sehingga mudah dipantau sampai event selesai.',
                        'en' => 'Every event is fully recorded: event data, needs, vendors, and the budget. Everything is stored centrally so it can be tracked until the event is complete.',
                    ],
                ],
                [
                    'question' => ['id' => 'Bagaimana vendor dipilih dan dicatat?', 'en' => 'How are vendors selected and recorded?'],
                    'answer' => [
                        'id' => 'Vendor dipilih sesuai kebutuhan acara; data identitas, jenis layanan, dan biayanya dicatat dan dihubungkan ke event terkait.',
                        'en' => 'Vendors are chosen to match the event needs; their identity, service type, and costs are recorded and linked to the related event.',
                    ],
                ],
                [
                    'question' => ['id' => 'Apakah anggaran dibandingkan dengan realisasi?', 'en' => 'Is the budget compared with what is actually spent?'],
                    'answer' => [
                        'id' => 'Ya. Anggaran direncanakan lalu dibandingkan dengan pengeluaran aktual, sehingga terlihat jumlah terpakai, sisa anggaran, dan persentase realisasi.',
                        'en' => 'Yes. The budget is planned and then compared with actual spending, showing what has been used, what remains, and the realisation percentage.',
                    ],
                ],
                [
                    'question' => ['id' => 'Bagaimana saya melacak pemesanan saya?', 'en' => 'How do I track my booking?'],
                    'answer' => [
                        'id' => 'Setelah masuk ke akun, dasbor klien menampilkan status pemesanan Anda dari diajukan hingga terkonfirmasi, beserta ringkasan anggaran acara.',
                        'en' => 'After signing in, the client dashboard shows your booking status from submitted to confirmed, together with your event budget summary.',
                    ],
                ],
            ],
        ],
    ];

    /**
     * The about page — static copy plus the recent approved albums
     * (concept/pages/about.md:11-34).
     */
    public function about(Request $request)
    {
        $copy = [
            'title' => [
                'id' => 'Tentang kami',
                'en' => 'About us',
            ],
            'subline' => [
                'id' => 'Profil, visi-misi, dan dokumentasi event kami.',
                'en' => 'Our profile, our vision and mission, and the events we documented.',
            ],
            'profile.title' => [
                'id' => 'Profil',
                'en' => 'Profile',
            ],
            'profile.body' => [
                'id' => 'PT Tenda Roder Indonesia adalah perusahaan yang bergerak di bidang penyediaan jasa dan perlengkapan pendukung kegiatan atau event. Perusahaan menyediakan berbagai kebutuhan acara, khususnya penyewaan tenda roder dan perlengkapan pendukung lainnya untuk berbagai jenis kegiatan — kegiatan perusahaan, kegiatan pemerintahan, acara keluarga, gathering, pernikahan, bazaar, dan kegiatan lainnya.',
                'en' => 'PT Tenda Roder Indonesia is a company providing event-support services and equipment. We supply everything an event needs — especially Tenda Roder tent rental and supporting equipment for corporate events, government events, family celebrations, gatherings, weddings, bazaars, and more.',
            ],
            'vision.title' => [
                'id' => 'Visi',
                'en' => 'Vision',
            ],
            'vision.body' => [
                'id' => 'Menjadi perusahaan penyedia jasa penyewaan tenda roder dan perlengkapan event yang mampu memberikan pelayanan profesional, produk berkualitas, serta solusi kebutuhan acara bagi pelanggan.',
                'en' => 'To be the tent-roder rental and event-equipment provider that delivers professional service, quality products, and event solutions for our customers.',
            ],
            'mission.title' => [
                'id' => 'Misi',
                'en' => 'Mission',
            ],
            'mission.items' => [
                ['id' => 'Menyediakan tenda roder dan perlengkapan event yang berkualitas.', 'en' => 'Provide quality Tenda Roder tents and event equipment.'],
                ['id' => 'Memberikan pelayanan yang cepat dan sesuai dengan kebutuhan pelanggan.', 'en' => 'Deliver fast service matched to customer needs.'],
                ['id' => 'Menyediakan berbagai pilihan ukuran dan model tenda yang dapat disesuaikan dengan kebutuhan acara.', 'en' => 'Offer a wide choice of tent sizes and models adaptable to any event.'],
                ['id' => 'Memberikan konsultasi kepada pelanggan dalam menentukan kebutuhan tenda dan perlengkapan event.', 'en' => 'Advise customers in choosing the right tent and equipment.'],
                ['id' => 'Memperluas jangkauan pelayanan penyewaan tenda dan perlengkapan event ke berbagai wilayah.', 'en' => 'Expand our rental service coverage to more regions.'],
                ['id' => 'Meningkatkan kualitas pelayanan dan pengelolaan informasi melalui pemanfaatan teknologi informasi.', 'en' => 'Improve service quality and information management through information technology.'],
            ],
            'founding' => [
                'id' => 'Didirikan tahun 2023',
                'en' => 'Founded in 2023',
            ],
            'legal' => [
                'id' => 'Izin & Lisensi',
                'en' => 'Permits & Licences',
            ],
            'contact.link' => [
                'id' => 'Hubungi kami',
                'en' => 'Contact us',
            ],
            'gallery.link' => [
                'id' => 'Lihat dokumentasi visual',
                'en' => 'See the visual documentation',
            ],
            'trusted.title' => [
                'id' => 'Stakeholder',
                'en' => 'Stakeholders',
            ],
            'trusted.body' => [
                'id' => 'Logo mitra dan klien akan tampil di sini setelah kerja sama tercatat.',
                'en' => 'Partners\' and clients\' logos will appear here once the collaboration is recorded.',
            ],
            'placeholder' => [
                'id' => 'Kepercayaan mitra dan klien adalah bukti karya kami.',
                'en' => 'Our partners\' and clients\' trust is the proof of our work.',
            ],
            'recent.title' => [
                'id' => 'Event terkini',
                'en' => 'Recent events',
            ],
            'recent.empty' => [
                'id' => 'Belum ada event yang tayang.',
                'en' => 'No event is published yet.',
            ],
        ];

        // The establishing photograph, or the labelled placeholder frame when
        // no photograph of the site exists yet.
        $establishing = Media::query()
            ->where('folder', MediaFolder::Tentang)
            ->orderBy('id')
            ->first();

        // The six most recent approved albums, for the recent-events block.
        $recentAlbums = GalleryAlbum::disetujui()
            ->with(['frames.media'])
            ->orderBy('tanggal_acara', 'desc')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return $this->publicView('public.about', [
            'english' => $copy,
            'establishing' => $establishing,
            'recentAlbums' => $recentAlbums,
            'title' => 'Tentang kami — PT Tenda Roder Indonesia',
            'description' => 'Profil, visi, misi, dan dokumentasi event PT Tenda Roder Indonesia.',
            'canonical' => route('about'),
        ]);
    }

    /**
     * The terms page — the stored document, or a neutral unpublished state
     * (owner decision 2026-11-09).
     */
    public function terms(Request $request)
    {
        return $this->legalPage('terms', 'public.terms', [
            'title' => ['id' => 'Syarat & Ketentuan', 'en' => 'Terms & Conditions'],
            'subline' => [
                'id' => 'Ketentuan penggunaan situs dan penyewaan jasa kami.',
                'en' => 'The terms of using this site and our rental services.',
            ],
            'metaTitle' => 'Syarat & Ketentuan — PT Tenda Roder Indonesia',
            'metaDescription' => 'Syarat dan ketentuan penggunaan situs serta penyewaan jasa PT Tenda Roder Indonesia.',
            'canonical' => route('terms'),
        ]);
    }

    /**
     * The privacy page — the stored document, or a neutral unpublished state
     * (owner decision 2026-11-09).
     */
    public function privacy(Request $request)
    {
        return $this->legalPage('privacy', 'public.privacy', [
            'title' => ['id' => 'Kebijakan Privasi', 'en' => 'Privacy Policy'],
            'subline' => [
                'id' => 'Data pribadi yang kami kumpulkan dan cara kami memakainya.',
                'en' => 'The personal data we collect and how we use it.',
            ],
            'metaTitle' => 'Kebijakan Privasi — PT Tenda Roder Indonesia',
            'metaDescription' => 'Kebijakan privasi: data pribadi yang dikumpulkan, pemakaiannya, dan hak subjek data.',
            'canonical' => route('privacy'),
        ]);
    }

    /**
     * The license page — the stored document, or a neutral unpublished state.
     *
     * No public route calls this page yet (another agent owns the routes); it
     * is reachable from the launchpad/editor until a `/license` route is added.
     */
    public function license(Request $request)
    {
        return $this->legalPage('license', 'public.license', [
            'title' => ['id' => 'Lisensi', 'en' => 'License'],
            'subline' => [
                'id' => 'Ketentuan lisensi konten dan layanan kami.',
                'en' => 'The license terms for our content and services.',
            ],
            'metaTitle' => 'Lisensi — PT Tenda Roder Indonesia',
            'metaDescription' => 'Lisensi penggunaan konten dan layanan PT Tenda Roder Indonesia.',
            'canonical' => url()->current(),
        ]);
    }

    /**
     * Render one DB-backed legal document page.
     *
     * A published document (one carrying a body) shows its stored title and
     * body in the active locale, falling back to whichever language exists. An
     * unpublished document shows a neutral state instead of placeholder copy.
     *
     * @param  array{title: array{id: string, en: string}, subline: array{id: string, en: string}, metaTitle: string, metaDescription: string, canonical: string}  $header
     */
    private function legalPage(string $docType, string $view, array $header): View
    {
        $document = SiteLegalDocument::where('doc_type', $docType)->first();
        $published = $document !== null && $document->isPublished();

        $heading = tval($header['title']);

        if ($published) {
            $storedTitle = $this->localized($document->title_id, $document->title_en);

            if ($storedTitle !== '') {
                $heading = $storedTitle;
            }
        }

        return $this->publicView($view, [
            'english' => $header,
            'document' => $document,
            'published' => $published,
            'heading' => $heading,
            'body' => $published ? $this->localized($document->body_id, $document->body_en) : '',
            'title' => $header['metaTitle'],
            'description' => $header['metaDescription'],
            'canonical' => $header['canonical'],
        ]);
    }

    /**
     * The value of a bilingual pair for the active locale, falling back to
     * whichever side exists when the requested locale's value is empty.
     */
    private function localized(?string $id, ?string $en): string
    {
        if (app()->getLocale() === 'en' && filled($en)) {
            return $en;
        }

        if (filled($id)) {
            return $id;
        }

        return (string) $en;
    }

    /**
     * The permits page — labelled placeholder rows, never a fabricated number
     * (concept/pages/permits.md:12-21).
     */
    public function permits(Request $request)
    {
        return $this->publicView('public.permits', [
            'english' => self::COPY['permits'],
            'title' => 'Izin & Lisensi — PT Tenda Roder Indonesia',
            'description' => 'Dokumen legalitas PT Tenda Roder Indonesia.',
            'canonical' => route('permits'),
        ]);
    }

    /**
     * The how-it-works page — the four steps
     * (concept/pages/how-faq.md:8-12).
     */
    public function how(Request $request)
    {
        return $this->publicView('public.how', [
            'english' => self::COPY['how'],
            'title' => 'Cara Kerja — PT Tenda Roder Indonesia',
            'description' => 'Empat langkah dari membuat akun sampai tenda dan perlengkapan event siap.',
            'canonical' => route('how'),
        ]);
    }

    /**
     * The FAQ page — the three questions
     * (concept/pages/how-faq.md:16-20).
     */
    public function faq(Request $request)
    {
        return $this->publicView('public.faq', [
            'english' => self::COPY['faq'],
            'title' => 'Pertanyaan Umum — PT Tenda Roder Indonesia',
            'description' => 'Pertanyaan yang sering masuk tentang pemesanan, harga katalog, dan area layanan.',
            'canonical' => route('faq'),
        ]);
    }

    /**
     * The contact page — static copy plus SiteSetting's contact block
     * (concept/pages/contact.md).
     */
    public function contact(Request $request)
    {
        $copy = [
            'title' => [
                'id' => 'Hubungi kami',
                'en' => 'Contact us',
            ],
            'subline' => [
                'id' => 'Konsultasi sewa tenda dan perlengkapan event, setiap hari.',
                'en' => 'A consultation on tents and event equipment, every day.',
            ],
            'whatsapp.label' => [
                'id' => 'WhatsApp',
                'en' => 'WhatsApp',
            ],
            'whatsapp.hours' => [
                'id' => 'Layanan 24 jam',
                'en' => '24-hour service',
            ],
            'email.label' => [
                'id' => 'Email',
                'en' => 'Email',
            ],
            'address.label' => [
                'id' => 'Alamat',
                'en' => 'Address',
            ],
            'social.label' => [
                'id' => 'Media sosial',
                'en' => 'Social media',
            ],
            'social.tba' => [
                'id' => 'TBA',
                'en' => 'TBA',
            ],
            'social.coming_soon' => [
                'id' => 'Segera hadir',
                'en' => 'Coming soon',
            ],
            'instagram.label' => [
                'id' => 'Instagram',
                'en' => 'Instagram',
            ],
            'tiktok.label' => [
                'id' => 'TikTok',
                'en' => 'TikTok',
            ],
        ];

        return $this->publicView('public.contact', [
            'english' => $copy,
            'whatsappUrl' => $this->whatsappUrl(),
            'title' => 'Hubungi kami — PT Tenda Roder Indonesia',
            'description' => 'Hubungi PT Tenda Roder Indonesia untuk konsultasi sewa tenda dan perlengkapan event.',
            'canonical' => route('contact'),
        ]);
    }
}
