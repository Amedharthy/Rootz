<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The admin panel must be unreachable in production, where the
 * `features.admin_panel` flag is off.
 *
 * These assert 404 rather than 403 on purpose: a 403 would confirm to a prober
 * that the route exists. See config/features.php.
 */
class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function adminRoutes(): array
    {
        return [
            'dashboard' => ['get', '/dashboard'],
            'login' => ['get', '/login'],
            'register' => ['get', '/register'],
            'forgot password' => ['get', '/forgot-password'],
            'settings redirect' => ['get', '/settings'],
            'profile settings' => ['get', '/settings/profile'],
            'password settings' => ['get', '/settings/password'],
            'appearance settings' => ['get', '/settings/appearance'],
            'login submission' => ['post', '/login'],
            'register submission' => ['post', '/register'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_admin_routes_are_not_found_when_the_panel_is_disabled(string $method, string $uri): void
    {
        config(['features.admin_panel' => false]);

        $this->{$method}($uri)->assertNotFound();
    }

    #[DataProvider('adminRoutes')]
    public function test_admin_routes_exist_when_the_panel_is_enabled(string $method, string $uri): void
    {
        config(['features.admin_panel' => true]);

        // Anything but a 404 proves the flag, not the route table, is what
        // hides them -- redirects and validation errors are all acceptable.
        $this->assertNotSame(404, $this->{$method}($uri)->status());
    }

    public function test_an_authenticated_user_still_cannot_reach_the_dashboard_when_disabled(): void
    {
        config(['features.admin_panel' => false]);

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertNotFound();
    }

    public function test_admin_route_names_are_not_published_to_the_landing_page(): void
    {
        // Ziggy's @routes directive serialises named routes into every page.
        // Blocking the URLs but still listing them in the public HTML would
        // hand a prober the map of what to try, so the root Blade view drops
        // the payload entirely while the panel is off.
        config(['features.admin_panel' => false]);

        $html = $this->get('/')->assertOk()->getContent();

        foreach (['dashboard', 'login', 'register', 'password.reset'] as $name) {
            $this->assertStringNotContainsString(
                '"'.$name.'"',
                $html,
                "The route name [{$name}] leaked into the public landing page."
            );
        }
    }

    public function test_logout_is_unreachable_when_the_panel_is_disabled(): void
    {
        config(['features.admin_panel' => false]);

        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertNotFound();
    }
}
