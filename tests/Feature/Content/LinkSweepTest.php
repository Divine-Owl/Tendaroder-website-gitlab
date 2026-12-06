<?php

namespace Tests\Feature\Content;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\GalleryAlbum;
use App\Models\KontenSitus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 5's closing sweep (concept/10-build-phases.md:90, task 34).
 *
 * A screen that links to a route that does not exist is a 500 that only
 * appears when someone clicks, and a screen no link reaches is a screen no
 * one finds. This file renders every Phase 5 screen — the public pages as a
 * guest, the Client's own surfaces as a Client, the order queue as the staff
 * account the queue admits, the content workspace as a Marketing staffer,
 * and the approval centre (with its third queue) as the Owner — collects the
 * internal links each one renders, and answers each of them.
 *
 * The crawl follows the links it finds rather than a list of URLs it was
 * told about: the links are the surface, and a link the sweep does not
 * follow is a link nobody has proved. A rendered `route()` call that names
 * an unregistered route is caught by the last test, which reads the phase's
 * own views — the plan's link rule, that a view may only call `route()` for
 * a route that exists (`.opencode/plans/2026-10-27-phase-5-public-client-orders.md:165-178`).
 */
class LinkSweepTest extends TestCase
{
    use RefreshDatabase;

    private KontenSitus $region;

    private KontenSitus $area;

    private KontenSitus $article;

    private GalleryAlbum $album;

    private Order $order;

    private CatalogItem $pendingItem;

    protected function setUp(): void
    {
        parent::setUp();

        // Public rows, approved — the pages read `disetujui` only.
        CatalogItem::factory()->approved()->count(3)->create();
        Promotion::factory()->state(['status' => KontenStatus::Disetujui])->create();
        Testimonial::factory()->count(3)->state(['status' => KontenStatus::Disetujui])->create();
        $this->album = GalleryAlbum::factory()->standalone()->state(['status' => KontenStatus::Disetujui])->create();

        $this->region = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'parent_id' => null,
            'slug' => Str::slug('Jabodetabek inti'),
            'judul' => 'Jabodetabek inti',
            'ringkasan' => 'Kelompok wilayah layanan.',
            'isi' => 'Konteks regional.',
        ]);

        $this->area = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'parent_id' => $this->region->id,
            'slug' => Str::slug('Jakarta Selatan'),
            'judul' => 'Jakarta Selatan',
            'ringkasan' => 'Ringkasan area layanan.',
            'isi' => 'Konteks lokal untuk sewa tenda roder.',
        ]);

        $this->article = KontenSitus::factory()->artikel()->create([
            'slug' => Str::slug('Panduan memilih tenda'),
            'judul' => 'Panduan memilih tenda',
        ]);

        // A booking with its items — the queue's and the dashboard's rows.
        $this->order = Order::factory()->booking()->create();
        CatalogPackage::factory()->count(2)->create();
        foreach (CatalogPackage::all() as $package) {
            OrderItem::factory()->forPackage($package)->create(['order_id' => $this->order->id]);
        }

        // Pending rows across the governed types — the workspace's and the
        // Owner's queue's lists. Enough to cross the 25-row page, so the
        // crawl also follows the pagination links (which a read-only
        // visitor — the Owner — reaches on the workspace's list).
        $this->pendingItem = CatalogItem::factory()->pending()->create();
        CatalogItem::factory()->pending()->count(20)->create();
        Promotion::factory()->state(['status' => KontenStatus::Menunggu])->count(4)->create();
        Testimonial::factory()->state(['status' => KontenStatus::Menunggu])->count(4)->create();
        GalleryAlbum::factory()->standalone()->state(['status' => KontenStatus::Menunggu])->create();
        KontenSitus::factory()->menunggu()->create(['jenis' => KontenJenis::Area, 'parent_id' => $this->region->id]);
        KontenSitus::factory()->artikel(JenisArtikel::Panduan)->menunggu()->create();
    }

    public function test_every_link_on_the_public_screens_resolves(): void
    {
        $screens = [
            '/',
            '/catalogue',
            '/gallery',
            '/gallery/'.$this->album->id,
            '/promotions',
            '/testimonials',
            '/areas',
            '/areas/'.$this->area->slug,
            '/blog',
            '/blog/'.$this->article->slug,
            '/about',
            '/contact',
            '/terms',
            '/privacy',
            '/permits',
            '/how',
            '/faq',
            // Open routes: a Guest meets the gate view, a Client the form.
            '/booking',
            '/consultation',
        ];

        foreach ($screens as $screen) {
            $response = $this->get($screen);

            $this->assertSame(
                200,
                $response->getStatusCode(),
                "The public screen [{$screen}] answers {$response->getStatusCode()}.",
            );

            foreach ($this->internalLinks($response->getContent()) as $link) {
                $linked = $this->get($link);

                $this->assertSame(
                    200,
                    $linked->getStatusCode(),
                    "The link [{$link}] on [{$screen}] answers {$linked->getStatusCode()}.",
                );
            }

            $this->assertNotEmpty(
                $this->internalLinks($response->getContent()),
                "The public screen [{$screen}] renders no internal link, so the crawl proves nothing.",
            );
        }
    }

    public function test_every_link_on_the_authenticated_screens_resolves(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $staff = $this->eventStaff();
        $marketing = $this->marketing();
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The type key is the union's own label ('catalog'), not a column on
        // the row (concept/pages/content-management.md, ContentType::MAP).
        $type = 'catalog';
        $pending = '/content/'.$type.'/'.$this->pendingItem->id;

        $screens = [
            // The Client's own surface (concept/pages/client-dashboard.md).
            ['/client', $client],
            ['/booking', $client],
            ['/consultation', $client],
            // The order queue (concept/pages/inquiry-management.md).
            ['/inquiries', $staff],
            ['/inquiries/'.$this->order->id, $staff],
            // The content workspace (concept/pages/content-management.md).
            ['/content', $marketing],
            ['/content/catalog/create', $marketing],
            [$pending.'/edit', $marketing],
            [$pending.'/delete', $marketing],
            // The Owner reads the workspace too; its write links are hidden.
            ['/content', $owner],
            // The approval centre's three queues (concept/pages/owner-approvals.md).
            ['/owner/approvals', $owner],
        ];

        foreach ($screens as [$screen, $account]) {
            $response = $this->actingAs($account)->get($screen);

            $this->assertSame(
                200,
                $response->getStatusCode(),
                "The screen [{$screen}] answers {$response->getStatusCode()}.",
            );

            foreach ($this->internalLinks($response->getContent()) as $link) {
                $linked = $this->actingAs($account)->get($link);

                $this->assertSame(
                    200,
                    $linked->getStatusCode(),
                    "The link [{$link}] on [{$screen}] answers {$linked->getStatusCode()}.",
                );
            }

            $this->assertNotEmpty(
                $this->internalLinks($response->getContent()),
                "The screen [{$screen}] renders no internal link, so the crawl proves nothing.",
            );
        }
    }

    public function test_no_phase_five_screen_renders_a_placeholder_link(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $staff = $this->eventStaff();
        $marketing = $this->marketing();
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The type key is the union's own label ('catalog'), not a column on
        // the row (concept/pages/content-management.md, ContentType::MAP).
        $type = 'catalog';
        $pending = '/content/'.$type.'/'.$this->pendingItem->id;

        $screens = [
            ['/client', $client],
            ['/inquiries', $staff],
            ['/inquiries/'.$this->order->id, $staff],
            ['/content', $marketing],
            ['/content/catalog/create', $marketing],
            [$pending.'/edit', $marketing],
            [$pending.'/delete', $marketing],
            ['/content', $owner],
            ['/owner/approvals', $owner],
        ];

        foreach ($screens as [$screen, $account]) {
            $response = $this->actingAs($account)->get($screen);

            $this->assertSame(200, $response->getStatusCode(), "The screen [{$screen}] answers {$response->getStatusCode()}.");

            $content = (string) $response->getContent();

            foreach (['href="#"', 'href=""', 'href="javascript:'] as $placeholder) {
                $this->assertStringNotContainsString(
                    $placeholder,
                    $content,
                    "The screen [{$screen}] renders the placeholder link [{$placeholder}].",
                );
            }
        }
    }

    public function test_every_route_name_the_views_call_is_registered(): void
    {
        $views = $this->phaseFiveViews();
        $names = [];

        foreach ($views as $path) {
            $html = (string) File::get($path);

            // A literal `route('name')` or `route("name")` call, with or
            // without arguments. Dynamic names (a variable) cannot be read
            // statically and are not part of this check.
            preg_match_all("/route\(\s*['\"]([^'\"]+)['\"]/", $html, $matches);

            foreach ($matches[1] as $name) {
                $names[$name][] = $path;
            }
        }

        $this->assertNotEmpty($names, 'No view called route(), so the check proves nothing.');

        foreach ($names as $name => $paths) {
            $this->assertTrue(
                Route::has($name),
                'The view ['.$paths[0].'] calls route('.$name.'), which is not registered.',
            );
        }
    }

    /**
     * Every internal link the screen renders, as a path with its query.
     *
     * A link to another site is not this application's link, a link that is
     * not a path (`mailto:`, a fragment) is not a screen either, and Vite's
     * built assets (`/build/…`) are served by the web server rather than the
     * router, so a crawl through the test kernel always 404s them.
     *
     * @return list<string>
     */
    private function internalLinks(string $html): array
    {
        preg_match_all('/href="([^"]+)"/', $html, $matches);

        $host = parse_url(url('/'), PHP_URL_HOST);
        $links = [];

        foreach ($matches[1] as $href) {
            $path = parse_url($href, PHP_URL_PATH);

            if (! is_string($path) || ! str_starts_with($path, '/')) {
                continue;
            }

            if (str_starts_with($path, '/build/') || $path === '/favicon.svg' || $path === '/img/logo_no-text.svg') {
                continue;
            }

            // The theme toggle and the language switch are preference
            // endpoints: they answer 302 (redirect back after setting the
            // cookie), which is their contract — not dead links. The sweep
            // asserts screens answer 200, so these endpoints are excluded
            // from the crawl.
            if ($path === '/set-theme' || str_starts_with($path, '/set-locale/')) {
                continue;
            }

            $hrefHost = parse_url($href, PHP_URL_HOST);

            if ($hrefHost !== null && $hrefHost !== $host) {
                continue;
            }

            $query = parse_url($href, PHP_URL_QUERY);

            $links[] = $path.($query !== null ? '?'.$query : '');
        }

        return array_values(array_unique($links));
    }

    /**
     * Phase 5's own views: the public pages, the workspace, the Client's
     * dashboard, the order queue, and the approval centre's shell.
     *
     * @return list<string>
     */
    private function phaseFiveViews(): array
    {
        $directories = [
            resource_path('views/public'),
            resource_path('views/content'),
            resource_path('views/client'),
            resource_path('views/inquiries'),
        ];

        $views = [];

        foreach ($directories as $directory) {
            $views = [...$views, ...array_values(File::allFiles($directory))];
        }

        $approvals = resource_path('views/owner/approvals.blade.php');

        if (file_exists($approvals)) {
            $views[] = $approvals;
        }

        return $views;
    }

    private function eventStaff(): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => ['event' => ['read' => true, 'write' => false]],
        ]);
    }

    private function marketing(): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => ['content' => ['read' => true, 'write' => true]],
        ]);
    }
}
