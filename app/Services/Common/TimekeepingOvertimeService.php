<?php

namespace App\Services\Common;

use DateTime;
use Illuminate\Support\Collection;

/**
 * Daily overtime computation. Split out of the legacy
 * ComputationCtrl::computeOverTime (frozen there as the rollback engine —
 * see config('timekeeper.overtime_engine')).
 *
 * Behavior is unchanged from legacy, including known bugs B1, B2, B3, B8,
 * B9 and suspected defect S1 (see the inline `// B#`/`// S1` markers). None
 * of those are fixed here — that is a separate, reviewable change once
 * this port has been proven equivalent to legacy.
 *
 * Leave credits: legacy re-derives sick/vacation/emergency leave usage
 * inside this method via three extra DB queries per employee-day, purely
 * to compute a "does the employee still have leave credit" flag — the
 * controller already runs the same queries a few lines later for payroll.
 * The caller now computes that flag once (see ComputationCtrl) and passes
 * it in as $hasLeaveCredits, dropping the duplicate queries. This changes
 * nothing about the VALUE of the flag, only how many times it's computed.
 *
 * DRY note on the early/late OT split: a close read shows the "13
 * duplicated blocks" are really three variants that differ in more than
 * formatting — a strict `<` vs `<=` guard, and whether the temp bound is
 * taken from the OB/rendered window ($date1/$date2) or the raw filing
 * ($otFrom/$otTo). Each variant IS byte-identical across its own repeats,
 * so those are shared below (obPrimaryEarlyLate, walkInEarlyLate,
 * applyHalfDayLeave); the three variants themselves are kept distinct
 * rather than forced into one parameterized method, which would trade a
 * small line-count win for real risk of miscomputing payroll.
 */
class TimekeepingOvertimeService
{
    /** Overtime is credited only if the day's total reaches one hour. */
    private const MIN_OT_MINUTES = 60;

    /**
     * Supervisors and above (LevelID <= 3) are credited overtime only if
     * the day's total reaches three hours.
     * TODO(HR): confirm — this is inconsistent with the per-filing version
     * of the same rule, which was disabled ("ayaw na nila mag adjustment").
     */
    private const SUPERVISOR_MAX_LEVEL = 3;
    private const SUPERVISOR_MIN_OT_MINUTES = 180;

    public function __construct(
        private readonly TimekeepingSpanService $spans,
        private readonly TimekeepingMathService $math,
    ) {}

    public function computeOverTime(
        string $date,
        array $requiredLogs,
        array $renderedLogs,
        $ob,
        bool $isHoliday,
        Collection $filings,
        Collection $wfh,
        object $employee,
        bool $hasLeaveCredits
    ): int {
        $day = TimekeepingDay::fromLogs($date, $requiredLogs, $renderedLogs, $isHoliday);
        $isNoLogOut = $this->isNoLogOut($day, $employee);

        if ($day->isRegularDay() && $isNoLogOut && !$ob) {
            return 0;
        }

        $filings = TimekeepingSpanService::uniqueFilings($filings);

        // B3 (kept, not fixed): $wfh is always a Collection (an object), so
        // `!$wfh` is always false and this guard never actually fires.
        // Legacy's real behavior for "absent, no OB, no WFH" comes entirely
        // from the walk-in branch's `if ($isAbsent) return 0;` further
        // down — reproduced literally here rather than "fixed" to
        // `$wfh->isEmpty()`.
        if ($day->isAbsent() && !$ob && !$wfh) {
            return 0;
        }

        if ($filings->isEmpty()) {
            return 0;
        }

        // B1 (kept, not fixed): only the LAST filing's span is measured
        // against the 60-minute floor — each iteration overwrites rather
        // than accumulates. $type is literal null here, so the meal-break
        // deduction applies whenever the day is a rest day or holiday,
        // regardless of whether this particular span touches ND.
        $filedMinutes = 0;
        foreach ($filings as $filing) {
            $filedMinutes = $this->spans->spanMinutes(
                new DateTime($filing->tFrom),
                new DateTime($filing->tTo),
                $day->isRestDay() || $day->isHoliday,
            );
        }
        if ($filedMinutes < self::MIN_OT_MINUTES) {
            return 0;
        }

        $totalHoursRendered = $this->math->getTotalHours(['min' => $day->renderedIn, 'max' => $day->renderedOut]);

        // B8 (kept, not fixed): legacy leaves these two undefined unless
        // the guard passes, and reads them anyway inside
        // sameDayObSinglePunchLate() when the guard fails elsewhere. Pre-
        // declaring them as null here reproduces the same runtime VALUE
        // (an undefined PHP variable also reads as null) without the
        // "undefined variable" warning noise.
        $requiredMinByHour = null;
        $requiredMaxByHour = null;
        if ($day->renderedOut instanceof DateTime && $day->requiredIn instanceof DateTime) {
            $requiredMaxByHour = $day->requiredOut->format('H:i');
            $requiredMinByHour = $day->requiredIn->format('H:i');
        }

        $nextDayDate = new DateTime($date);
        $nextDayDate->modify('+1 day');

        $dayMinutes = 0;

        foreach ($filings as $filing) {
            $filingFrom = new DateTime($filing->tFrom);
            $filingTo = new DateTime($filing->tTo);

            if ($filingFrom->format('Y-m-d') === $date) {
                $minutes = $this->sameDayFilingMinutes(
                    $day,
                    $filing,
                    $filingFrom,
                    $filingTo,
                    $ob,
                    $wfh,
                    $isNoLogOut,
                    $filings->count(),
                    $totalHoursRendered,
                    $hasLeaveCredits,
                    $requiredMinByHour,
                    $requiredMaxByHour,
                );
            } elseif ($filingFrom->format('Y-m-d') === $nextDayDate->format('Y-m-d')) {
                $minutes = $this->nextDayFilingMinutes($day, $filing, $filingFrom, $filingTo, $ob, $wfh, $isNoLogOut);
            } else {
                $minutes = 0;
            }

            // The walk-in branch's `if ($isAbsent) return 0;` aborts the
            // WHOLE method, discarding every other filing's contribution —
            // reproduced by bailing out of the loop immediately.
            if ($minutes === null) {
                return 0;
            }

            $dayMinutes += $minutes;
        }

        if ($dayMinutes < self::MIN_OT_MINUTES) {
            return 0;
        }

        if ((int) $employee->LevelID <= self::SUPERVISOR_MAX_LEVEL && $dayMinutes < self::SUPERVISOR_MIN_OT_MINUTES) {
            return 0;
        }

        return $dayMinutes;
    }

    /**
     * S1 (kept, not fixed): when exactly 3 punches were rendered, legacy
     * checks whether two of them share the same hour and, if so, treats
     * the day as if only 2 were rendered. The loop bounds on the FILTERED
     * (non-null) punch count but indexes the UNFILTERED punches array — if
     * the missing punch is LOG2 or LOG3 rather than LOG4, the "next" log
     * can be null and `->format('H')` fatals exactly as it does in legacy.
     */
    private function isNoLogOut(TimekeepingDay $day, object $employee): bool
    {
        if ($day->isAbsent()) {
            return false;
        }

        $renderedCount = $day->renderedCount;

        if ($renderedCount === 3) {
            $logs = array_values($day->renderedPunches);
            $validLogs = array_filter($logs, fn($log) => $log !== null);

            for ($i = 0; $i < count($validLogs) - 1; $i++) {
                if ($logs[$i]->format('H') === $logs[$i + 1]->format('H')) {
                    $renderedCount = 2;
                }
            }
        }

        return ($renderedCount === 3 && (int) $employee->LevelID === 4) || $day->hasSinglePunch();
    }

    private function sameDayFilingMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        Collection $wfh,
        bool $isNoLogOut,
        int $filingCount,
        float|int $totalHoursRendered,
        bool $hasLeaveCredits,
        ?string $requiredMinByHour,
        ?string $requiredMaxByHour
    ): ?int {
        if (!empty($ob)) {
            return $this->sameDayObMinutes(
                $day,
                $filing,
                $filingFrom,
                $filingTo,
                $ob,
                $isNoLogOut,
                $filingCount,
                $totalHoursRendered,
                $hasLeaveCredits,
                $requiredMinByHour,
                $requiredMaxByHour,
            );
        }

        return $this->walkInMinutes($day, $filingFrom, $filingTo, $wfh, $filingCount, $totalHoursRendered, $hasLeaveCredits);
    }

    private function nextDayFilingMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        $ob,
        Collection $wfh,
        bool $isNoLogOut
    ): ?int {
        if (!empty($ob)) {
            return $this->nextDayObMinutes($day, $filingFrom, $filingTo, $ob, $isNoLogOut);
        }

        return $this->walkInMinutes($day, $filingFrom, $filingTo, $wfh, filingCount: 1, totalHoursRendered: 0, hasLeaveCredits: false);
    }

    /**
     * Same-day filing, OB on file. Three rendered-log shapes, each ending
     * in the shared obPrimaryEarlyLate() split except the single-punch
     * shape, which carries its own next-day-required-out adjustment
     * (Mariano/Samson case, B2).
     */
    private function sameDayObMinutes(
        TimekeepingDay $day,
        object $filing,
        DateTime $filingFrom,
        DateTime $filingTo,
        object $ob,
        bool $isNoLogOut,
        int $filingCount,
        float|int $totalHoursRendered,
        bool $hasLeaveCredits,
        ?string $requiredMinByHour,
        ?string $requiredMaxByHour
    ): int {
        $obFrom = new DateTime($ob->dDepTime);
        $obTo = new DateTime($ob->dArvTime);

        $window = $this->sameDayObWindow($day, $filingFrom, $filingTo, $obFrom, $obTo);

        if ($day->isRestDay() || $day->isHoliday) {
            return $this->spans->spanMinutes($window[0], $window[1], $this->deductBreaks($day));
        }

        // "has OT, OB, and not a rest day" from here on.
        if ($day->renderedCount === 0) {
            $window = $this->obClippedToFiling($obFrom, $obTo, $filingFrom, $filingTo);
            [$early, $late] = $this->obPrimaryEarlyLate($day, $window[0], $window[1]);

            return $early + $late;
        }

        if ($isNoLogOut && $day->renderedCount === 1) {
            // B2 (kept, not fixed): next-day-shift schedules still go
            // through the old OB-only window and the shiftStart mutation
            // below — unreviewed for those schedules. Every other schedule
            // uses the corrected window, which considers the punch itself.
            if ($day->endsNextDay()) {
                $window = $this->obClippedToFiling($obFrom, $obTo, $filingFrom, $filingTo);

                return $this->sameDayObSinglePunchEarlyLate($day, $window[0], $window[1], $requiredMinByHour, $requiredMaxByHour);
            }

            $window = $this->singlePunchObWindow($day->renderedIn, $obFrom, $obTo, $filingFrom, $filingTo);
            [$early, $late] = $this->obPrimaryEarlyLate($day, $window[0], $window[1]);

            return $early + $late;
        }

        if ($day->renderedCount > 1) {
            [$early, $late] = $this->obPrimaryEarlyLate($day, $window[0], $window[1]);
            [$early, $late] = $this->applyLongBreakSplit($day, $filingCount, $filingFrom, $filingTo, requireDistinctHours: false, early: $early, late: $late);
            [$early, $late] = $this->applyHalfDayLeave($day, $window[0], $window[1], $filingFrom, $filingTo, $totalHoursRendered, $hasLeaveCredits, $early, $late);

            return $early + $late;
        }

        return 0;
    }

    /**
     * Next-day filing, OB on file. Simpler than the same-day case: one
     * rendered shape (no-logout, uses a direct span; otherwise
     * obPrimaryEarlyLate) and no long-break or half-day-leave overrides.
     */
    private function nextDayObMinutes(TimekeepingDay $day, DateTime $filingFrom, DateTime $filingTo, object $ob, bool $isNoLogOut): int
    {
        $obFrom = new DateTime($ob->dDepTime);
        $obTo = new DateTime($ob->dArvTime);

        $window = $this->nextDayObWindow($day, $filingFrom, $filingTo, $obFrom, $obTo);

        if ($day->isRestDay() || $day->isHoliday) {
            return $this->spans->spanMinutes($window[0], $window[1], $this->deductBreaks($day));
        }

        if ($isNoLogOut) {
            if ($day->renderedCount === 1) {
                $window = $this->singlePunchObWindow($day->renderedIn, $obFrom, $obTo, $filingFrom, $filingTo);
                [$early, $late] = $this->obPrimaryEarlyLate($day, $window[0], $window[1]);

                return $early + $late;
            }

            // S1 collapse case (3 rendered punches, LevelID 4): no single
            // punch to anchor a direction from, so this keeps the
            // OB-clipped-to-filing window used before the single-punch fix.
            $start = $obFrom >= $filingFrom ? $obFrom : $filingFrom;
            $end = ($obTo <= $filingTo && $obTo >= $filingFrom) ? $obTo : $filingTo;

            return $this->spans->spanMinutes($start, $end, false);
        }

        [$early, $late] = $this->obPrimaryEarlyLate($day, $window[0], $window[1]);

        return $early + $late;
    }

    /**
     * The OB-vs-rendered-vs-required window juggling shared by the
     * same-day and next-day OB branches, before any rest-day/regular-day
     * split. Ported verbatim, including the Balinton/Mendoza/Lumanglas
     * named cases.
     */
    private function sameDayObWindow(TimekeepingDay $day, DateTime $filingFrom, DateTime $filingTo, DateTime $obFrom, DateTime $obTo): array
    {
        $start = $filingFrom;
        $end = $filingTo;

        if (!$day->isAbsent()) {
            $start = $filingFrom > $day->renderedIn ? $filingFrom : $day->renderedIn;
            $end = $filingTo <= $day->renderedOut ? $filingTo : $day->renderedOut;

            if ($day->renderedCount < $day->requiredCount) {
                $end = $filingTo <= $obTo ? $filingTo : $obTo;

                if ($day->renderedOut > $day->shiftEnd) {
                    $end = $day->renderedOut <= $filingTo ? $day->renderedOut : $filingTo;
                }
            }

            if (
                $day->renderedOut instanceof DateTime && $day->shiftEnd instanceof DateTime
                && $day->renderedOut < $day->shiftEnd
                && ($obFrom > $day->renderedOut && $obFrom > $day->shiftEnd)
            ) {
                $end = $filingTo <= $obTo ? $filingTo : $obTo;

                if ($day->renderedOut > $day->shiftEnd) {
                    $end = $day->renderedOut <= $filingTo ? $day->renderedOut : $filingTo;
                }
            }

            $obHours = $obFrom->diff($obTo);
            $totalObHours = ($obHours->days * 24) + $obHours->h + ($obHours->i / 60);

            // Case: Jun 12, 2025 - Balinton (1489). If the employee has no
            // real log-in or log-out, the OB is the basis for the logs;
            // this identifies whether the single rendered punch is the
            // login or the logout.
            if ($day->renderedCount === 1 && ($day->isRestDay() || $day->isHoliday)) {
                if ($totalObHours <= 24) {
                    if ($day->renderedIn > $obTo) {
                        $start = $obFrom;
                        $end = $day->renderedIn;
                    }
                    if ($day->renderedIn < $obFrom) {
                        $start = $day->renderedIn;
                        $end = $obTo;
                    }
                } else {
                    $start = $filingFrom;
                    $end = $filingTo;
                }
            }

            if ($totalObHours <= 24) {
                // Case: Mendoza (329), June.
                if ((!$day->isRestDay() || !$day->isHoliday) && $day->renderedIn && $day->shiftStart) {
                    if ($day->renderedIn > $day->shiftStart) {
                        if ($obFrom < $day->shiftStart) {
                            $start = $obFrom;
                        }
                        $end = $day->renderedOut;
                    }

                    if ($day->renderedOut < $day->shiftEnd) {
                        if ($obTo > $day->shiftEnd) {
                            $end = $obTo;
                            if ($day->renderedOut < $obTo) {
                                if ($day->renderedOut >= $obFrom) {
                                    $end = $day->renderedOut;
                                }
                            }
                        }
                        $start = $day->renderedIn;
                    }
                }

                // Case: Lumanglas (1395), June.
                if (($day->isHoliday || $day->isRestDay()) && $day->renderedIn && $day->renderedOut) {
                    if ($day->renderedIn != $day->renderedOut) {
                        if ($obFrom < $day->renderedIn && $obTo < $day->renderedOut) {
                            if ($obFrom < $day->renderedIn) {
                                $start = $filingFrom;
                            }
                            $end = $day->renderedOut <= $filingTo ? $day->renderedOut : $filingTo;
                        }

                        if ($obTo > $day->renderedOut && $obFrom > $day->renderedIn) {
                            if ($filingTo > $obTo) {
                                $end = $obTo;
                                if ($day->renderedOut > $end) {
                                    $end = $day->renderedOut;
                                }
                            }
                            $start = $day->renderedIn;
                        }
                    }
                }
            }
        } else {
            $start = $obFrom >= $filingFrom ? $obFrom : $filingFrom;
            $end = $obTo <= $filingTo ? $obTo : $filingTo;
        }

        // Cross-day OBs (returned by getBusinessTrip because the arrival date
        // overlaps) can push start/end outside the filing bounds via the named
        // cases above. Clamp back to the filed OT period.
        if ($start < $filingFrom) {
            $start = $filingFrom;
        }
        if ($end > $filingTo) {
            $end = $filingTo;
        }

        return [$start, $end];
    }

    /**
     * The next-day OB branch's window computation — deliberately NOT
     * shared with sameDayObWindow(). Legacy's next-day branch only carries
     * the first "rendered has fewer logs than required" adjustment; it has
     * no second adjustment block and none of the Balinton/Mendoza/
     * Lumanglas special cases.
     */
    private function nextDayObWindow(TimekeepingDay $day, DateTime $filingFrom, DateTime $filingTo, DateTime $obFrom, DateTime $obTo): array
    {
        $start = $filingFrom;
        $end = $filingTo;

        if (!$day->isAbsent()) {
            $start = $filingFrom > $day->renderedIn ? $filingFrom : $day->renderedIn;
            $end = $filingTo <= $day->renderedOut ? $filingTo : $day->renderedOut;

            if ($day->renderedCount < $day->requiredCount) {
                $end = $filingTo <= $obTo ? $filingTo : $obTo;

                if ($day->renderedOut > $day->shiftEnd) {
                    $end = $day->renderedOut <= $filingTo ? $day->renderedOut : $filingTo;
                }
            }
        } else {
            $start = $obFrom >= $filingFrom ? $obFrom : $filingFrom;
            $end = $obTo <= $filingTo ? $obTo : $filingTo;
        }

        return [$start, $end];
    }

    /** OB bounds when inside the filing, else the filing's own bounds. */
    private function obClippedToFiling(DateTime $obFrom, DateTime $obTo, DateTime $filingFrom, DateTime $filingTo): array
    {
        $start = ($obFrom >= $filingFrom && $obFrom <= $filingTo) ? $obFrom : $filingFrom;
        $end = ($obTo <= $filingTo && $obTo >= $filingFrom) ? $obTo : $filingTo;

        return [$start, $end];
    }

    /**
     * Bug 1 fix: a single rendered punch with no real log-out can't tell us
     * on its own whether the employee logged IN or OUT — but its position
     * relative to the OB window does. A punch at or before the OB end is
     * the morning arrival (window runs punch -> OB end); a punch after the
     * OB end is the evening departure (window runs OB start -> punch). The
     * merged window is then clipped to the OT filing bounds.
     */
    private function singlePunchObWindow(DateTime $punch, DateTime $obFrom, DateTime $obTo, DateTime $filingFrom, DateTime $filingTo): array
    {
        if ($punch <= $obTo) {
            $effectiveStart = $punch;
            $effectiveEnd = $obTo;
        } else {
            $effectiveStart = $obFrom;
            $effectiveEnd = $punch;
        }

        $start = $effectiveStart > $filingFrom ? $effectiveStart : $filingFrom;
        $end = $effectiveEnd < $filingTo ? $effectiveEnd : $filingTo;

        return [$start, $end];
    }

    /**
     * The OB-branch early/late split: strict `<` on both bounds, and the
     * temp bound is taken from the OB/rendered window ($windowEnd /
     * $windowStart), not the raw filing. Shared verbatim by all three
     * same-day OB rendered-shapes and the next-day OB shape.
     */
    private function obPrimaryEarlyLate(TimekeepingDay $day, DateTime $windowStart, DateTime $windowEnd): array
    {
        $early = 0;
        $late = 0;

        if ($windowStart < $day->shiftStart && $windowStart < $day->shiftEnd) {
            $segmentEnd = $day->shiftStart <= $windowEnd ? $day->shiftStart : $windowEnd;
            $early = $this->spans->spanMinutes($windowStart, $segmentEnd, false);
        }

        if ($windowEnd >= $day->shiftStart && $windowEnd >= $day->shiftEnd) {
            $segmentStart = $day->shiftEnd >= $windowStart ? $day->shiftEnd : $windowStart;
            $late = $this->spans->spanMinutes($segmentStart, $windowEnd, false);
        }

        return [$early, $late];
    }

    /**
     * Same-day OB, single rendered punch (no real log-out). Carries the
     * Mariano/Samson adjustment (B2, kept, not fixed): when the filing's
     * late-OT end falls strictly between the required log window, legacy
     * mutates the shift's start DateTime in place via `->modify('+1 day')`
     * — TimekeepingDay never clones its DateTime properties specifically
     * so this mutation propagates to every later read of $day->shiftStart,
     * exactly as it does to $requiredMinLog in legacy.
     */
    private function sameDayObSinglePunchEarlyLate(TimekeepingDay $day, DateTime $windowStart, DateTime $windowEnd, ?string $requiredMinByHour, ?string $requiredMaxByHour): int
    {
        $early = 0;
        $late = 0;

        if ($windowStart < $day->shiftStart && $windowStart < $day->shiftEnd) {
            $segmentEnd = $day->shiftStart <= $windowEnd ? $day->shiftStart : $windowEnd;
            $early = $this->spans->spanMinutes($windowStart, $segmentEnd, false);
        }

        if ($windowEnd >= $day->shiftStart && $windowEnd >= $day->shiftEnd) {
            $segmentStart = $day->shiftEnd >= $windowStart ? $day->shiftEnd : $windowStart;

            // B2 (kept, not fixed): mutates $day->shiftStart in place.
            if (
                $day->endsNextDay()
                && $windowEnd->format('H:i') > $requiredMinByHour
                && $windowEnd->format('H:i') < $requiredMaxByHour
            ) {
                $windowEnd = $day->shiftStart->modify('+1 day');
            }

            $late = $this->spans->spanMinutes($segmentStart, $windowEnd, false);
        }

        return $early + $late;
    }

    /**
     * "No OB, just a regular filing" — shared by same-day and next-day
     * filings.
     *
     * Returns null when the day is absent and there is no WFH filed — that
     * is legacy's `if ($isAbsent) return 0;`, which aborts the WHOLE
     * computation, not just this filing.
     */
    private function walkInMinutes(
        TimekeepingDay $day,
        DateTime $filingFrom,
        DateTime $filingTo,
        Collection $wfh,
        int $filingCount,
        float|int $totalHoursRendered,
        bool $hasLeaveCredits
    ): ?int {
        if ($wfh->isNotEmpty()) {
            $start = $filingFrom;
            $end = $filingTo;
        } else {
            if ($day->isAbsent()) {
                return null;
            }

            $start = $filingFrom > $day->renderedIn ? $filingFrom : $day->renderedIn;
            $end = $filingTo <= $day->renderedOut ? $filingTo : $day->renderedOut;
        }

        if ($day->isRestDay() || $day->isHoliday) {
            return $this->spans->spanMinutes($start, $end, $this->deductBreaks($day));
        }

        [$early, $late] = $this->walkInEarlyLate($day, $start, $end, $filingFrom, $filingTo);
        [$early, $late] = $this->applyLongBreakSplit($day, $filingCount, $filingFrom, $filingTo, requireDistinctHours: true, early: $early, late: $late);
        [$early, $late] = $this->applyHalfDayLeave($day, $start, $end, $filingFrom, $filingTo, $totalHoursRendered, $hasLeaveCredits, $early, $late);

        return $early + $late;
    }

    /**
     * The walk-in early/late split: `<=` on the upper bound (unlike the OB
     * variant's strict `<`), and the temp bound is taken from the raw
     * filing ($filingFrom/$filingTo), not the clamped window.
     */
    private function walkInEarlyLate(TimekeepingDay $day, DateTime $start, DateTime $end, DateTime $filingFrom, DateTime $filingTo): array
    {
        $early = 0;
        $late = 0;

        if ($start < $day->shiftStart && $start <= $day->shiftEnd) {
            $segmentEnd = $day->shiftStart <= $filingTo ? $day->shiftStart : $filingTo;
            $early = $this->spans->spanMinutes($start, $segmentEnd, false);
        }

        if ($end >= $day->shiftStart && $end >= $day->shiftEnd) {
            $segmentStart = $day->shiftEnd >= $filingFrom ? $day->shiftEnd : $filingFrom;
            $late = $this->spans->spanMinutes($segmentStart, $end, false);
        }

        return [$early, $late];
    }

    /**
     * "Overtime spans a break of more than an hour between LOG2 and LOG3" —
     * split the early/late OT by which side of the break each log pair
     * falls on, instead of by the shift bounds. Only applies with exactly
     * 4 rendered punches and a single filing for the day.
     *
     * $requireDistinctHours is the "boss abi lopez" guard: the walk-in
     * branch additionally requires LOG1≠LOG2 and LOG3≠LOG4 by hour before
     * trusting the logs; the OB branch does not.
     */
    private function applyLongBreakSplit(TimekeepingDay $day, int $filingCount, DateTime $filingFrom, DateTime $filingTo, bool $requireDistinctHours, int $early, int $late): array
    {
        if ($day->renderedCount < 4 || $filingCount !== 1) {
            return [$early, $late];
        }

        [$log1, $log2, $log3, $log4] = array_values($day->renderedPunches);

        if ($requireDistinctHours && !($log1->format('H') !== $log2->format('H') && $log3->format('H') !== $log4->format('H'))) {
            return [$early, $late];
        }

        if ($this->math->getTotalHours(['min' => $log2, 'max' => $log3]) > 1) {
            $early = $this->logSegmentMinutes($day, $log1, $log2, $filingFrom, $filingTo);
            $late = $this->logSegmentMinutes($day, $log3, $log4, $filingFrom, $filingTo);
        }

        return [$early, $late];
    }

    /** Ported from legacy's overtimeIntervalsByLogs(). */
    private function logSegmentMinutes(TimekeepingDay $day, DateTime $segmentStart, DateTime $segmentEnd, DateTime $filingFrom, DateTime $filingTo): int
    {
        $reqMin = new DateTime($day->requiredIn->format('Y-m-d H:i'));
        $reqMax = new DateTime($day->requiredOut->format('Y-m-d H:i'));

        $early = 0;
        $late = 0;

        $start = $segmentStart;
        $end = $segmentEnd;

        if ($start < $reqMin && $start <= $reqMax) {
            $temp = $reqMin <= $filingTo ? $reqMin : $filingTo;

            $reqMaxThisDay = clone $reqMax;
            $reqMaxThisDay->modify('-1 day');

            if ($start < $reqMin && $start < $reqMaxThisDay) {
                $start = $reqMaxThisDay;
            }

            $early = $this->spans->spanMinutes($start, $temp, false);
        }

        if ($end >= $reqMin && $end >= $reqMax) {
            if ($filingTo > $reqMax) {
                $temp = $reqMax >= $filingFrom ? $reqMax : $filingFrom;
                $late = $this->spans->spanMinutes($temp, $end, false);
            }
        }

        return $early + $late;
    }

    /**
     * "Half-day leave, then filed overtime": only kicks in when the day's
     * total rendered hours fall in [5, 8). Byte-identical wherever it
     * appears in legacy (OB and walk-in alike) — $windowStart/$windowEnd
     * are whatever window the calling branch had already computed (the
     * OB-clamped window for the OB branch, the rendered-clamped window for
     * walk-in); the temp bounds are taken from the raw filing
     * ($filingFrom/$filingTo) and from $day->renderedOut, never from the
     * window itself.
     */
    private function applyHalfDayLeave(
        TimekeepingDay $day,
        DateTime $windowStart,
        DateTime $windowEnd,
        DateTime $filingFrom,
        DateTime $filingTo,
        float|int $totalHoursRendered,
        bool $hasLeaveCredits,
        int $early,
        int $late
    ): array {
        if (!$hasLeaveCredits || $totalHoursRendered >= 8 || $totalHoursRendered < 5) {
            return [$early, $late];
        }

        if ($windowStart < $day->shiftStart && $windowStart <= $day->shiftEnd) {
            $segmentEnd = $day->shiftStart <= $filingTo ? $day->shiftStart : $filingTo;
            $early = $this->spans->spanMinutes($windowStart, $segmentEnd, false);
        }

        if ($windowEnd >= $day->shiftStart && $windowEnd >= $day->shiftEnd) {
            $segmentStart = $day->shiftEnd <= $day->renderedOut ? $day->shiftEnd : $filingFrom;
            $late = $this->spans->spanMinutes($segmentStart, $windowEnd, false);
        }

        return [$early, $late];
    }

    /**
     * Rest-day/holiday OT always loses the meal break (see
     * TimekeepingSpanService::spanMinutes for the >= 5h / 60-min rule).
     * B7 fix: previously gated on the span NOT touching night differential,
     * which meant any rest-day/holiday span crossing 22:00-06:00 skipped
     * the deduction entirely — even a 17-hour mostly-daytime span.
     */
    private function deductBreaks(TimekeepingDay $day): bool
    {
        return $day->isRestDay() || $day->isHoliday;
    }
}
