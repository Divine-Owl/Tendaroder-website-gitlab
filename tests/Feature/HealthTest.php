<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_reports_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_application_reaches_the_database(): void
    {
        $this->assertNotNull(DB::connection()->getPdo());
    }
}
