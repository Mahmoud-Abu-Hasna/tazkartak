<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Gulf business-hours arithmetic — the weekend is Friday + Saturday. */
class BusinessHours
{
    /** Advance `from` by `$hours` business hours, skipping Fri/Sat entirely. */
    public static function add(CarbonInterface $from, int $hours): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($from);
        $remaining = max($hours, 0);

        while ($remaining > 0) {
            $cursor = $cursor->addHour();
            if (! self::isWeekend($cursor)) {
                $remaining--;
            }
        }

        return $cursor;
    }

    public static function isWeekend(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeek, [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY], true);
    }
}
