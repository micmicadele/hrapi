<?php

namespace Tests\Unit\Services\Common;

use App\Models\Libraries\WorkSuspension;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingCreditService;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Rule Set 1 (Work Suspension leave charging, v2): VL (whole day, 1.0) ->
 * SL (0.5) -> EL (0.5) -> AWOP, charging exactly one type. Both methods
 * under test are pure (no DB), so this runs as plain PHPUnit.
 */
class WorkSuspensionChargeTest extends TestCase
{
    private TimekeepingCreditService $credit;
    private TimekeepingAttendanceContextService $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->credit = new TimekeepingCreditService();
        $this->context = new TimekeepingAttendanceContextService();
    }

    // --- allocateWorkSuspensionCharge (v2) ---

    public function test_full_day_with_vl_credit_charges_vl_only(): void
    {
        $charge = $this->credit->allocateWorkSuspensionCharge(1, 5, 5, 0);

        $this->assertSame(['vl' => 1.0, 'sl' => 0.0, 'el' => 0.0, 'awop' => 0.0], $charge);
    }

    public function test_no_vl_falls_to_sl_and_the_rest_is_awop(): void
    {
        // VL 0.5 is below the 1.0 needed for a whole day, so VL is
        // skipped entirely -- only one type is charged, not a stack.
        $charge = $this->credit->allocateWorkSuspensionCharge(1, 0.5, 3, 0);

        $this->assertSame(['vl' => 0.0, 'sl' => 0.5, 'el' => 0.0, 'awop' => 0.5], $charge);
    }

    public function test_no_vl_or_sl_falls_to_el_and_the_rest_is_awop(): void
    {
        $charge = $this->credit->allocateWorkSuspensionCharge(1, 0.5, 0, 2);

        $this->assertSame(['vl' => 0.0, 'sl' => 0.0, 'el' => 0.5, 'awop' => 0.5], $charge);
    }

    public function test_el_cap_reached_falls_through_to_awop(): void
    {
        $charge = $this->credit->allocateWorkSuspensionCharge(1, 0.5, 0, 5);

        $this->assertSame(['vl' => 0.0, 'sl' => 0.0, 'el' => 0.0, 'awop' => 1.0], $charge);
    }

    public function test_no_credits_at_all_is_full_awop(): void
    {
        $charge = $this->credit->allocateWorkSuspensionCharge(1, 0, 0, 0);

        $this->assertSame(['vl' => 0.0, 'sl' => 0.0, 'el' => 0.0, 'awop' => 1.0], $charge);
    }

    public function test_half_day_suspension_never_charges_vl(): void
    {
        // VL is whole-day only, even with plenty of balance -- a partial
        // suspension goes straight to SL/EL.
        $charge = $this->credit->allocateWorkSuspensionCharge(0.5, 5, 0, 0);

        $this->assertSame(['vl' => 0.0, 'sl' => 0.0, 'el' => 0.5, 'awop' => 0.0], $charge);
    }

    // --- workSuspensionDays ---

    private function scheduledLogs(?DateTime $min, ?DateTime $max, int $noOfLogs): array
    {
        return [
            'min_and_max_logs' => ['min' => $min ?? 0, 'max' => $max ?? 0],
            'no_of_logs' => $noOfLogs,
        ];
    }

    private function suspension(string $from, string $to): WorkSuspension
    {
        return new WorkSuspension(['from' => $from, 'to' => $to]);
    }

    public function test_suspension_covering_the_whole_shift_is_one_day(): void
    {
        $scheduled = $this->scheduledLogs(new DateTime('2026-01-05 08:00'), new DateTime('2026-01-05 17:00'), 2);
        $ws = $this->suspension('2026-01-05 00:00', '2026-01-05 23:59');

        $this->assertSame(1.0, $this->context->workSuspensionDays($ws, $scheduled));
    }

    public function test_suspension_covering_only_the_afternoon_is_half_day(): void
    {
        $scheduled = $this->scheduledLogs(new DateTime('2026-01-05 08:00'), new DateTime('2026-01-05 17:00'), 2);
        $ws = $this->suspension('2026-01-05 12:00', '2026-01-05 17:00');

        $this->assertSame(0.5, $this->context->workSuspensionDays($ws, $scheduled));
    }

    public function test_rest_day_is_never_charged(): void
    {
        $scheduled = $this->scheduledLogs(null, null, 0);
        $ws = $this->suspension('2026-01-05 00:00', '2026-01-05 23:59');

        $this->assertSame(0.0, $this->context->workSuspensionDays($ws, $scheduled));
    }

    public function test_no_suspension_is_never_charged(): void
    {
        $scheduled = $this->scheduledLogs(new DateTime('2026-01-05 08:00'), new DateTime('2026-01-05 17:00'), 2);

        $this->assertSame(0.0, $this->context->workSuspensionDays(null, $scheduled));
    }
}
