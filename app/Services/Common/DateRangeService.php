<?php

namespace App\Services\Common;

use DateTime;
use InvalidArgumentException;

class DateRangeService
{
    public function daysUntilHireMonthEnd(string $dateHired): int
    {
        $endOfHireMonth = date('Y-m-t', strtotime($dateHired));

        $start = new DateTime($dateHired);
        $start->setTime(0, 0, 0); // Sets time to 00:00:00
        $end = new DateTime($endOfHireMonth);
        $end->setTime(0, 0, 0);   // Sets time to 00:00:00
        $interval = $start->diff($end);

        return (int) $interval->format('%d');
    }

    public function monthsBetween(string $dateHired, string $endPeriod): int
    {
        $start = new DateTime($dateHired);
        $start->setTime(0, 0, 0); // Sets time to 00:00:00

        $end = new DateTime($endPeriod);
        $end->setTime(0, 0, 0);   // Sets time to 00:00:00

        $interval = $start->diff($end);

        return (int) $interval->format('%m');
    }

    public function quarterRange(int|string $payYear, int|string $quarter): object
    {
        $payYear = (int) $payYear;
        $quarter = (int) $quarter;

        return match ($quarter) {
            1 => (object) [
                'start_period' => date('Y-m-d', strtotime('January 1 ' . $payYear)),
                'end_period' => date('Y-m-d', strtotime('March 31 ' . $payYear)),
            ],
            2 => (object) [
                'start_period' => date('Y-m-d', strtotime('April 1 ' . $payYear)),
                'end_period' => date('Y-m-d', strtotime('June 30 ' . $payYear)),
            ],
            3 => (object) [
                'start_period' => date('Y-m-d', strtotime('July 1 ' . $payYear)),
                'end_period' => date('Y-m-d', strtotime('September 30 ' . $payYear)),
            ],
            4 => (object) [
                'start_period' => date('Y-m-d', strtotime('October 1 ' . $payYear)),
                'end_period' => date('Y-m-d', strtotime('December 31 ' . $payYear)),
            ],
            default => throw new InvalidArgumentException('Invalid Quarter'),
        };
    }

    public function monthRange(int|string $payYear, int|string $payMonth): object
    {
        $payYear = (int) $payYear;

        $startPeriod = date('Y-m-01', strtotime($payYear . '-' . $payMonth . '-01'));
        $endPeriod = date('Y-m-t', strtotime($startPeriod));

        return (object) [
            'start_period' => $startPeriod,
            'end_period' => $endPeriod,
        ];
    }
}
