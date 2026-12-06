<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EssentialAccountsSeeder extends Seeder
{
    /**
     * Seed only the real business accounts (Owner, Manager, Dev).
     */
    public function run(): void
    {
        (new DemoOperationalSeeder())->seedUsers();
        $this->command?->info('Essential accounts seeded.');
    }
}
