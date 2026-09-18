<?php

namespace Tests\Unit\Services\Common;

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingRecordLookupService;
use DateTime;
use Illuminate\Support\Collection;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Rule Set 2 (Head Office Friday lunch). applyFridayLunchWindow() itself
 * is private and DB-free, so it's invoked via reflection here rather than
 * through getRequiredLogs() (which also calls the DB-backed
 * TimeScheduleService/getDismissal — out of scope for this unit test; see
 * the plan's staging-DB verification step for that integration path).
 * The resulting requiredLogs are then fed through the real
 * computeLates()/computeUnderTime() to prove the end-to-end minutes,
 * exactly as legacy computes them. The late-consideration DB lookup is
 * faked via container rebinding, the same pattern as
 * PostClockInPipelineTest.
 */
class FridayLunchWindowTest extends TestCase
{
    private const FRIDAY = '2026-01-02'; // a Friday
    private const THURSDAY = '2026-01-01';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(TimekeepingRecordLookupService::class, fn () => new class extends TimekeepingRecordLookupService {
            public function hasApprovedLateConsideration(string $employeeId, string $transactionDate): bool
            {
                return false;
            }
        });
    }

    private function applyFridayLunchWindow(array $requiredLogs, DateTime $date, object $employeeInfo, object $dtrInfo, bool $isStandardDayShift): array
    {
        $method = new ReflectionMethod(TimekeepingAttendanceContextService::class, 'applyFridayLunchWindow');
        $method->setAccessible(true);

        return $method->invoke(new TimekeepingAttendanceContextService(), $requiredLogs, $date, $employeeInfo, $dtrInfo, $isStandardDayShift);
    }

    private function standardRequiredLogs(string $date): array
    {
        return [
            'LOG1' => new DateTime("{$date} 08:00"),
            'LOG2' => new DateTime("{$date} 12:30"),
            'LOG3' => new DateTime("{$date} 13:30"),
            'LOG4' => new DateTime("{$date} 17:00"),
        ];
    }

    private function requiredLogsPayload(array $requiredLogs, int $noOfLogs): array
    {
        $math = new TimekeepingMathService();

        return [
            'is_required' => $noOfLogs > 0,
            'min_and_max_logs' => $math->getMinAndMaxLogs(array_values($requiredLogs)),
            'no_of_logs' => $noOfLogs,
            'requiredLogs' => $requiredLogs,
            'schedule' => (object) ['NextDayLogOut' => 0, 'isFlexi' => 0],
        ];
    }

    /** @param array{0: ?DateTime, 1: ?DateTime, 2: ?DateTime, 3: ?DateTime} $punches LOG1..LOG4, in order */
    private function renderedLogsPayload(array $punches, string $date): array
    {
        $punches = array_pad($punches, 4, null);
        $logs = ['LOG1' => $punches[0], 'LOG2' => $punches[1], 'LOG3' => $punches[2], 'LOG4' => $punches[3]];
        $noOfLogs = count(array_filter($logs, fn ($v) => $v !== null));
        $math = new TimekeepingMathService();

        return [
            'min_and_max_logs' => $math->getMinAndMaxLogs(array_values($logs)),
            'no_of_logs' => $noOfLogs,
            'renderedLogs' => $logs,
            'dtr_info' => (object) ['trdate' => $date, 'Remarks' => null],
        ];
    }

    private function employee(int $levelId, string $division = 'Eternal Gardens - Head Office'): object
    {
        return (object) ['EmpID' => '1', 'LevelID' => $levelId, 'Division' => $division];
    }

    private function dtrInfo(?string $in1, ?string $out1, ?string $in2, ?string $out2): object
    {
        return (object) ['in1' => $in1, 'out1' => $out1, 'in2' => $in2, 'out2' => $out2];
    }

    public function test_default_lunch_window_is_12_30_to_13_30(): void
    {
        $required = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo("08:00", "12:30", "13:30", "17:00");

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::FRIDAY), $this->employee(4), $dtr, true);

        $this->assertSame('12:30', $result['LOG2']->format('H:i'));
        $this->assertSame('13:30', $result['LOG3']->format('H:i'));
    }

    public function test_early_break_exception_shifts_window_to_12_00_13_00(): void
    {
        $required = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:00', self::FRIDAY . ' 13:00', self::FRIDAY . ' 17:00');

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::FRIDAY), $this->employee(4), $dtr, true);

        $this->assertSame('12:00', $result['LOG2']->format('H:i'));
        $this->assertSame('13:00', $result['LOG3']->format('H:i'));
    }

    public function test_non_level_4_employee_does_not_get_the_early_break_exception(): void
    {
        $required = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:00', self::FRIDAY . ' 13:00', self::FRIDAY . ' 17:00');

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::FRIDAY), $this->employee(3), $dtr, true);

        $this->assertSame('12:30', $result['LOG2']->format('H:i'));
    }

    public function test_incomplete_punches_do_not_get_the_early_break_exception(): void
    {
        $required = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:00', null, null);

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::FRIDAY), $this->employee(4), $dtr, true);

        $this->assertSame('12:30', $result['LOG2']->format('H:i'));
    }

    public function test_non_head_office_division_is_unaffected(): void
    {
        $required = $this->standardRequiredLogs(self::FRIDAY);
        $originalLog2 = clone $required['LOG2'];
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:00', self::FRIDAY . ' 13:00', self::FRIDAY . ' 17:00');

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::FRIDAY), $this->employee(4, 'Eternal Gardens - Branch A'), $dtr, true);

        $this->assertEquals($originalLog2, $result['LOG2']);
    }

    public function test_thursday_is_unaffected(): void
    {
        $required = $this->standardRequiredLogs(self::THURSDAY);
        $originalLog2 = clone $required['LOG2'];
        $dtr = $this->dtrInfo(self::THURSDAY . ' 08:00', self::THURSDAY . ' 12:00', self::THURSDAY . ' 13:00', self::THURSDAY . ' 17:00');

        $result = $this->applyFridayLunchWindow($required, new DateTime(self::THURSDAY), $this->employee(4), $dtr, true);

        $this->assertEquals($originalLog2, $result['LOG2']);
    }

    // --- end-to-end: resulting window fed into the real late/undertime computation ---

    public function test_on_time_4_log_friday_has_no_late_or_undertime(): void
    {
        $required = $this->requiredLogsPayload($this->standardRequiredLogs(self::FRIDAY), 4);
        $punches = array_map(fn ($p) => new DateTime($p), [self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:30', self::FRIDAY . ' 13:30', self::FRIDAY . ' 17:00']);
        $rendered = $this->renderedLogsPayload($punches, self::FRIDAY);

        $ctrl = new ComputationCtrl();
        $employee = $this->employee(4);

        $this->assertSame(0, $ctrl->computeLates($employee, ['is_holiday' => false], $rendered, $required, null));
        $this->assertSame(0, $ctrl->computeUnderTime($employee, $required, ['is_holiday' => false], $rendered, new Collection(), null, null, new Collection(), null));
    }

    public function test_early_break_returning_10_minutes_late_charges_only_the_late(): void
    {
        $requiredLogs = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:00', self::FRIDAY . ' 13:10', self::FRIDAY . ' 17:00');
        $requiredLogs = $this->applyFridayLunchWindow($requiredLogs, new DateTime(self::FRIDAY), $this->employee(4), $dtr, true);
        $required = $this->requiredLogsPayload($requiredLogs, 4);

        $punches = [
            new DateTime(self::FRIDAY . ' 08:00'),
            new DateTime(self::FRIDAY . ' 12:00'),
            new DateTime(self::FRIDAY . ' 13:10'),
            new DateTime(self::FRIDAY . ' 17:00'),
        ];
        $rendered = $this->renderedLogsPayload($punches, self::FRIDAY);

        $ctrl = new ComputationCtrl();
        $employee = $this->employee(4);

        $this->assertSame(10, $ctrl->computeLates($employee, ['is_holiday' => false], $rendered, $required, null));
        $this->assertSame(0, $ctrl->computeUnderTime($employee, $required, ['is_holiday' => false], $rendered, new Collection(), null, null, new Collection(), null));
    }

    public function test_morning_half_day_undertime_measured_against_12_30(): void
    {
        // Only 2 punches rendered: the early-break exception never applies
        // (it requires all 4), so the default 12:30 lunch-out stands.
        $requiredLogs = $this->standardRequiredLogs(self::FRIDAY);
        $dtr = $this->dtrInfo(self::FRIDAY . ' 08:00', self::FRIDAY . ' 12:30', null, null);
        $requiredLogs = $this->applyFridayLunchWindow($requiredLogs, new DateTime(self::FRIDAY), $this->employee(4), $dtr, true);
        $required = $this->requiredLogsPayload($requiredLogs, 4);

        $rendered = $this->renderedLogsPayload([
            new DateTime(self::FRIDAY . ' 08:00'),
            new DateTime(self::FRIDAY . ' 12:30'),
            null,
            null,
        ], self::FRIDAY);

        $ctrl = new ComputationCtrl();
        $employee = $this->employee(4);

        $this->assertSame(0, $ctrl->computeUnderTime($employee, $required, ['is_holiday' => false], $rendered, new Collection(), null, null, new Collection(), null));
    }

    public function test_afternoon_half_day_late_measured_against_13_30(): void
    {
        $required = $this->requiredLogsPayload($this->standardRequiredLogs(self::FRIDAY), 4);

        $rendered = $this->renderedLogsPayload([
            null,
            null,
            new DateTime(self::FRIDAY . ' 13:40'),
            new DateTime(self::FRIDAY . ' 17:00'),
        ], self::FRIDAY);

        $ctrl = new ComputationCtrl();
        $employee = $this->employee(4);

        $this->assertSame(10, $ctrl->computeLates($employee, ['is_holiday' => false], $rendered, $required, null));
    }
}
