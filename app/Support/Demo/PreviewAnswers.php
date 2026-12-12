<?php

namespace App\Support\Demo;

use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\BatchEvent;
use App\Models\SensorReading;
use App\Models\Zone;

/**
 * The scripted answers on the Rootz AI preview screen.
 *
 * Nothing here is a model and nothing leaves the server. Each answer is a
 * template filled from the demo database, so it can never disagree with the
 * dashboard next to it.
 */
class PreviewAnswers
{
    private const FEATURED_BATCH = 'RZ-26-0142';

    /** @return list<array{question: string, answer: string}> */
    public static function all(): array
    {
        return [
            ['question' => 'Which batch needs attention today?', 'answer' => self::attention()],
            ['question' => 'Why did water temperature rise in Channel B?', 'answer' => self::waterTemperature()],
            ['question' => 'When will '.self::FEATURED_BATCH.' be ready?', 'answer' => self::ready()],
            ['question' => 'How much space is free in the Nursery?', 'answer' => self::nurserySpace()],
        ];
    }

    private static function attention(): string
    {
        $alert = Alert::with(['zone', 'batch.harvest'])->latest('opened_at')->first();
        $ready = Batch::where('status', BatchStatus::Ready)->orderBy('sown_at')->pluck('code');

        $lines = [];

        if ($alert) {
            $lines[] = "{$alert->batch->code} in {$alert->zone->name}. Its water temperature is ".self::format($alert->metric, self::latest($alert->zone, $alert->metric) ?? $alert->value)
                .', above the '.self::band($alert->metric).' range. '
                .($alert->acknowledged_at ? 'The alert has been acknowledged.' : 'The alert is still open.');
        } else {
            $lines[] = 'No batch has an open alert.';
        }

        if ($ready->isNotEmpty()) {
            $lines[] = $ready->join(', ', ' and ').($ready->count() === 1 ? ' is' : ' are').' ready to harvest.';
        }

        return implode(' ', $lines);
    }

    private static function waterTemperature(): string
    {
        $alert = Alert::with(['zone', 'batch'])->where('metric', Metric::WaterTemp)->latest('opened_at')->first();

        if (! $alert) {
            return 'Water temperature in Channel B is inside its '.self::band(Metric::WaterTemp).' range.';
        }

        $cause = BatchEvent::where('batch_id', $alert->batch_id)
            ->where('type', 'alert')
            ->where('occurred_at', '<', $alert->opened_at)
            ->latest('occurred_at')
            ->first();

        $answer = 'It went above 21 °C at '.FarmClock::dateTime($alert->opened_at).' and is now '
            .self::format(Metric::WaterTemp, self::latest($alert->zone, Metric::WaterTemp) ?? $alert->value).'.';

        if ($cause) {
            $answer .= ' The action log shows a likely reason at '.FarmClock::dateTime($cause->occurred_at).": \"{$cause->description}\"";
        }

        $air = self::latest($alert->zone, Metric::AirTemp);

        if ($air !== null && $air <= Metric::AirTemp->max()) {
            $answer .= ' Air temperature is '.self::format(Metric::AirTemp, $air).', inside its range, so the room itself is not the cause.';
        }

        return $answer;
    }

    private static function ready(): string
    {
        $batch = Batch::with(['harvest', 'variety', 'zone'])->where('code', self::FEATURED_BATCH)->first();

        if (! $batch) {
            return self::FEATURED_BATCH.' is not in the demo data.';
        }

        $expected = $batch->expectedHarvestAt();

        return "{$batch->code} ({$batch->variety->name}, {$batch->zone->name}) is on day {$batch->day()} of ".config('demo.cycle_days')
            .'. Its expected harvest is '.FarmClock::date($expected).', '.FarmClock::relativeDay($expected).'.';
    }

    private static function nurserySpace(): string
    {
        $nursery = Zone::where('kind', Zone::NURSERY)->first();

        if (! $nursery) {
            return 'There is no nursery in the demo data.';
        }

        $count = $nursery->batches()->whereIn('status', BatchStatus::active())->count();
        $free = $nursery->freeCapacity();

        return "{$free} of {$nursery->capacity} places are free. "
            .($count === 0 ? 'No batch is growing there now.' : ($nursery->capacity - $free)." plants from {$count} ".($count === 1 ? 'batch' : 'batches').' are growing there now.');
    }

    private static function latest(Zone $zone, Metric $metric): ?float
    {
        $value = SensorReading::where('zone_id', $zone->id)->where('recorded_at', '<=', now())->latest('recorded_at')->value($metric->value);

        return $value === null ? null : (float) $value;
    }

    private static function format(Metric $metric, float $value): string
    {
        return trim(number_format($value, $metric->decimals()).' '.$metric->unit());
    }

    private static function band(Metric $metric): string
    {
        return "{$metric->band()} {$metric->unit()}";
    }
}
