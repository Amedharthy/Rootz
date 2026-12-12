<?php

namespace Tests\Feature\Demo;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Client;
use App\Models\SeedVariety;
use App\Models\Variety;
use App\Models\Zone;
use App\Support\Demo\FarmClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

class BatchManagementTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
        $this->asGuest();
    }

    private function zone(string $name): Zone
    {
        return Zone::where('name', $name)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'variety_id' => Variety::value('id'),
            'seed_variety_id' => SeedVariety::value('id'),
            'seed_lot' => 'LOT-1',
            'zone_id' => $this->zone('Nursery')->id,
            'sown_at' => FarmClock::now()->format('Y-m-d\TH:i'),
            'plant_count' => 100,
            'notes' => null,
            'allocations' => [['client_id' => Client::value('id'), 'percent' => 75]],
            ...$overrides,
        ];
    }

    /** @return array<string, mixed> */
    private function edit(Batch $batch, array $overrides = []): array
    {
        return [
            'seed_lot' => $batch->seed_lot,
            'plant_count' => $batch->plant_count,
            'notes' => $batch->notes,
            'allocations' => $batch->allocations->map->only(['client_id', 'percent'])->all(),
            ...$overrides,
        ];
    }

    public function test_a_new_batch_gets_the_next_id_whatever_the_form_says(): void
    {
        $year = FarmClock::now()->format('y');
        $next = $year === '26' ? 'RZ-26-0146' : "RZ-{$year}-0001";

        $this->post('/farm/batches', $this->form(['code' => 'RZ-26-9999']))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/farm/batches/{$next}");

        $batch = $this->batch($next);
        $this->assertSame(BatchStatus::Seeded, $batch->status);
        $this->assertSame(0, $batch->day());
        $this->assertSame(25, $batch->bufferPercent());
        $this->assertSame(1, $batch->events()->count());
        $this->assertSame(45, FarmClock::daysBetween($batch->sown_at, $batch->expectedHarvestAt()));
    }

    public function test_numbering_restarts_with_the_muscat_year(): void
    {
        // Still 31 December in UTC, already 2027 at the farm.
        $this->travelTo('2026-12-31 20:30:00');

        $this->post('/farm/batches', $this->form())->assertRedirect('/farm/batches/RZ-27-0001');
        $this->post('/farm/batches', $this->form())->assertRedirect('/farm/batches/RZ-27-0002');
    }

    public function test_a_failed_create_does_not_burn_a_number(): void
    {
        $this->travelTo('2027-03-01 08:00:00');

        $this->post('/farm/batches', $this->form(['plant_count' => 5000]))->assertSessionHasErrors('plant_count');
        $this->post('/farm/batches', $this->form())->assertRedirect('/farm/batches/RZ-27-0001');
    }

    public function test_a_batch_cannot_exceed_the_free_space(): void
    {
        $this->assertSame(360, $this->zone('Nursery')->freeCapacity());
        $this->assertSame(140, $this->zone('Channel A')->freeCapacity());
        $this->assertSame(120, $this->zone('Channel B')->freeCapacity());

        $this->post('/farm/batches', $this->form(['plant_count' => 361]))
            ->assertSessionHasErrors(['plant_count' => 'Nursery has room for 360 plants, not 361.']);

        $this->post('/farm/batches', $this->form(['plant_count' => 360]))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->zone('Nursery')->freeCapacity());
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalidFields(): array
    {
        return [
            'no plants' => ['plant_count', 0],
            'fractional plants' => ['plant_count', 1.5],
            'no seed lot' => ['seed_lot', ''],
            'unknown variety' => ['variety_id', 999999],
            'unknown zone' => ['zone_id', 999999],
            'future sowing' => ['sown_at', '2099-01-01T08:00'],
            'ancient sowing' => ['sown_at', '2020-01-01T08:00'],
            'garbage sowing date' => ['sown_at', 'yesterday'],
            'missing allocation' => ['allocations', null],
            'allocation is text' => ['allocations', 'everything'],
            'allocation rows are text' => ['allocations', ['everything']],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_bad_input_is_refused(string $field, mixed $value): void
    {
        $this->post('/farm/batches', $this->form([$field => $value]))->assertSessionHasErrors();
        $this->assertSame(8, Batch::count());
    }

    public function test_client_shares_cannot_pass_100_percent(): void
    {
        $clients = Client::pluck('id');
        $split = fn (int $a, int $b) => [['client_id' => $clients[0], 'percent' => $a], ['client_id' => $clients[1], 'percent' => $b]];

        $this->post('/farm/batches', $this->form(['allocations' => $split(60, 41)]))->assertSessionHasErrors('allocations');
        $this->post('/farm/batches', $this->form(['allocations' => $split(60, 40)]))->assertSessionHasNoErrors();

        $this->assertSame(0, Batch::latest('id')->first()->bufferPercent());
    }

    public function test_a_batch_can_live_its_whole_life(): void
    {
        $this->post('/farm/batches', $this->form());
        $code = Batch::latest('id')->value('code');
        $advance = fn (array $data) => $this->post("/farm/batches/{$code}/advance", $data);

        $this->travel(3)->days();
        $advance(['to' => 'nursery'])->assertSessionHasNoErrors();

        $advance(['to' => 'transplanted'])->assertSessionHasErrors('zone_id');
        $advance(['to' => 'transplanted', 'zone_id' => $this->zone('Nursery')->id])->assertSessionHasErrors('zone_id');

        $this->travel(11)->days();
        $advance(['to' => 'transplanted', 'zone_id' => $this->zone('Channel A')->id])->assertSessionHasNoErrors();
        $this->assertSame(40, $this->zone('Channel A')->freeCapacity());
        $this->assertSame(360, $this->zone('Nursery')->freeCapacity());

        $placements = $this->batch($code)->placements;
        $this->assertCount(2, $placements);
        $this->assertEquals($placements[0]->to_at, $placements[1]->from_at);

        $advance(['to' => 'growing'])->assertSessionHasNoErrors();
        $advance(['to' => 'ready'])->assertSessionHasNoErrors();

        $advance(['to' => 'harvested'])->assertSessionHasErrors(['total_weight_kg', 'grade', 'reject_count']);
        $advance(['to' => 'harvested', 'total_weight_kg' => 20, 'grade' => 'A', 'reject_count' => 101])->assertSessionHasErrors('reject_count');

        $this->travel(20)->days();
        $advance(['to' => 'harvested', 'total_weight_kg' => '21.85', 'grade' => 'A', 'reject_count' => 5])->assertSessionHasNoErrors();

        $batch = $this->batch($code);
        $this->assertSame(21850, $batch->harvest->total_weight_g);
        $this->assertSame(230, $batch->harvest->avg_head_weight_g);
        $this->assertSame(140, $this->zone('Channel A')->freeCapacity());
        $this->assertSame(0, $batch->placements()->whereNull('to_at')->count());

        $this->travel(30)->days();
        $this->assertSame(34, $this->batch($code)->day(), 'The counter stops at harvest.');

        $advance(['to' => 'delivered'])->assertSessionHasNoErrors();
        $this->assertNull($this->batch($code)->status->next());
        $this->assertStringStartsWith('Delivered to ', $this->batch($code)->events()->latest('id')->value('description'));
        $this->assertSame(7, $this->batch($code)->events()->count());
        $this->get("/farm/batches/{$code}")->assertOk();
        $this->get("/batch/{$code}")->assertOk();
    }

    public function test_stages_cannot_be_skipped_repeated_or_reversed(): void
    {
        foreach (['transplanted', 'growing', 'harvested', 'delivered', 'seeded'] as $stage) {
            $this->post('/farm/batches/RZ-26-0145/advance', [
                'to' => $stage, 'zone_id' => $this->zone('Channel A')->id, 'total_weight_kg' => 1, 'grade' => 'A', 'reject_count' => 0,
            ])->assertSessionHasErrors('status');
        }

        $this->post('/farm/batches/RZ-26-0145/advance', ['to' => 'nursery'])->assertSessionHasNoErrors();
        $this->post('/farm/batches/RZ-26-0145/advance', ['to' => 'nursery'])->assertSessionHasErrors('status');
        $this->post('/farm/batches/RZ-26-0145/advance', ['to' => 'nonsense'])->assertSessionHasErrors('to');
    }

    public function test_transplanting_into_a_full_channel_is_refused(): void
    {
        $this->batch('RZ-26-0144')->update(['plant_count' => 121]);

        $this->post('/farm/batches/RZ-26-0144/advance', ['to' => 'transplanted', 'zone_id' => $this->zone('Channel B')->id])
            ->assertSessionHasErrors('zone_id');

        $this->assertSame(BatchStatus::Nursery, $this->batch('RZ-26-0144')->status);
        $this->assertCount(1, $this->batch('RZ-26-0144')->placements);
    }

    public function test_editing_respects_capacity_and_ignores_the_batchs_own_plants(): void
    {
        $batch = $this->batch('RZ-26-0144');

        $this->put('/farm/batches/RZ-26-0144', $this->edit($batch, ['plant_count' => 481]))->assertSessionHasErrors('plant_count');
        $this->put('/farm/batches/RZ-26-0144', $this->edit($batch, ['plant_count' => 480, 'notes' => 'Moved up']))->assertSessionHasNoErrors();

        $this->assertSame(480, $batch->refresh()->plant_count);
        $this->assertSame('Moved up', $batch->notes);
    }

    public function test_the_sowing_date_is_fixed_after_transplanting(): void
    {
        $date = FarmClock::now()->subDays(5)->format('Y-m-d\TH:i');

        $this->put('/farm/batches/RZ-26-0145', $this->edit($this->batch('RZ-26-0145'), ['sown_at' => $date]))->assertSessionHasNoErrors();
        $this->assertSame(5, $this->batch('RZ-26-0145')->day());
        $this->assertEquals($this->batch('RZ-26-0145')->sown_at, $this->batch('RZ-26-0145')->placements->first()->from_at);

        $this->put('/farm/batches/RZ-26-0143', $this->edit($this->batch('RZ-26-0143'), ['sown_at' => $date]))->assertSessionHasErrors('sown_at');
        $this->assertSame(15, $this->batch('RZ-26-0143')->day());
    }

    public function test_the_printed_batch_is_read_only(): void
    {
        $this->post('/farm/batches/RZ-26-0142/advance', ['to' => 'ready'])->assertSessionHasErrors('status');
        $this->put('/farm/batches/RZ-26-0142', $this->edit($this->batch('RZ-26-0142'), ['plant_count' => 1]))->assertSessionHasErrors('batch');
        $this->get('/farm/batches/RZ-26-0142/edit')->assertRedirect('/farm/batches/RZ-26-0142');

        $this->assertSame(140, $this->batch('RZ-26-0142')->plant_count);
        $this->assertSame(BatchStatus::Growing, $this->batch('RZ-26-0142')->status);
    }

    public function test_harvested_batches_cannot_be_edited(): void
    {
        $this->put('/farm/batches/RZ-26-0136', $this->edit($this->batch('RZ-26-0136')))->assertSessionHasErrors('batch');
    }

    public function test_the_list_filters_by_status(): void
    {
        $codes = fn (string $query) => array_column($this->props($this->get('/farm/batches'.$query))['batches'], 'code');

        $this->assertCount(8, $codes(''));
        $this->assertSame(['RZ-26-0142', 'RZ-26-0141'], $codes('?status=growing'));
        $this->assertCount(8, $codes('?status=nonsense'));
    }

    public function test_the_alert_can_be_acknowledged(): void
    {
        $alert = $this->props($this->get('/farm'))['alert'];
        $this->assertSame(['Channel B', 'RZ-26-0141', '22.6 °C', '18–21 °C', null], [$alert['zone'], $alert['batch'], $alert['value'], $alert['optimal'], $alert['acknowledgedAt']]);

        $this->post("/farm/alerts/{$alert['id']}/acknowledge")->assertRedirect();

        $this->assertNotNull($this->props($this->get('/farm'))['alert']['acknowledgedAt']);
        $this->post('/farm/alerts/999999/acknowledge')->assertRedirect();
    }

    public function test_the_qr_code_is_an_svg_of_the_public_address(): void
    {
        $response = $this->get('http://preview.example/farm/batches/RZ-26-0142/qr.svg?download=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="RZ-26-0142-qr.svg"');

        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertSame('https://rootz.om/batch/RZ-26-0142', $this->props($this->get('http://preview.example/farm/batches/RZ-26-0142'))['batch']['publicUrl']);
    }
}
