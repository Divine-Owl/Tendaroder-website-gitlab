<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Rupiah;
use App\Support\Tanggal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

/**
 * The shared ground of the public register (Task 30).
 *
 * Every public page carries the same chrome — the site's identity, its menu,
 * its contact block — and the same two formatters: the money and the date.
 * Reading them once here is what makes the fourteen pages one register
 * instead of fourteen screens that each remember their own way.
 */
abstract class PublicController extends Controller
{
    /**
     * The main menu, as the routes the public register serves.
     *
     * The list is the link rule in code: a menu entry may only name a route
     * that exists, so the header can never point at a page this phase has
     * not built.
     *
     * @var list<array{route: string, label: string}>
     */
    private const MENU = [
        ['route' => 'home', 'label' => 'Beranda'],
        ['route' => 'catalogue.index', 'label' => 'Katalog'],
        ['route' => 'calculator.index', 'label' => 'Kalkulator'],
        ['route' => 'gallery.index', 'label' => 'Galeri'],
        ['route' => 'about', 'label' => 'Tentang'],
        ['route' => 'promotions.index', 'label' => 'Promo'],
        ['route' => 'testimonials.index', 'label' => 'Testimoni'],
        ['route' => 'areas.index', 'label' => 'Area'],
        ['route' => 'blog.index', 'label' => 'Blog'],
        ['route' => 'contact', 'label' => 'Kontak'],
    ];

    /**
     * The footer's links — the nine the specification lists whose routes
     * exist at this commit.
     *
     * @var list<array{route: string, label: string}>
     */
    private const FOOTER = [
        ['route' => 'terms', 'label' => 'Syarat & Ketentuan'],
        ['route' => 'privacy', 'label' => 'Privasi'],
        ['route' => 'permits', 'label' => 'Izin & Lisensi'],
        ['route' => 'gallery.index', 'label' => 'Galeri'],
        ['route' => 'areas.index', 'label' => 'Area'],
        ['route' => 'blog.index', 'label' => 'Blog'],
        ['route' => 'contact', 'label' => 'Kontak'],
        ['route' => 'consultation.create', 'label' => 'Konsultasi'],
        ['route' => 'booking', 'label' => 'Pesan'],
    ];

    /**
     * Bilingual copy shared by the whole public register's chrome.
     *
     * These keys are merged beneath each page's own copy, so the footer (a
     * shared component rendered on every public page) always has the label
     * it needs without each controller having to repeat it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const FOOTER_COPY = [
        'footer.tagline' => [
            'id' => 'Setiap acara punya cerita.',
            'en' => 'Every event has a story.',
        ],
    ];

    /**
     * Render a public page with the chrome and the two formatters.
     *
     * The money and the date travel with every page as closures, the way the
     * budget register passes its `$rupiah`: no view formats a figure or a
     * date by hand.
     *
     * @param  array<string, mixed>  $data
     */
    protected function publicView(string $view, array $data = []): View
    {
        // The footer chrome copy is shared by every public page: merge it
        // beneath the page's own copy so the page keys always win.
        $english = array_merge(self::FOOTER_COPY, $data['english'] ?? []);
        unset($data['english']);

        return view($view, array_merge([
            'site' => $this->site(),
            'english' => $english,
            'rupiah' => static fn (int $amount): string => Rupiah::format($amount),
            'tanggal' => static fn ($tanggal): string => Tanggal::panjang($tanggal),
            'tanggalWaktu' => static fn ($tanggal): string => Tanggal::panjangWaktu($tanggal),
            'title' => 'PT Tenda Roder Indonesia',
            'description' => 'PT Tenda Roder Indonesia — sewa tenda roder dan perlengkapan event di Jabodetabek.',
            'canonical' => url()->current(),
            'image' => null,
            'type' => 'website',
            'schema' => [],
        ], $data));
    }

    /**
     * The site's identity, menu and contact block.
     *
     * A setting the specification leaves unset falls back to the
     * specification's own wording — the Pamphlet's tagline, the live site's
     * email, the Report's address — so the public pages are never empty
     * while the Web Manager is still filling the configuration in.
     *
     * @return array<string, mixed>
     */
    protected function site(): array
    {
        return [
            'nama' => SiteSetting::get('identitas.nama') ?: 'PT Tenda Roder Indonesia',
            'tagline' => SiteSetting::get('identitas.tagline') ?: 'Setiap acara punya cerita.',
            'logo' => SiteSetting::get('identitas.logo'),
            'whatsapp' => SiteSetting::get('kontak.whatsapp'),
            'email' => SiteSetting::get('kontak.email') ?: 'tendaroderindonesia.id@gmail.com',
            'alamat' => SiteSetting::get('kontak.alamat')
                ?: 'Jl. Mustika Jaya No.2, RT.003/RW.007, Kel. Mustika Jaya, Kec. Mustika Jaya, Kota Bekasi, Jawa Barat 17156',
            'menu' => $this->menu(self::MENU, SiteSetting::get('navigasi.menu_utama', [])),
            'footer' => $this->menu(self::FOOTER, SiteSetting::get('navigasi.footer', [])),
        ];
    }

    /**
     * The WhatsApp link, in the international form the channel expects.
     *
     * The stored number is the company's local one (`0813-1473-1956`); the
     * link carries the international one (`6281314731956`). The prefilled
     * message is what the area pages and the article pages send with it.
     */
    protected function whatsappUrl(?string $pesan = null): ?string
    {
        $nomor = SiteSetting::get('kontak.whatsapp');

        if (! is_string($nomor) || trim($nomor) === '') {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor) ?? '';

        if ($digit === '') {
            return null;
        }

        $internasional = str_starts_with($digit, '0') ? '62'.substr($digit, 1) : $digit;
        $url = 'https://wa.me/'.$internasional;

        return $pesan === null ? $url : $url.'?text='.rawurlencode($pesan);
    }

    /**
     * The menu: the configured entries, filtered to the routes that exist.
     *
     * The Web Manager may reorder and relabel the menu; the menu may never
     * name a route this phase has not built. A configuration that names
     * nothing known falls back to the default list.
     *
     * @param  list<array{route: string, label: string}>  $routes
     * @return list<array{label: string, route: string, path: string}>
     */
    private function menu(array $routes, mixed $configured): array
    {
        $default = [];

        // English menu labels, keyed by route — the nav follows the active
        // locale. "Tenda Roder" is a trademark and keeps its exact casing.
        $labelsEn = [
            'home' => 'Home',
            'catalogue.index' => 'Catalogue',
            'calculator.index' => 'Calculator',
            'gallery.index' => 'Gallery',
            'about' => 'About',
            'promotions.index' => 'Promos',
            'testimonials.index' => 'Testimonials',
            'areas.index' => 'Areas',
            'blog.index' => 'Blog',
            'contact' => 'Contact',
            'terms' => 'Terms & Conditions',
            'privacy' => 'Privacy',
            'permits' => 'Permits & Licenses',
            'consultation.create' => 'Consultation',
            'booking' => 'Book',
        ];

        $isEn = app()->getLocale() === 'en';

        foreach ($routes as $item) {
            // The link rule, in code: a menu entry may only name a route
            // that exists, so the header can never point at a page this
            // phase has not built.
            if (! Route::has($item['route'])) {
                continue;
            }

            $default[] = [
                'label' => $isEn ? ($labelsEn[$item['route']] ?? $item['label']) : $item['label'],
                'route' => $item['route'],
                'path' => route($item['route']),
            ];
        }

        if (! is_array($configured) || $configured === []) {
            return $default;
        }

        $known = collect($default)->keyBy('path');
        $menu = [];

        foreach ($configured as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $path = $entry['path'] ?? null;

            if (! is_string($path)) {
                continue;
            }

            $match = $known->get($path);

            if ($match === null) {
                continue;
            }

            $label = $entry['label'] ?? null;

            $menu[] = [
                'label' => is_string($label) && $label !== '' ? $label : $match['label'],
                'route' => $match['route'],
                'path' => $match['path'],
            ];
        }

        return $menu === [] ? $default : $menu;
    }
}
