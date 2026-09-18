<?php

namespace Tests\Unit\Http\Controllers\Timekeeper;

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Http\Controllers\Timekeeper\FaceRecogCtrl;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingRecordLookupService;
use App\Services\Common\TimekeepingRenderedLogService;
use DateTime;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Targeted regression tests for the post-clock-in pipeline fixes (F1, F7,
 * F8 — see the plan at
 * C:\Users\Eternal Gardens\.claude\plans\system-role-context-hidden-spindle.md).
 * DB-backed lookups are faked via container rebinding, the same pattern as
 * OvertimeEngineEquivalenceTest — nothing here touches a real database.
 */
class PostClockInPipelineTest extends TestCase
{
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

    private function renderedLogs(array $punches, string $trdate): array
    {
        $punches = array_pad($punches, 4, null);
        $logs = ['LOG1' => $punches[0], 'LOG2' => $punches[1], 'LOG3' => $punches[2], 'LOG4' => $punches[3]];
        $noOfLogs = count(array_filter($logs, fn ($v) => $v !== null));
        $math = new TimekeepingMathService();

        return [
            'min_and_max_logs' => $math->getMinAndMaxLogs(array_values($logs)),
            'no_of_logs' => $noOfLogs,
            'renderedLogs' => $logs,
            'dtr_info' => (object) ['trdate' => $trdate, 'Remarks' => null],
        ];
    }

    private function employee(): object
    {
        return (object) ['EmpID' => '1', 'LevelID' => 5];
    }

    private function bindLateConsideration(bool $hasApproved): void
    {
        $this->app->bind(TimekeepingRecordLookupService::class, fn () => new class($hasApproved) extends TimekeepingRecordLookupService {
            public function __construct(private bool $hasApproved)
            {
            }

            public function hasApprovedLateConsideration(string $employeeId, string $transactionDate): bool
            {
                return $this->hasApproved;
            }
        });
    }

    public function test_deleted_late_consideration_does_not_waive_the_late(): void
    {
        // F7: computeLates used to run its own LateArrivalConsiderationHist
        // query without an is_deleted filter, so a deleted consideration
        // still zeroed the late. hasApprovedLateConsideration() now
        // enforces is_deleted = 0 for both callers, so this fake returning
        // false (as the real DB would for a deleted row) must charge the
        // late normally.
        $this->bindLateConsideration(false);

        $date = '2026-01-05';
        $required = $this->requiredLogs([new DateTime("{$date} 08:00"), new DateTime("{$date} 17:00")]);
        $rendered = $this->renderedLogs([new DateTime("{$date} 08:15"), new DateTime("{$date} 17:00")], $date);

        $late = (new ComputationCtrl())->computeLates($this->employee(), ['is_holiday' => false], $rendered, $required, null);

        $this->assertSame(15, $late);
    }

    public function test_approved_active_late_consideration_waives_the_late(): void
    {
        $this->bindLateConsideration(true);

        $date = '2026-01-05';
        $required = $this->requiredLogs([new DateTime("{$date} 08:00"), new DateTime("{$date} 17:00")]);
        $rendered = $this->renderedLogs([new DateTime("{$date} 08:15"), new DateTime("{$date} 17:00")], $date);

        $late = (new ComputationCtrl())->computeLates($this->employee(), ['is_holiday' => false], $rendered, $required, null);

        $this->assertSame(0, $late);
    }

    public function test_overnight_schedule_late_in_measured_against_scheduled_in(): void
    {
        // F8: the dead isNextDayLogOut branch removed here never actually
        // ran (the property is NextDayLogOut, not isNextDayLogOut, so the
        // comparison was always false) — this scenario already took the
        // else branch below it and is unchanged by that deletion.
        $this->bindLateConsideration(false);

        $required = $this->requiredLogs(
            [new DateTime('2026-01-05 22:00'), new DateTime('2026-01-06 06:00')],
            nextDayLogOut: 1,
        );
        $rendered = $this->renderedLogs(
            [new DateTime('2026-01-05 22:10'), new DateTime('2026-01-06 06:05')],
            '2026-01-05',
        );

        $late = (new ComputationCtrl())->computeLates($this->employee(), ['is_holiday' => false], $rendered, $required, null);

        $this->assertSame(10, $late);
    }

    public function test_kiosk_lookup_ensures_the_dtr_row_with_the_employees_time_id(): void
    {
        // F1: this used to pass $employee_info->LevelID (1-4) as the
        // timeid, corrupting every kiosk-created row's schedule for the
        // whole day (late/UT/absent/OT/ND all keyed off the wrong
        // schedule). Spy confirms TimeID is what's actually passed now.
        $seenTimeId = null;

        $this->app->bind(TimekeepingRenderedLogService::class, function () use (&$seenTimeId) {
            return new class($seenTimeId) extends TimekeepingRenderedLogService {
                private $ref;

                public function __construct(&$seenTimeId)
                {
                    $this->ref = &$seenTimeId;
                }

                public function getDailyDtrRow(string $transactionDate, int|string $employeeId, int|string|null $timeId, array $columns = ['*']): ?object
                {
                    $this->ref = $timeId;

                    return (object) ['timeid' => $timeId];
                }
            };
        });

        $employeeInfo = (object) ['EmpID' => '1234', 'TimeID' => 7, 'LevelID' => 2];

        (new FaceRecogCtrl())->getRenderedLogs('2026-01-05', $employeeInfo);

        $this->assertSame(7, $seenTimeId, 'Expected the kiosk lookup to pass TimeID, not LevelID, to getDailyDtrRow.');
    }
}
