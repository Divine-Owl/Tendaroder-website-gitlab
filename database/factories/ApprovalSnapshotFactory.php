<?php

namespace Database\Factories;

use App\Enums\EventVendorStatus;
use App\Models\ApprovalSnapshot;
use App\Models\EventVendor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalSnapshot>
 */
class ApprovalSnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The frozen payload is deliberately tiny and self-describing, not a copy
     * of the real one: a factory row is a schema fixture, and a test that
     * asserts the real payload must build it through the route.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_type' => 'event_vendor',
            'entity_id' => EventVendor::factory(),
            'data_frozen' => [
                'id_event_vendor' => 1,
                'status_vendor' => EventVendorStatus::Disetujui->value,
            ],
            'approved_at' => now(),
            'approved_by' => User::factory(),
        ];
    }
}
