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
        set_time_limit(0);
    }
    public function printSummaryOfAttendance(string $month, string $year, string $division, string $pay_freq)
    {
        set_time_limit(0);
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
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $date_periods = $helper->dateRangeHandler($year, $month);

        $head = $ee->getEmployeeInformation($employee_id);

        $head['data']->month = $month_name;
        $head['data']->period = $date_periods->start_period . ' - ' . $date_periods->end_period;

        $dtr = DTRFinal::where('EmpID', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['head' => $head, 'body' => $dtr])->setPaper('a4', 'landscape');
        return $pdf->stream('daily_time_record_.' . $employee_id . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }

    public function printFinalReport(string $employee_id, string $start_period, string $end_period)
    {
        set_time_limit(0);
        $ee = new DataFetchCtrl();

        $head = $ee->getEmployeeInformation($employee_id);
        $head['data']->start_period = $start_period;
        $head['data']->end_period = $end_period;

        $body = [
            'date' => [
                'days' => '01/01 - Fri',
                'in_1' => '07:11 AM',
                'out_1' => '12:01 PM',
                'in_2' => '12:27 PM',
                'out_2' => '05:11 PM',
                'lt' => '1',
                'ut' => '1',
                'ot' => '1',
                'otc' => '1',
                'nd' => '1',
                'ob' => '1',
                'ab' => '1',
                'sus' => '1',
                'sl' => '1',
                'vl' => '1',
                'bl' => '1',
                'pml' => '1',
                'wfh' => '1',
                'tid' => '1',
                'rd' => 'true',
                'hol' => 'true',
            ]
        ];

        // return $body;

        $pdf = Pdf::loadView('TimeKeeper.print_final_report', ['head' => $head, 'data' => $body])->setPaper('a4', 'landscape');
        return $pdf->stream('finalized_data-.' . $employee_id . '_for_' . $head['data']->start_period . ' - ' . $head['data']->end_period . ".pdf"); // ->download
    }
}
