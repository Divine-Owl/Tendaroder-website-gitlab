<?php

namespace Tests\Feature\Reports;

use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The operational reports' access rules (concept/08-reports-audit.md:3-14,
 * concept/pages/reports.md:46-61).
 *
 * The live reports are read by the Staff account per the module its Manager
 * granted, by the Manager, and read-only by the Owner and the Web Manager.
 * Every other account is refused server-side: a hidden tab is never the
 * authority.
 */
class ReportAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_sees_all_three_reports(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        Vendor::factory()->create(['nama_vendor' => 'Tenda Utama']);
        BudgetEvent::factory()->create(['nama_anggaran' => 'Penyewaan Tenda']);

        $columns = [
            'event' => ['Tanggal', 'Lokasi'],
            'vendor' => ['Jenis Layanan', 'Kontak'],
            'budgeting' => ['Kategori Biaya', 'Realisasi'],
        ];

        foreach ($columns as $key => $headers) {
            $response = $this->actingAs($manager)->get(route('reports.index', ['report' => $key]));

            $response->assertOk();

            $rendered = $this->headers($response->getContent());

            foreach ($headers as $header) {
                $this->assertContains($header, $rendered, "The {$key} report does not carry the {$header} column.");
            }
        }

        // The tab list is the navigation, and it carries every report the
        // account may read.
        $response = $this->actingAs($manager)->get(route('reports.index', ['report' => 'event']));

        $tabs = $this->tabs($response->getContent());

        $this->assertStringContainsString('Laporan Event', $tabs, 'The tab list does not carry the event report.');
        $this->assertStringContainsString('Laporan Vendor', $tabs, 'The tab list does not carry the vendor report.');
        $this->assertStringContainsString('Laporan Anggaran', $tabs, 'The tab list does not carry the budgeting report.');
    }

    public function test_a_staff_member_sees_only_the_granted_module(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                // The Laporan toggle opens the reports surface; the event
                // read gates the event report's content.
                'laporan' => ['read' => true],
                'event' => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($staff)->get(route('reports.index', ['report' => 'event']));

        $response->assertOk();

        // The tab list carries only the module the Manager granted: a report
        // the account may not read is not a tab.
        $tabs = $this->tabs($response->getContent());

        $this->assertStringContainsString('Laporan Event', $tabs, 'The tab list does not carry the granted report.');
        $this->assertStringNotContainsString('Laporan Vendor', $tabs, 'The tab list carries a report the account may not read.');
        $this->assertStringNotContainsString('Laporan Anggaran', $tabs, 'The tab list carries a report the account may not read.');

        // The refusal is server-side, not the absence of a tab.
        $this->actingAs($staff)
            ->get(route('reports.index', ['report' => 'vendor']))
            ->assertForbidden();

        // Write implies read: an account that may mutate a module must be
        // able to see the result. The Laporan toggle opens the surface; the
        // vendor write grants the vendor report's content.
        $writer = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                'laporan' => ['read' => true],
                'vendor' => ['read' => false, 'write' => true],
            ],
        ]);

        $this->actingAs($writer)
            ->get(route('reports.index', ['report' => 'vendor']))
            ->assertOk();
    }

    public function test_a_staff_member_with_no_toggles_is_refused(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [],
        ]);

        $this->actingAs($staff)->get('/reports')->assertForbidden();
    }

    public function test_a_staff_member_with_the_toggle_but_no_module_read_sees_the_honest_empty_state(): void
    {
        // The Laporan toggle opens the surface, but no module's read opens a
        // report: the screen names that state — a 200 with the empty-state
        // sentence, never a silent 403 (concept/08-reports-audit.md:3-14).
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => ['laporan' => ['read' => true]],
        ]);

        $response = $this->actingAs($staff)->get('/reports');

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Anda dapat membuka laporan, tetapi tidak ada modul yang dapat dibaca.', $html);
    }

    public function test_a_client_is_refused(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->get('/reports')->assertForbidden();
    }

    public function test_a_guest_is_sent_to_the_sign_in_screen(): void
    {
        $this->get('/reports')->assertRedirect(route('login'));
    }

    public function test_the_owner_and_the_web_manager_read_the_live_reports(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        Vendor::factory()->create(['nama_vendor' => 'Tenda Utama']);
        BudgetEvent::factory()->create(['nama_anggaran' => 'Penyewaan Tenda']);

        foreach ([Role::Owner, Role::WebManager] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            foreach (['event', 'vendor', 'budgeting'] as $key) {
                $response = $this->actingAs($account)->get(route('reports.index', ['report' => $key]));

                $response->assertOk();

                // The screen reads: there is no write control on it at all,
                // beyond the sign-out that ends the session.
                $content = $this->withoutSignOut((string) $response->getContent());

                $this->assertStringNotContainsString(
                    'method="POST"',
                    $content,
                    'The screen offers a write control to a read-only account.',
                );
            }
        }
    }

    public function test_an_unknown_report_key_falls_back_to_the_default(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->get(route('reports.index', ['report' => 'wat']));

        $response->assertOk();

        // The default is the first readable report: the event report.
        $this->assertContains('Tanggal', $this->headers($response->getContent()), 'The unknown key did not fall back to the event report.');
    }

    public function test_an_unreadable_report_key_is_refused_not_fallen_back(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                // The toggle opens the surface; the event read is the only
                // content unlocked, so the budgeting report stays refused by
                // the module gate, not the entry gate.
                'laporan' => ['read' => true],
                'event' => ['read' => true, 'write' => false],
            ],
        ]);

        // The module is real and the visitor is refused: a fallback would
        // let a crafted URL look as if it worked.
        $this->actingAs($staff)
            ->get(route('reports.index', ['report' => 'budgeting']))
            ->assertForbidden();
    }

    public function test_the_screen_offers_the_operational_exports_but_not_the_pdf(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->get(route('reports.index', ['report' => 'event']));

        $response->assertOk();

        $content = $response->getContent();

        // Task 45's three caps text buttons, minus the one the matrix does
        // not grant: `PDF` is the Owner's export alone
        // (concept/08-reports-audit.md:32, concept/pages/reports.md:65).
        $this->assertStringContainsString('Cetak', $content, 'The screen offers no print control.');
        $this->assertStringContainsString('CSV', $content, 'The screen offers no CSV control.');
        $this->assertStringNotContainsString('PDF', $content, 'The screen offers a PDF control the matrix does not grant.');
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * The screen's tab list, isolated from the rest of the page.
     *
     * The pagination renders a navigation of its own, so the tab list is
     * found by its label rather than by being the first one.
     */
    private function tabs(string $content): string
    {
        preg_match('/<nav[^>]*aria-label="Jenis laporan \/ Report type"[^>]*>(.*?)<\/nav>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered table headers, in column order.
     *
     * @return list<string>
     */
    private function headers(string $content): array
    {
        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $this->html($content), $matches);

        return array_map(
            static fn (string $header): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($header))),
            $matches[1] ?? [],
        );
    }
}
