<?php

namespace App\Support\Demo;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Delivery vans leave on Sundays and Wednesdays. */
class DeliverySchedule
{
    private const DAYS = [CarbonInterface::SUNDAY, CarbonInterface::WEDNESDAY];

    /** The first run strictly after the given day: same-day orders miss the van. */
    public static function nextAfter(CarbonImmutable $day): CarbonImmutable
    {
        return self::step($day, 1);
    }

    public static function lastBefore(CarbonImmutable $day): CarbonImmutable
    {
        return self::step($day, -1);
    }

    private static function step(CarbonImmutable $day, int $direction): CarbonImmutable
    {
        do {
            $day = $day->addDays($direction);
        } while (! in_array($day->dayOfWeek, self::DAYS, true));

        return $day;
    }
}
