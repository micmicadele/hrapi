<?php

namespace App\Services\Common;

use App\Models\Libraries\TimeSchedLibrary;
use Carbon\Carbon;

class TimeScheduleService
{
    public function getTimeSchedColumns(string|Carbon $date): string
    {
        return match (Carbon::parse($date)->format('D')) {
            'Mon' => "timein1 as in1, timeout1 as out1, timein2 as in2,timeout2 as out2",
            'Tue' => "timeintue1 as in1, timeouttue1 as out1, timeintue2 as in2, timeouttue2 as out2",
            'Wed' => "timeinwed1 as in1, timeoutwed1 as out1, timeinwed2 as in2, timeoutwed2 as out2",
            'Thu' => "timeinthu1 as in1, timeoutthu1 as out1, timeinthu2 as in2, timeoutthu2 as out2",
            'Fri' => "timeinfri1 as in1, timeoutfri1 as out1, timeinfri2 as in2, timeoutfri2 as out2",
            'Sat' => "timeinsat1 as in1, timeoutsat1 as out1, timeinsat2 as in2, timeoutsat2 as out2",
            'Sun' => "timeinsun1 as in1, timeoutsun1 as out1, timeinsun2 as in2, timeoutsun2 as out2",
            default => '',
        };
    }

    public function getSchedule(int|string|null $timeId, string|Carbon $date, array $extraColumns = ['NextDayLogOut', 'isFlexi', 'timeid']): ?object
    {
        if (blank($timeId) || blank($date)) {
            return null;
        }

        $columns = array_filter([
            $this->getTimeSchedColumns($date),
            ...$extraColumns,
        ]);

        return TimeSchedLibrary::selectRaw(implode(', ', $columns))
            ->where('timeid', $timeId)
            ->first();
    }

    public function isFlexi(int $timeId): bool
    {
        $timeSchedule = TimeSchedLibrary::select('isFlexi')
            ->where('timeid', '=', $timeId)
            ->first();

        return $timeSchedule?->isFlexi == 1;
    }
}
