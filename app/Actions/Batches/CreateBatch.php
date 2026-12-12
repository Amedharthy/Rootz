<?php

namespace App\Actions\Batches;

use App\Enums\BatchStatus;
use App\Models\Batch;
use Illuminate\Support\Facades\DB;

class CreateBatch
{
    public function __construct(
        private readonly ReserveCapacity $reserveCapacity,
        private readonly NextBatchCode $nextBatchCode,
        private readonly SyncAllocations $syncAllocations,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated input, with `sown_at` as a date object.
     */
    public function handle(array $data): Batch
    {
        return DB::transaction(function () use ($data) {
            $zone = $this->reserveCapacity->handle($data['zone_id'], $data['plant_count']);
            $sownAt = $data['sown_at']->utc();

            $batch = Batch::create([
                'code' => $this->nextBatchCode->handle(),
                'variety_id' => $data['variety_id'],
                'seed_variety_id' => $data['seed_variety_id'],
                'seed_lot' => $data['seed_lot'],
                'zone_id' => $zone->id,
                'sown_at' => $sownAt,
                'plant_count' => $data['plant_count'],
                'status' => BatchStatus::Seeded,
                'notes' => $data['notes'] ?? null,
            ]);

            $batch->placements()->create(['zone_id' => $zone->id, 'from_at' => $sownAt]);
            $this->syncAllocations->handle($batch, $data['allocations']);

            $batch->events()->create([
                'type' => 'status',
                'description' => "Batch created. {$batch->plant_count} plants sown in {$zone->name}.",
                'occurred_at' => now(),
            ]);

            return $batch;
        }, attempts: 3);
    }
}
