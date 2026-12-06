<?php

namespace Tests\Feature\Event;

use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\KebutuhanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventDomainTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The five statuses the specification names, with their database values
     * and their display label (concept/09-data-model.md, Event;
     * concept/05-event-management.md, the status workflow).
     *
     * @return array<string, array{string, string, string}>
     */
    public static function statusVocabulary(): array
    {
        return [
            'Direncanakan' => ['Direncanakan', 'Direncanakan', 'Direncanakan'],
            'DalamPersiapan' => ['DalamPersiapan', 'Dalam Persiapan', 'Dalam Persiapan'],
            'Berlangsung' => ['Berlangsung', 'Berlangsung', 'Berlangsung'],
            'Selesai' => ['Selesai', 'Selesai', 'Selesai'],
            'Ditolak' => ['Ditolak', 'Ditolak', 'Ditolak'],
        ];
    }

    /**
     * Every state and the successors the workflow allows from it.
     *
     * @return array<string, array{EventStatus, list<EventStatus>}>
     */
    public static function legalSuccessors(): array
    {
        return [
            'Direncanakan' => [EventStatus::Direncanakan, [EventStatus::DalamPersiapan, EventStatus::Ditolak]],
            'DalamPersiapan' => [EventStatus::DalamPersiapan, [EventStatus::Berlangsung, EventStatus::Ditolak]],
            'Berlangsung' => [EventStatus::Berlangsung, [EventStatus::Selesai]],
            'Selesai' => [EventStatus::Selesai, []],
            'Ditolak' => [EventStatus::Ditolak, []],
        ];
    }

    #[DataProvider('statusVocabulary')]
    public function test_the_status_enum_has_exactly_the_five_specified_values(
        string $case,
        string $databaseValue,
        string $label,
    ): void {
        // The whole vocabulary, not a count or a subset: an added, lost or
        // renamed case must fail here, because these words are what is stored.
        $this->assertSame(
            ['Direncanakan', 'Dalam Persiapan', 'Berlangsung', 'Selesai', 'Ditolak'],
            array_map(static fn (EventStatus $status): string => $status->value, EventStatus::cases()),
        );

        $status = EventStatus::from($databaseValue);

        $this->assertSame($case, $status->name);
        $this->assertSame($databaseValue, $status->value);
        $this->assertSame($label, $status->label()['id']);
    }

    public function test_the_status_chip_tone_lives_on_the_enum(): void
    {
        // The visual direction's two toned statuses, plus the three that
        // carry no tone at all. Both event screens read this one rule.
        $this->assertSame('text-rust', EventStatus::Ditolak->tone());
        $this->assertSame('text-forest', EventStatus::Selesai->tone());

        foreach ([EventStatus::Direncanakan, EventStatus::DalamPersiapan, EventStatus::Berlangsung] as $status) {
            $this->assertNull($status->tone(), "The {$status->name} chip carries a tone it should not.");
        }
    }

    #[DataProvider('legalSuccessors')]
    public function test_the_status_transitions_follow_the_specified_order(EventStatus $status, array $expected): void
    {
        // Pinned state by state over all five, so a single edited transition
        // fails instead of hiding behind the other four.
        $this->assertSame($expected, $status->nextStates());
    }

    public function test_a_rejected_status_is_unreachable_once_the_event_is_ongoing(): void
    {
        $this->assertNotContains(EventStatus::Ditolak, EventStatus::Berlangsung->nextStates());
        $this->assertNotContains(EventStatus::Ditolak, EventStatus::Selesai->nextStates());

        // Before the event is ongoing, a rejection is still legal.
        $this->assertContains(EventStatus::Ditolak, EventStatus::DalamPersiapan->nextStates());
    }

    public function test_an_event_can_be_created_with_its_relationships(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $event = Event::factory()->for($client, 'client')->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-14',
            'lokasi' => 'Bandung',
            'status_event' => EventStatus::Direncanakan,
        ]);

        $this->assertTrue($event->exists);
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);
        $this->assertSame('2026-11-14', $event->tanggal_event->toDateString());

        $this->assertTrue($event->client->is($client));

        $needs = KebutuhanEvent::factory()->count(2)->for($event)->create();

        // Both directions resolve, and `needs()` returns this event's rows only.
        $this->assertSame(
            $needs->pluck('id')->sort()->values()->all(),
            $event->needs()->orderBy('id')->pluck('id')->all(),
        );
        $this->assertTrue($needs->first()->event->is($event));
    }

    public function test_a_need_knows_its_total(): void
    {
        $need = KebutuhanEvent::factory()->create(['jumlah' => 10, 'harga' => 850_000]);

        $this->assertSame(8_500_000, $need->total());

        // A need without values totals zero instead of raising a TypeError.
        $this->assertSame(0, (new KebutuhanEvent)->total());
    }

    public function test_a_need_with_a_non_numeric_value_totals_zero(): void
    {
        // The integer cast normally normalises a malformed value before
        // total() sees it, so the attributes are read as strings here to reach
        // the guard's non-numeric branch. A naive cast would read "12abc" as
        // 12 and total 1.200, so this fails if the guard is dropped.
        $need = (new KebutuhanEvent)->mergeCasts(['jumlah' => 'string', 'harga' => 'string']);
        $need->forceFill(['jumlah' => '12abc', 'harga' => 100]);

        $this->assertSame(0, $need->total());
    }

    public function test_a_soft_deleted_event_disappears_without_losing_its_row(): void
    {
        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->for($event)->create();

        $event->delete();

        $this->assertNull(Event::find($event->id));
        $this->assertSame(0, Event::query()->count());

        $trashed = Event::withTrashed()->find($event->id);

        $this->assertNotNull($trashed);
        $this->assertTrue($trashed->trashed());
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        // The need is not swept away with its event: its row and its link
        // survive the event's soft delete.
        $this->assertDatabaseHas('kebutuhan_events', ['id' => $need->id, 'event_id' => $event->id]);
        $this->assertNotNull(KebutuhanEvent::find($need->id));
    }
}
