<?php

namespace App\Services\Common;

use DateTime;
use Illuminate\Support\Collection;

/**
 * Span arithmetic shared by the overtime and night-differential engines:
 * minute rounding, the night-differential window, and the rest-day/holiday
 * meal-break deduction. This is the only place those rules live.
 *
 * Ported from the legacy `computeFullOT` / `isBetweenNightDiff` on
 * ComputationCtrl (via the byte-identical copies that were on
 * TimekeepingOvertimeService before this refactor). Behavior is unchanged,
 * including bug B7 (see the note on the meal-break deduction below) — do
 * not fix it here; fixes land in a separate, reviewable change.
 */
class TimekeepingSpanService
{
    /** Night differential runs 22:00–06:00. */
    public const ND_START_HOUR = 22;
    public const ND_END_HOUR = 6;

    /**
     * Work must extend past 22:15 to earn night differential from 22:00.
     * A shift that merely brushes 22:00–22:15 does not qualify.
     */
    public const ND_GRACE_UNTIL = '22:15';

    /** Night differential is capped at 8 hours per day. */
    public const ND_DAILY_CAP_MINUTES = 480;

    /** Rest-day / holiday overtime spanning a full shift loses one meal break. */
    public const MEAL_BREAK_MINUTES = 60;

    /** Overtime start times round up to the next quarter hour. */
    public const ROUNDING_MINUTES = 15;

    public function __construct(private readonly TimekeepingMathService $math)
    {
    }

    /**
     * Minutes between two instants, with the start rounded up to the next
     * quarter hour and lates/undertime minute-rounding applied via
     * TimekeepingMathService. Never negative.
     *
     * $deductRestDayBreaks mirrors legacy's meal-break carve-out: pass true
     * only for a rest-day/holiday span that is NOT flagged as night
     * differential — a span >= 5h loses a 60-minute meal break, and any
     * whole days in the interval are dropped.
     *
     * B7 (kept, not fixed here): the legacy guard that was meant to skip the
     * break deduction on ND spans never actually did (it always saw
     * $type === null once the outer guard passed), so the ND flag has no
     * effect on the deduction. Reproduced faithfully: this method does not
     * receive the ND flag at all, matching that dead check exactly.
     */
    public function spanMinutes(DateTime $from, DateTime $to, bool $deductRestDayBreaks = false): int
    {
        $from = new DateTime($from->format('Y-m-d H:i'));
        $to = new DateTime($to->format('Y-m-d H:i'));

        if ($from > $to) {
            return 0;
        }

        $span = $from->diff($to);
        $minutes = ((int) $span->days) * 24 * 60;

        // Round the start up to the next quarter hour when it isn't already
        // aligned to one (an exact 15-minute mark leaves $from untouched,
        // matching the legacy `> self::OT_ROUNDING_MINUTES` guard).
        if ((int) $span->i > self::ROUNDING_MINUTES) {
            $fromHour = (int) $from->format('H');
            $fromMinute = (int) $from->format('i');
            $roundedMinute = (int) ceil($fromMinute / self::ROUNDING_MINUTES) * self::ROUNDING_MINUTES;

            if ($roundedMinute === 60) {
                $from->setTime($fromHour + 1, 0);
            } else {
                $from->setTime($fromHour, $roundedMinute);
            }
        }

        $fromMinute = (int) $from->format('i');
        $toMinute = (int) $to->format('i');

        if ($fromMinute === $toMinute) {
            $minutes += ((int) $span->format('%h')) * 60;
        } elseif ($fromMinute < $toMinute) {
            $minutes += ((int) $span->format('%h')) * 60;
            $minutes += (int) $this->math->computeOTUndertime($toMinute - $fromMinute);
        } else {
            $minutes += ((int) $span->format('%h')) * 60;
            $minutes += 60 - (int) $this->math->computeOTLates($fromMinute);
            $minutes += (int) $this->math->computeOTUndertime($toMinute);
        }

        if ($deductRestDayBreaks) {
            if ((int) $span->format('%h') >= 5) {
                $minutes -= self::MEAL_BREAK_MINUTES;
            }

            if ((int) $span->days > 0) {
                $minutes -= (int) $span->days * 60;
            }
        }

        return $minutes > 0 ? $minutes : 0;
    }

    /**
     * True when $at falls inside the night-differential window (22:00–05:59),
     * excluding the 22:00–22:15 grace period.
     */
    public function isNightDiff(DateTime|string $at): bool
    {
        $date = $at instanceof DateTime ? $at : new DateTime($at);
        $time = $date->format('H:i');
        $hour = (int) $date->format('H');

        if ($hour === self::ND_START_HOUR && $time <= self::ND_GRACE_UNTIL) {
            return false;
        }

        return $hour >= self::ND_START_HOUR || $hour < self::ND_END_HOUR;
    }

    /**
     * "ND" when either endpoint falls inside the night-differential window,
     * otherwise null. Replaces ~24 identical inline ternaries in the legacy
     * code.
     */
    public function nightDiffFlag(DateTime $a, DateTime $b): ?string
    {
        return $this->touchesNightDiff($a, $b) ? 'ND' : null;
    }

    /** True when either endpoint of the span falls inside the ND window. */
    public function touchesNightDiff(DateTime $a, DateTime $b): bool
    {
        return $this->isNightDiff($a) || $this->isNightDiff($b);
    }

    public static function earlier(DateTime $a, DateTime $b): DateTime
    {
        return $a <= $b ? $a : $b;
    }

    public static function later(DateTime $a, DateTime $b): DateTime
    {
        return $a >= $b ? $a : $b;
    }

    /**
     * Removes filings that share the same tFrom/tTo pair. Both the OT and
     * ND engines apply this to the approved-filings collection before
     * iterating it.
     */
    public static function uniqueFilings(Collection $filings): Collection
    {
        if ($filings->count() <= 1) {
            return $filings;
        }

        return $filings->unique(fn ($filing) => $filing->tFrom . $filing->tTo);
    }
}
