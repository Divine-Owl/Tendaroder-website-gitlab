<?php

namespace Database\Factories;

use App\Enums\EventVendorStatus;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventVendor>
 */
class EventVendorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A pending relation whose need belongs to its own event: the row the
     * application itself creates. A need of a different event is a row no
     * screen ever produces, so a test starting from it would prove nothing —
     * the need is therefore derived from the event the factory made.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            // The factory has already resolved `event_id` to a stored id by the
            // time this closure runs, so the need is created under that event.
            'kebutuhan_event_id' => fn (array $attributes): int => KebutuhanEvent::factory()
                ->create(['event_id' => $attributes['event_id']])->id,
            'vendor_id' => Vendor::factory(),
            'status_vendor' => EventVendorStatus::MenungguPersetujuan,
            'alasan_penolakan' => null,
        ];
    }
}
