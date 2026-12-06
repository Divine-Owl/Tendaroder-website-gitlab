<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The event's Anggaran tab — the per-line ledger, the expenses under each
 * line and the event's trailer (concept/05-event-management.md:57-71,
 * concept/07-budgeting.md:15-17, :96-115, concept/pages/budgeting.md:10-13).
 *
 * The tab is a budgeting screen: it is gated by the budgeting module and not
 * by the event's own capability, so a Staff account without the module is
 * refused the tab rather than shown an empty one. The specification's worked
 * example is the acceptance figure — Rp10.000.000 budgeted, Rp8.500.000
 * spent, Rp1.500.000 remaining, 85%, Dalam Batas — and it is rendered
 * unchanged.
 */
class EventBudgetTabTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tab_renders_the_ledger_and_the_spec_figures(): void
    {
        $event = $this->specEvent();

        $response = $this->actingAs($this->manager())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // Every line of the specification's own example, with its three
        // figures. The block is the line's own, so the trailer cannot satisfy
        // a line's assertion and a line cannot satisfy the trailer's.
        foreach ($this->specLines() as $line) {
            $block = $this->lineFor($html, $line['nama_anggaran']);

            $this->assertTrue($block !== '', "The ledger has no block for {$line['nama_anggaran']}.");
            $this->assertStringContainsString(
                $line['kategori_biaya'],
                $block,
                "The ledger lost the category of {$line['nama_anggaran']}.",
            );
            $this->assertStringContainsString(
                $line['anggaran_label'],
                $block,
                "The ledger lost the budget of {$line['nama_anggaran']}.",
            );
            $this->assertStringContainsString(
                $line['realisasi_label'],
                $block,
                "The ledger lost the realisation of {$line['nama_anggaran']}.",
            );
            $this->assertStringContainsString(
                $line['sisa_label'],
                $block,
                "The ledger lost the remaining amount of {$line['nama_anggaran']}.",
            );
        }

        // The trailer: the event's own figures, the specification's own.
        $trailer = $this->trailerFor($html);

        $this->assertTrue($trailer !== '', 'The tab has no trailer.');

        $this->assertStringContainsString('Total anggaran', $trailer, 'The trailer has no Indonesian total label.');
        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost the total budget.');
        $this->assertStringContainsString('Total realisasi', $trailer, 'The trailer has no Indonesian realisation label.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The trailer lost the total realisation.');
        $this->assertStringContainsString('Sisa', $trailer, 'The trailer has no Indonesian remaining label.');
        $this->assertStringContainsString('Rp1.500.000', $trailer, 'The trailer lost the remaining amount.');
        $this->assertStringContainsString('Persentase', $trailer, 'The trailer has no Indonesian percentage label.');
        $this->assertStringContainsString('85%', $trailer, 'The trailer lost the specification\'s percentage.');
        $this->assertStringContainsString('Dalam Batas', $trailer, 'The trailer lost the specification\'s limit status.');
    }

    public function test_the_tab_lists_each_lines_expenses(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $withExpense = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 2_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($withExpense, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_800_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        $withoutExpense = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Sound System',
            'kategori_biaya' => 'Teknologi',
            'anggaran' => 1_500_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The line with an expense lists it: the Indonesian long date, the
        // amount and the notes.
        $filled = $this->lineFor($html, 'Penyewaan Tenda');

        $this->assertTrue($filled !== '', 'The ledger has no block for the line with an expense.');
        $this->assertStringContainsString('12 November 2026', $filled, 'The expense lost its Indonesian long date.');
        $this->assertStringContainsString('Rp1.800.000', $filled, 'The expense lost its amount.');
        $this->assertStringContainsString('Pembayaran sewa tenda.', $filled, 'The expense lost its notes.');
        $this->assertFalse(
            str_contains($filled, 'Belum ada pengeluaran.'),
            'The line with an expense says it has none.',
        );

        // The line without one says so, in the active language.
        $empty = $this->lineFor($html, 'Sound System');

        $this->assertTrue($empty !== '', 'The ledger has no block for the line without an expense.');
        $this->assertStringContainsString('Belum ada pengeluaran.', $empty, 'The empty line has no Indonesian empty state.');
        $this->assertFalse(
            str_contains($empty, 'Belum ada anggaran.'),
            'The empty line says the whole event has no budget.',
        );
    }

    public function test_a_rejected_line_is_rendered_but_outside_the_trailer(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $rejected = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
            'catatan_penolakan' => 'Anggaran tidak sesuai dengan kebutuhan event.',
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The refused line stays visible: its name, its amount and its chip.
        $block = $this->lineFor($html, 'Konsumsi');

        $this->assertTrue($block !== '', 'The rejected line is not on the tab.');
        $this->assertStringContainsString('Rp5.000.000', $block, 'The rejected line lost its amount.');
        $this->assertStringContainsString('Ditolak', $block, 'The rejected line lost its status chip.');

        // But it is outside the trailer: refused money is not the plan.
        $trailer = $this->trailerFor($html);

        $this->assertTrue($trailer !== '', 'The tab has no trailer.');
        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost the approved total.');
        $this->assertFalse(
            str_contains($trailer, 'Rp15.000.000'),
            'The trailer counted a rejected line.',
        );

        // And the tab says so, in the active language.
        $this->assertStringContainsString(
            'Anggaran yang ditolak tidak dihitung dalam total.',
            $trailer,
            'The trailer does not state the exclusion in Indonesian.',
        );
    }

    public function test_the_empty_tab_says_so_in_both_languages(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($this->manager())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Belum ada anggaran.', $html, 'The empty tab has no Indonesian empty state.');

        // The call to action is offered to an account that may write.
        $this->assertStringContainsString(
            'Tambah anggaran pertama',
            $html,
            'The empty tab offers no call to action.',
        );
        $this->assertStringContainsString(
            'href="'.route('budgets.create', ['event' => $event->id]).'"',
            $html,
            'The call to action does not link to the budget form.',
        );
    }

    public function test_a_read_only_role_sees_the_ledger_and_no_write_control(): void
    {
        $event = $this->specEvent();

        $response = $this->actingAs($this->owner())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The Owner reads the module: the lines and the trailer are there.
        $this->assertStringContainsString('Penyewaan Tenda', $html, 'The Owner cannot see the lines.');
        $this->assertStringContainsString('Rp10.000.000', $html, 'The Owner cannot see the trailer.');

        // And no control mutates anything: a hidden control is never the
        // authority, but a visible one would be an invitation the server
        // refuses.
        $this->assertFalse(str_contains($html, 'Tambah Anggaran'), 'The Owner is offered the add-budget action.');
        $this->assertFalse(str_contains($html, 'Catat Pengeluaran'), 'The Owner is offered the record-expense action.');
        $this->assertFalse(str_contains($html, 'Ubah'), 'The Owner is offered the edit-expense action.');
        $this->assertFalse(str_contains($html, 'Hapus'), 'The Owner is offered the delete-expense action.');
    }

    public function test_a_staff_account_without_budgeting_read_is_refused_and_offered_no_tab(): void
    {
        $event = $this->specEvent();

        // The account holds the event module only: the refusal is about the
        // budgeting module and not about Staff accounts in general.
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
        ]);

        // A crafted tab is refused, not emptied.
        $this->actingAs($staff)
            ->get(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']))
            ->assertForbidden();

        // And the page itself still renders.
        $response = $this->actingAs($staff)->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The tab is not offered to an account that would be refused it: a
        // link to a 403 is not a screen.
        $this->assertFalse(
            str_contains($html, 'tab=anggaran'),
            'The page offers the Anggaran tab to an account without budgeting read.',
        );
        $this->assertStringContainsString('tab=kebutuhan', $html, 'The page lost its own tabs.');
    }

    public function test_a_staff_account_with_read_only_budgeting_sees_the_tab_without_controls(): void
    {
        $event = $this->specEvent();

        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        $response = $this->actingAs($staff)->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The tab renders for a reader of the module.
        $this->assertStringContainsString('Penyewaan Tenda', $html, 'The read-only tab does not show the lines.');
        $this->assertStringContainsString('Rp10.000.000', $html, 'The read-only tab does not show the trailer.');

        // And no control mutates anything.
        $this->assertFalse(str_contains($html, 'Tambah Anggaran'), 'The read-only tab offers the add-budget action.');
        $this->assertFalse(str_contains($html, 'Catat Pengeluaran'), 'The read-only tab offers the record-expense action.');
        $this->assertFalse(str_contains($html, 'Ubah'), 'The read-only tab offers the edit-expense action.');
        $this->assertFalse(str_contains($html, 'Hapus'), 'The read-only tab offers the delete-expense action.');
    }

    public function test_another_events_budget_never_appears_on_the_tab(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        BudgetEvent::factory()->for($other, 'event')->create([
            'nama_anggaran' => 'Dekorasi Pameran',
            'kategori_biaya' => 'Dekorasi',
            'anggaran' => 7_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Penyewaan Tenda', $html, 'The tab lost its own line.');
        $this->assertFalse(
            str_contains($html, 'Dekorasi Pameran'),
            "Another event's line is on this event's tab.",
        );

        // The trailer counts this event's money only.
        $trailer = $this->trailerFor($html);

        $this->assertTrue($trailer !== '', 'The tab has no trailer.');
        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost this event\'s total.');
        $this->assertFalse(
            str_contains($trailer, 'Rp17.000.000'),
            'The trailer counted another event\'s money.',
        );
    }

    /**
     * The specification's worked example — five lines and five expenses
     * (concept/07-budgeting.md:96-113).
     *
     * The figures are pinned literally: the specification's own strings are
     * the acceptance figures of this phase, so the test states them rather
     * than re-deriving them.
     *
     * @return list<array<string, string|int>>
     */
    private function specLines(): array
    {
        return [
            [
                'nama_anggaran' => 'Penyewaan Tenda',
                'kategori_biaya' => 'Penyewaan',
                'anggaran' => 2_000_000,
                'realisasi' => 1_800_000,
                'anggaran_label' => 'Rp2.000.000',
                'realisasi_label' => 'Rp1.800.000',
                'sisa_label' => 'Rp200.000',
                'tanggal' => '2026-11-12',
            ],
            [
                'nama_anggaran' => 'Sound System',
                'kategori_biaya' => 'Teknologi',
                'anggaran' => 1_500_000,
                'realisasi' => 1_400_000,
                'anggaran_label' => 'Rp1.500.000',
                'realisasi_label' => 'Rp1.400.000',
                'sisa_label' => 'Rp100.000',
                'tanggal' => '2026-11-13',
            ],
            [
                'nama_anggaran' => 'Konsumsi',
                'kategori_biaya' => 'Konsumsi',
                'anggaran' => 3_000_000,
                'realisasi' => 2_800_000,
                'anggaran_label' => 'Rp3.000.000',
                'realisasi_label' => 'Rp2.800.000',
                'sisa_label' => 'Rp200.000',
                'tanggal' => '2026-11-14',
            ],
            [
                'nama_anggaran' => 'Dekorasi',
                'kategori_biaya' => 'Dekorasi',
                'anggaran' => 1_000_000,
                'realisasi' => 900_000,
                'anggaran_label' => 'Rp1.000.000',
                'realisasi_label' => 'Rp900.000',
                'sisa_label' => 'Rp100.000',
                'tanggal' => '2026-11-15',
            ],
            [
                'nama_anggaran' => 'Biaya Lain-lain',
                'kategori_biaya' => 'Lain-lain',
                'anggaran' => 2_500_000,
                'realisasi' => 1_600_000,
                'anggaran_label' => 'Rp2.500.000',
                'realisasi_label' => 'Rp1.600.000',
                'sisa_label' => 'Rp900.000',
                'tanggal' => '2026-11-16',
            ],
        ];
    }

    /**
     * The specification's event, with its five lines and five expenses.
     */
    private function specEvent(): Event
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        foreach ($this->specLines() as $line) {
            $budget = BudgetEvent::factory()->for($event, 'event')->create([
                'nama_anggaran' => $line['nama_anggaran'],
                'kategori_biaya' => $line['kategori_biaya'],
                'anggaran' => $line['anggaran'],
                'keterangan' => null,
                'status_budget' => BudgetEventStatus::Disetujui,
            ]);

            Pengeluaran::factory()->for($budget, 'budgetEvent')->create([
                'tanggal_pengeluaran' => $line['tanggal'],
                'jumlah' => $line['realisasi'],
                'keterangan' => 'Pembayaran '.$line['nama_anggaran'],
            ]);
        }

        return $event;
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the tab.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * The Owner — the role that reads the budgeting module and never writes
     * it.
     */
    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    /**
     * A Staff account with the given module toggles.
     *
     * @param  array<string, array<string, bool>>  $toggles
     */
    private function staff(array $toggles): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => $toggles,
        ]);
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
     * The ledger block of one line, or an empty string when no block carries
     * the line's name.
     */
    private function lineFor(string $content, string $name): string
    {
        foreach (explode('<article', $content) as $block) {
            if (str_contains($block, $name)) {
                return $block;
            }
        }

        return '';
    }

    /**
     * The event's trailer: the block between the last line and the status
     * history, which is where the event's own figures live.
     */
    private function trailerFor(string $content): string
    {
        $start = strrpos($content, '</article>');
        $end = strpos($content, 'Riwayat status');

        if ($start === false || $end === false || $end < $start) {
            return '';
        }

        return substr($content, $start, $end - $start);
    }
}
