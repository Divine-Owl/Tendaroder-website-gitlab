<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_shortcuts_send_guests_to_sign_in(): void
    {
        foreach (['/staff.php', '/manager.php', '/owner.php'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_staff_shortcut_lands_signed_in_staff_on_the_dashboard(): void
    {
        $user = User::factory()->create(['peran' => Role::Staff]);

        $this->actingAs($user)->get('/staff.php')->assertRedirect('/dashboard');
    }

    public function test_manager_shortcut_lands_signed_in_manager_on_the_dashboard(): void
    {
        $user = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($user)->get('/manager.php')->assertRedirect('/dashboard');
    }

    public function test_owner_shortcut_lands_signed_in_owner_on_the_owner_dashboard(): void
    {
        $user = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($user)->get('/owner.php')->assertRedirect('/owner');
    }

    public function test_shortcuts_land_clients_on_the_client_dashboard(): void
    {
        $user = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($user)->get('/staff.php')->assertRedirect('/client');
    }
}
