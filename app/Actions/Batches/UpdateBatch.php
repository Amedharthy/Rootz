<?php

namespace App\Actions\Batches;

use App\Models\Batch;
use App\Support\Demo\FarmClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateBatch
{
    public function __construct(
        private readonly ReserveCapacity $reserveCapacity,
        private readonly SyncAllocations $syncAllocations,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated input, with `sown_at` as a date object when present.
     */
    public function handle(Batch $batch, array $data): Batch
    {
        return DB::transaction(function () use ($batch, $data) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);

            if (! $batch->isEditable()) {
                throw ValidationException::withMessages(['batch' => "{$batch->code} is read-only."]);
            }

            $changes = [];

            if ($data['plant_count'] !== $batch->plant_count) {
                $this->reserveCapacity->handle($batch->zone_id, $data['plant_count'], except: $batch);
                $changes[] = "plants {$batch->plant_count} to {$data['plant_count']}";
            }

            $sownAt = ($data['sown_at'] ?? null)?->utc();

            // Compared to the minute, which is all the form can express.
            if ($sownAt && $sownAt->format('YmdHi') !== $batch->sown_at->format('YmdHi')) {
                if (! $batch->canChangeSowingDate()) {
                    throw ValidationException::withMessages([
                        'sown_at' => 'The sowing date is fixed once a batch has been transplanted.',
                    ]);
                }

                $batch->placements()->first()?->update(['from_at' => $sownAt]);
                $batch->sown_at = $sownAt;
                $changes[] = 'sowing date to '.FarmClock::dateTime($sownAt);
            }

            $batch->fill([
                'plant_count' => $data['plant_count'],
                'seed_lot' => $data['seed_lot'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->syncAllocations->handle($batch, $data['allocations']);

            $batch->events()->create([
                'type' => 'edit',
                'description' => $changes ? 'Details updated: '.implode(', ', $changes).'.' : 'Details updated.',
                'occurred_at' => now(),
            ]);

            return $batch;
        }, attempts: 3);
    }
}
