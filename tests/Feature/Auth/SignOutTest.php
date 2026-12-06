<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The sign-out every internal page carries.
 *
 * Each dashboard is its own document — there is no shared layout to hang the
 * control on — so the control is asserted page by page: a role that lands on a
 * screen with no way out is stuck until the session expires.
 */
class SignOutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_role_dashboard_offers_a_sign_out(): void
    {
        $screens = [
            'owner' => '/owner',
            'manager' => '/dashboard',
            'client' => '/client',
            'web manager' => '/admin',
        ];

        foreach ($screens as $label => $path) {
            $role = match ($label) {
                'owner' => Role::Owner,
                'manager' => Role::Manager,
                'client' => Role::Client,
                default => Role::WebManager,
            };

            $html = (string) $this->actingAs(User::factory()->create(['peran' => $role]))
                ->get($path)
                ->assertOk()
                ->getContent();

            $this->assertMatchesRegularExpression(
                '/<form[^>]*action="[^"]*\/logout"[^>]*>/s',
                $html,
                "The {$label} dashboard offers no sign-out.",
            );

            // The route is a POST guard: a form without its token would 419.
            $this->assertStringContainsString('name="_token"', $html, "The {$label} sign-out carries no CSRF token.");
        }
    }

    #[Test]
    public function an_inner_page_carries_the_same_sign_out(): void
    {
        // A Manager holds the operational read the events index needs; a Staff
        // account without the module grant answers 403 by design.
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $html = (string) $this->actingAs($manager)->get(route('events.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form[^>]*action="[^"]*\/logout"[^>]*>/s', $html);
    }

    #[Test]
    public function the_sign_out_ends_the_session(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
