<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\tEmployee;

use Illuminate\Support\Collection;

use Illuminate\Support\Facades\DB;

class AnalyticsCtrl extends Controller
{

    private HelpersCtrl $helper;

    public function __construct()
    {
        $this->helper = new HelpersCtrl();
    }

    public function fetchHRAnalytics($year)
    {
        $total_employees = tEmployee::selectRaw(
            'RTRIM(PayFreq) as payFrequency,
             COUNT(EmpID) as totalActiveEmployees
            '
        )
            ->where('eRem', '=', 'Active')
            ->groupBy('PayFreq')
            ->get();

        $latest_employee = tEmployee::selectRaw(
            "CONCAT(RTRIM(Lname), ',', RTRIM(Fname), ' ', LEFT(Mname,1), '.') as employeeName,
             img_src
            "
        )
            ->where('eRem', '=', 'Active')
            ->whereNull('separatedate')
            ->where('EmpID', '<', 4000)
            ->orderBy('EmpID', 'desc')
            ->first();

        $arr = [
            'Monthly' => 0,
            'Semi-Monthly' => 0,
        ];

        foreach ($total_employees as $val) {
            $freq =  $val->payFrequency;

            if ($val->payFrequency !== 'Monthly') {
                $freq = 'Semi';
            }

            $arr[$freq] = str_pad($val->totalActiveEmployees, 3, '0', STR_PAD_LEFT);
        }

        return response()->json(['totalEmployees' => $arr, 'latestEmployee' => $latest_employee ? $latest_employee : ['employeeName' => '', 'img_src' => '']]);
    }


    public function fetchRetentionRate($year)
    {
        $retention_details = tEmployee::selectRaw(
            "COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE separatedate IS NOT NULL
                       AND YEAR(separatedate) = ?), 0) AS resigned_employees,
             COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE (YEAR(dHired) = ?)
                       AND eRem = 'Active'), 0) AS hired_employees",
            [$year, $year]
        )
            ->first();

        // Query to get resignation frequency
        $frequency = tEmployee::selectRaw(
            "MONTH(separatedate) as month,
                 COALESCE(count(EmpID), 0) as total_resigned"
        )
            ->whereNotNull('separatedate')
            ->whereYear('separatedate', '=', $year)
            ->groupBy(DB::raw('MONTH(separatedate)'))
            ->orderBy(DB::raw('MONTH(separatedate)'))
            ->get()
            ->keyBy('month'); // Organize by month for easy merging

        // Predefined months with 0 resigned
        $resignation_frequency = collect([
            ['month' => 1, 'total_resigned' => 0],
            ['month' => 2, 'total_resigned' => 0],
            ['month' => 3, 'total_resigned' => 0],
            ['month' => 4, 'total_resigned' => 0],
            ['month' => 5, 'total_resigned' => 0],
            ['month' => 6, 'total_resigned' => 0],
            ['month' => 7, 'total_resigned' => 0],
            ['month' => 8, 'total_resigned' => 0],
            ['month' => 9, 'total_resigned' => 0],
            ['month' => 10, 'total_resigned' => 0],
            ['month' => 11, 'total_resigned' => 0],
            ['month' => 12, 'total_resigned' => 0],
        ]);

        // Merge the results into the predefined months
        $resignation_frequency = $resignation_frequency->map(function ($month) use ($frequency) {
            return [
                'month' => $month['month'],
                'total_resigned' => $frequency->get($month['month'])->total_resigned ?? 0,
            ];
        });

        // Convert to an array if needed
        $resignation_frequency = $resignation_frequency->toArray();


        return response()->json(['retention_details' => $retention_details, 'resignation_frequency' => $resignation_frequency]);
    }

    public function tallyOfDTRFinalPerBranch($month = null, $year)
    {
        $summary_of_details = DTRFinal::selectRaw(
            "
            RTRIM(tEmployee.Division) as Division,
            RTRIM(tEmployee.PayFreq) as PayFrequency,
            SUM(coalesce(DtrFinal.late,0)) as totalLate,
            SUM(coalesce(DtrFinal.ut,0)) as totalUndertime,
            SUM(coalesce(DtrFinal.ot,0)) as totalOvertime,
            SUM(coalesce(DtrFinal.nd,0)) as totalNightDiff,
            SUM(coalesce(DtrFinal.absent,0)) as totalAbsences,
            SUM(coalesce(DtrFinal.sl,0)) as totalSL,
            SUM(coalesce(DtrFinal.el,0)) as totalEL,
            SUM(coalesce(DtrFinal.vl,0)) as totalVL,
            SUM(coalesce(DtrFinal.bl,0)) as totalBL,
            SUM(coalesce(DtrFinal.pl,0)) as totalPL,
            SUM(coalesce(DtrFinal.ml,0)) as totalML,
            SUM(coalesce(DtrFinal.ob,0)) as totalOB,
            SUM(coalesce(DtrFinal.wfh,0)) as totalWFH,
            SUM(coalesce(DtrFinal.sus,0)) as totalSuspension
            "
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid');

        if (isset($month) && $month != null) {
            $datePeriods = $this->helper->dateRangeHandler($year, $month);

            $summary_of_details->whereBetween(DB::raw('CAST(DtrFinal.trdate as date)'), [$datePeriods->start_period, $datePeriods->end_period]);
        } else {
            $summary_of_details->whereYear('DtrFinal.trdate', $year);
        }

        $data = $summary_of_details->groupBy('Division')
            ->groupBy('PayFrequency')
            ->orderBy('Division')
            ->orderBy('PayFrequency')
            ->get();

        return response()->json($data);
    }

    public function getScheduledLeave($year) {}
}
