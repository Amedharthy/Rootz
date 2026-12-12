<?php

namespace Tests\Feature\Demo;

use App\Models\DemoAccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

class DemoAccessTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    /** @return array<string, array{string}> */
    public static function privatePaths(): array
    {
        return [
            'overview' => ['/farm'],
            'batches' => ['/farm/batches'],
            'create' => ['/farm/batches/create'],
            'detail' => ['/farm/batches/RZ-26-0142'],
            'edit' => ['/farm/batches/RZ-26-0145/edit'],
            'qr' => ['/farm/batches/RZ-26-0142/qr.svg'],
            'preview' => ['/farm/ai'],
            'portal' => ['/client'],
        ];
    }

    #[DataProvider('privatePaths')]
    public function test_it_asks_for_a_login(string $path): void
    {
        $this->get($path)
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="Rootz demo", charset="UTF-8"')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    #[DataProvider('privatePaths')]
    public function test_the_shared_login_opens_every_page(string $path): void
    {
        $response = $this->asGuest()->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    #[DataProvider('privatePaths')]
    public function test_it_does_not_exist_while_switched_off(string $path): void
    {
        config(['demo.enabled' => false]);

        $this->asGuest()->get($path)->assertNotFound();
    }

    public function test_writes_need_the_login_too(): void
    {
        foreach (['/farm/batches', '/farm/batches/RZ-26-0145/advance', '/farm/alerts/1/acknowledge', '/client/orders'] as $path) {
            $this->post($path)->assertUnauthorized();
        }
    }

    public function test_it_fails_closed_without_configured_credentials(): void
    {
        config(['demo.password' => '']);
        $this->asGuest(password: '')->get('/farm')->assertNotFound();

        config(['demo.password' => 'correct-horse-battery', 'demo.username' => null]);
        $this->asGuest(username: '')->get('/farm')->assertNotFound();
    }

    public function test_it_expires(): void
    {
        config(['demo.expires_at' => '2026-12-20']);

        // The date is inclusive, and read in Muscat (UTC+4).
        $this->travelTo('2026-12-20 19:59:00');
        $this->asGuest()->get('/client')->assertOk();

        $this->travelTo('2026-12-20 20:01:00');
        $this->asGuest()->get('/client')->assertNotFound();
    }

    public function test_an_unreadable_expiry_date_closes_the_demo(): void
    {
        config(['demo.expires_at' => 'next blursday']);

        $this->asGuest()->get('/farm')->assertNotFound();
    }

    public function test_an_unauthenticated_visitor_cannot_tell_which_batches_exist(): void
    {
        $this->get('/farm/batches/RZ-26-0142')->assertUnauthorized();
        $this->get('/farm/batches/RZ-26-9999')->assertUnauthorized();
    }

    public function test_wrong_credentials_are_refused_and_logged(): void
    {
        $this->asGuest(password: 'wrong')->get('/farm')->assertUnauthorized();
        $this->asGuest(username: 'admin')->get('/farm')->assertUnauthorized();

        $this->assertSame(2, DemoAccessLog::where('result', DemoAccessLog::DENIED)->count());
    }

    public function test_the_browsers_first_request_is_not_a_failed_login(): void
    {
        foreach (range(1, 12) as $ignored) {
            $this->get('/farm')->assertUnauthorized();
        }

        $this->assertSame(0, DemoAccessLog::count());
    }

    public function test_ten_failures_lock_the_address_out(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->asGuest(password: 'wrong')->get('/farm')->assertUnauthorized();
        }

        $this->asGuest()->get('/farm')->assertTooManyRequests()->assertHeader('Retry-After');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->asGuest()->get('/farm')->assertOk();

        $this->travel(11)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->asGuest()->get('/farm')->assertOk();
    }

    public function test_visits_are_logged_once_per_device_every_half_hour(): void
    {
        $this->asGuest()->get('/farm');
        $this->asGuest()->get('/client');
        $this->assertSame(1, DemoAccessLog::count());

        $this->asGuest()->withHeader('User-Agent', 'Another phone')->get('/farm');
        $this->assertSame(2, DemoAccessLog::count());

        $this->travel(31)->minutes();
        $this->asGuest()->withHeader('User-Agent', 'Another phone')->get('/farm');
        $this->assertSame(3, DemoAccessLog::count());
    }

    public function test_the_log_shows_the_visitor_and_not_the_proxy(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.7'])
            ->withHeader('X-Forwarded-For', '198.51.100.23')
            ->asGuest()->get('/farm')->assertOk();

        $this->assertSame('198.51.100.23', DemoAccessLog::sole()->ip);
        $this->artisan('demo:access-log')->expectsOutputToContain('198.51.100.23')->assertSuccessful();
    }

    public function test_old_log_entries_are_pruned(): void
    {
        $entry = ['ip' => '1.1.1.1', 'path' => '/farm', 'result' => DemoAccessLog::GRANTED];
        DemoAccessLog::create([...$entry, 'created_at' => now()->subDays(91)]);
        DemoAccessLog::create([...$entry, 'created_at' => now()->subDays(89)]);

        $this->artisan('model:prune', ['--model' => [DemoAccessLog::class]])->assertSuccessful();

        $this->assertSame(1, DemoAccessLog::count());
    }
}
