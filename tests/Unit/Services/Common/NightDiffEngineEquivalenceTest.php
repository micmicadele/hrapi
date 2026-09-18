<?php

namespace Tests\Unit\Services\Common;

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingNightDiffService;
use App\Services\Common\TimekeepingSpanService;
use DateTime;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Characterization test: proves TimekeepingNightDiffService (the new port)
 * returns byte-identical results to the frozen legacy
 * ComputationCtrl::computeNightDiff across a broad scenario matrix.
 *
 * Legacy's computeNightDiff never touches the database, so this can run
 * against the full Laravel container without any mocking.
 */
class NightDiffEngineEquivalenceTest extends TestCase
{
    private ComputationCtrl $legacy;
    private TimekeepingNightDiffService $refactored;

    protected function setUp(): void
    {
        parent::setUp();

        $this->legacy = new ComputationCtrl();
        $this->refactored = new TimekeepingNightDiffService(new TimekeepingSpanService(new TimekeepingMathService()));
    }

    private function dt(string $date, string $time): DateTime
    {
        return new DateTime("{$date} {$time}");
    }

    /** @return array{min_and_max_logs: array, no_of_logs: int, requiredLogs: array, schedule: object, is_required: bool} */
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

    /** @return array{min_and_max_logs: array, no_of_logs: int, renderedLogs: array, dtr_info: null} */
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

    /**
     * Legacy dedups filings via `$item['tFrom']` (array access), while the
     * new code uses `$filing->tFrom` (property access). Fluent supports
     * both, matching the real Eloquent models both engines see in
     * production.
     */
    private function filing(string $from, string $to): \Illuminate\Support\Fluent
    {
        return new \Illuminate\Support\Fluent(['tFrom' => $from, 'tTo' => $to, 'OvPurpose' => 'OT']);
    }

    private function ob(string $depTime, string $arvTime): object
    {
        return (object) ['dDepTime' => $depTime, 'dArvTime' => $arvTime, 'EstNumDays' => 1];
    }

    private function assertEngineParity(
        string $date,
        array $requiredLogs,
        array $renderedLogs,
        $ob,
        Collection $filings,
        bool $isHoliday,
        string $scenario
    ): void {
        // Legacy signature: computeNightDiff(string $tr_date, object $ee_info, $rendered_logs, $required_logs, $ob, $overtime, $isHoliday, $isFlexi)
        $eeInfo = (object) ['EmpID' => '1', 'LevelID' => 5];
        $legacyResult = $this->legacy->computeNightDiff($date, $eeInfo, $renderedLogs, $requiredLogs, $ob, $filings, $isHoliday, false);

        $refactoredResult = $this->refactored->computeNightDiff($date, $requiredLogs, $renderedLogs, $ob, $filings, $isHoliday);

        $this->assertSame($legacyResult, $refactoredResult, "Scenario failed: {$scenario}");
    }

    public function test_regular_day_no_overtime_no_night_diff(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'regular day, no ND');
    }

    public function test_regular_day_late_night_out_earns_nd(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '14:00'), $this->dt($date, '23:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '14:00'), $this->dt($date, '23:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'regular day, late night out');
    }

    public function test_regular_day_full_night_shift(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'regular day, full night shift');
    }

    public function test_regular_day_morning_nd_logout(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '22:30'), $this->dt('2026-01-06', '02:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([$this->dt($date, '22:30'), $this->dt('2026-01-06', '02:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'regular day, morning ND logout');
    }

    public function test_rest_day_with_ot_filing_touching_nd(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt($date, '23:30')]);
        $filings = new Collection([$this->filing("{$date} 20:00", "{$date} 23:30")]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, false, 'rest day, OT filing touching ND');
    }

    public function test_holiday_with_ot_filing_spanning_full_nd_window(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '08:00')]);
        $filings = new Collection([$this->filing("{$date} 20:00", "2026-01-06 08:00")]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, true, 'holiday, OT filing spanning full ND window');
    }

    public function test_absent_day_with_ob_touching_nd(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob("{$date} 20:00", "{$date} 23:00");

        $this->assertEngineParity($date, $required, $rendered, $ob, new Collection(), false, 'absent, OB touching ND');
    }

    public function test_absent_day_no_ob_no_filing_is_zero(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'absent, no OB, no filing');
    }

    public function test_next_day_logout_schedule_no_filing_falls_back_to_rendered(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '08:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'next-day-logout schedule, no filing, uses rendered (B4 path)');
    }

    public function test_next_day_logout_absent_falls_back_to_ob(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob("{$date} 22:00", "2026-01-06 02:00");

        $this->assertEngineParity($date, $required, $rendered, $ob, new Collection(), false, 'next-day-logout schedule, absent, falls back to OB');
    }

    public function test_next_day_logout_absent_no_ob_returns_uncapped_total(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '07:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([]);

        $this->assertEngineParity($date, $required, $rendered, null, new Collection(), false, 'next-day-logout schedule, absent, no OB (B6 uncapped exit)');
    }

    public function test_ot_filing_on_next_calendar_day(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $filings = new Collection([$this->filing('2026-01-06 00:00', '2026-01-06 03:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, false, 'OT filing dated the next calendar day');
    }

    public function test_multiple_filings_one_touching_nd_one_not(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '22:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00'), $this->dt($date, '23:30')]);
        $filings = new Collection([
            $this->filing("{$date} 18:00", "{$date} 19:00"),
            $this->filing("{$date} 22:00", "{$date} 23:30"),
        ]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, false, 'multiple filings, one touches ND');
    }

    public function test_duplicate_filings_are_deduped(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt($date, '23:30')]);
        $filings = new Collection([
            $this->filing("{$date} 20:00", "{$date} 23:30"),
            $this->filing("{$date} 20:00", "{$date} 23:30"),
        ]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, false, 'duplicate filings deduped');
    }

    public function test_nd_total_exceeds_cap(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([]);
        $rendered = $this->renderedLogs([$this->dt($date, '13:00'), $this->dt('2026-01-06', '13:00')]);
        $filings = new Collection([$this->filing("{$date} 13:00", '2026-01-06 13:00')]);

        $this->assertEngineParity($date, $required, $rendered, null, $filings, true, 'ND total exceeds the 480-minute cap');
    }

    public function test_next_day_filing_absent_falls_back_to_ob(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '17:00')]);
        $rendered = $this->renderedLogs([]);
        $ob = $this->ob('2026-01-06 00:00', '2026-01-06 03:00');
        $filings = new Collection([$this->filing('2026-01-06 00:30', '2026-01-06 02:30')]);

        $this->assertEngineParity($date, $required, $rendered, $ob, $filings, false, 'next-day filing, absent, OB fallback (B5 path)');
    }

    public function test_late_nd_section_with_single_rendered_log_and_ob(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '08:00'), $this->dt($date, '22:00')]);
        $rendered = $this->renderedLogs([$this->dt($date, '08:00')]);
        $ob = $this->ob("{$date} 22:00", "{$date} 23:45");
        $filings = new Collection([$this->filing("{$date} 22:00", "{$date} 23:45")]);

        $this->assertEngineParity($date, $required, $rendered, $ob, $filings, false, 'late ND section, single rendered log + OB');
    }

    public function test_single_punch_no_logout_with_ob_on_regular_day(): void
    {
        $date = '2026-01-05';
        $required = $this->requiredLogs([$this->dt($date, '20:00'), $this->dt('2026-01-06', '05:00')], nextDayLogOut: 1);
        $rendered = $this->renderedLogs([$this->dt($date, '20:00'), $this->dt($date, '20:00')]);
        $ob = $this->ob("{$date} 20:00", '2026-01-06 05:00');

        $this->assertEngineParity($date, $required, $rendered, $ob, new Collection(), false, 'single punch (no logout) + OB on regular day');
    }
}
