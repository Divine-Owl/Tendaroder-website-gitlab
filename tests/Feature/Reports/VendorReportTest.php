<?php

namespace Tests\Feature\Reports;

use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The vendor report's screen (concept/08-reports-audit.md:48-56,
 * concept/pages/reports.md:31-36).
 *
 * Two readings on one screen: the vendor register, and the relations that
 * say which vendor was used on which event and for which need. The screen
 * writes nothing and audits nothing.
 */
class VendorReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_vendor_report_lists_the_vendors(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '08123456789',
        ]);

        Vendor::factory()->create(['nama_vendor' => 'Anggrek Dekorasi']);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'vendor']));

        $response->assertOk();

        $rows = $this->rows($this->register($response->getContent()));

        $this->assertCount(2, $rows, 'The register does not hold both vendors.');

        // A directory: the name, then the id.
        $this->assertStringContainsString('Anggrek Dekorasi', $rows[0], 'The register is not ordered by name.');
        $this->assertStringContainsString('Tenda Utama', $rows[1]);

        // The six columns, in order: ID, name, service type, address,
        // contact and status.
        $this->assertSame(
            [(string) $vendor->id, 'Tenda Utama', 'Tenda', 'Jl. Merdeka 1', '08123456789', 'Aktif'],
            $this->cells($rows[1]),
        );
    }

    public function test_the_vendor_report_lists_the_relations(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Panggung',
        ]);

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        // A deactivated vendor still names itself in an old relation
        // (concept/06-vendor-management.md:74).
        $inactive = Vendor::factory()->create(['nama_vendor' => 'Tenda Lama']);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'kebutuhan_event_id' => $need->id,
            'vendor_id' => $inactive->id,
        ]);

        $inactive->delete();

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'vendor']));

        $response->assertOk();

        $rows = $this->rows($this->relations($response->getContent()));

        $this->assertCount(2, $rows, 'The relations block does not hold both relations.');

        // The five columns: vendor, service type, event, need and status.
        // The order is the event, then the vendor (concept/pages/reports.md:35).
        $this->assertSame(
            ['Tenda Utama', 'Tenda', 'Seminar Teknologi', 'Tenda Panggung', 'Menunggu Persetujuan'],
            $this->cells($rows[0]),
        );

        // A deactivated vendor still names itself in an old relation
        // (concept/06-vendor-management.md:74).
        $this->assertStringContainsString(
            'Tenda Lama',
            $rows[1],
            'The relation does not name its deactivated vendor.',
        );
    }

    public function test_the_vendor_filters_narrow_both_blocks(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        $tent = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $food = Vendor::factory()->create([
            'nama_vendor' => 'Konsumsi Kita',
            'jenis_vendor' => 'Konsumsi',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        EventVendor::factory()->create(['event_id' => $event->id, 'vendor_id' => $tent->id]);
        EventVendor::factory()->create(['event_id' => $other->id, 'vendor_id' => $food->id]);

        // The service type narrows the register.
        $byType = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'jenis' => 'Tenda',
        ]));

        $byType->assertOk();

        $register = $this->rows($this->register($byType->getContent()));

        $this->assertCount(1, $register, 'The service type did not narrow the register.');
        $this->assertStringContainsString('Tenda Utama', $register[0]);
        $this->assertFalse(str_contains($register[0], 'Konsumsi Kita'), 'The service type kept the other vendor.');

        // The vendor's own status narrows the register.
        $byStatus = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'status_vendor' => 'Nonaktif',
        ]));

        $byStatus->assertOk();

        $register = $this->rows($this->register($byStatus->getContent()));

        $this->assertCount(1, $register, 'The status did not narrow the register.');
        $this->assertStringContainsString('Konsumsi Kita', $register[0]);

        // The event narrows the register through the relation, and the
        // relations block directly.
        $byEvent = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'event' => $event->id,
        ]));

        $byEvent->assertOk();

        $register = $this->rows($this->register($byEvent->getContent()));
        $relations = $this->rows($this->relations($byEvent->getContent()));

        $this->assertCount(1, $register, 'The event did not narrow the register.');
        $this->assertStringContainsString('Tenda Utama', $register[0]);
        $this->assertFalse(str_contains($register[0], 'Konsumsi Kita'), 'The event kept the vendor of another event.');

        $this->assertCount(1, $relations, 'The event did not narrow the relations.');
        $this->assertStringContainsString('Seminar Teknologi', $relations[0]);
        $this->assertFalse(str_contains($relations[0], 'Pameran Produk'), 'The event kept the relation of another event.');
    }

    public function test_the_two_blocks_paginate_independently(): void
    {
        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->create(['event_id' => $event->id]);

        foreach (Vendor::factory()->count(26)->create() as $vendor) {
            EventVendor::factory()->create([
                'event_id' => $event->id,
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
            ]);
        }

        $registerPage = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'page' => 2,
        ]));

        $registerPage->assertOk();

        $this->assertCount(1, $this->rows($this->register($registerPage->getContent())), 'The register did not move to page 2.');
        $this->assertCount(25, $this->rows($this->relations($registerPage->getContent())), 'The relations moved with the register.');

        $relationsPage = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'relasi_page' => 2,
        ]));

        $relationsPage->assertOk();

        $this->assertCount(25, $this->rows($this->register($relationsPage->getContent())), 'The register moved with the relations.');
        $this->assertCount(1, $this->rows($this->relations($relationsPage->getContent())), 'The relations did not move to page 2.');
    }

    public function test_the_empty_and_filtered_empty_states(): void
    {
        $empty = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'vendor']));

        $empty->assertOk();

        foreach ([$this->register($empty->getContent()), $this->relations($empty->getContent())] as $block) {
            $this->assertStringContainsString('Belum ada data.', $block, 'The empty block does not say so.');
        }

        Vendor::factory()->create(['nama_vendor' => 'Tenda Utama']);

        $filtered = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'vendor',
            'jenis' => 'Tidak Ada',
        ]));

        $filtered->assertOk();

        foreach ([$this->register($filtered->getContent()), $this->relations($filtered->getContent())] as $block) {
            $this->assertStringContainsString('Tidak ada data pada filter ini.', $block, 'The filtered block does not say so.');
        }
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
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
     * The block of one report section, isolated by its label.
     *
     * The screen holds two blocks and the same figures appear in both, so a
     * page-wide assertion would be satisfied by the other block.
     */
    private function section(string $content, string $label): string
    {
        preg_match(
            '/<section[^>]*aria-label="'.preg_quote($label, '/').'"[^>]*>(.*?)<\/section>/s',
            $this->html($content),
            $matches,
        );

        return $matches[1] ?? '';
    }

    /**
     * The vendor register's block.
     */
    private function register(string $content): string
    {
        return $this->section($content, 'Pendaftaran vendor / Vendor register');
    }

    /**
     * The relations block.
     */
    private function relations(string $content): string
    {
        return $this->section($content, 'Relasi vendor dan event / Vendor and event relations');
    }

    /**
     * The rendered table body, or an empty string when the block shows no
     * table.
     */
    private function table(string $content): string
    {
        preg_match('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered body rows, one string per row.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $this->table($content), $matches);

        return $matches[1] ?? [];
    }

    /**
     * The text of one row's cells, in column order.
     *
     * @return list<string>
     */
    private function cells(string $row): array
    {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);

        return array_map(
            static fn (string $cell): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($cell))),
            $matches[1] ?? [],
        );
    }
}
