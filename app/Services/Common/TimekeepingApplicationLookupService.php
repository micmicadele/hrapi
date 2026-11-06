<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\LeaveApplications;
use DateTime;
use Illuminate\Support\Facades\DB;

class TimekeepingApplicationLookupService
{
    public function getBusinessLunch(string $transactionDate, string $employeeId)
    {
        $date = new DateTime($transactionDate);

        return ApprovedOBL::where('EmpID', '=', $employeeId)
            ->whereDate('OBDate', '=', $date->format('Y-m-d'))
            ->where('FinalStatus', '=', 1)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->first();
    }

    public function getOvertime(string $transactionDate, string $employeeId, $isNextDayLogOut, $renderedLogs = null)
    {
        return $this->getApprovedOvertimeRecords($transactionDate, $employeeId, $isNextDayLogOut, 'tFrom', 'asc', $renderedLogs);
    }

    public function getOvertimeForNightDiff(string $transactionDate, string $employeeId, $isNextDayLogOut, $renderedLogs = null)
    {
        return $this->getApprovedOvertimeRecords($transactionDate, $employeeId, $isNextDayLogOut, 'tTo', 'desc', $renderedLogs);
    }

    public function getWFH(string $employeeId, string $transactionDate)
    {
        $date = new DateTime($transactionDate);

        return ApprovedWFH::select('tWFH.*', 'tLBT_WfhHist.Reason as Description', 'tLBT_WfhHist.StartTime as dFrom', 'tLBT_WfhHist.EndTime as dTo')
            ->join('tLBT_WfhHist', 'tWFH.Projcode', '=', 'tLBT_WfhHist.Projcode')
            ->whereDate('tWFH.trdate', '=', $date->format('Y-m-d'))
            ->where('tLBT_WfhHist.EmpId', '=', $employeeId)
            ->whereRaw('COALESCE(tWFH.is_deleted,0) = ?', [0])
            ->get();
    }

    public function getSuspension(string $employeeId, string $transactionDate)
    {
        $date = new DateTime($transactionDate);

        $this->syncSuspensions($employeeId);

        return EmployeeSuspensions::where('empid', '=', $employeeId)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->get();
    }

    public function getDtrPendingLeave(string $employeeId, string $transactionDate, string $type)
    {
        return LeaveApplications::select('StartDate as dFrom', 'EndDate as dTo', 'NoOfDays as NumDays', 'Reason as Description', 'FinalStatus as status')
            ->where('EmpID', '=', $employeeId)
            ->where('StartDate', $transactionDate)
            ->where('LeaveType', 'LIKE', '%' . $type . '%')
            ->where(function ($query) {
                $query->where('FinalStatus', '=', 2)
                    ->orWhere('FinalStatus', '=', 0);
            })
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();
    }

    public function syncSuspensions(string $employeeId): void
    {
        $violations = EmployeeViolations::select('UniqueId', 'susdates')
            ->where('susdates', '!=', '')
            ->where('empid', '=', $employeeId)
            ->whereDate('memoserved', '<=', date('Y-m-d'))
            ->where('done', '=', 0)
            ->where('cancel', '=', 0)
            ->get();

        if ($violations->isEmpty()) {
            return;
        }

        foreach ($violations as $violation) {
            $suspensionDates = explode(',', $violation['susdates']);
            $headId = $violation['UniqueId'];

            foreach ($suspensionDates as $value) {
                $suspensionDate = date('Y-m-d', strtotime($value));

                $existingSuspension = EmployeeSuspensions::select('headuid')
                    ->where('headuid', '=', $headId)
                    ->where('empid', '=', $employeeId)
                    ->whereDate('dFrom', '=', $suspensionDate)
                    ->first();

                if (!empty($existingSuspension)) {
                    continue;
                }

                EmployeeSuspensions::create([
                    'headuid' => $headId,
                    'empid' => $employeeId,
                    'dFrom' => $suspensionDate,
                    'dTo' => $suspensionDate,
                ]);
            }
        }
    }

    private function getApprovedOvertimeRecords(string $transactionDate, string $employeeId, $isNextDayLogOut, string $orderColumn, string $direction, $renderedLogs = null)
    {
        $date = new DateTime($transactionDate);
        $query = ApprovedOvertime::select('tFrom', 'tTo', DB::raw('OvPurpose'))
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy($orderColumn, $direction)
            ->distinct();

        if (!empty($renderedLogs)) {
            $maxRenderedRaw = $renderedLogs['min_and_max_logs']['max'];
            $maxRendered = $maxRenderedRaw instanceof DateTime
                ? $maxRenderedRaw
                : new DateTime(is_int($maxRenderedRaw) ? '@' . $maxRenderedRaw : $maxRenderedRaw);
            $nextDay = new DateTime($transactionDate);

            // 2026-03-04 vs 2026-03-03 case: 12am nagstart mag OT and included ang rendered logs yesterday.
            // && (clone $query)->where('tFrom', '=', $date->format('Y-m-d 00:00:00'))->exists()
            if ($maxRendered->format('Y-m-d') > $date->format('Y-m-d')) {
                $rangeStart = $date->format('Y-m-d');
                $rangeEnd = $nextDay->modify('+1 day')->format('Y-m-d');
                return $query->where(function ($q) use ($rangeStart, $rangeEnd) {
                    $q->whereBetween('trdate', [$rangeStart, $rangeEnd])
                        ->orWhereBetween(DB::raw('CAST(tFrom AS DATE)'), [$rangeStart, $rangeEnd]);
                })->get();
            }
        }

        if ($isNextDayLogOut == 1) {
            $nextDay = new DateTime($transactionDate);
            $rangeStart = $date->format('Y-m-d');
            $rangeEnd = $nextDay->modify('+1 day')->format('Y-m-d');

            return $query->where(function ($q) use ($rangeStart, $rangeEnd) {
                $q->whereBetween('trdate', [$rangeStart, $rangeEnd])
                    ->orWhereBetween(DB::raw('CAST(tFrom AS DATE)'), [$rangeStart, $rangeEnd]);
            })->get();
        }

        return $query->whereDate('tFrom', $date->format('Y-m-d'))
            ->get();
    }
}
