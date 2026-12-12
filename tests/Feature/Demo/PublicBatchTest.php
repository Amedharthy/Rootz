<?php

namespace Tests\Feature\Demo;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

class PublicBatchTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    public function test_anyone_can_open_it_and_it_is_not_indexed(): void
    {
        $response = $this->get('/batch/RZ-26-0142')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $batch = $this->props($response)['batch'];

        $this->assertSame(['RZ-26-0142', 'Lollo Bionda', 'Pilot Farm', 'Growing', 22], [$batch['code'], $batch['variety'], $batch['farm'], $batch['stage'], $batch['day']]);
        $this->assertSame(['EC', 'pH', 'Air temp', 'Water temp', 'Humidity'], array_column($batch['conditions'], 'label'));
    }

    public function test_it_reveals_nothing_private(): void
    {
        $this->batch('RZ-26-0142')->update(['notes' => 'PRIVATE-NOTE', 'seed_lot' => 'PRIVATE-LOT']);

        $response = $this->get('/batch/RZ-26-0142');
        $html = html_entity_decode($response->getContent());

        foreach ([...Client::pluck('name'), 'PRIVATE-NOTE', 'PRIVATE-LOT', 'allocation', 'Operator', 'Chiller', 'Nanedi', 'Limambo'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }

        // Fails when a field is added, so that adding one is a decision.
        $this->assertSame(
            ['code', 'variety', 'farm', 'stage', 'day', 'cycleDays', 'sown', 'sownRelative', 'harvest', 'harvestRelative', 'isHarvested', 'conditions'],
            array_keys($this->props($response)['batch']),
        );
    }

    public function test_unknown_and_malformed_codes_are_not_found(): void
    {
        foreach (['RZ-26-9999', 'RZ-26-1', 'nonsense', 'RZ-26-0142%27', '1'] as $code) {
            $this->get("/batch/{$code}")->assertNotFound();
        }
    }

    public function test_it_has_its_own_switch(): void
    {
        config(['demo.enabled' => false]);
        $this->get('/batch/RZ-26-0142')->assertOk();

        config(['demo.enabled' => true, 'demo.public_batch_enabled' => false]);
        $this->get('/batch/RZ-26-0142')->assertNotFound();
    }
}
