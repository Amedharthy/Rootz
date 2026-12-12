<?php

namespace Tests\Feature\Demo;

use App\Models\Batch;
use App\Models\DemoAccessLog;
use App\Models\Order;
use App\Support\Demo\DemoDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

class DemoResetTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    private function nameDatabase(string $name): void
    {
        config(['database.connections.'.config('database.default').'.database' => $name]);
    }

    public function test_it_restores_the_seed_data_and_keeps_the_access_log(): void
    {
        $this->seedDemo();
        $this->nameDatabase('rootz_demo');

        DemoAccessLog::create(['ip' => '1.1.1.1', 'path' => '/farm', 'result' => DemoAccessLog::GRANTED]);
        $this->batch('RZ-26-0145')->update(['plant_count' => 5]);
        $this->batch('RZ-26-0144')->delete();
        $this->asGuest()->post('/client/orders', ['items' => [['variety_id' => 1, 'kg' => 2]]]);

        $this->artisan('demo:reset')->assertSuccessful();

        $this->assertSame(8, Batch::count());
        $this->assertSame(120, $this->batch('RZ-26-0145')->plant_count);
        $this->assertSame(6, Order::count());
        $this->assertTrue(DemoAccessLog::where('ip', '1.1.1.1')->exists());
    }

    public function test_it_refuses_a_database_that_is_not_a_demo_one(): void
    {
        $this->seedDemo();
        $this->nameDatabase('rootz_production');
        $this->batch('RZ-26-0145')->update(['plant_count' => 5]);

        $this->artisan('demo:reset')->assertFailed();

        $this->assertSame(5, $this->batch('RZ-26-0145')->plant_count);
    }

    public function test_it_refuses_while_the_demo_is_off(): void
    {
        config(['demo.enabled' => false, 'demo.public_batch_enabled' => false]);
        $this->nameDatabase('rootz_demo');

        $this->artisan('demo:reset')->assertFailed();

        $this->assertSame(0, Batch::count());
    }

    public function test_if_empty_only_seeds_once(): void
    {
        $this->enableDemo();
        $this->nameDatabase('rootz_demo');

        $this->artisan('demo:reset --if-empty')->assertSuccessful();
        $this->assertSame(8, Batch::count());

        $this->batch('RZ-26-0145')->update(['plant_count' => 5]);
        $this->artisan('demo:reset --if-empty')->assertSuccessful();
        $this->assertSame(5, $this->batch('RZ-26-0145')->plant_count);
    }

    public function test_seeded_batches_sit_on_the_days_the_plan_gives_them(): void
    {
        // Just after midnight in Muscat, when it is still yesterday in UTC.
        $this->travelTo('2026-12-12 20:05:00');
        $this->seedDemo();

        $days = Batch::with('harvest')->orderBy('code')->get()->mapWithKeys(fn (Batch $batch) => [$batch->code => $batch->day()]);

        $this->assertSame([
            'RZ-26-0134' => 45, 'RZ-26-0136' => 45, 'RZ-26-0138' => 43, 'RZ-26-0141' => 27,
            'RZ-26-0142' => 22, 'RZ-26-0143' => 15, 'RZ-26-0144' => 9, 'RZ-26-0145' => 2,
        ], $days->all());
    }

    public function test_the_day_counter_moves_at_midnight_in_muscat(): void
    {
        $this->travelTo('2026-12-13 10:00:00');
        $this->seedDemo();

        $this->travelTo('2026-12-13 19:59:00');
        $this->assertSame(22, $this->batch('RZ-26-0142')->day());

        $this->travelTo('2026-12-13 20:01:00');
        $this->assertSame(23, $this->batch('RZ-26-0142')->day());
    }

    public function test_the_water_alert_is_true_at_any_hour(): void
    {
        foreach (['2026-12-12 20:05:00', '2026-12-13 05:00:00', '2026-12-13 19:55:00'] as $moment) {
            $this->travelTo($moment);
            $this->enableDemo();
            DemoDatabase::reset();

            $zones = collect($this->props($this->asGuest()->get('/farm'))['zones'])->keyBy('name');

            $this->assertSame(22.6, round($zones['Channel B']['latest']['water_temp'], 1), $moment);

            foreach ($zones as $name => $zone) {
                foreach (['ec' => [1.4, 2.0], 'ph' => [5.8, 6.3], 'air_temp' => [20, 24], 'humidity' => [55, 70]] as $metric => [$min, $max]) {
                    foreach ($zone['week']['values'][$metric] as $value) {
                        $this->assertGreaterThanOrEqual($min, $value, "{$name} {$metric}");
                        $this->assertLessThanOrEqual($max, $value, "{$name} {$metric}");
                    }
                }
            }
        }
    }
}
