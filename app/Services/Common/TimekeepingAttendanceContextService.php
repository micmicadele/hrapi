<?php

namespace App\Services\Common;

use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\EarlyDismissal;
use App\Models\Libraries\WorkSuspension;
use DateTime;

class TimekeepingAttendanceContextService
{
    /** Managerial/Flexi half-day rule: logging in at or after this time makes the morning a half-day absence. */
    public const HALF_DAY_LOGIN_CUTOFF = '10:01';

    /** Managerial/Flexi half-day rule: official working time starts here when the morning is forfeited. */
    public const HALF_DAY_AFTERNOON_START = '13:00';

    /**
     * Managerial/Flexi schedule exceptions: LevelID 2 employees, and
     * anyone on a flexi schedule (isFlexi = 1), get the undertime
     * exemption at >= 8 rendered hours and the 10:01 AM half-day rule.
     */
    public function isManagerialOrFlexi(object $employeeInfo, object $schedule): bool
    {
        return (int) $employeeInfo->LevelID === 2 || (int) ($schedule->isFlexi ?? 0) === 1;
    }

    /** True once the first punch of the day is at or after HALF_DAY_LOGIN_CUTOFF. */
    public function isHalfDayLogin(DateTime $firstIn): bool
    {
        return $firstIn->format('H:i') >= self::HALF_DAY_LOGIN_CUTOFF;
    }

    /**
     * Work Suspension leave charging (Rule Set 1): how many days of the
     * scheduled shift a company-wide Work Suspension covers, for
     * TimekeepingCreditService::allocateWorkSuspensionCharge() to charge.
     *
     * $scheduledLogs is the employee's getRequiredLogs() payload computed
     * WITHOUT the suspension (i.e. their normal schedule for the day), so
     * a suspension falling on a rest day correctly charges nothing.
     */
    public function workSuspensionDays(?WorkSuspension $workSuspension, array $scheduledLogs): float
    {
        if (empty($workSuspension) || $scheduledLogs['no_of_logs'] === 0) {
            return 0.0;
        }

        $scheduledMin = $scheduledLogs['min_and_max_logs']['min'];
        $scheduledMax = $scheduledLogs['min_and_max_logs']['max'];

        if (!($scheduledMin instanceof DateTime) || !($scheduledMax instanceof DateTime)) {
            return 0.0;
        }

        $suspendedFrom = new DateTime($workSuspension->from);
        $suspendedTo = new DateTime($workSuspension->to);

        return ($suspendedFrom <= $scheduledMin && $suspendedTo >= $scheduledMax) ? 1.0 : 0.5;
    }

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

        $requiredLogs = $this->applyFridayLunchWindow($requiredLogs, $date, $employeeInfo, $dtrInfo, $isStandardDayShift);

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
                /*
                * An employee could have, say, a 3-day OB (Sep 21–23) and a separate
                * 1-day OB filed for Sep 23. Both match the BETWEEN filter for Sep 23.
                * Without the CASE ordering, you'd get whichever has the higher WorkID —
                * which may be the wrong one. The CASE ensures the record that departs
                * on that day takes precedence, since its schedule (departure/arrival times)
                * is the one that actually governs attendance for that specific day.
                */
                ->orderByRaw('CASE WHEN CAST(dDepDate AS DATE) = ? THEN 0 ELSE 1 END', [$date->format('Y-m-d')])
                ->orderBy('WorkID', 'desc')
                ->first();
        }

        return ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date->format('Y-m-d')])
            ->whereYear('dArvDate', '>', 2000)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            /*
            * An employee could have, say, a 3-day OB (Sep 21–23) and a separate
            * 1-day OB filed for Sep 23. Both match the BETWEEN filter for Sep 23.
            * Without the CASE ordering, you'd get whichever has the higher WorkID —
            * which may be the wrong one. The CASE ensures the record that departs
            * on that day takes precedence, since its schedule (departure/arrival times)
            * is the one that actually governs attendance for that specific day.
            */
            ->orderByRaw('CASE WHEN CAST(dDepDate AS DATE) = ? THEN 0 ELSE 1 END', [$date->format('Y-m-d')])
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

    /**
     * Rule Set 2: Head Office Friday lunch. Every Friday, every Head
     * Office employee on a standard 4-log day shift gets a hardcoded
     * 12:30-13:30 lunch, overriding whatever timeid's own schedule says.
     *
     * Exception: a 4-log (LevelID 4) employee who actually took their
     * break at 12:00 is not penalized for it — the window shifts to
     * 12:00-13:00 instead. Detected from the rendered punches, not the
     * required ones, so it only fires when the employee actually did it.
     *
     * Half-days need no special case: with fewer than 4 required logs the
     * default 12:30/13:30 is left in place, so an afternoon-only shift is
     * measured against 13:30 and a morning-only shift against 12:30 by
     * the normal computeLates()/computeUnderTime() logic.
     */
    private function applyFridayLunchWindow(array $requiredLogs, DateTime $date, object $employeeInfo, object $dtrInfo, bool $isStandardDayShift): array
    {
        if ($date->format('N') !== '5' || !$isStandardDayShift || trim((string) $employeeInfo->Division) !== 'Eternal Gardens - Head Office') {
            return $requiredLogs;
        }

        $lunchOut = '12:30';
        $lunchIn = '13:30';

        if ((int) $employeeInfo->LevelID === 4 && $this->tookEarlyFridayBreak($dtrInfo)) {
            $lunchOut = '12:00';
            $lunchIn = '13:00';
        }

        [$hour, $minute] = explode(':', $lunchOut);
        $requiredLogs['LOG2']->setTime((int) $hour, (int) $minute);

        [$hour, $minute] = explode(':', $lunchIn);
        $requiredLogs['LOG3']->setTime((int) $hour, (int) $minute);

        return $requiredLogs;
    }

    /** All 4 punches rendered, with the first break (out1) taken in [12:00, 12:30). */
    private function tookEarlyFridayBreak(object $dtrInfo): bool
    {
        if (empty($dtrInfo->in1) || empty($dtrInfo->out1) || empty($dtrInfo->in2) || empty($dtrInfo->out2)) {
            return false;
        }

        $breakOut = (new DateTime($dtrInfo->out1))->format('H:i');

        return $breakOut >= '12:00' && $breakOut < '12:30';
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
