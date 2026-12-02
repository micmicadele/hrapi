<?php

namespace App\Services\Common;

use DateTime;

/**
 * Immutable snapshot of one employee-day's schedule and punches, built once
 * and shared by the overtime and night-differential engines. Replaces the
 * ad hoc `$required_logs['min_and_max_logs']['min']` (etc.) array digging
 * that was repeated at the top of both legacy computeOverTime/computeNightDiff.
 *
 * IMPORTANT — do not clone the DateTime values passed in. `requiredIn`,
 * `shiftStart`, etc. hold the SAME object references the caller owns.
 * Legacy bug B2 mutates one of these in place via DateTime::modify(); until
 * B2 is fixed, that mutation's observable effect on later computations must
 * be reproduced exactly, which only works if this class does not clone.
 */
final class TimekeepingDay
{
    public function __construct(
        public readonly string $date,
        public readonly bool $isHoliday,
        public readonly int $requiredCount,
        public readonly int $renderedCount,
        public readonly DateTime|int $requiredIn,
        public readonly DateTime|int $requiredOut,
        public readonly DateTime|int $shiftStart,
        public readonly DateTime|int $shiftEnd,
        public readonly DateTime|int $renderedIn,
        public readonly DateTime|int $renderedOut,
        public readonly array $renderedPunches,
        public readonly bool $nextDayLogOut,
    ) {
    }

    public static function fromLogs(string $date, array $requiredLogs, array $renderedLogs, bool $isHoliday): self
    {
        $requiredIn = $requiredLogs['min_and_max_logs']['min'];
        $requiredOut = $requiredLogs['min_and_max_logs']['max'];

        // Legacy: the OT engine's "shift window" is the outer scheduled
        // punches (LOG1/LOG4) on a 4-punch schedule, or LOG1/LOG2 on a
        // 2-punch schedule — NOT necessarily the same as min/max when the
        // schedule has more than 2 required punches. The ND engine never
        // applies this override; it always uses the raw min/max above.
        $shiftStart = $requiredIn;
        $shiftEnd = $requiredOut;

        if ($requiredLogs['no_of_logs'] == 4) {
            $shiftStart = $requiredLogs['requiredLogs']['LOG1'];
            $shiftEnd = $requiredLogs['requiredLogs']['LOG4'];
        } elseif ($requiredLogs['no_of_logs'] == 2) {
            $shiftStart = $requiredLogs['requiredLogs']['LOG1'];
            $shiftEnd = $requiredLogs['requiredLogs']['LOG2'];
        }

        return new self(
            date: $date,
            isHoliday: $isHoliday,
            requiredCount: (int) $requiredLogs['no_of_logs'],
            renderedCount: (int) $renderedLogs['no_of_logs'],
            requiredIn: $requiredIn,
            requiredOut: $requiredOut,
            shiftStart: $shiftStart,
            shiftEnd: $shiftEnd,
            renderedIn: $renderedLogs['min_and_max_logs']['min'],
            renderedOut: $renderedLogs['min_and_max_logs']['max'],
            renderedPunches: [
                'LOG1' => $renderedLogs['renderedLogs']['LOG1'],
                'LOG2' => $renderedLogs['renderedLogs']['LOG2'],
                'LOG3' => $renderedLogs['renderedLogs']['LOG3'],
                'LOG4' => $renderedLogs['renderedLogs']['LOG4'],
            ],
            nextDayLogOut: $requiredLogs['schedule']->NextDayLogOut == 1,
        );
    }

    public function isRestDay(): bool
    {
        return $this->requiredCount === 0;
    }

    public function isAbsent(): bool
    {
        return $this->renderedCount === 0;
    }

    public function isRegularDay(): bool
    {
        return !$this->isRestDay() && !$this->isHoliday;
    }

    /** True when the employee's earliest and latest punch are the same minute (no real log-out). */
    public function hasSinglePunch(): bool
    {
        if ($this->isAbsent()) {
            return false;
        }

        return $this->renderedIn->format('H:i m-d-y') === $this->renderedOut->format('H:i m-d-y');
    }

    /** True when the required (scheduled) log-out falls on a later calendar day than $date. */
    public function endsNextDay(): bool
    {
        return $this->requiredOut instanceof DateTime && $this->requiredOut->format('Y-m-d') !== $this->date;
    }
}
