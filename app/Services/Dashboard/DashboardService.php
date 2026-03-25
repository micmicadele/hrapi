<?php

namespace App\Services\Dashboard;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LeaveHistory;
use App\Models\Libraries\OBApplications;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\tEmployee;
use App\Services\Common\DateRangeService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getEEInfoDashboard(int|string $empid): array
    {
        $now = Carbon::now();

        $my_data = EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(Fname) as Fname'),
            DB::raw('RTRIM(Lname) as Lname'),
            DB::raw('RTRIM(NickN) as NickN'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Department) as Department'),
            DB::raw('RTRIM(Positn) as Positn'),
            'img_src'
        )
            ->where('EmpID', $empid)
            ->first();

        if (empty($my_data)) {
            return ['my_info' => null, 'whos_in' => collect()];
        }

        $this->getDTRDetails($my_data, $now);

        $this->getLeaveCredits($my_data, $now);

        return [
            'my_info' => $my_data,
            'whos_in' => $this->getAllDepartmentMembers($my_data->Division, $my_data->Department, $empid)
                ->map(function ($employee) use ($now) {
                    $this->getDTRDetails($employee, $now);
                    return $employee;
                })
                ->sortByDesc('is_in')
                ->values(),
        ];
    }

    private function getLeaveCredits(object $employeedetails, ?Carbon $now = null)
    {
        $credits = LeaveHistory::where('nyear', '=', ($now)->copy()->format('Y'))
            ->where('empid', '=', $employeedetails->EmpID)
            ->select(
                'slbalance',
                'vlbalance',
                'vlearned',
                'slearned',
                'slused',
                'vlused'
            )
            ->first();

        $employeedetails->vl = $credits ? round($credits->vlbalance, 2) : 0;
        $employeedetails->sl = $credits ? round($credits->slbalance, 2) : 0;
        $employeedetails->vlrate = $credits ? ($credits->vlused / $credits->vlearned) : 0;
        $employeedetails->slrate = $credits ? ($credits->slused / $credits->slearned) : 0;
    }

    private function getDTRDetails(object &$employeedetails, ?Carbon $now = null)
    {
        $dtr_info = TDTRBranch::select('tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'tDtrBranch.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tDtrBranch.timeid')
            ->whereDate('trdate', ($now)->copy()->format('Y-m-d'))
            ->where('tDtrBranch.EmpID', '=', $employeedetails->EmpID)
            ->first();

        $has_ob = OBApplications::where('EmpId', $employeedetails->EmpID)
            ->where('FinalStatus', 1)
            ->whereRaw("? between CAST(DepDate as DATE) and COALESCE(CAST(ArvDate as DATE),'" . ($now)->copy()->format('Y-m-d') . "')", [($now)->copy()->format('Y-m-d')])
            ->whereRaw('COALESCE(Cancelled,0) = ?', [0])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->exists();

        $employeedetails->dtr = $dtr_info ?? (object) ['in1' => null, 'out1' => null, 'in2' => null, 'out2' => null, 'trdate' => ($now)->copy()->format('Y-m-d'), 'descript' => 'None'];
        $employeedetails->is_in = !empty($dtr_info?->in1) || $has_ob;
    }

    private function getAllDepartmentMembers(?string $division = null, ?string $department = null, int|string|null $excludeEmployeeId = null): Collection
    {
        $query = EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(Fname) as Fname'),
            DB::raw('RTRIM(Lname) as Lname'),
            DB::raw('RTRIM(NickN) as NickN'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Department) as Department'),
            DB::raw('RTRIM(Positn) as Positn'),
            'img_src'
        );

        if ($division) {
            $query->where('Division', '=', $division);
        }

        if ($department) {
            $query->where('Department', '=', $department);
        }

        if (!is_null($excludeEmployeeId)) {
            $query->where('EmpID', '!=', $excludeEmployeeId);
        }

        return $query->where('eRem', '=', 'Active')
            ->whereNull('separatedate')
            ->orderBy('Fname', 'asc')
            ->get();
    }

    public function getHrAnalytics(int|string $year): array
    {
        $totalEmployees = tEmployee::selectRaw(
            'RTRIM(PayFreq) as payFrequency,
             COUNT(EmpID) as totalActiveEmployees'
        )
            ->where('eRem', '=', 'Active')
            ->groupBy('PayFreq')
            ->get();

        $latestEmployee = tEmployee::selectRaw(
            "CONCAT(RTRIM(Lname), ',', RTRIM(Fname), ' ', LEFT(Mname,1), '.') as employeeName,
             img_src"
        )
            ->where('eRem', '=', 'Active')
            ->whereNull('separatedate')
            ->where('EmpID', '<', 4000)
            ->orderBy('EmpID', 'desc')
            ->first();

        $formattedTotals = [
            'Monthly' => 0,
            'Semi-Monthly' => 0,
        ];

        foreach ($totalEmployees as $value) {
            $frequency = $value->payFrequency === 'Monthly' ? 'Monthly' : 'Semi-Monthly';
            $formattedTotals[$frequency] = str_pad($value->totalActiveEmployees, 3, '0', STR_PAD_LEFT);
        }

        return [
            'totalEmployees' => $formattedTotals,
            'latestEmployee' => $latestEmployee ?: ['employeeName' => '', 'img_src' => ''],
        ];
    }

    public function getRetentionRate(int|string $year): array
    {
        $retentionDetails = tEmployee::selectRaw(
            "COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE separatedate IS NOT NULL
                       AND YEAR(separatedate) = ?), 0) AS resigned_employees,
             COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE YEAR(dHired) = ?
                       AND eRem = 'Active'), 0) AS hired_employees",
            [$year, $year]
        )->first();

        $frequency = tEmployee::selectRaw(
            "MONTH(separatedate) as month,
             COALESCE(COUNT(EmpID), 0) as total_resigned"
        )
            ->whereNotNull('separatedate')
            ->whereYear('separatedate', '=', $year)
            ->groupBy(DB::raw('MONTH(separatedate)'))
            ->orderBy(DB::raw('MONTH(separatedate)'))
            ->get()
            ->keyBy('month');

        $resignationFrequency = collect(range(1, 12))
            ->map(fn($month) => [
                'month' => $month,
                'total_resigned' => $frequency->get($month)->total_resigned ?? 0,
            ])
            ->toArray();

        return [
            'retention_details' => $retentionDetails,
            'resignation_frequency' => $resignationFrequency,
        ];
    }

    public function getDtrFinalBranchTally(int|string $year, int|string|null $month = null): Collection
    {
        $summaryDetails = DTRFinal::selectRaw(
            "RTRIM(tEmployee.Division) as Division,
             RTRIM(tEmployee.PayFreq) as PayFrequency,
             SUM(COALESCE(DtrFinal.late,0)) as totalLate,
             SUM(COALESCE(DtrFinal.ut,0)) as totalUndertime,
             SUM(COALESCE(DtrFinal.ot,0)) as totalOvertime,
             SUM(COALESCE(DtrFinal.nd,0)) as totalNightDiff,
             SUM(COALESCE(DtrFinal.absent,0)) as totalAbsences,
             SUM(COALESCE(DtrFinal.sl,0)) as totalSL,
             SUM(COALESCE(DtrFinal.el,0)) as totalEL,
             SUM(COALESCE(DtrFinal.vl,0)) as totalVL,
             SUM(COALESCE(DtrFinal.bl,0)) as totalBL,
             SUM(COALESCE(DtrFinal.pl,0)) as totalPL,
             SUM(COALESCE(DtrFinal.ml,0)) as totalML,
             SUM(COALESCE(DtrFinal.ob,0)) as totalOB,
             SUM(COALESCE(DtrFinal.wfh,0)) as totalWFH,
             SUM(COALESCE(DtrFinal.sus,0)) as totalSuspension"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid');

        if (!is_null($month)) {
            $datePeriods = app(DateRangeService::class)->monthRange((int) $year, (int) $month);

            $summaryDetails->whereBetween(DB::raw('CAST(DtrFinal.trdate as date)'), [$datePeriods->start_period, $datePeriods->end_period]);
        } else {
            $summaryDetails->whereYear('DtrFinal.trdate', $year);
        }

        return $summaryDetails->groupBy('Division')
            ->groupBy('PayFrequency')
            ->orderBy('Division')
            ->orderBy('PayFrequency')
            ->get();
    }
}
