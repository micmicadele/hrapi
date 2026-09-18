<?php

namespace Tests\Unit\Services\Common;

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingOvertimeService;
use App\Services\Common\TimekeepingRecordLookupService;
use App\Services\Common\TimekeepingSpanService;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Tests\TestCase;

/**
 * Characterization test: proves TimekeepingOvertimeService (the new port)
 * returns byte-identical results to the frozen legacy
 * ComputationCtrl::computeOverTime across a broad scenario matrix.
 *
 * Legacy's computeOverTime queries the database (via
 * TimekeepingRecordLookupService::getLeave, three times, purely to derive
 * a "still has leave credit" flag) — that lookup is faked here so the test
 * never touches the real database. Every scenario below files no leave, so
 * legacy's own leave_credits stays 1 (true) throughout, matching the
 * $hasLeaveCredits the refactored engine is given directly.
 */
class OvertimeEngineEquivalenceTest extends TestCase
{
    private ComputationCtrl $legacy;
    private TimekeepingOvertimeService $refactored;

    protected function setUp(): void
    {
        parent::setUp();

        $this->legacy = new ComputationCtrl();
        $math = new TimekeepingMathService();
        $this->refactored = new TimekeepingOvertimeService(new TimekeepingSpanService($math), $math);

        // Legacy's computeOverTime calls recordLookup->getLeave() three
        // times purely to compute leave_credits. Faking it to "no leave
        // filed" keeps leave_credits at 1 (true) without touching the DB.
        $this->app->bind(TimekeepingRecordLookupService::class, fn () => new class extends TimekeepingRecordLookupService {
            public function getLeave(string $employeeId, string $transactionDate, string $type)
            {
                return new Collection([]);
            }
        });
    }

    private function dt(string $date, string $time): DateTime
    {
        return new DateTime("{$date} {$time}");
    }

    private function requiredLogs(array $punches, int $nextDayLogOut = 0, bool $isFlexi = false): array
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
            'schedule' => (object) ['NextDayLogOut' => $nextDayLogOut, 'isFlexi' => $isFlexi ? 1 : 0],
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

    private function ob(string $depTime, string $arvTime, float $estNumDays = 1): object
    {
        return (object) ['dDepTime' => $depTime, 'dArvTime' => $arvTime, 'EstNumDays' => $estNumDays, 'ExecArvDate' => $arvTime];
    }

    private function employee(int $levelId = 5): object
    {
        return (object) ['EmpID' => '1', 'LevelID' => $levelId];
    }

    private function assertEngineParity(
        string $date,
        array $requiredLogs,
        array $renderedLogs,
        $ob,
        bool $isHoliday,
        Collection $filings,
        Collection $wfh,
        object $employee,
        string $scenario
    ): void {
        $leave = (object) ['sl' => 30, 'vl' => 30, 'el' => 0];

        // Legacy signature: computeOverTime($tr_date, $required_logs, $rendered_logs, $ob, $isHoliday, $overtime, $isWFH, $ee_info, $leave)
        $legacyResult = $this->legacy->computeOverTime($date, $requiredLogs, $renderedLogs, $ob, $isHoliday, $filings, $wfh, $employee, $leave);

        // No leave filed in any scenario here, so legacy's own leave_credits stays true.
        $refactoredResult = $this->refactored->computeOverTime($date, $requiredLogs, $renderedLogs, $ob, $isHoliday, $filings, $wfh, $employee, true);

        $this->assertSame($legacyResult, $refactoredResult, "Scenario failed: {$scenario}");
    }

    public function test_regular_day_late_ot_filing(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '19:00')]);
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 19:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'regular day, late OT, no OB');
    }

    public function test_regular_day_early_ot_filing(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '09:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '07:00'), $this->dt($date, '17:00')]);
        $filings = new Collection([$this->filing("{$date} 07:00", "{$date} 09:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'regular day, early OT, no OB');
    }

    public function test_regular_day_ot_under_60_minutes_is_zero(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '17:30')]);
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 17:30")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'regular day, filed OT under 60 minutes');
    }

    public function test_rest_day_ot_with_meal_break_deduction(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '14:00')]);
        $filings = new Collection([$this->filing("{$date} 08:00", "{$date} 14:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'rest day OT >= 5h, meal break deducted');
    }

    public function test_holiday_ot_touching_night_diff(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt($date, '23:30')]);
        $filings = new Collection([$this->filing("{$date} 20:00", "{$date} 23:30")]);

        $this->assertEngineParity($date, $required, $rendered, null, true, $filings, new Collection(), $this->employee(), 'holiday OT touching ND (B7 path)');
    }

    public function test_absent_no_ob_no_wfh_returns_zero(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);
        $filings = new Collection([$this->filing("{$date} 08:00", "{$date} 17:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'absent, no OB, no WFH (B3 path)');
    }

    public function test_absent_with_wfh_filed(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([]);
        $filings = new Collection([$this->filing("{$date} 08:00", "{$date} 17:00")]);
        $wfh = new Collection([new Fluent(['Projcode' => '1_x'])]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, $wfh, $this->employee(), 'absent, WFH filed, rest day');
    }

    public function test_ob_no_rendered_logs_same_day(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob("{$date} 08:00", "{$date} 20:00");
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 20:00")]);

        $this->assertEngineParity($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), 'OB, no rendered logs, same-day filing');
    }

    public function test_ob_with_complete_rendered_logs(): void
    {
        // renderedCount(2) < requiredCount(4) triggers the "extend end via
        // OB" adjustment inside the general OB window computation.
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '12:00'), $this->dt($date, '13:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '16:30')]);
        $ob = $this->ob("{$date} 16:30", "{$date} 20:00");
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 20:00")]);

        $this->assertEngineParity($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), 'OB with complete rendered logs (renderedCount>1, extend-via-OB adjustment)');
    }

    public function test_ob_single_punch_no_logout_next_day_required_out(): void
    {
        // Exercises sameDayObSinglePunchEarlyLate() (renderedCount === 1).
        // Note: B2's actual mutation (`$requiredMinLog->modify('+1 day')`)
        // needs $windowEnd's hour to sit strictly between
        // $requiredMinByHour and $requiredMaxByHour as "H:i" STRINGS. For
        // an overnight schedule (20:00 -> 05:00) those bounds are already
        // in descending lexical order, so that range can never be
        // satisfied — B2 is structurally unreachable for this shift shape
        // and this scenario legitimately resolves to 0 on both engines.
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '05:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00')]);
        $ob = $this->ob("{$date} 20:00", '2026-01-06 07:00');
        $filings = new Collection([$this->filing("{$date} 20:00", '2026-01-06 07:00')]);

        $this->assertEngineParity($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), 'OB, single punch no logout, next-day-required-out (B2 path)');
    }

    public function test_next_day_filing_no_ob_walk_in(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $filings = new Collection([$this->filing('2026-01-06 00:00', '2026-01-06 03:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'next-day filing, no OB, walk-in');
    }

    public function test_next_day_filing_on_rest_day_forces_nd(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([]);
        $filings = new Collection([$this->filing('2026-01-06 01:00', '2026-01-06 03:00')]);
        $wfh = new Collection([new Fluent(['Projcode' => '1_x'])]);

        $this->assertEngineParity($date, $required, $rendered, null, true, $filings, $wfh, $this->employee(), 'next-day filing, holiday, forced ND (D2 divergence)');
    }

    public function test_next_day_filing_with_ob_no_rendered_logs(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob('2026-01-06 00:00', '2026-01-06 03:00');
        $filings = new Collection([$this->filing('2026-01-06 00:30', '2026-01-06 02:30')]);

        $this->assertEngineParity($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), 'next-day filing, OB, absent');
    }

    public function test_half_day_leave_rendered_hours_between_5_and_8(): void
    {
        // Constructed so the half-day-leave override's EARLY formula
        // (clamped to the raw filing end $otTo) genuinely diverges from
        // the primary OB-branch formula (clamped to the OB window's own
        // end): rendered ends at 07:00, before shiftStart (08:00), so
        // primary's early span stops at the window end (07:00) while the
        // half-day override extends it to shiftStart (08:00) because the
        // filing itself runs well past shiftStart. Expect 480 (00:00-08:00),
        // not 420 (00:00-07:00).
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '00:00'), $this->dt($date, '07:00')]);
        $ob = $this->ob("{$date} 00:00", "{$date} 12:00");
        $filings = new Collection([$this->filing("{$date} 00:00", "{$date} 12:00")]);

        $this->assertEngineParity($date, $required, $rendered, $ob, false, $filings, new Collection(), $this->employee(), 'half-day leave range (5h <= rendered < 8h), OB early-bound divergence');
    }

    public function test_long_break_between_log2_and_log3_splits_ot(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '12:00'), $this->dt($date, '13:00'), $this->dt($date, '18:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '07:00'), $this->dt($date, '12:00'), $this->dt($date, '14:30'), $this->dt($date, '19:00')]);
        $filings = new Collection([$this->filing("{$date} 07:00", "{$date} 19:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'long break between LOG2/LOG3, single filing spans both');
    }

    public function test_supervisor_under_180_minutes_is_zero(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '18:30')]);
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 18:30")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(levelId: 2), 'supervisor, OT under 180 minutes');
    }

    public function test_supervisor_over_180_minutes_is_credited(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '20:30')]);
        $filings = new Collection([$this->filing("{$date} 17:00", "{$date} 20:30")]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(levelId: 2), 'supervisor, OT over 180 minutes');
    }

    public function test_duplicate_filings_are_deduped(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '19:00')]);
        $filings = new Collection([
            $this->filing("{$date} 17:00", "{$date} 19:00"),
            $this->filing("{$date} 17:00", "{$date} 19:00"),
        ]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'duplicate filings deduped');
    }

    public function test_two_filings_45_and_20_minutes_b1_overwrite(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '19:00')]);
        $filings = new Collection([
            $this->filing("{$date} 17:00", "{$date} 17:45"),
            $this->filing("{$date} 18:00", "{$date} 19:00"),
        ]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'two filings, B1 last-filing-only 60-min check');
    }

    public function test_two_filings_short_then_long_b1_overwrite_other_order(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '19:00')]);
        $filings = new Collection([
            $this->filing("{$date} 18:00", "{$date} 19:00"),
            $this->filing("{$date} 17:00", "{$date} 17:20"),
        ]);

        $this->assertEngineParity($date, $required, $rendered, null, false, $filings, new Collection(), $this->employee(), 'two filings, last one short (B1 overwrite makes total 0)');
    }
}
