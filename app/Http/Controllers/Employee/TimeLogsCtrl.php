<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeLogsCtrl extends Controller
{
    public function getCutOff($year, $empid)
    {
        $all_summary = AttendanceSummary::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
        )
            ->where('pyear', '=', $year)
            ->where('empid', '=', $empid)
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->get();

        return response($all_summary, 200);
    }

    public function printLogs(string $employee_id, string $month, string $year)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $date_periods = $helper->dateRangeHandler($year, $month);

        $time_id = DTRFinal::select('DtrFinal.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'DtrFinal.timeid')
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->distinct('DtrFinal.timeid')
            ->orderBy('DtrFinal.timeid', 'asc')
            ->get();

        $head = $ee->getEmployeeInformation($employee_id)->getData();

        $head->month = $month_name;
        $head->period = $date_periods->start_period . ' - ' . $date_periods->end_period;
        $head->time_schedules = $time_id;

        $dtr = DTRFinal::where('EmpID', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        if (count($dtr) == 0) {
            return response()->json(['message' => 'No Finalized DTR for the selected date'], 400);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['head' => $head, 'body' => $dtr])->setPaper('a4', 'landscape');
        return $pdf->stream('daily_time_record_.' . $employee_id . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }
}
