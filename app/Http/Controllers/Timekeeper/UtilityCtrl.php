<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\OTDetails;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;

class UtilityCtrl extends Controller
{   

    public function printFinalizedDTROfEmployee()
    {
        
    }
    public function printSummaryOfAttendance(string $month, string $year, string $division, string $pay_freq)
    {
        $final_array = array();

        $helper = new HelpersCtrl();
        $monthNo = date('m', strtotime($month));
        $date_periods = $helper->dateRangeHandler($year, $monthNo);
        // set date period
        $period = $date_periods->start_period . ' - ' . $date_periods->end_period;

        $attendance = AttendanceSummary::where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->where('division', '=', trim($division))
            ->where('pay_freq', '=', $pay_freq)
            ->orderBy('wname', 'asc')
            ->get();

        foreach ($attendance as $value) {
            $employee_id = $value['empid'];

            $ot = OTDetails::where('pmonth', '=', $month)
                ->where('pyear', '=', $year)
                ->where('empid', '=', $employee_id)
                ->get();

            $merged = (array) ['attendance' => $value, 'ot' =>  $ot];

            array_push($final_array, $merged);
        }

        $head = [
            'period' => $period,
            'division' => trim($division),
            'total_ee' => count($final_array),
        ];
   
        $pdf = Pdf::loadView('TimeKeeper.print_attendance', ['head' => $head, 'data' => $final_array])->setPaper('legal', 'landscape');
        return $pdf->stream('Summary_Of_Attendance_.' . $pay_freq . '_for_' . $division . ".pdf");
    }

    public function printTimekeeper(string $month, string $year, string $employee_id)
    {
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $date_periods = $helper->dateRangeHandler($year, $month);

        $head = $ee->getEmployeeInformation($employee_id);

        $head->month = $month_name;
        $head->period = $date_periods->start_period . ' - ' . $date_periods->end_period;

        $dtr = DTRFinal::where('EmpID', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['head' => $head, 'body' => $dtr])->setPaper('a4', 'landscape');
        return $pdf->stream('daily_time_record_.' . $employee_id . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }
}
