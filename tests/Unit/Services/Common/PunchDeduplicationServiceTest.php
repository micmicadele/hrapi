<?php

namespace Tests\Unit\Services\Common;

use App\Services\Common\PunchDeduplicationService;
use DateTime;
use PHPUnit\Framework\TestCase;

class PunchDeduplicationServiceTest extends TestCase
{
    private PunchDeduplicationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PunchDeduplicationService();
    }

    public function test_collapses_a_double_tap_a_few_seconds_apart(): void
    {
        $punches = [
            ['time' => new DateTime('2026-08-01 06:55:59'), 'genuine' => true],
            ['time' => new DateTime('2026-08-01 18:10:02'), 'genuine' => true],
            ['time' => new DateTime('2026-08-01 18:10:08'), 'genuine' => true],
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-01 06:55:59', $mapped['in1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-01 18:10:02', $mapped['out1']->format('Y-m-d H:i:s'));
        $this->assertNull($mapped['in2']);
        $this->assertNull($mapped['out2']);
        $this->assertNull($mapped['flag']);
    }

    public function test_merges_duplicate_and_keeps_the_true_evening_out(): void
    {
        $punches = [
            ['time' => new DateTime('2026-08-03 08:40:14'), 'genuine' => true],
            ['time' => new DateTime('2026-08-03 12:02:27'), 'genuine' => true],
            ['time' => new DateTime('2026-08-03 12:24:23'), 'genuine' => true],
            ['time' => new DateTime('2026-08-03 20:24:32'), 'genuine' => true],
            ['time' => new DateTime('2026-08-03 20:25:05'), 'genuine' => true],
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-03 08:40:14', $mapped['in1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-03 12:02:27', $mapped['out1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-03 12:24:23', $mapped['in2']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-03 20:24:32', $mapped['out2']->format('Y-m-d H:i:s'));
        $this->assertSame(0, $mapped['dropped']);
    }

    public function test_a_normal_four_punch_day_passes_through_unchanged(): void
    {
        $punches = [
            ['time' => new DateTime('2026-08-04 08:26:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-04 12:03:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-04 12:30:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-04 19:25:00'), 'genuine' => true],
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-04 08:26:00', $mapped['in1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-04 12:03:00', $mapped['out1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-04 12:30:00', $mapped['in2']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-04 19:25:00', $mapped['out2']->format('Y-m-d H:i:s'));
        $this->assertNull($mapped['flag']);
    }

    public function test_does_not_merge_a_genuine_short_break(): void
    {
        // Nearest legitimate gap observed in production is ~22 minutes
        // (lunch-out to lunch-in); the default 3-minute window must not
        // touch it.
        $punches = [
            ['time' => new DateTime('2026-08-05 08:00:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-05 12:00:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-05 12:22:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-05 17:00:00'), 'genuine' => true],
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-05 12:00:00', $mapped['out1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-05 12:22:00', $mapped['in2']->format('Y-m-d H:i:s'));
    }

    public function test_more_than_four_punches_anchors_first_in_last_out_and_flags(): void
    {
        $punches = [
            ['time' => new DateTime('2026-08-06 08:00:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-06 12:00:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-06 13:00:00'), 'genuine' => true], // unexpected extra tap
            ['time' => new DateTime('2026-08-06 13:30:00'), 'genuine' => true],
            ['time' => new DateTime('2026-08-06 18:00:00'), 'genuine' => true],
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-06 08:00:00', $mapped['in1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-06 12:00:00', $mapped['out1']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-06 13:30:00', $mapped['in2']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-06 18:00:00', $mapped['out2']->format('Y-m-d H:i:s'));
        $this->assertSame(1, $mapped['dropped']);
        $this->assertNotNull($mapped['flag']);
    }

    public function test_prefers_the_genuine_device_punch_over_an_injected_one_when_merging(): void
    {
        $punches = [
            ['time' => new DateTime('2026-08-07 08:00:00'), 'genuine' => false], // injected/synced copy
            ['time' => new DateTime('2026-08-07 08:00:30'), 'genuine' => true],  // real device scan
        ];

        $mapped = $this->service->process($punches, 180);

        $this->assertSame('2026-08-07 08:00:30', $mapped['in1']->format('Y-m-d H:i:s'));
        $this->assertNull($mapped['out1']);
    }

    public function test_empty_punch_set_returns_all_nulls(): void
    {
        $mapped = $this->service->process([], 180);

        $this->assertNull($mapped['in1']);
        $this->assertNull($mapped['out1']);
        $this->assertNull($mapped['in2']);
        $this->assertNull($mapped['out2']);
        $this->assertSame(0, $mapped['dropped']);
    }
}
