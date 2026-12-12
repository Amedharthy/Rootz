<?php

namespace App\Support\Demo;

use App\Enums\Metric;
use App\Models\SensorReading;
use Closure;
use Illuminate\Support\Collection;

/**
 * Chart data: one list of labels and one list of values per metric.
 *
 * @phpstan-type Series array{labels: list<string>, values: array<string, list<float>>}
 */
class ReadingSeries
{
    private const HOURLY_LIMIT = 72;

    /**
     * @param  Collection<int, SensorReading>  $readings
     * @return Series
     */
    public static function lastDay(Collection $readings): array
    {
        return self::build(
            $readings->where('recorded_at', '>=', now()->subDay()),
            fn (SensorReading $reading) => FarmClock::local($reading->recorded_at)->format('H:i'),
        );
    }

    /**
     * @param  Collection<int, SensorReading>  $readings
     * @return Series
     */
    public static function lastWeek(Collection $readings): array
    {
        // Three-hour averages: 56 points is all a chart this size can show.
        return self::build($readings, function (SensorReading $reading) {
            $at = FarmClock::local($reading->recorded_at);

            return $at->setTime(intdiv($at->hour, 3) * 3, 0)->format('D j M, H:i');
        });
    }

    /**
     * @param  Collection<int, SensorReading>  $readings
     * @return Series
     */
    public static function forBatch(Collection $readings): array
    {
        $format = $readings->count() > self::HOURLY_LIMIT ? 'j M' : 'j M, H:i';

        return self::build($readings, fn (SensorReading $reading) => FarmClock::local($reading->recorded_at)->format($format));
    }

    /**
     * Readings that share a label are averaged into one point.
     *
     * @param  Collection<int, SensorReading>  $readings
     * @param  Closure(SensorReading): string  $label
     * @return Series
     */
    private static function build(Collection $readings, Closure $label): array
    {
        $groups = [];

        foreach ($readings as $reading) {
            // Keyed with a prefix, or PHP would turn numeric labels into integers.
            $groups['~'.$label($reading)][] = $reading;
        }

        $values = [];

        foreach (Metric::cases() as $metric) {
            $values[$metric->value] = array_values(array_map(
                fn (array $group) => round(array_sum(array_column(array_map(fn ($r) => $r->getAttributes(), $group), $metric->value)) / count($group), 2),
                $groups,
            ));
        }

        return [
            'labels' => array_map(fn (string $key) => substr($key, 1), array_keys($groups)),
            'values' => $values,
        ];
    }
}
