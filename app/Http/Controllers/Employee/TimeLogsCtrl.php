<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeLogsCtrl extends Controller
{
    public function getCutOff($empid)
    {
        $all_summary = DTRFinal::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
        )
            ->where('empid', '=', $empid)
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month_order', 'desc')
            ->get();

        return response($all_summary, 200);
    }

    public function printAllLogs(string $employee_id)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();
        $final_array = (array) [];

        $all_summary = DTRFinal::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
        )
            ->where('empid', '=', $employee_id)
            ->distinct()
            ->orderBy('year', 'asc')
            ->orderBy('month_order', 'asc')
            ->get();

        foreach ($all_summary as $val) {

            $month = trim($val->month);
            $year = $val->year;

            $month_int = date("m", strtotime($month));

            $date_periods = $helper->dateRangeHandler($year, $month_int - 1);

            $data = $this->finalizedDtr($employee_id, $date_periods);

            $head = $ee->getEmployeeInformation($employee_id)->getData();

            $head->month = $month;
            $head->start_period = $date_periods->start_period;
            $head->end_period = $date_periods->end_period;

            array_push($final_array, ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks]);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_tk_range', ['main' => $final_array])->setPaper('legal', 'portrait');
        return $pdf->stream('compiled_daily_time_record_.' . $employee_id . ".pdf"); // ->download
    }

    public function printLogs(string $employee_id, string $month, string $year)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_int = date("m", strtotime($month));

        $date_periods = $helper->dateRangeHandler($year, $month_int - 1);

        $data = $this->finalizedDtr($employee_id, $date_periods);

        if (count($data->dtr) == 0) {
            return response()->json(['message' => 'No Finalized DTR for the selected date'], 400);
        }

        $head = $ee->getEmployeeInformation($employee_id)->getData();

        $head->month = $month;
        $head->start_period = $date_periods->start_period;
        $head->end_period = $date_periods->end_period;

        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks])->setPaper('legal', 'portrait');
        return $pdf->stream('daily_time_record_.' . $employee_id . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }

    public function finalizedDtr($employee_id, $date_periods)
    {
        $table_to_use = 'DtrFinal';
        $dtr = [];

        $posted_dtr = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();


        $temp_dtr = TempDTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        if (count($temp_dtr) > 0) {
            $dtr = $temp_dtr;
            $table_to_use = 'tempDtrFinal';
        }

        if (count($posted_dtr) > 0) {
            $dtr = $posted_dtr;
            $table_to_use = 'DtrFinal';
        }

        $time_id = DB::connection('sqlsrv')->table($table_to_use)
            ->select($table_to_use . '.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', $table_to_use . '.timeid')
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->distinct($table_to_use . '.timeid')
            ->orderBy($table_to_use . '.timeid', 'asc')
            ->get();

        $remarks = DB::connection('sqlsrv')->table('lbdateAdj')
            ->select('trdate', DB::raw('RTRIM(remarks) as remarks'))
            ->where('empid', '=', $employee_id)
            ->where('remarks', '!=', '')
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        foreach ($dtr as $value) {

            //data from dtr
            $today = date("w", strtotime($value['trdate']));


            //get rest day based on time id

            $time_schedule = TimeSchedLibrary::where('timeid', '=', $value['timeid'])->first();

            $rest_day = (object) [
                'Sunday' => is_null($time_schedule->timeinsun1) && is_null($time_schedule->timeoutsun1) ? 0 : 10,
                'Monday' => is_null($time_schedule->timein1) && is_null($time_schedule->timeout1) ? 1 : 10,
                'Tuesday' => is_null($time_schedule->timeintue1) && is_null($time_schedule->timeouttue1) ? 2 : 10,
                'Wednesday' => is_null($time_schedule->timeinwed1) && is_null($time_schedule->timeoutwed1) ? 3 : 10,
                'Thursday' => is_null($time_schedule->timeinthu1) && is_null($time_schedule->timeoutthu1) ? 4 : 10,
                'Friday' => is_null($time_schedule->timeinfri1) && is_null($time_schedule->timeoutfri1) ? 5 : 10,
                'Saturday' => is_null($time_schedule->timeinsat1) && is_null($time_schedule->timeoutsat1) ? 6 : 10,
            ];


            if ($rest_day->Sunday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Monday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Tuesday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Wednesday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Thursday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Friday == $today) {
                $value['is_rd'] = 1;
            } elseif ($rest_day->Saturday == $today) {
                $value['is_rd'] = 1;
            }
        }

        return (object) ['dtr' => $dtr, 'time_id' => $time_id, 'remarks' => $remarks];
    }
}
