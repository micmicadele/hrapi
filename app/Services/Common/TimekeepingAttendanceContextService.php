<?php

namespace App\Services\Common;

use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\EarlyDismissal;
use DateTime;

class TimekeepingAttendanceContextService
{
    public function getDismissal(string $transactionDate, string $division)
    {
        $date = new DateTime($transactionDate);

        return EarlyDismissal::select('dateDismiss', 'hoursRequired')
            ->whereDate('dateDismiss', '=', $date->format('Y-m-d'))
            ->where(function ($query) use ($division) {
                $query->where('branch', '=', '')
                    ->orWhere('branch', '=', $division);
            })
            ->where('status', '!=', 2)
            ->first();
    }

    public function getRequiredLogs(string $transactionDate, object $employeeInfo, object $dtrInfo, $workSuspension): array
    {
        $date = new DateTime(str_replace([':AM', ':PM'], '', $transactionDate));

        $requiredLogs = [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        if (!empty($workSuspension)) {
            return $this->emptyRequiredLogsPayload($requiredLogs);
        }

        $schedule = app(TimeScheduleService::class)->getSchedule($dtrInfo->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = app(TimeScheduleService::class)->getSchedule($employeeInfo->TimeID, $date->format('Y-m-d'));

            if (empty($schedule)) {
                return $this->emptyRequiredLogsPayload($requiredLogs);
            }
        }

        $requiredLogs['LOG1'] = (is_null($schedule->in1) || empty($schedule->in1)) ? null : new DateTime($schedule->in1);
        $requiredLogs['LOG2'] = (is_null($schedule->out1) || empty($schedule->out1)) ? null : new DateTime($schedule->out1);
        $requiredLogs['LOG3'] = (is_null($schedule->in2) || empty($schedule->in2)) ? null : new DateTime($schedule->in2);
        $requiredLogs['LOG4'] = (is_null($schedule->out2) || empty($schedule->out2)) ? null : new DateTime($schedule->out2);

        $noOfLogs = 0;

        foreach ($requiredLogs as $value) {
            if (!is_null($value)) {
                $value->setDate($date->format('Y'), $date->format('m'), $date->format('d'));
            }

            $noOfLogs += (is_null($value)) ? 0 : 1;
        }

        $isStandardDayShift = $noOfLogs === 4 && (int) $schedule->NextDayLogOut === 0;

        $isHalfDayLeave = app(TimekeepingRecordLookupService::class)
            ->hasApprovedHalfDayLeave($employeeInfo->EmpID, $date->format('Y-m-d'));

        if (
            $date->format('N') === '5'
            && $isStandardDayShift
            && ($isHalfDayLeave || $this->hasHalfDayRenderedLogs($dtrInfo))
            && in_array((int) $dtrInfo->timeid, [1], true)
        ) {
            $requiredLogs['LOG2']->setTime('12', '30');
            $requiredLogs['LOG3']->setTime('13', '30');
        }

        $dismissal = $this->getDismissal($date->format('Y-m-d'), $employeeInfo->Division);

        if ($dismissal && $schedule->NextDayLogOut == 0) {
            if ($noOfLogs == 2) {
                $requiredLogs['LOG2'] = new DateTime($dismissal->dateDismiss);
            }

            if ($noOfLogs == 4) {
                $requiredLogs['LOG4'] = new DateTime($dismissal->dateDismiss);
            }
        }

        if ($schedule->NextDayLogOut == 1) {
            if ($noOfLogs > 2) {
                if (!is_null($requiredLogs['LOG4'])) {
                    $requiredLogs['LOG4'] = $requiredLogs['LOG4']->modify('+1 day');
                } elseif ($requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                    $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
                }
            } elseif ($noOfLogs == 2 && $requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
            }
        }

        $logs = [
            $requiredLogs['LOG1'],
            $requiredLogs['LOG2'],
            $requiredLogs['LOG3'],
            $requiredLogs['LOG4'],
        ];

        return [
            'is_required' => $noOfLogs > 0,
            'min_and_max_logs' => app(TimekeepingMathService::class)->getMinAndMaxLogs($logs),
            'no_of_logs' => $noOfLogs,
            'requiredLogs' => $requiredLogs,
            'schedule' => $schedule,
        ];
    }

    public function getBusinessTrip(string $employeeId, string $transactionDate, int $levelId)
    {
        $date = new DateTime($transactionDate);

        if ($levelId <= 2) {
            $this->updateExecutiveArrivalDate($employeeId, $transactionDate);
        }

        if ($levelId <= 2) {
            return ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
                ->where('EmpID', '=', $employeeId)
                ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(ExecArvDate AS DATE)', [$date->format('Y-m-d')])
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->orderBy('WorkID', 'desc')
                ->first();
        }

        return ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date->format('Y-m-d')])
            ->whereYear('dArvDate', '>', 2000)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy('WorkID', 'desc')
            ->first();
    }

    public function updateExecutiveArrivalDate(string $employeeId, string $transactionDate): void
    {
        $officialBusinesses = ApprovedOB::select('dFrom', 'EstNumDays', 'dArvDate')
            ->where('empid', '=', $employeeId)
            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($transactionDate)))
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        foreach ($officialBusinesses as $officialBusiness) {
            if (is_null($officialBusiness['dArvDate'])) {
                if ($officialBusiness['EstNumDays'] <= 1) {
                    ApprovedOB::where('empid', '=', $employeeId)
                        ->whereDate('dFrom', '=', date('Y-m-d', strtotime($transactionDate)))
                        ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                        ->update(['ExecArvDate' => date('Y-m-d', strtotime($officialBusiness['dFrom']))]);
                } elseif ($officialBusiness['EstNumDays'] >= 2) {
                    $totalDaysToAdd = (float) $officialBusiness['EstNumDays'] - 1;
                    $arrivalDate = new DateTime($officialBusiness['dFrom']);
                    $arrivalDate->modify('+' . $totalDaysToAdd . 'day');

                    ApprovedOB::where('empid', '=', $employeeId)
                        ->whereDate('dFrom', '=', date('Y-m-d', strtotime($transactionDate)))
                        ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                        ->update(['ExecArvDate' => $arrivalDate->format('Y-m-d')]);
                }
            } else {
                ApprovedOB::where('empid', '=', $employeeId)
                    ->whereDate('dFrom', '=', date('Y-m-d', strtotime($transactionDate)))
                    ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                    ->update(['ExecArvDate' => date('Y-m-d', strtotime($officialBusiness['dArvDate']))]);
            }
        }
    }

    private function hasHalfDayRenderedLogs(object $dtrInfo): bool
    {
        $punches = array_filter(
            [$dtrInfo->in1 ?? null, $dtrInfo->out1 ?? null, $dtrInfo->in2 ?? null, $dtrInfo->out2 ?? null],
            fn ($value) => !empty($value)
        );

        if (count($punches) < 2) {
            return false;
        }

        $pivot = 13 * 60;
        $minutes = array_map(function ($raw) {
            $time = new DateTime($raw);

            return (int) $time->format('H') * 60 + (int) $time->format('i');
        }, $punches);

        $allMorning = max($minutes) <= $pivot;
        $allAfternoon = min($minutes) >= $pivot;

        return $allMorning || $allAfternoon;
    }

    private function emptyRequiredLogsPayload(array $requiredLogs): array
    {
        return [
            'is_required' => false,
            'min_and_max_logs' => ['max' => 0, 'min' => 0],
            'no_of_logs' => 0,
            'requiredLogs' => $requiredLogs,
            'schedule' => (object) [
                'in1' => null,
                'out1' => null,
                'in2' => null,
                'out2' => null,
                'NextDayLogOut' => 0,
                'isFlexi' => 0,
            ],
        ];
    }
}
