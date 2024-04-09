<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\BusinessTrip;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\ManagerAttendanceSummary;
use App\Models\PayrollExtraction\ManagerAttendanceSummaryDetails;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManagersAttendanceCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function finalizationOfManagersAttendance(Request $request)
    {
        set_time_limit(0);
        date_default_timezone_set("Asia/Hong_Kong");
        //variables for summary

        //date handling
        $pay_month_name = DateTime::createFromFormat('!m', intval($request->pay_month))->format('F');
        $pay_year = $request->pay_month <= 1 ? $request->pay_year - 1 : $request->pay_year;

        $date_periods = $this->dateRangeHandler($request->pay_month <= 1 ? $request->pay_year - 1 : $request->pay_year, intval($request->pay_month <= 1 ? 12 : intval($request->pay_month - 1)));

        $total_days_of_month = date('t', strtotime($date_periods->start_period));

        //fetch finalized data from tk to extract attendance summary
        $emp_included = DTRFinal::select('DtrFinal.empid', 'tEmployee.wname', 'tEmployee.PayFreq')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
            ->where('tEmployee.eRem', 'Active')
            ->where('tEmployee.payrollinclusion', 1)
            ->where('tEmployee.levelid', '<=', 2)
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereNull('tEmployee.separatedate')
            ->distinct('DtrFinal.empid')
            ->orderBy('DtrFinal.empid', 'asc')
            ->get();

        //empty DTR Final
        if (count($emp_included) == 0) {
            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }

        //save history of action with date and time and program name (add empid in future)
        $data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'MANAGERS ATTENDANCE',
            'UserID' => $request->UserID,
        ];

        $save_history = new HelpersCtrl();

        $save_history->saveTransactionHistory($data);

        $this->deleteData($pay_month_name, $pay_year);

        //if dtr final has entries then loop through each individual employee
        foreach ($emp_included as $emp) {
            $employee_name = trim($emp->wname);
            $employee_payfreq = trim($emp->PayFreq);
            $employee_id = trim($emp->empid);

            //cut off and employee details
            $employee_details = (array) ['empid' => $employee_id, 'wname' => $employee_name, 'pay_freq' => trim($employee_payfreq), 'pay_year' => trim($request->pay_year), 'pay_month' => trim($pay_month_name), 'total_days_of_month' => $total_days_of_month,  'month_number' => $request->pay_month];

            $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);

            try {

                ManagerAttendanceSummary::create($final_data['employee_details']);

                foreach ($final_data['minutes'] as $value) {

                    $data = (array) [
                        'empid' => $final_data['employee_details']['empid'],
                        'pay_year' => $final_data['employee_details']['pay_year'],
                        'pay_month' => $final_data['employee_details']['pay_month'],
                        'transaction_date' => $value->transaction_date,
                        'total_minutes' => $value->total_minutes,
                        'total_hours' => $value->total_hours,
                        'minutes_over_hour' => $value->minutes_over_hour
                    ];

                    ManagerAttendanceSummaryDetails::create($data);
                }

                DB::commit();
            } catch (\Illuminate\Database\QueryException $ex) {
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }

        return response()->json(['message' => 'DTR has been successfully extracted!'], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function getDTRrecords(string $employee_id, object $date_periods, array $employee_details)
    {
        $dtr_records = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')->get();

        $additional_data = $this->computeTotalHoursWorked($dtr_records, $employee_details);

        return $additional_data;
    }

    public function computeTotalHoursWorked(object $dtr_records, array $employee_details)
    {
        //Variables
        $data = array();
        $total_rendered_hours = 0;
        $required_rendered_hours = 0;
        $minutes_over = 0;

        //loop through employee's dtr to review final summary of attendance
        foreach ($dtr_records as $dtr) {
            //used to set current rest day (to avoid nesting inside of multiple if else)

            //data from dtr
            $today = date('w', strtotime($dtr->trdate));
            $absent = (float) $dtr->absent;
            $ob = (float) $dtr->ob;
            $tr_date = date('Y-m-d', strtotime($dtr->trdate));
            $mins = (object) ['date' => $tr_date, 'total_minutes' => 0];

            if ($absent <= 0.5) {
                $time_schedule = TimeSchedLibrary::where('timeid', '=', $dtr->timeid)->first();

                $rest_day = (array) [
                    '0' => is_null($time_schedule->timeinsun1) && is_null($time_schedule->timeoutsun1) ? 0 : 10,
                    '1' => is_null($time_schedule->timein1) && is_null($time_schedule->timeout1) ? 1 : 10,
                    '2' => is_null($time_schedule->timeintue1) && is_null($time_schedule->timeouttue1) ? 2 : 10,
                    '3' => is_null($time_schedule->timeinwed1) && is_null($time_schedule->timeoutwed1) ? 3 : 10,
                    '4' => is_null($time_schedule->timeinthu1) && is_null($time_schedule->timeoutthu1) ? 4 : 10,
                    '5' => is_null($time_schedule->timeinfri1) && is_null($time_schedule->timeoutfri1) ? 5 : 10,
                    '6' => is_null($time_schedule->timeinsat1) && is_null($time_schedule->timeoutsat1) ? 6 : 10,
                ];

                if ($rest_day[$today] == 10) {

                    if ($dtr->hol == 0 && $dtr->sl == 0 && $dtr->vl == 0 && $dtr->el == 0 && $dtr->bl == 0 && $dtr->pl == 0 && $dtr->ml == 0 && $dtr->sus == 0) {

                        //compute required rendered hours
                        //get rest day based on time id
                        $time_id = $this->getMinimumLog($time_schedule, $today);

                        $minimum_time_in = date('Y-m-d h:i:s', strtotime($tr_date . ' ' . $time_id->min_in));
                        $minimum_time_out = date('Y-m-d h:i:s', strtotime($tr_date . ' ' . $time_id->min_out));

                        $required_rendered_hours += (int) $this->getTotalMinutes($minimum_time_in, $minimum_time_out, $tr_date)->total_hours;

                        //reference
                        $mins->time_id = $dtr->timeid;

                        if ($ob == 0.5) {
                            $mins = $this->computeOBMinutes($time_schedule, $employee_details['empid'], $tr_date, $dtr->in1, $dtr->out1, );
                        } elseif ($dtr->wfh == 1 || $dtr->ob == 1) {
                            $mins = (object) ['transaction_date' => $tr_date, 'total_minutes' => 480, 'total_hours' => 8, 'minutes_over_hour' => 0];
                        } else {
                            $mins = $this->getTotalMinutes($dtr->in1, $dtr->out1, $tr_date);
                        }

                        //push
                        $minutes_over += $mins->minutes_over_hour;
                        $total_rendered_hours += $mins->total_hours;
                        //
                        array_push($data, $mins);
                    }
                }
            }
        }

        $employee_details['total_rendered_hours'] = round($total_rendered_hours, 2) + (int) ($minutes_over / 60);
        $employee_details['minutes_over_hour'] =  ($minutes_over) - ((int) ($minutes_over / 60) * 60);
        $employee_details['required_rendered_hours'] = round($required_rendered_hours, 2);

        return ['employee_details' => $employee_details, 'minutes' => $data];
    }

    public function getTotalMinutes($date1, $date2, $tr_date)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        $total_minutes = (floatval($diff->h) * 60) + floatval($diff->i);

        return (object) ['transaction_date' => $tr_date, 'total_minutes' => $total_minutes, 'total_hours' => floatval($diff->h), 'minutes_over_hour' => floatval($diff->i)];
    }

    public function getMinimumLog(object $time_schedule, $key)
    {

        $min_log = (array) [
            '0' =>  (object) ['in' => $time_schedule->timeinsun1, 'out' => $time_schedule->timeoutsun1],
            '1' =>  (object) ['in' => $time_schedule->timein1, 'out' => $time_schedule->timeoutsun1],
            '2' =>  (object) ['in' => $time_schedule->timeintue1, 'out' => $time_schedule->timeouttue1],
            '3' =>  (object) ['in' => $time_schedule->timeinwed1, 'out' => $time_schedule->timeoutwed1],
            '4' =>  (object) ['in' => $time_schedule->timeinthu1, 'out' => $time_schedule->timeoutthu1],
            '5' =>  (object) ['in' => $time_schedule->timeinfri1, 'out' => $time_schedule->timeoutfri1],
            '6' =>  (object) ['in' => $time_schedule->timeinsat1, 'out' => $time_schedule->timeoutsat1],
        ];

        return  (object) ['min_in' => date('h:i:s', strtotime($min_log[$key]->in)), 'min_out' => date('h:i:s', strtotime($min_log[$key]->out))];
    }

    public function computeOBMinutes(object $time_schedule, $empid, $tr_date, $in, $out)
    {
        $minutes = 0;

        $today = date('w', strtotime($tr_date));

        $time_id = $this->getMinimumLog($time_schedule, $today);

        $ob_trip =   BusinessTrip::select('dDepTime', 'dArvTime')
            ->where('EmpID', '=', $empid)
            ->whereDate('dFrom', '=', $tr_date)
            ->first();

        $ob_departure = $ob_trip?->dDepTime ? $ob_trip->dDepTime : date('Y-m-d h:i:s', strtotime($tr_date . ' ' . $time_id->min_in));
        $ob_arrival = $ob_trip?->dArvTime ? $ob_trip->dArvTime : date('Y-m-d h:i:s', strtotime($tr_date . ' ' . $time_id->min_out));

        if ($in <= $ob_departure && $out >= $ob_arrival) {
            $minutes = $this->getTotalMinutes($in, $out, $tr_date);
        } elseif ($in <= $ob_departure && $out < $ob_arrival) {
            $minutes = $this->getTotalMinutes($in, $ob_arrival, $tr_date);
        } elseif ($in > $ob_departure && $out >= $ob_arrival) {
            $minutes = $this->getTotalMinutes($ob_departure, $out, $tr_date);
        } elseif ($in > $ob_departure && $out < $ob_arrival) {
            $minutes = $this->getTotalMinutes($ob_departure, $out, $tr_date);
        }

        return (object) ['transaction_date' => $tr_date, 'total_minutes' => $minutes->total_minutes, 'total_hours' => $minutes->total_hours, 'minutes_over_hour' => $minutes->minutes_over_hour];
    }


    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;

        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pay_month . '-' . '01';
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function deleteData($pay_month, $pay_year)
    {
        ManagerAttendanceSummary::where('pay_month', '=', $pay_month)
            ->where('pay_year', '=', $pay_year)
            ->delete();
        //
        ManagerAttendanceSummaryDetails::where('pay_month', '=', $pay_month)
            ->where('pay_year', '=', $pay_year)
            ->delete();
    }

    public function getCutOff($year)
    {
        $all_summary = ManagerAttendanceSummary::select(
            DB::raw('RTRIM(pay_month) as month'),
            DB::raw('RTRIM(pay_year) as year'),
            DB::raw("MONTH(pay_month + '1,1') as month_order"),
        )
            ->where('pay_year', '=', $year)
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->get();

        return response($all_summary, 200);
    }
}
