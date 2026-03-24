<?php

namespace App\Services\Common;

use DateTime;

class TimekeepingMathService
{
    public function formatNumbers(mixed $value): float|int
    {
        $formattedValue = (float) $value;

        return $formattedValue >= 0.5 ? round($formattedValue, 1) : 0;
    }

    public function getMinAndMaxLogs(array $logs): array
    {
        $validLogs = array_filter($logs, fn ($log) => $log !== null);

        if (empty($validLogs)) {
            return ['max' => 0, 'min' => 0];
        }

        return ['max' => max($validLogs), 'min' => min($validLogs)];
    }

    public function getTotalHours(array $logs): float|int
    {
        if (empty($logs['min']) || empty($logs['max'])) {
            return 0;
        }

        $date1 = $logs['min'] instanceof DateTime
            ? clone $logs['min']
            : new DateTime($logs['min']['date']);

        $date2 = $logs['max'] instanceof DateTime
            ? clone $logs['max']
            : new DateTime($logs['max']['date']);

        $interval = $date1->diff($date2);
        $totalHours = ($interval->days * 24) + $interval->h + ($interval->i / 60);

        return round($totalHours, 2);
    }
}
