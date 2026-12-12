<?php

namespace App\Support\Demo;

use App\Enums\Metric;
use App\Models\Batch;

/**
 * Everything the public QR page may know about a batch.
 *
 * This is an allow-list on purpose. Client names, allocation, notes, seed lot
 * and the event log are private, and building the array field by field means a
 * new column can never leak just by existing.
 */
class PublicBatchPresenter
{
    /** @return array<string, mixed> */
    public static function present(Batch $batch): array
    {
        $harvestedAt = $batch->harvest?->harvested_at;
        $readings = $batch->readings();

        return [
            'code' => $batch->code,
            'variety' => $batch->variety->name,
            'farm' => $batch->zone->farm->name,
            'stage' => $batch->status->label(),
            'day' => $batch->day(),
            'cycleDays' => config('demo.cycle_days'),
            'sown' => FarmClock::date($batch->sown_at),
            'sownRelative' => FarmClock::relativeDay($batch->sown_at),
            'harvest' => FarmClock::date($harvestedAt ?? $batch->expectedHarvestAt()),
            'harvestRelative' => FarmClock::relativeDay($harvestedAt ?? $batch->expectedHarvestAt()),
            'isHarvested' => $harvestedAt !== null,
            'conditions' => $readings->isEmpty() ? [] : array_map(fn (Metric $metric) => [
                'label' => $metric->label(),
                'unit' => $metric->unit(),
                'average' => number_format($readings->avg($metric->value), $metric->decimals()),
                'low' => number_format($readings->min($metric->value), $metric->decimals()),
                'high' => number_format($readings->max($metric->value), $metric->decimals()),
            ], Metric::cases()),
        ];
    }
}
