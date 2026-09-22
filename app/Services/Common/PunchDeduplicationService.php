<?php

namespace App\Services\Common;

use DateTimeInterface;

class PunchDeduplicationService
{
    public function clean(array $punches, ?int $mergeWindowSeconds = null): array
    {
        $mergeWindowSeconds ??= (int) config('timekeeper.punch_merge_window_seconds', 180);

        $normalized = [];

        foreach ($punches as $punch) {
            $time = $punch['time'] ?? null;

            if (empty($time)) {
                continue;
            }

            $normalized[] = [
                'time' => $time instanceof DateTimeInterface ? $time : new \DateTime((string) $time),
                'genuine' => (bool) ($punch['genuine'] ?? false),
            ];
        }

        usort($normalized, fn($a, $b) => $a['time'] <=> $b['time']);

        $merged = [];

        foreach ($normalized as $punch) {
            $lastIndex = count($merged) - 1;

            if ($lastIndex >= 0) {
                $gapSeconds = $punch['time']->getTimestamp() - $merged[$lastIndex]['time']->getTimestamp();

                if ($gapSeconds <= $mergeWindowSeconds) {
                    if ($punch['genuine'] && !$merged[$lastIndex]['genuine']) {
                        $merged[$lastIndex] = $punch;
                    }

                    continue;
                }
            }

            $merged[] = $punch;
        }

        return array_map(fn($punch) => $punch['time'], $merged);
    }

    public function mapToColumns(array $cleanedTimes): array
    {
        $times = array_values($cleanedTimes);
        $count = count($times);

        $columns = ['in1' => null, 'out1' => null, 'in2' => null, 'out2' => null];
        $droppedCount = 0;
        $flag = null;

        if ($count === 0) {
            return $columns + ['dropped' => $droppedCount, 'flag' => $flag];
        }

        if ($count <= 4) {
            $keys = ['in1', 'out1', 'in2', 'out2'];

            foreach ($times as $index => $time) {
                $columns[$keys[$index]] = $time;
            }
        } else {
            $columns['in1'] = $times[0];
            $columns['out1'] = $times[1];
            $columns['in2'] = $times[$count - 2];
            $columns['out2'] = $times[$count - 1];

            $droppedCount = $count - 4;
            $flag = "More than 4 punches recorded ({$count}); {$droppedCount} extra log(s) excluded from DTR columns.";
        }

        if (
            $this->columnsMatch($columns['in1'], $columns['out1'])
            || $this->columnsMatch($columns['out1'], $columns['in2'])
            || $this->columnsMatch($columns['in2'], $columns['out2'])
        ) {
            $flag = trim(($flag ? $flag . ' | ' : '') . 'Adjacent punches resolved to the same time; please review.');
        }

        return $columns + ['dropped' => $droppedCount, 'flag' => $flag];
    }

    public function process(array $punches, ?int $mergeWindowSeconds = null): array
    {
        return $this->mapToColumns($this->clean($punches, $mergeWindowSeconds));
    }

    private function columnsMatch(?DateTimeInterface $a, ?DateTimeInterface $b): bool
    {
        if ($a === null || $b === null) {
            return false;
        }

        return $a->getTimestamp() === $b->getTimestamp();
    }
}
