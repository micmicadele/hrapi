<?php

namespace Tests\Unit\Services\Common;

use App\Services\Common\TimekeepingAttendanceContextService;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Managerial/Flexi schedule exceptions: LevelID 2 or isFlexi = 1 gets the
 * >= 8h undertime exemption and the 10:01 AM half-day rule. Both methods
 * under test are pure (no DB), so this runs as plain PHPUnit.
 */
class ManagerialScheduleRuleTest extends TestCase
{
    private TimekeepingAttendanceContextService $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = new TimekeepingAttendanceContextService();
    }

    private function employee(int $levelId): object
    {
        return (object) ['LevelID' => $levelId];
    }

    private function schedule(int $isFlexi): object
    {
        return (object) ['isFlexi' => $isFlexi];
    }

    public function test_level_id_2_is_managerial_regardless_of_flexi(): void
    {
        $this->assertTrue($this->context->isManagerialOrFlexi($this->employee(2), $this->schedule(0)));
        $this->assertTrue($this->context->isManagerialOrFlexi($this->employee(2), $this->schedule(1)));
    }

    public function test_flexi_schedule_qualifies_regardless_of_level(): void
    {
        $this->assertTrue($this->context->isManagerialOrFlexi($this->employee(1), $this->schedule(1)));
        $this->assertTrue($this->context->isManagerialOrFlexi($this->employee(3), $this->schedule(1)));
        $this->assertTrue($this->context->isManagerialOrFlexi($this->employee(4), $this->schedule(1)));
    }

    public function test_other_levels_without_flexi_do_not_qualify(): void
    {
        $this->assertFalse($this->context->isManagerialOrFlexi($this->employee(1), $this->schedule(0)));
        $this->assertFalse($this->context->isManagerialOrFlexi($this->employee(3), $this->schedule(0)));
        $this->assertFalse($this->context->isManagerialOrFlexi($this->employee(4), $this->schedule(0)));
    }

    /** @dataProvider halfDayLoginTimes */
    public function test_half_day_login_cutoff(string $time, bool $expected): void
    {
        $this->assertSame($expected, $this->context->isHalfDayLogin(new DateTime("2026-01-05 {$time}")));
    }

    public static function halfDayLoginTimes(): array
    {
        return [
            '09:59 is not half-day' => ['09:59', false],
            '10:00 is not half-day' => ['10:00', false],
            '10:01 is half-day (cutoff)' => ['10:01', true],
            '11:00 is half-day' => ['11:00', true],
            '13:36 is half-day' => ['13:36', true],
        ];
    }
}
