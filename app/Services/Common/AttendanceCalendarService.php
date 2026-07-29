<?php

namespace App\Services\Common;

use App\Models\Libraries\Holiday;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Libraries\WorkSuspension;
use App\Models\PayrollExtraction\TDTRBranch;
use Carbon\Carbon;

class AttendanceCalendarService
{
    public function getRestDayNames(int|string|null $timeId): string
    {
        $restDayIndexes = $this->getRestDayIndexes($timeId);

        if ($restDayIndexes === []) {
            return '';
        }

        $dayNames = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            0 => 'Sunday',
        ];

        return collect($restDayIndexes)
            ->map(fn($dayIndex) => $dayNames[$dayIndex])
            ->implode('/');
    }

    public function isRestDay(int|string|null $empid, string|Carbon $date): bool
    {
        if (blank($empid)) {
            return false;
        }

        $getLatestTimeID = TDTRBranch::select('timeid')
            ->where('empid', '=', $empid)
            ->whereDate('trdate',  Carbon::parse($date)->format('Y-m-d'))
            ->orderBy('trdate', 'desc')
            ->first();

        if (empty($getLatestTimeID)) {
            return false;
        }

        $timeId = $getLatestTimeID->timeid;

        return in_array((int) Carbon::parse($date)->format('w'), $this->getRestDayIndexes($timeId), true);
    }

    public function getHoliday(string|Carbon $date, ?string $division): ?Holiday
    {
        $holidayDate = Carbon::parse($date)->format('Y-m-d');

        return Holiday::whereDate('CalDate', $holidayDate)
            ->where(function ($query) use ($division) {
                $query->whereNull('Branch')
                    ->orWhere('Branch', trim((string) $division))
                    ->orWhere('Branch', '');
            })
            ->first();
    }

    public function isHoliday(string|Carbon $date, ?string $division): bool
    {
        return !empty($this->getHoliday($date, $division));
    }

    public function getWorkSuspension(string|Carbon $date, ?string $division): ?WorkSuspension
    {
        $suspensionDate = Carbon::parse($date)->format('Y-m-d');

        return WorkSuspension::whereDate('dateSuspend', $suspensionDate)
            ->where('status', 0)
            ->where(function ($query) use ($division) {
                $query->whereNull('branch')
                    ->orWhere('branch', trim((string) $division));
            })
            ->first();
    }

    public function getRestDayAndHolidayEvents(?string $division, int|string|null $timeId, int|string $year): array
    {
        $startDate = Carbon::create((int) $year, 1, 1)->startOfDay();
        $endDate = Carbon::create((int) $year, 12, 31)->startOfDay();
        $restDayIndexes = $this->getRestDayIndexes($timeId);
        $holidayDates = $this->getHolidayDateLookup($division, $startDate->format('Y-m-d'), $endDate->format('Y-m-d'));

        $events = [];

        while ($startDate->lte($endDate)) {
            $dateKey = $startDate->format('Y-m-d');
            $isRestDay = in_array((int) $startDate->format('w'), $restDayIndexes, true);
            $isHoliday = isset($holidayDates[$dateKey]);

            if ($isRestDay || $isHoliday) {
                $events[] = (object) [
                    'date' => $startDate->format('Y/m/d'),
                    'is_restday' => $isRestDay,
                    'is_holiday' => $isHoliday,
                ];
            }

            $startDate->addDay();
        }

        return $events;
    }

    public function countChargeableLeaveDays(?string $division, int|string|null $timeId, string|Carbon $startDate, string|Carbon $endDate): int
    {
        $currentDate = Carbon::parse($startDate)->startOfDay();
        $finalDate = Carbon::parse($endDate)->startOfDay();
        $restDayIndexes = $this->getRestDayIndexes($timeId);
        $holidayDates = $this->getHolidayDateLookup($division, $currentDate->format('Y-m-d'), $finalDate->format('Y-m-d'));
        $chargeableDays = 0;

        while ($currentDate->lte($finalDate)) {
            $dateKey = $currentDate->format('Y-m-d');
            $isRestDay = in_array((int) $currentDate->format('w'), $restDayIndexes, true);
            $isHoliday = isset($holidayDates[$dateKey]);

            if (!$isRestDay && !$isHoliday) {
                $chargeableDays++;
            }

            $currentDate->addDay();
        }

        return $chargeableDays;
    }

    private function getRestDayIndexes(int|string|null $timeId): array
    {
        $timeSchedule = $this->getTimeSchedule($timeId);

        if (empty($timeSchedule)) {
            return [];
        }

        return array_keys(array_filter([
            0 => is_null($timeSchedule->timeinsun1) && is_null($timeSchedule->timeoutsun1),
            1 => is_null($timeSchedule->timein1) && is_null($timeSchedule->timeout1),
            2 => is_null($timeSchedule->timeintue1) && is_null($timeSchedule->timeouttue1),
            3 => is_null($timeSchedule->timeinwed1) && is_null($timeSchedule->timeoutwed1),
            4 => is_null($timeSchedule->timeinthu1) && is_null($timeSchedule->timeoutthu1),
            5 => is_null($timeSchedule->timeinfri1) && is_null($timeSchedule->timeoutfri1),
            6 => is_null($timeSchedule->timeinsat1) && is_null($timeSchedule->timeoutsat1),
        ]));
    }

    private function getHolidayDateLookup(?string $division, string $startDate, string $endDate): array
    {
        return Holiday::whereBetween('CalDate', [$startDate, $endDate])
            ->where(function ($query) use ($division) {
                $query->whereNull('Branch')
                    ->orWhere('Branch', trim((string) $division));
            })
            ->pluck('CalDate')
            ->mapWithKeys(fn($date) => [Carbon::parse($date)->format('Y-m-d') => true])
            ->all();
    }

    private function getTimeSchedule(int|string|null $timeId): ?TimeSchedLibrary
    {
        if (blank($timeId)) {
            return null;
        }

        return TimeSchedLibrary::find($timeId);
    }
}
