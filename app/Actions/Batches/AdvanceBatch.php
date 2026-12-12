<?php

namespace App\Actions\Batches;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Zone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdvanceBatch
{
    public function __construct(private readonly ReserveCapacity $reserveCapacity) {}

    /**
     * Move a batch to its next stage.
     *
     * @param  BatchStatus  $to  The stage the caller believes is next. Naming it
     *                           makes a double tap fail instead of skipping a stage.
     * @param  array<string, mixed>  $data  `zone_id` when transplanting, the harvest figures when harvesting.
     */
    public function handle(Batch $batch, BatchStatus $to, array $data = []): Batch
    {
        return DB::transaction(function () use ($batch, $to, $data) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($batch->isLocked()) {
                throw ValidationException::withMessages(['status' => "{$batch->code} is read-only."]);
            }

            if ($batch->status->next() !== $to) {
                throw ValidationException::withMessages([
                    'status' => "{$batch->code} is {$batch->status->label()} and cannot move to {$to->label()}.",
                ]);
            }

            $description = match ($to) {
                BatchStatus::Transplanted => $this->transplant($batch, $data),
                BatchStatus::Harvested => $this->harvest($batch, $data),
                BatchStatus::Delivered => $this->deliver($batch),
                default => "Moved to {$to->label()}.",
            };

            $batch->status = $to;
            $batch->save();

            $batch->events()->create([
                'type' => $to === BatchStatus::Harvested ? 'harvest' : 'status',
                'description' => $description,
                'occurred_at' => now(),
            ]);

            return $batch;
        }, attempts: 3);
    }

    /** @param  array<string, mixed>  $data */
    private function transplant(Batch $batch, array $data): string
    {
        $zone = Zone::find($data['zone_id'] ?? null);

        if (! $zone?->isChannel()) {
            throw ValidationException::withMessages(['zone_id' => 'Choose the channel to transplant into.']);
        }

        $zone = $this->reserveCapacity->handle($zone->id, $batch->plant_count, except: $batch, field: 'zone_id');

        if ($zone->id !== $batch->zone_id) {
            $batch->placements()->whereNull('to_at')->update(['to_at' => now()]);
            $batch->placements()->create(['zone_id' => $zone->id, 'from_at' => now()]);
            $batch->zone_id = $zone->id;
        }

        return "Transplanted to {$zone->name}.";
    }

    /** @param  array<string, mixed>  $data */
    private function harvest(Batch $batch, array $data): string
    {
        if (! isset($data['total_weight_g'], $data['grade'], $data['reject_count'])) {
            throw ValidationException::withMessages(['total_weight_kg' => 'Fill in the harvest record first.']);
        }

        if ($data['reject_count'] > $batch->plant_count) {
            throw ValidationException::withMessages([
                'reject_count' => "This batch only has {$batch->plant_count} plants.",
            ]);
        }

        $goodHeads = $batch->plant_count - $data['reject_count'];

        $batch->harvest()->create([
            'harvested_at' => now(),
            'total_weight_g' => $data['total_weight_g'],
            'avg_head_weight_g' => $goodHeads > 0 ? (int) round($data['total_weight_g'] / $goodHeads) : 0,
            'grade' => $data['grade'],
            'reject_count' => $data['reject_count'],
            'reject_reason' => $data['reject_reason'] ?? null,
        ]);

        $batch->placements()->whereNull('to_at')->update(['to_at' => now()]);

        return "Harvested. Grade {$data['grade']}, {$data['reject_count']} ".Str::plural('reject', $data['reject_count']).'.';
    }

    private function deliver(Batch $batch): string
    {
        $clients = $batch->allocations()->with('client')->get()->pluck('client.name');

        return $clients->isEmpty() ? 'Moved to buffer stock.' : "Delivered to {$clients->join(', ', ' and ')}.";
    }
}
