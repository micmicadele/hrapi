<?php

namespace Tests\Unit\Services\Common;

use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingSpanService;
use DateTime;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class TimekeepingSpanServiceTest extends TestCase
{
    private TimekeepingSpanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TimekeepingSpanService(new TimekeepingMathService());
    }

    public function test_span_minutes_rounds_start_up_to_next_quarter_hour(): void
    {
        // 08:07 -> 17:00 : 07 rounds up to 15, leaving 8h45m.
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 08:07'), new DateTime('2026-01-05 17:00'));

        $this->assertSame(525, $minutes);
    }

    public function test_span_minutes_does_not_round_an_exact_quarter_hour(): void
    {
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 08:15'), new DateTime('2026-01-05 17:00'));

        $this->assertSame(525, $minutes);
    }

    public function test_span_minutes_rolls_over_the_hour_when_rounding_crosses_60(): void
    {
        // 17:50 rounds up to 18:00 (the setTime(H+1, 0) branch).
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 17:50'), new DateTime('2026-01-05 19:00'));

        $this->assertSame(60, $minutes);
    }

    public function test_span_minutes_returns_zero_when_from_is_after_to(): void
    {
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 18:00'), new DateTime('2026-01-05 17:00'));

        $this->assertSame(0, $minutes);
    }

    public function test_span_minutes_deducts_meal_break_on_rest_day_spans_of_5h_or_more(): void
    {
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 08:00'), new DateTime('2026-01-05 13:00'), true);

        $this->assertSame(240, $minutes); // 5h - 1h meal break
    }

    public function test_span_minutes_does_not_deduct_meal_break_under_5h(): void
    {
        $minutes = $this->service->spanMinutes(new DateTime('2026-01-05 08:00'), new DateTime('2026-01-05 12:00'), true);

        $this->assertSame(240, $minutes);
    }

    /** @dataProvider nightDiffHours */
    public function test_is_night_diff_matches_the_22_to_6_window(string $time, bool $expected): void
    {
        $this->assertSame($expected, $this->service->isNightDiff(new DateTime("2026-01-05 {$time}")));
    }

    public static function nightDiffHours(): array
    {
        return [
            '21:59 is not ND' => ['21:59', false],
            '22:00 is not ND (grace)' => ['22:00', false],
            '22:14 is not ND (grace)' => ['22:14', false],
            '22:15 is not ND (grace is inclusive)' => ['22:15', false],
            '22:16 is ND' => ['22:16', true],
            '23:30 is ND' => ['23:30', true],
            '00:00 is ND' => ['00:00', true],
            '05:59 is ND' => ['05:59', true],
            '06:00 is not ND' => ['06:00', false],
        ];
    }

    public function test_touches_night_diff_is_true_if_either_endpoint_qualifies(): void
    {
        $this->assertTrue($this->service->touchesNightDiff(
            new DateTime('2026-01-05 21:00'),
            new DateTime('2026-01-05 23:00'),
        ));

        $this->assertFalse($this->service->touchesNightDiff(
            new DateTime('2026-01-05 08:00'),
            new DateTime('2026-01-05 17:00'),
        ));
    }

    public function test_night_diff_flag_returns_nd_string_or_null(): void
    {
        $this->assertSame('ND', $this->service->nightDiffFlag(
            new DateTime('2026-01-05 21:00'),
            new DateTime('2026-01-05 23:00'),
        ));

        $this->assertNull($this->service->nightDiffFlag(
            new DateTime('2026-01-05 08:00'),
            new DateTime('2026-01-05 17:00'),
        ));
    }

    public function test_earlier_and_later_pick_the_correct_bound(): void
    {
        $a = new DateTime('2026-01-05 08:00');
        $b = new DateTime('2026-01-05 17:00');

        $this->assertSame($a, TimekeepingSpanService::earlier($a, $b));
        $this->assertSame($b, TimekeepingSpanService::later($a, $b));
    }

    public function test_unique_filings_drops_duplicate_tfrom_tto_pairs(): void
    {
        $filings = new Collection([
            (object) ['tFrom' => '2026-01-05 18:00', 'tTo' => '2026-01-05 20:00'],
            (object) ['tFrom' => '2026-01-05 18:00', 'tTo' => '2026-01-05 20:00'],
            (object) ['tFrom' => '2026-01-05 20:00', 'tTo' => '2026-01-05 21:00'],
        ]);

        $unique = TimekeepingSpanService::uniqueFilings($filings);

        $this->assertCount(2, $unique);
    }

    public function test_unique_filings_skips_the_check_for_a_single_filing(): void
    {
        $filings = new Collection([
            (object) ['tFrom' => '2026-01-05 18:00', 'tTo' => '2026-01-05 20:00'],
        ]);

        $this->assertSame($filings, TimekeepingSpanService::uniqueFilings($filings));
    }
}
