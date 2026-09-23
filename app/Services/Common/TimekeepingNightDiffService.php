<?php

namespace App\Services\Common;

use DateTime;
use Illuminate\Support\Collection;

/**
 * Daily night-differential computation.
 *
 * Behavior is unchanged from legacy, including known bugs B4, B5, B6 (see
 * the inline `// B#` markers) and suspected defect S2. None of those are
 * fixed here — that is a separate, reviewable change once this port has
 * been proven equivalent to legacy.
 *
 * One simplification safe to make while porting: every call into
 * TimekeepingSpanService::spanMinutes() in the legacy method passes the
 * literal string 'ND' as the "type" argument, never null. Legacy's meal
 * break deduction is gated on that type being null, so it can never fire
 * anywhere in this method — the deduction is exclusively an overtime-engine
 * concern (see TimekeepingOvertimeService). Every span call below therefore
 * passes `deductRestDayBreaks: false` directly instead of threading a type
 * flag through that never changes its effect.
 */
class TimekeepingNightDiffService
{
    public function __construct(private readonly TimekeepingSpanService $spans) {}

    public function computeNightDiff(
        string $date,
        array $requiredLogs,
        array $renderedLogs,
        $ob,
        Collection $filings,
        bool $isHoliday
    ): int {
        $day = TimekeepingDay::fromLogs($date, $requiredLogs, $renderedLogs, $isHoliday);

        $missingSignals = (int) $day->isAbsent() + (int) empty($ob) + (int) ($filings->count() === 0);
        if ($missingSignals > 1 && !$day->isRegularDay()) {
            return 0;
        }

        $filings = TimekeepingSpanService::uniqueFilings($filings);

        $ndStart = new DateTime($date);
        $ndStart->setTime(TimekeepingSpanService::ND_START_HOUR, 0);
        $ndEndSameDay = new DateTime($ndStart->format('Y-m-d H:i'));
        $ndEndSameDay->setTime(TimekeepingSpanService::ND_END_HOUR, 0);
        $ndEnd = new DateTime($ndEndSameDay->format('Y-m-d H:i'));
        $ndEnd->modify('+1 day');

        $total = 0;
        $computedNdInRegularDay = false;

        if ($day->isRegularDay() && !$day->isAbsent()) {
            $total += $this->shiftMinutes($day, $ob, $ndStart, $ndEndSameDay, $ndEnd);
            $computedNdInRegularDay = $total > 0;
        }

        if ($filings->isEmpty()) {
            $minutes = $this->nextDayNoFilingMinutes($day, $ob, $ndStart, $ndEndSameDay, $ndEnd, $computedNdInRegularDay);
            if ($minutes === null) {
                return $total; // B6 (kept): this legacy path skips the daily cap entirely.
            }

            return min($total + $minutes, TimekeepingSpanService::ND_DAILY_CAP_MINUTES);
        }

        foreach ($filings as $filing) {
            $filingFrom = new DateTime($filing->tFrom);
            $filingTo = new DateTime($filing->tTo);

            if ($filingFrom->format('Y-m-d') === $date) {
                $shouldStop = $this->sameDayFilingMinutes(
                    $day,
                    $filing,
                    $filingFrom,
                    $filingTo,
                    $ob,
                    $ndStart,
                    $ndEndSameDay,
                    $ndEnd,
                    $computedNdInRegularDay,
                    $total,
                );
                if ($shouldStop) {
                    return $total;
                }
            }

            if ($filingFrom->format('Y-m-d') === $ndEnd->format('Y-m-d')) {
                $shouldStop = $this->nextDayFilingMinutes($day, $filing, $filingFrom, $filingTo, $ob, $ndStart, $ndEndSameDay, $ndEnd, $total);
                if ($shouldStop) {
                    return $total;
                }
            }
        }

        return min($total, TimekeepingSpanService::ND_DAILY_CAP_MINUTES);
    }

    /**
     * The regular-day (non-rest, non-holiday) shift's own ND minutes, before
     * any filed overtime is considered. At most one of the five branches in
     * the legacy if/elseif chain fires; the "OB, no log-out" adjustment is
     * independent of that chain and can add on top of it.
     */
    private function shiftMinutes(TimekeepingDay $day, $ob, DateTime $ndStart, DateTime $ndEndSameDay, DateTime $ndEnd): int
    {
        $minutes = 0;
        $requiredIn = $day->requiredIn;
        $requiredOut = $day->requiredOut;
        $renderedIn = $day->renderedIn;
        $renderedOut = $day->renderedOut;
        $isNoLogOut = $day->hasSinglePunch();

        // This acts as an ND-regular-day case when the employee has an OB
        // filed but never logged out.
        if (!empty($ob) && $isNoLogOut) {
            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            $start = $requiredIn >= $obFrom ? $requiredIn : $obFrom;
            $end = $requiredOut <= $obTo ? $requiredOut : $obTo;

            if ($start <= $ndStart) {
                $start = $ndStart;
            }

            $minutes += $this->spans->spanMinutes($start, $end, false);
        }

        if ($this->spans->isNightDiff($requiredOut) && (int) $requiredOut->format('H') > 21) {
            // Late night-out on a regular schedule.
            $start = $requiredIn >= $renderedIn ? $requiredIn : $renderedIn;
            $end = $requiredOut <= $renderedOut ? $requiredOut : $renderedOut;
            if ($start <= $ndStart) {
                $start = $ndStart;
            }
            $minutes += $this->spans->spanMinutes($start, $end, false);
        } elseif ($this->spans->isNightDiff($requiredIn) && (int) $requiredOut->format('H') < 6) {
            // Morning log-out, next-day regular schedule.
            $start = $requiredIn >= $renderedIn ? $requiredIn : $renderedIn;
            $end = $requiredOut <= $renderedOut ? $requiredOut : $renderedOut;
            if ($end >= $ndEndSameDay) {
                // S2 (kept, not fixed): this looks like it should clamp to
                // $ndEndSameDay (06:00), not roll back to $ndStart (22:00).
                $end = $ndStart;
            }
            $minutes += $this->spans->spanMinutes($start, $end, false);
        } elseif ($requiredIn <= $ndStart && $requiredOut >= $ndEnd) {
            // Regular schedule that spans the whole ND window.
            $start = $requiredIn >= $renderedIn ? $requiredIn : $renderedIn;
            $end = $requiredOut <= $renderedOut ? $requiredOut : $renderedOut;
            $minutes += $this->spans->spanMinutes($start, $end, false);
        } elseif ($this->spans->isNightDiff($requiredIn) && $requiredIn < $ndEndSameDay && $requiredOut > $ndEndSameDay) {
            // Regular schedule with an early ND start.
            $start = $renderedIn > $requiredIn ? $renderedIn : $requiredIn;
            $end = $ndEndSameDay;
            $minutes += $this->spans->spanMinutes($start, $end, false);
        } elseif ($this->spans->isNightDiff($requiredOut) && (int) $requiredOut->format('H') < 6) {
            // Regular schedule with a morning ND log-out.
            $start = $requiredIn < $ndStart ? $ndStart : $requiredIn;
            $end = $requiredOut;
            $minutes += $this->spans->spanMinutes($start, $end, false);
        }

        return $minutes;
    }

    /**
     * Same-day filing sections: between, early, late, next-day, and the
     * full-window catch-all. Runs in this exact order, adding straight onto
     * the caller's running $total, because each section can short-circuit
     * the WHOLE computation (returns true = "stop now") when the day has
     * no rendered logs and no OB to fall back on — at that point $total
     * must still hold whatever earlier sections in this same filing (and
     * earlier filings) already contributed.
     */
    private function sameDayFilingMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        DateTime $ndStart,
        DateTime $ndEndSameDay,
        DateTime $ndEnd,
        bool $computedNdInRegularDay,
        int &$total
    ): bool {
        $inBetween = $this->isBetweenNdWindow($filing, $filingFrom, $filingTo, $ndStart, $ndEnd);

        if (!$day->isAbsent()) {
            $isEarly = $this->spans->isNightDiff($filingFrom) && $this->spans->isNightDiff($day->renderedIn);
            $isLate = $this->spans->isNightDiff($filingTo);
            $isNextDay = $day->renderedOut > $ndEnd && $filingTo > $ndEnd;
        } else {
            $isEarly = $this->spans->isNightDiff($filingFrom);
            $isLate = $this->spans->isNightDiff($filingTo);
            $isNextDay = $filingTo > $ndEnd;
        }

        if ($inBetween) {
            $minutes = $this->betweenMinutes($day, $filingFrom, $filingTo, $ob);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        if ($isEarly && (int) $filingFrom->format('H') < 6 && !$inBetween) {
            $minutes = $this->earlyMinutes($day, $filing, $filingFrom, $filingTo, $ob, $ndEndSameDay, $computedNdInRegularDay);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        if ($isLate && !$inBetween) {
            $minutes = $this->lateMinutes($day, $filingFrom, $filingTo, $ob, $ndStart, $ndEnd, $computedNdInRegularDay);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        if ($isNextDay) {
            $minutes = $this->nextDayMinutes($day, $filing, $filingFrom, $filingTo, $ob, $ndStart, $computedNdInRegularDay);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        if ($day->renderedCount > 0) {
            $total += $this->fullWindowMinutes($day, $filingFrom, $filingTo, $ndStart, $ndEnd);
        }

        return false;
    }

    /**
     * Next-day filing sections: only "between" and "early" exist on this
     * side in legacy — no late/next-day/full-window handling. See
     * sameDayFilingMinutes() for why $total is mutated by reference.
     */
    private function nextDayFilingMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        DateTime $ndStart,
        DateTime $ndEndSameDay,
        DateTime $ndEnd,
        int &$total
    ): bool {
        $inBetween = $this->isBetweenNdWindow($filing, $filingFrom, $filingTo, $ndStart, $ndEnd);

        // Legacy computes the same isEarly expression whether or not the
        // day is absent here; isLate/isNextDay are read nowhere in this
        // branch, so they are not reproduced.
        $isEarly = $this->spans->isNightDiff($filingFrom);

        if ($inBetween) {
            $minutes = $this->betweenMinutes($day, $filingFrom, $filingTo, $ob);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        if ($isEarly && (int) $filingFrom->format('H') < 6 && !$inBetween) {
            $minutes = $this->earlyMinutes($day, $filing, $filingFrom, $filingTo, $ob, $ndEndSameDay, false);
            if ($minutes === null) {
                return true;
            }
            $total += $minutes;
        }

        return false;
    }

    private function isBetweenNdWindow(object $filing, DateTime $filingFrom, DateTime $filingTo, DateTime $ndStart, DateTime $ndEnd): bool
    {
        if (!$this->spans->isNightDiff($filing->tFrom) || !$this->spans->isNightDiff($filing->tTo)) {
            return false;
        }

        return ($filingFrom >= $ndStart && $filingFrom < $ndEnd) && ($filingTo > $ndStart && $filingTo <= $ndEnd);
    }

    /** Shared by the same-day and next-day "between" sections — identical in legacy. */
    private function betweenMinutes(TimekeepingDay $day, DateTime $filingFrom, DateTime $filingTo, $ob): ?int
    {
        $start = $day->renderedIn;
        $end = $day->renderedOut;

        if ($day->renderedCount > 1) {
            if ($filingFrom > $start) {
                $start = $filingFrom;
            }
            if ($filingTo < $end) {
                $end = $filingTo;
            }
        }

        if ($day->renderedCount === 0) {
            if (empty($ob)) {
                return null;
            }

            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            $start = $obFrom >= $filingFrom ? $obFrom : $filingFrom;
            $end = $filingTo <= $obTo ? $filingTo : $obTo;
        }

        return $this->spans->spanMinutes($start, $end, false);
    }

    /** Shared by the same-day and next-day "early" sections — identical in legacy. */
    private function earlyMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        DateTime $ndEndSameDay,
        bool $computedNdInRegularDay
    ): ?int {
        if ($day->renderedCount > 1) {
            $start = $filingFrom >= $day->renderedIn ? $filingFrom : $day->renderedIn;
            $end = $filingTo <= $day->renderedOut ? $filingTo : $day->renderedOut;

            if ($end > $ndEndSameDay && $end->format('Y-m-d') > $day->date) {
                $end = new DateTime($ndEndSameDay->format('Y-m-d H:i'));
                $end->modify('+1 day');
            } elseif ($end > $ndEndSameDay) {
                $end = $ndEndSameDay;
            }

            if ($computedNdInRegularDay && $day->requiredIn instanceof DateTime && $this->spans->isNightDiff($day->requiredIn)) {
                $end = $day->requiredIn;
            }

            return $this->spans->spanMinutes($start, $end, false);
        }

        if ($day->renderedCount === 0) {
            if (empty($ob)) {
                return null;
            }

            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            $start = $obFrom >= $filingFrom ? $obFrom : $filingFrom;
            $end = $filingTo <= $obTo ? $filingTo : $obTo;

            if ($end >= $ndEndSameDay) {
                $end = $ndEndSameDay;
            }

            return $this->spans->spanMinutes($start, $end, false);
        }

        return 0;
    }

    /** Same-day "late" section (no next-day equivalent in legacy). */
    private function lateMinutes(
        TimekeepingDay $day,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        DateTime $ndStart,
        DateTime $ndEnd,
        bool $computedNdInRegularDay
    ): ?int {
        if ($day->renderedCount > 1) {
            $start = $day->renderedIn;
            $end = $day->renderedOut;

            if ($computedNdInRegularDay && $day->requiredOut instanceof DateTime && $this->spans->isNightDiff($day->requiredOut)) {
                $start = $day->requiredOut;
            }

            $start = $filingFrom >= $start ? $filingFrom : $start;
            $start = $ndStart >= $start ? $ndStart : $start;

            if ($filingTo <= $end) {
                $end = $filingTo;
            }

            return $this->spans->spanMinutes($start, $end, false);
        }

        if ($day->renderedCount === 0 || $day->renderedCount === 1) {
            if (empty($ob)) {
                return null;
            }

            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            $start = $filingFrom >= $obFrom ? $filingFrom : $obFrom;
            $start = $ndStart >= $start ? $ndStart : $start;

            $end = $filingTo <= $obTo ? $filingTo : $obTo;
            $end = $end > $ndEnd ? $ndEnd : $end;

            return $this->spans->spanMinutes($start, $end, false);
        }

        return 0;
    }

    /**
     * Same-day "next-day" section (no next-day-filing equivalent in
     * legacy). B5 (kept, not fixed here): the no-rendered-logs branch
     * compares $filing->tFrom / $filing->tTo (raw strings) against
     * DateTime bounds. In PHP, an object operand is always "greater than" a
     * string, so this collapses to $start = $ndStart and
     * $end = later($ndStart, $obTo) — reproduced literally below rather
     * than pre-simplified, so a future fix to B5 has the original shape to
     * work from.
     */
    private function nextDayMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        DateTime $ndStart,
        bool $computedNdInRegularDay
    ): ?int {
        if ($day->renderedCount > 1) {
            $start = $day->renderedIn;
            $end = $day->renderedOut;

            if ($computedNdInRegularDay && $day->requiredOut instanceof DateTime && $this->spans->isNightDiff($day->requiredOut)) {
                $start = $day->requiredOut;
            }

            $start = $filingFrom >= $start ? $filingFrom : $start;
            $start = $ndStart >= $start ? $ndStart : $start;

            if ($filingTo <= $end) {
                $end = $filingTo;
            }

            return $this->spans->spanMinutes($start, $end, false);
        }

        if ($day->renderedCount === 0) {
            if (empty($ob)) {
                return null;
            }

            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            // B5: string vs DateTime comparisons, kept exactly as legacy.
            $start = $filing->tFrom >= $obFrom ? $obFrom : $filing->tFrom;
            $start = $ndStart >= $start ? $ndStart : $start;

            $end = $filing->tTo <= $obTo ? $obTo : $filing->tTo;
            $end = $ndStart >= $end ? $ndStart : $end;

            return $this->spans->spanMinutes($start, $end, false);
        }

        return 0;
    }

    /** Same-day catch-all: filing and rendered logs both span the whole ND window. */
    private function fullWindowMinutes(TimekeepingDay $day, DateTime $filingFrom, DateTime $filingTo, DateTime $ndStart, DateTime $ndEnd): int
    {
        if ($filingFrom <= $ndStart && $filingTo >= $ndEnd && $day->renderedIn <= $ndStart && $day->renderedOut >= $ndEnd) {
            return $this->spans->spanMinutes($ndStart, $ndEnd, false);
        }

        return 0;
    }

    /**
     * No filings at all: if the schedule expects a next-day log-out and the
     * regular shift didn't already earn ND, fall back to the rendered logs
     * (or the OB window when absent).
     *
     * B4 (kept, not fixed here): the rendered-logs branch computes a
     * window clamped to the ND boundaries but never uses it — it spans the
     * raw, unclamped rendered logs instead.
     *
     * Returns null to mean "stop now, return the day's total uncapped"
     * (mirrors legacy's `return $total;` in the no-OB case — that is B6:
     * it skips the daily cap). Otherwise returns the number of minutes to
     * add before the caller applies the daily cap.
     */
    private function nextDayNoFilingMinutes(
        TimekeepingDay $day,
        $ob,
        DateTime $ndStart,
        DateTime $ndEndSameDay,
        DateTime $ndEnd,
        bool $computedNdInRegularDay
    ): ?int {
        if (!$day->nextDayLogOut || $computedNdInRegularDay) {
            return 0;
        }

        if (!$day->isAbsent() && $ndEnd->format('Y-m-d') === $day->renderedOut->format('Y-m-d')) {
            return $this->spans->spanMinutes($day->renderedIn, $day->renderedOut, false);
        }

        if ($day->isAbsent()) {
            if (empty($ob)) {
                return null;
            }

            $obFrom = new DateTime($ob->dDepTime);
            $obTo = new DateTime($ob->dArvTime);

            $isEarlyNd = $this->spans->isNightDiff($obFrom);
            $isLateNd = $this->spans->isNightDiff($obTo);

            if ($isEarlyNd || $isLateNd) {
                return $this->spans->spanMinutes($obFrom, $obTo, false);
            }
        }

        return 0;
    }
}
