<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\Client;
use App\Models\Farm;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\SeedVariety;
use App\Models\SensorReading;
use App\Models\Variety;
use App\Models\Zone;
use App\Support\Demo\DeliverySchedule;
use App\Support\Demo\FarmClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Fictional data for the event demo, anchored to today so it never looks stale.
 *
 * Every name here is invented. Uses neither Faker nor factories: both are dev
 * dependencies and do not exist in the production image.
 */
class DemoSeeder extends Seeder
{
    private const HISTORY_DAYS = 55;

    /** Readings are written ahead of time; queries only ever read up to now. */
    private const HOURS_AHEAD = 48;

    /** Nursery to channel, in days after sowing. */
    private const TRANSPLANT_DAY = 14;

    private CarbonImmutable $today;

    /** @var array<string, Zone> */
    private array $zones = [];

    /** @var array<string, Variety> */
    private array $varieties = [];

    /** @var array<string, SeedVariety> */
    private array $seedVarieties = [];

    /** @var array<string, Client> */
    private array $clients = [];

    public function run(): void
    {
        $this->today = FarmClock::today();

        $this->seedReferenceData();
        $this->seedReadings();
        $this->seedBatches();
        $this->seedAlert();
        $this->seedOrders();
    }

    private function seedReferenceData(): void
    {
        $farm = Farm::create(['name' => 'Pilot Farm']);

        // TODO: placeholder capacities, pending the real figures.
        foreach ([
            ['Channel A', Zone::CHANNEL, 400],
            ['Channel B', Zone::CHANNEL, 400],
            ['Nursery', Zone::NURSERY, 600],
        ] as [$name, $kind, $capacity]) {
            $this->zones[$name] = $farm->zones()->create(compact('name', 'kind', 'capacity'));
        }

        foreach (['Lollo Bionda' => 3000, 'Lollo Rosso' => 2900] as $name => $price) {
            $this->varieties[$name] = Variety::create(['name' => $name, 'price_baisa_per_kg' => $price]);
        }

        foreach (['Limambo RZ', 'Nanedi RZ'] as $name) {
            $this->seedVarieties[$name] = SeedVariety::create(['name' => $name]);
        }

        foreach (['Hotel Kitchen A' => 'HK-101', 'Café B' => 'CB-102', 'Burger Kitchen C' => 'BK-103', 'Bistro D' => 'BD-104'] as $name => $code) {
            $this->clients[$name] = Client::create(['name' => $name, 'account_code' => $code, 'is_contracted' => true]);
        }
    }

    private function seedReadings(): void
    {
        $firstHour = $this->today->subDays(self::HISTORY_DAYS);
        $lastHour = FarmClock::now()->startOfHour()->addHours(self::HOURS_AHEAD);

        foreach (array_values($this->zones) as $index => $zone) {
            // A fixed seed, so every reset draws the same curves.
            $random = new Randomizer(new Mt19937(142 + $index));
            $noise = fn (float $size): float => ($random->getInt(0, 20000) / 10000 - 1) * $size;

            $rows = [];
            $ec = 1.75;
            $ph = 6.02;

            for ($at = $firstHour; $at <= $lastHour; $at = $at->addHour()) {
                // Warmest around 15:00, coolest around 03:00.
                $daylight = sin(($at->hour - 9) / 24 * 2 * M_PI);

                // Plants draw EC down and push pH up until the next dose.
                $ec -= 0.008 + abs($noise(0.006));
                $ph += 0.006 + abs($noise(0.004));
                $ec = $ec < 1.56 ? 1.84 + $noise(0.03) : $ec;
                $ph = $ph > 6.2 ? 5.93 + $noise(0.02) : $ph;

                $rows[] = [
                    'zone_id' => $zone->id,
                    'recorded_at' => $at->utc()->toDateTimeString(),
                    'ec' => round($ec, 2),
                    'ph' => round($ph, 2),
                    'air_temp' => round(22 + $daylight * 1.1 + $noise(0.25), 2),
                    'water_temp' => round($this->waterTemperature($zone, $at, $daylight, $noise), 2),
                    'humidity' => round(62.5 - $daylight * 3.5 + $noise(1.2), 2),
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                SensorReading::insert($chunk);
            }
        }
    }

    /**
     * Channel B warms through yesterday evening and then stays too warm, so the
     * alert is true at whatever hour the demo is opened.
     */
    private function waterTemperature(Zone $zone, CarbonImmutable $at, float $daylight, callable $noise): float
    {
        $normal = 19.5 + $daylight * 0.35 + $noise(0.12);

        if ($zone->name !== 'Channel B' || $at < $this->warmingStartsAt()) {
            return $normal;
        }

        $progress = min(1, $this->warmingStartsAt()->diffInHours($at) / 7);

        return $progress < 1
            ? 19.5 + $progress * 3.1 + $noise(0.1)
            : 22.6 + $noise(0.04);
    }

    private function warmingStartsAt(): CarbonImmutable
    {
        return $this->today->subHours(7);
    }

    private function seedBatches(): void
    {
        $this->batch('RZ-26-0134', 'Lollo Bionda', 'Channel A', 120, sownDaysAgo: 54, status: BatchStatus::Delivered, client: 'Hotel Kitchen A', harvest: [
            'total_weight_g' => 27140, 'avg_head_weight_g' => 230, 'grade' => 'A', 'reject_count' => 2, 'reject_reason' => 'Tip burn',
        ]);
        $this->batch('RZ-26-0136', 'Lollo Rosso', 'Channel B', 120, sownDaysAgo: 46, status: BatchStatus::Harvested, client: 'Café B', harvest: [
            'total_weight_g' => 25194, 'avg_head_weight_g' => 221, 'grade' => 'A', 'reject_count' => 6, 'reject_reason' => 'Undersized heads',
        ]);
        $this->batch('RZ-26-0138', 'Lollo Rosso', 'Channel A', 120, sownDaysAgo: 43, status: BatchStatus::Ready, client: 'Hotel Kitchen A');
        $this->batch('RZ-26-0141', 'Lollo Rosso', 'Channel B', 160, sownDaysAgo: 27, status: BatchStatus::Growing, client: 'Café B');
        $this->batch('RZ-26-0142', 'Lollo Bionda', 'Channel A', 140, sownDaysAgo: 22, status: BatchStatus::Growing, client: 'Hotel Kitchen A');
        $this->batch('RZ-26-0143', 'Lollo Bionda', 'Channel B', 120, sownDaysAgo: 15, status: BatchStatus::Transplanted, client: 'Burger Kitchen C');
        $this->batch('RZ-26-0144', 'Lollo Rosso', 'Nursery', 120, sownDaysAgo: 9, status: BatchStatus::Nursery, client: 'Bistro D');
        $this->batch('RZ-26-0145', 'Lollo Bionda', 'Nursery', 120, sownDaysAgo: 2, status: BatchStatus::Seeded, client: 'Hotel Kitchen A');

        DB::table('batch_sequences')->insert(['year' => 2026, 'last_number' => 145]);
    }

    /**
     * @param  array<string, mixed>|null  $harvest
     */
    private function batch(
        string $code,
        string $variety,
        string $zone,
        int $plants,
        int $sownDaysAgo,
        BatchStatus $status,
        string $client,
        ?array $harvest = null,
    ): void {
        $number = (int) substr($code, -4);
        $sownAt = $this->today->subDays($sownDaysAgo)->setTime(8, 30);
        $onDay = fn (int $day, int $hour, int $minute = 0) => $sownAt->addDays($day)->setTime($hour, $minute)->utc();

        $batch = Batch::create([
            'code' => $code,
            'variety_id' => $this->varieties[$variety]->id,
            'seed_variety_id' => $this->seedVarieties[$number % 2 ? 'Nanedi RZ' : 'Limambo RZ']->id,
            'seed_lot' => 'DEMO-'.$number,
            'zone_id' => $this->zones[$zone]->id,
            'sown_at' => $sownAt->utc(),
            'plant_count' => $plants,
            'status' => $status,
        ]);

        $batch->allocations()->create(['client_id' => $this->clients[$client]->id, 'percent' => 75]);

        $harvestedAt = $harvest ? $onDay(45, 7, 30) : null;
        $inChannel = $this->zones[$zone]->isChannel();

        $batch->placements()->create([
            'zone_id' => $this->zones['Nursery']->id,
            'from_at' => $sownAt->utc(),
            'to_at' => $inChannel ? $onDay(self::TRANSPLANT_DAY, 10) : null,
        ]);

        if ($inChannel) {
            $batch->placements()->create([
                'zone_id' => $this->zones[$zone]->id,
                'from_at' => $onDay(self::TRANSPLANT_DAY, 10),
                'to_at' => $harvestedAt,
            ]);
        }

        $events = [['status', "Batch created. {$plants} plants sown in Nursery.", $sownAt->utc()]];

        if ($status !== BatchStatus::Seeded) {
            $events[] = ['status', 'Moved to Nursery. Germination checked.', $onDay(4, 9)];
        }

        if ($inChannel) {
            $events[] = ['status', "Transplanted to {$zone}.", $onDay(self::TRANSPLANT_DAY, 10)];
        }

        if ($inChannel && $status !== BatchStatus::Transplanted) {
            $events[] = ['status', 'Moved to Growing. Roots established.', $onDay(18, 9, 20)];
        }

        if (in_array($status, [BatchStatus::Ready, BatchStatus::Harvested, BatchStatus::Delivered], true)) {
            $events[] = ['status', 'Moved to Ready. Heads at target size.', $onDay(42, 8, 15)];
        }

        if ($harvest) {
            $batch->harvest()->create([...$harvest, 'harvested_at' => $harvestedAt]);
            $events[] = ['harvest', "Harvested. Grade {$harvest['grade']}, {$harvest['reject_count']} ".Str::plural('reject', $harvest['reject_count']).'.', $harvestedAt];
        }

        if ($status === BatchStatus::Delivered) {
            $events[] = ['status', "Delivered to {$client}.", $onDay(46, 9, 45)];
        }

        // Routine checks for the last two days, plus today and tomorrow. Future
        // ones stay hidden until their time comes -- see Batch::events().
        if (! $harvest) {
            foreach (range(max(1, $sownDaysAgo - 2), $sownDaysAgo + 1) as $day) {
                $events[] = ['check', 'Morning check complete. Roots and leaves clear.', $onDay($day, 7, $number % 50)];

                if ($inChannel) {
                    $events[] = ['dose', 'Nutrient dose applied. EC and pH back in range.', $onDay($day, 13, $number % 40)];
                }
            }
        }

        $batch->events()->insert(array_map(fn (array $event) => [
            'batch_id' => $batch->id,
            'type' => $event[0],
            'description' => $event[1],
            'actor' => 'Operator',
            'occurred_at' => $event[2]->toDateTimeString(),
        ], $events));
    }

    private function seedAlert(): void
    {
        $zone = $this->zones['Channel B'];
        $batch = Batch::where('code', 'RZ-26-0141')->firstOrFail();

        $opened = SensorReading::where('zone_id', $zone->id)
            ->where('recorded_at', '>=', $this->warmingStartsAt()->utc())
            ->where('water_temp', '>', Metric::WaterTemp->max())
            ->orderBy('recorded_at')
            ->firstOrFail()
            ->recorded_at;

        Alert::create([
            'zone_id' => $zone->id,
            'batch_id' => $batch->id,
            'metric' => Metric::WaterTemp,
            'value' => 22.6,
            'opened_at' => $opened,
        ]);

        $batch->events()->insert([
            ['batch_id' => $batch->id, 'type' => 'alert', 'description' => 'Chiller output low in Channel B. Service requested.', 'actor' => 'Operator', 'occurred_at' => $opened->subMinutes(40)->toDateTimeString()],
            ['batch_id' => $batch->id, 'type' => 'alert', 'description' => 'Water temperature above 21 °C in Channel B.', 'actor' => 'Threshold alert', 'occurred_at' => $opened->toDateTimeString()],
        ]);
    }

    private function seedOrders(): void
    {
        $client = $this->clients['Hotel Kitchen A'];
        $next = DeliverySchedule::nextAfter($this->today);
        $past = [$next];

        while (count($past) < 6) {
            $past[] = DeliverySchedule::lastBefore(end($past));
        }

        // Oldest first, so the numbers run in date order.
        foreach ([
            [1052, 5, 6, 4, 'paid'],
            [1053, 4, 8, 0, 'paid'],
            [1054, 3, 6, 5, 'paid'],
            [1055, 2, 7, 3, 'paid'],
            [1056, 1, 8, 4, 'due'],
            [1057, 0, 6, 6, null],
        ] as [$number, $run, $bionda, $rosso, $invoiceStatus]) {
            $date = $past[$run];
            $items = collect(['Lollo Bionda' => $bionda, 'Lollo Rosso' => $rosso])->filter()->map(fn (int $kg, string $variety) => [
                'variety_id' => $this->varieties[$variety]->id,
                'kg' => $kg,
                'unit_price_baisa' => $this->varieties[$variety]->price_baisa_per_kg,
            ])->values();

            $order = Order::create([
                'number' => "ORD-{$number}",
                'client_id' => $client->id,
                'status' => $run === 0 ? Order::SCHEDULED : Order::DELIVERED,
                'delivery_date' => $date->toDateString(),
                'total_baisa' => $items->sum(fn (array $item) => $item['kg'] * $item['unit_price_baisa']),
            ]);

            $order->items()->createMany($items);

            if ($invoiceStatus) {
                Invoice::create([
                    'number' => 'INV-'.str_pad((string) ($number - 820), 4, '0', STR_PAD_LEFT),
                    'order_id' => $order->id,
                    'amount_baisa' => $order->total_baisa,
                    'status' => $invoiceStatus,
                    'issued_at' => $date->toDateString(),
                ]);
            }
        }
    }
}
