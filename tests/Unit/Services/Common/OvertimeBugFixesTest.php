<?php

namespace Tests\Unit\Services\Common;

use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingOvertimeService;
use App\Services\Common\TimekeepingSpanService;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use PHPUnit\Framework\TestCase;

/**
 * Real-world cases Kerby traced through the refactored OT engine that
 * exposed two bugs the legacy engine still has (so these intentionally
 * diverge from OvertimeEngineEquivalenceTest, which proves the refactored
 * port matches legacy bug-for-bug on everything NOT covered here):
 *
 * - Bug 1: a single rendered punch + OB, with no real log-out, was resolved
 *   purely from OB ∩ filing — the punch itself was never consulted, so the
 *   engine couldn't tell whether it was a morning log-in or an evening
 *   log-out. Fixed via TimekeepingOvertimeService::singlePunchObWindow().
 *   Left untouched for next-day-ending schedules (endsNextDay() === true),
 *   which still go through the legacy-equivalent B2 path — unreviewed.
 *
 * - Bug 4 (B7): rest-day/holiday OT skipped its 60-minute meal-break
 *   deduction whenever the span touched night differential (22:00-06:00),
 *   even for a long, mostly-daytime span. Fixed by dropping the ND gate
 *   from deductBreaks().
 *
 * This service is pure (no DB), so plain PHPUnit is enough — no Laravel
 * bootstrap needed.
 */
class OvertimeBugFixesTest extends TestCase
{
    private TimekeepingOvertimeService $engine;

    protected function setUp(): void
    {
        parent::setUp();

        $math = new TimekeepingMathService();
        $this->engine = new TimekeepingOvertimeService(new TimekeepingSpanService($math), $math);
    }

    private function dt(string $date, string $time): DateTime
    {
        return new DateTime("{$date} {$time}");
    }

    private function requiredLogs(array $punches, int $nextDayLogOut = 0): array
    {
        $punches = array_pad($punches, 4, null);
        $logs = ['LOG1' => $punches[0], 'LOG2' => $punches[1], 'LOG3' => $punches[2], 'LOG4' => $punches[3]];
        $noOfLogs = count(array_filter($logs, fn ($v) => $v !== null));
        $math = new TimekeepingMathService();

        return [
            'is_required' => $noOfLogs > 0,
            'min_and_max_logs' => $math->getMinAndMaxLogs(array_values($logs)),
            'no_of_logs' => $noOfLogs,
            'requiredLogs' => $logs,
            'schedule' => (object) ['NextDayLogOut' => $nextDayLogOut, 'isFlexi' => 0],
        ];
    }

    private function renderedLogs(array $punches): array
    {
        $punches = array_pad($punches, 4, null);
        $logs = ['LOG1' => $punches[0], 'LOG2' => $punches[1], 'LOG3' => $punches[2], 'LOG4' => $punches[3]];
        $noOfLogs = count(array_filter($logs, fn ($v) => $v !== null));
        $math = new TimekeepingMathService();

        return [
            'min_and_max_logs' => $math->getMinAndMaxLogs(array_values($logs)),
            'no_of_logs' => $noOfLogs,
            'renderedLogs' => $logs,
            'dtr_info' => null,
        ];
    }

    private function filing(string $from, string $to): Fluent
    {
        return new Fluent(['tFrom' => $from, 'tTo' => $to, 'OvPurpose' => 'OT']);
    }

    private function ob(string $depTime, string $arvTime): object
    {
        return (object) ['dDepTime' => $depTime, 'dArvTime' => $arvTime, 'EstNumDays' => 1, 'ExecArvDate' => $arvTime];
    }

    private function employee(int $levelId = 5): object
    {
        return (object) ['EmpID' => '1', 'LevelID' => $levelId];
    }

    /**
     * Case 1 (Kerby): single punch 5:20 AM (log-in), OB 5:00 AM - 1:30 AM
     * next day, filing 5:00 AM - midnight, regular day. The punch is <= OB
     * end, so it's a log-in: effective window [5:20 AM, OB end], clipped to
     * the filing -> [5:20 AM, midnight]. Early 5:30-8:00 = 150 (rounds up
     * from :20), late 18:00-midnight = 360. Total 510 — system showed 540.
     */
    public function test_single_punch_log_in_before_shift_bug1_fixed(): void
    {
        $date = '2026-08-01';
        $nextDate = '2026-08-02';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '18:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '05:20')]);
        $ob = $this->ob("{$date} 05:00", "{$nextDate} 01:30");
        $filings = new Collection([$this->filing("{$date} 05:00", "{$nextDate} 00:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), true);

        $this->assertSame(510, $result);
    }

    /**
     * Case 3 (Kerby): single punch 9:15 PM (log-out), OB 10 AM - 8 PM,
     * filing 6-9 PM, regular day. The punch is > OB end, so it's a
     * log-out: effective window [OB start, 9:15 PM], clipped to filing ->
     * [6 PM, 9 PM] = 180. System showed 0 (the punch was ignored entirely).
     */
    public function test_single_punch_log_out_after_shift_bug1_fixed(): void
    {
        $date = '2026-08-01';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '18:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '21:15')]);
        $ob = $this->ob("{$date} 10:00", "{$date} 20:00");
        $filings = new Collection([$this->filing("{$date} 18:00", "{$date} 21:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), true);

        $this->assertSame(180, $result);
    }

    /**
     * Case 6 (Kerby): single punch 5:20 AM (log-in), OB 5:30 PM - 1:47 PM
     * next day, filing 4 AM - 11 PM, regular day, 4-log schedule (shiftEnd
     * = LOG4 = 18:00). Punch <= OB end -> log-in: window [5:20 AM, OB end],
     * clipped to filing -> [5:20 AM, 11 PM]. Early 150, late 18:00-23:00 =
     * 300. Total 450.
     */
    public function test_single_punch_log_in_four_log_schedule_bug1_fixed(): void
    {
        $date = '2026-08-11';
        $nextDate = '2026-08-12';
        $required = $this->requiredLogs([
            $this->dt($date, '08:00'), $this->dt($date, '12:00'), $this->dt($date, '13:00'), $this->dt($date, '18:00'),
        ]);
        $rendered = $this->renderedLogs([$this->dt($date, '05:20')]);
        $ob = $this->ob("{$date} 17:30", "{$nextDate} 13:47");
        $filings = new Collection([$this->filing("{$date} 04:00", "{$date} 23:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), true);

        $this->assertSame(450, $result);
    }

    /**
     * Case 2 (Kerby): rest day, OB 6 AM - 11 PM, filing 6 AM - 11 PM,
     * absent (no rendered logs). The 17-hour span touches night
     * differential (11 PM is inside 22:00-06:00), which used to suppress
     * the meal-break deduction entirely (B7). System showed 1020 (full
     * span, break skipped); fixed value is 1020 - 60 = 960.
     */
    public function test_rest_day_meal_break_deducted_despite_nd_touch_bug4_fixed(): void
    {
        $date = '2026-08-17';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob("{$date} 06:00", "{$date} 23:00");
        $filings = new Collection([$this->filing("{$date} 06:00", "{$date} 23:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), true);

        $this->assertSame(960, $result);
    }

    /**
     * Regression guard: a rest-day span that does NOT touch night
     * differential must still lose the meal break — confirms the fix
     * didn't accidentally change the >= 5h / 60-minute rule itself, only
     * removed the ND gate around it.
     */
    public function test_rest_day_meal_break_still_deducted_without_nd_touch(): void
    {
        $date = '2026-08-06';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '14:00')]);
        $filings = new Collection([$this->filing("{$date} 08:00", "{$date} 14:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), true);

        // 6h span, >= 5h -> 360 - 60 = 300.
        $this->assertSame(300, $result);
    }

    /**
     * Bug 6 (Kerby, EmpID 1578, Aug 12): an OB from the PREVIOUS day
     * (Aug 11 05:00 — Aug 12 01:00) is returned by getBusinessTrip for
     * Aug 12 because the arrival date overlaps. The Mendoza case in
     * sameDayObWindow sets start = obFrom = Aug 11 05:00, inflating the
     * window from ~3h to ~40h (early 1620m + late 210m = 1830m).
     *
     * Fixed by clamping start/end to the filing bounds before returning.
     * Window becomes [18:00, 21:00] → late only = spanMinutes(18:00, 21:00)
     * = 180m (not 1830).
     */
    public function test_cross_day_ob_clamped_to_filing_bounds_bug6_fixed(): void
    {
        $date = '2026-08-12';
        $prevDate = '2026-08-11';

        // 4-log schedule: 08:00, 12:00, 13:00, 18:00
        $required = $this->requiredLogs([
            $this->dt($date, '08:00'), $this->dt($date, '12:00'),
            $this->dt($date, '13:00'), $this->dt($date, '18:00'),
        ]);

        // Rendered: 08:10, 12:16, 12:19, 21:36 — renderedIn=08:10, renderedOut=21:36
        $rendered = $this->renderedLogs([
            $this->dt($date, '08:10'), $this->dt($date, '12:16'),
            $this->dt($date, '12:19'), $this->dt($date, '21:36'),
        ]);

        // OB from Aug 11 05:00 to Aug 12 01:00 — cross-day, returned for Aug 12
        $ob = $this->ob("{$prevDate} 05:00", "{$date} 01:00");

        // OT filing: 18:00–21:00 on Aug 12
        $filings = new Collection([$this->filing("{$date} 18:00", "{$date} 21:00")]);

        $result = $this->engine->computeOverTime($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), true);

        $this->assertSame(180, $result);
    }
}
