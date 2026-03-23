<?php

namespace App\Services\Common;

use DateInterval;
use DateTime;

class DateDifferenceService
{
    public function between(string $date1, string $date2): DateInterval
    {
        $start = new DateTime($date1);
        $end = new DateTime($date2);

        // Normalize the time portion so date-only comparisons stay consistent.
        $start->setTime(0, 0, 0);
        $end->setTime(0, 0, 0);

        return $end->diff($start);
    }

    public function formatYearsAndMonths(DateInterval $interval): string
    {
        if ($interval->y > 0) {
            return $interval->y . ' year(s) and ' . $interval->m . ' month(s)';
        }

        return $interval->m . ' month(s)';
    }

    public function formatAge(DateInterval $interval): string
    {
        return $interval->y . ' year(s) old';
    }
}
