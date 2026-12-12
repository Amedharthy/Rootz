<?php

namespace App\Support\Demo;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The farm's calendar.
 *
 * Timestamps are stored in UTC, but a growing day starts at midnight in Muscat.
 * Every conversion between the two goes through here.
 */
class FarmClock
{
    public static function timezone(): string
    {
        return config('demo.timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    public static function local(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::timezone());
    }

    /** Read a wall-clock time entered at the farm. */
    public static function parse(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::timezone());
    }

    /** Whole calendar days between two moments, as someone at the farm would count them. */
    public static function daysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) round(self::local($from)->startOfDay()->diffInDays(self::local($to)->startOfDay()));
    }

    public static function date(CarbonInterface $moment): string
    {
        return self::local($moment)->format('D, j M Y');
    }

    public static function dateTime(CarbonInterface $moment): string
    {
        return self::local($moment)->format('j M, H:i');
    }

    /** "today", "in 23 days", "22 days ago". */
    public static function relativeDay(CarbonInterface $moment): string
    {
        $days = self::daysBetween(self::now(), $moment);

        return match (true) {
            $days === 0 => 'today',
            $days === 1 => 'tomorrow',
            $days === -1 => 'yesterday',
            $days > 1 => "in {$days} days",
            default => abs($days).' days ago',
        };
    }
}
