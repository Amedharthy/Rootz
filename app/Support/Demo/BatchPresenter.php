<?php

namespace App\Support\Demo;

use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\BatchAllocation;
use App\Models\BatchEvent;
use App\Models\BatchPlacement;

/**
 * Batch props for the private dashboards.
 *
 * Dates leave here already formatted in Muscat time. A visitor's browser may be
 * set to any timezone, and "day 22" has to mean the same thing on all of them.
 *
 * The public QR page must NOT use this class -- see PublicBatchPresenter.
 */
class BatchPresenter
{
    /** Relations that summary() reads. */
    public const SUMMARY_RELATIONS = ['variety', 'zone', 'harvest', 'allocations.client'];

    /** @return array<string, mixed> */
    public static function summary(Batch $batch): array
    {
        $expected = $batch->expectedHarvestAt();

        return [
            'code' => $batch->code,
            'variety' => $batch->variety->name,
            'zone' => $batch->zone->name,
            'plants' => $batch->plant_count,
            'day' => $batch->day(),
            'cycleDays' => config('demo.cycle_days'),
            'progress' => (int) round($batch->day() / config('demo.cycle_days') * 100),
            'status' => $batch->status->value,
            'statusLabel' => $batch->status->label(),
            'sown' => FarmClock::date($batch->sown_at),
            'sownRelative' => FarmClock::relativeDay($batch->sown_at),
            'harvest' => FarmClock::date($batch->harvest?->harvested_at ?? $expected),
            'harvestRelative' => FarmClock::relativeDay($batch->harvest?->harvested_at ?? $expected),
            'isHarvested' => $batch->harvest !== null,
            'isLocked' => $batch->isLocked(),
            'allocations' => $batch->allocations->map(fn (BatchAllocation $allocation) => [
                'client' => $allocation->client->name,
                'percent' => $allocation->percent,
            ])->values()->all(),
            'bufferPercent' => $batch->bufferPercent(),
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(Batch $batch): array
    {
        $next = $batch->isLocked() ? null : $batch->status->next();
        $readings = $batch->readings();

        return [
            ...self::summary($batch),
            'seedVariety' => $batch->seedVariety->name,
            'seedLot' => $batch->seed_lot,
            'notes' => $batch->notes,
            'isEditable' => $batch->isEditable(),
            'nextStatus' => $next ? ['value' => $next->value, 'label' => $next->label()] : null,
            'stages' => array_map(fn (BatchStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ], BatchStatus::cases()),
            'placements' => $batch->placements->map(fn (BatchPlacement $placement) => [
                'zone' => $placement->zone->name,
                'from' => FarmClock::dateTime($placement->from_at),
                'to' => $placement->to_at ? FarmClock::dateTime($placement->to_at) : null,
            ])->values()->all(),
            'events' => $batch->events->map(self::event(...))->values()->all(),
            'series' => ReadingSeries::forBatch($readings),
            'harvestRecord' => $batch->harvest ? [
                'harvestedAt' => FarmClock::dateTime($batch->harvest->harvested_at),
                'totalWeightKg' => number_format($batch->harvest->total_weight_g / 1000, 2),
                'averageHeadWeightG' => $batch->harvest->avg_head_weight_g,
                'grade' => $batch->harvest->grade,
                'rejectCount' => $batch->harvest->reject_count,
                'rejectReason' => $batch->harvest->reject_reason,
            ] : null,
            'publicUrl' => BatchQrCode::url($batch->code),
        ];
    }

    /** @return array<string, mixed> */
    public static function event(BatchEvent $event): array
    {
        return [
            'id' => $event->id,
            'type' => $event->type,
            'description' => $event->description,
            'actor' => $event->actor,
            'at' => FarmClock::dateTime($event->occurred_at),
        ];
    }

    /** @return array<string, mixed>|null */
    public static function alert(?Alert $alert): ?array
    {
        if (! $alert) {
            return null;
        }

        /** @var Metric $metric */
        $metric = $alert->metric;

        return [
            'id' => $alert->id,
            'title' => $metric === Metric::WaterTemp ? 'Water temperature above range' : $metric->label().' out of range',
            'zone' => $alert->zone->name,
            'batch' => $alert->batch->code,
            'metric' => $metric->value,
            'value' => number_format($alert->value, $metric->decimals()).' '.$metric->unit(),
            'optimal' => "{$metric->band()} {$metric->unit()}",
            'openedAt' => FarmClock::dateTime($alert->opened_at),
            'acknowledgedAt' => $alert->acknowledged_at ? FarmClock::dateTime($alert->acknowledged_at) : null,
        ];
    }
}
