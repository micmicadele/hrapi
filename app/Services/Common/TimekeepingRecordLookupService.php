<?php

namespace App\Services\Common;

use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedTimeAdjustment;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TKRemarks;
use App\Models\Tasks\ELExempt;
use DateInterval;
use DatePeriod;
use DateTime;

class TimekeepingRecordLookupService
{
    public function getChangeRestDay(string $transactionDate, string $employeeId)
    {
        $date = new DateTime($transactionDate);

        return ApprovedCRD::where('EmpID', '=', $employeeId)
            ->whereDate('Date1', '=', $date->format('Y-m-d'))
            ->where('FinalStatus', '=', 1)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy('RecordNo', 'desc')
            ->first();
    }

    public function changeTimeIdFromCRD(string $transactionDate, string $employeeId, object $crdHistory): void
    {
        $date = new DateTime($transactionDate);
        $newRestDay = new DateTime($crdHistory->Date2);

        TDTRBranch::where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->update(['timeid' => $crdHistory->TimeId2]);

        TDTRBranch::where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', $newRestDay->format('Y-m-d'))
            ->update(['timeid' => $crdHistory->TimeId2]);
    }

    public function getLeave(string $employeeId, string $transactionDate, string $type)
    {
        $date = new DateTime($transactionDate);

        return ApprovedLeave::select('dFrom', 'dTo', 'NumDays', 'Description', \Illuminate\Support\Facades\DB::raw('1 as status'))
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->where('LvType', 'LIKE', '%' . $type . '%')
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();
    }

    public function hasApprovedHalfDayLeave(string $employeeId, string $transactionDate): bool
    {
        $date = new DateTime($transactionDate);

        return ApprovedLeave::where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dFrom AS DATE) AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->where('NumDays', 'LIKE', '%0.5%')
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->exists();
    }

    public function getTotalEL(string $employeeId, string $startDate, string $division): int|float
    {
        $date = new DateTime($startDate);
        $year = $date->format('Y');
        $totalEmergencyLeave = 0;

        $leave = ApprovedLeave::select('dFrom', 'dTo', 'NumDays')
            ->where('EmpID', '=', $employeeId)
            ->where('LvType', 'LIKE', '%EMERGENCY%')
            ->whereDate('dFrom', '<', $date->format('Y-m-d'))
            ->whereYear('dTo', '=', $year)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->distinct()
            ->get();

        if (count($leave) === 0) {
            return 0;
        }

        foreach ($leave as $leaveRecord) {
            $startPeriod = new DateTime($leaveRecord['dFrom']);
            $endPeriod = new DateTime($leaveRecord['dTo']);

            $exempted = ELExempt::where('status', 0)
                ->whereRaw('? between CAST(fromDate AS DATE) and CAST(toDate AS DATE)', [$startPeriod->format('Y-m-d')])
                ->where(function ($query) use ($division) {
                    $query->where('divisions', '=', $division)
                        ->orWhere('divisions', '=', 'All');
                })
                ->first();

            if (!empty($exempted)) {
                continue;
            }

            $days = new DatePeriod(
                $startPeriod,
                new DateInterval('P1D'),
                $endPeriod->modify('+1 day'),
            );

            foreach ($days as $value) {
                $transactionDate = $value->format('Y-m-d');

                if ($transactionDate < $date->format('Y-m-d')) {
                    $totalEmergencyLeave += 1;
                }
            }
        }

        return $totalEmergencyLeave;
    }

    public function isEmergencyLeaveExempted(string $division, string $transactionDate): bool
    {
        $exemption = ELExempt::where('status', 0)
            ->whereRaw('? between CAST(fromDate as date) and CAST(toDate as date)', [$transactionDate])
            ->where(function ($query) use ($division) {
                $query->where('divisions', '=', $division)
                    ->orWhere('divisions', '=', 'All');
            })
            ->first();

        return !empty($exemption);
    }

    public function getTKRemarks(string $employeeId, string $transactionDate)
    {
        return TKRemarks::where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', date('Y-m-d', strtotime($transactionDate)))
            ->first();
    }

    public function getApprovedTimeAdjustment(string $employeeId, string $transactionDate)
    {
        $date = new DateTime($transactionDate);

        return ApprovedTimeAdjustment::select('status')
            ->where('EmpID', '=', $employeeId)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->first();
    }
}
