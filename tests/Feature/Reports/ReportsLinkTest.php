<?php

namespace Tests\Feature\Reports;

use App\Enums\Module;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Phase 6's closing sweep (concept/10-build-phases.md:88).
 *
 * A screen that links to a route that does not exist is a 500 that only
 * appears when someone clicks, and a screen no link reaches is a screen no
 * one finds. This file renders every Phase 6 screen as every role that may
 * read it, collects the internal links each one renders, and answers each of
 * them.
 *
 * The crawl follows the links it finds rather than a list of URLs it was
 * told about: the links are the surface, and a link the sweep does not
 * follow is a link nobody has proved.
 */
class ReportsLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The five Phase 6 screens and how each one is reached.
     *
     * `entry` names the screens that are a role's entry point — the screen
     * the role is sent to — and `linked_from` names the screen whose link
     * reaches it. Every screen is one or the other: a screen that no link
     * names and no role lands on is a screen no one finds.
     *
     * @var array<string, array{role: Role, entry: bool, linked_from: ?string}>
     */
    private const SCREENS = [
        '/reports' => ['role' => Role::Manager, 'entry' => true, 'linked_from' => null],
        '/owner/reports' => ['role' => Role::Owner, 'entry' => true, 'linked_from' => null],
        '/reports/print' => ['role' => Role::Manager, 'entry' => false, 'linked_from' => '/reports'],
        '/owner/reports/print' => ['role' => Role::Owner, 'entry' => false, 'linked_from' => '/owner/reports'],
        '/owner/audit' => ['role' => Role::Owner, 'entry' => false, 'linked_from' => '/owner/reports'],
    ];

    public function test_every_link_on_the_managers_reports_resolves(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $screens = [
            '/reports?report=event',
            '/reports?report=vendor',
            '/reports?report=budgeting',
            '/reports/print?report=event',
        ];

        foreach ($screens as $screen) {
            $response = $this->actingAs($manager)->get($screen);

            $this->assertSame(
                200,
                $response->getStatusCode(),
                "The Manager's screen [{$screen}] answers {$response->getStatusCode()}.",
            );

            foreach ($this->internalLinks($response->getContent()) as $link) {
                $linked = $this->actingAs($manager)->get($link);

                $this->assertSame(
                    200,
                    $linked->getStatusCode(),
                    "The link [{$link}] on [{$screen}] answers {$linked->getStatusCode()}.",
                );
            }

            $this->assertNotEmpty(
                $this->internalLinks($response->getContent()),
                "The Manager's screen [{$screen}] renders no internal link, so the crawl proves nothing.",
            );
        }

        // The vendor report offers two CSV files — the register and the
        // relations — and both answer.
        foreach (['vendors', 'relations'] as $section) {
            $url = '/reports/export.csv?report=vendor&section='.$section;

            $csv = $this->actingAs($manager)->get($url);

            $this->assertSame(200, $csv->getStatusCode(), "The CSV [{$url}] answers {$csv->getStatusCode()}.");
        }
    }

    public function test_every_link_on_the_owners_reports_resolves(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $screens = [
            '/owner/reports?report=event',
            '/owner/reports?report=vendor',
            '/owner/reports?report=budgeting',
            '/owner/reports/print?report=event',
            '/owner/reports/print?report=event&format=pdf',
            '/owner/audit',
        ];

        foreach ($screens as $screen) {
            $response = $this->actingAs($owner)->get($screen);

            $this->assertSame(
                200,
                $response->getStatusCode(),
                "The Owner's screen [{$screen}] answers {$response->getStatusCode()}.",
            );

            foreach ($this->internalLinks($response->getContent()) as $link) {
                $linked = $this->actingAs($owner)->get($link);

                $this->assertSame(
                    200,
                    $linked->getStatusCode(),
                    "The link [{$link}] on [{$screen}] answers {$linked->getStatusCode()}.",
                );
            }

            $this->assertNotEmpty(
                $this->internalLinks($response->getContent()),
                "The Owner's screen [{$screen}] renders no internal link, so the crawl proves nothing.",
            );
        }

        // The Owner's vendor report offers the same two CSV files, and the
        // audit screen is linked from the Owner's header.
        foreach (['vendors', 'relations'] as $section) {
            $url = '/owner/reports/export.csv?report=vendor&section='.$section;

            $csv = $this->actingAs($owner)->get($url);

            $this->assertSame(200, $csv->getStatusCode(), "The CSV [{$url}] answers {$csv->getStatusCode()}.");
        }

        $this->assertContains(
            '/owner/audit',
            $this->internalPaths($this->actingAs($owner)->get('/owner/reports')->getContent()),
            'The Owner\'s report screen does not link to the audit log.',
        );
    }

    public function test_every_link_on_the_staff_members_report_resolves(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            // The one module the account's Manager granted: the event
            // register's read, plus the Laporan toggle that opens the
            // reports surface at all.
            'izin_modul' => [Module::Event->value => ['read' => true], 'laporan' => ['read' => true]],
        ]);

        $response = $this->actingAs($staff)->get('/reports?report=event');

        $this->assertSame(200, $response->getStatusCode(), 'The Staff report screen does not answer 200.');

        $this->assertNotEmpty(
            $this->internalLinks($response->getContent()),
            'The Staff report screen renders no internal link, so the crawl proves nothing.',
        );

        foreach ($this->internalLinks($response->getContent()) as $link) {
            $this->assertStringNotContainsString(
                'report=vendor',
                $link,
                "The link [{$link}] names a report the Staff account may not read.",
            );

            $this->assertStringNotContainsString(
                'report=budgeting',
                $link,
                "The link [{$link}] names a report the Staff account may not read.",
            );

            $linked = $this->actingAs($staff)->get($link);

            $this->assertSame(
                200,
                $linked->getStatusCode(),
                "The link [{$link}] answers {$linked->getStatusCode()}.",
            );
        }
    }

    public function test_no_phase_six_screen_renders_a_placeholder_link(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $owner = User::factory()->create(['peran' => Role::Owner]);

        foreach ($this->phaseSixUrls() as [$url, $role]) {
            $account = $role === Role::Owner ? $owner : $manager;

            $response = $this->actingAs($account)->get($url);

            $this->assertSame(200, $response->getStatusCode(), "The screen [{$url}] answers {$response->getStatusCode()}.");

            $content = $response->getContent();

            foreach (['href="#"', 'href=""', 'href="javascript:'] as $placeholder) {
                $this->assertStringNotContainsString(
                    $placeholder,
                    $content,
                    "The screen [{$url}] renders the placeholder link [{$placeholder}].",
                );
            }
        }
    }

    public function test_the_audit_screen_links_back_to_the_owner_reports(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $this->assertStringContainsString(
            route('owner.reports.index'),
            $response->getContent(),
            'The audit screen does not link back to the Owner\'s reports.',
        );

        $back = $this->actingAs($owner)->get(route('owner.reports.index'));

        $this->assertSame(200, $back->getStatusCode(), "The back link answers {$back->getStatusCode()}.");
    }

    public function test_the_closing_sweep_marks_no_screen_as_unreachable(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $owner = User::factory()->create(['peran' => Role::Owner]);

        foreach (self::SCREENS as $path => $screen) {
            $account = $screen['role'] === Role::Owner ? $owner : $manager;

            $response = $this->actingAs($account)->get($path);

            $this->assertSame(200, $response->getStatusCode(), "The screen [{$path}] answers {$response->getStatusCode()}.");

            if ($screen['linked_from'] !== null) {
                $from = $this->actingAs($account)->get($screen['linked_from']);

                $this->assertContains(
                    $path,
                    $this->internalPaths($from->getContent()),
                    "No link on [{$screen['linked_from']}] reaches [{$path}].",
                );

                continue;
            }

            $this->assertTrue(
                $screen['entry'],
                "The screen [{$path}] is neither linked from another screen nor a role's entry point.",
            );
        }

        // The phase's screen list is exhaustive: a screen added later without
        // a link fails here rather than in a browser.
        $this->assertSame(
            [
                'owner.audit.index',
                'owner.reports.index',
                'owner.reports.print',
                'reports.index',
                'reports.print',
            ],
            $this->phaseSixScreenRoutes(),
        );
    }

    /**
     * The nine Phase 6 URLs, with the role that may read each.
     *
     * @return list<array{0: string, 1: Role}>
     */
    private function phaseSixUrls(): array
    {
        return [
            ['/reports?report=event', Role::Manager],
            ['/reports?report=vendor', Role::Manager],
            ['/reports?report=budgeting', Role::Manager],
            ['/reports/print?report=event', Role::Manager],
            ['/owner/reports?report=event', Role::Owner],
            ['/owner/reports?report=vendor', Role::Owner],
            ['/owner/reports?report=budgeting', Role::Owner],
            ['/owner/reports/print?report=event', Role::Owner],
            ['/owner/audit', Role::Owner],
        ];
    }

    /**
     * Every internal link the screen renders, as a path with its query.
     *
     * A link to another site is not this application's link, and a link that
     * is not a path (`mailto:`, a fragment) is not a screen either.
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

            // Vite's built assets (`/build/…`) are served by the web server,
            // not by the router, so a crawl through the test kernel always
            // 404s them. They are static files, not internal links.
            if (str_starts_with($path, '/build/')) {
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
     * The paths of the screen's internal links, without their query.
     *
     * @return list<string>
     */
    private function internalPaths(string $html): array
    {
        return array_values(array_unique(array_map(
            static fn (string $link): string => (string) parse_url($link, PHP_URL_PATH),
            $this->internalLinks($html),
        )));
    }

    /**
     * The names of the routes this phase registers for a screen.
     *
     * The CSV exports are files rather than screens, so they are not part of
     * the list: a route that renders a page is what a link may reach.
     *
     * @return list<string>
     */
    private function phaseSixScreenRoutes(): array
    {
        $names = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null) {
                continue;
            }

            if (! str_starts_with($name, 'reports.')
                && ! str_starts_with($name, 'owner.reports.')
                && ! str_starts_with($name, 'owner.audit.')) {
                continue;
            }

            if (str_ends_with($name, '.export.csv')) {
                continue;
            }

            $names[] = $name;
        }

        sort($names);

        return $names;
    }
}
