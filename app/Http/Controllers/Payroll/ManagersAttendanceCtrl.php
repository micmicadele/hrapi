<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\HistoryTracker;
use App\Models\PayrollExtraction\DTRFinal;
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
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);
        $total_days_of_month = date('t', strtotime($date_periods->start_period));
        $array = array();
        $details = (object) [
            'pmonth' => $pay_month_name,
            'pyear' => $request->pay_year,
            'division' => trim($request->division),
        ];

        //fetch finalized data from tk to extract attendance summary
        $emp_included = DTRFinal::select('DtrFinal.empid', 'tEmployee.wname', 'tEmployee.PayFreq')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
            ->where('tEmployee.eRem', 'Active')
            ->where('tEmployee.payrollinclusion', 1)
            ->where('tEmployee.division', '=', trim($request->division))
            ->where('tEmployee.levelid', '<=', 2)
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereNull('tEmployee.separatedate')
            ->where('tEmployee.empid', '=', 5)
            ->distinct('DtrFinal.empid')
            ->orderBy('DtrFinal.empid', 'asc')
            ->get();

        //empty DTR Final
        if (empty($emp_included)) {
            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'HRv2',
            'action_type' => 'MANAGERS ATTENDANCE',
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $request->UserID,
        ]);

        //if dtr final has entries then loop through each individual employee
        foreach ($emp_included as $emp) {
            $employee_name = trim($emp->wname);
            $employee_payfreq = trim($emp->PayFreq);
            $employee_id = trim($emp->empid);

            //cut off and employee details
            $employee_details = (object) ['empid' => $employee_id, 'wname' => $employee_name, 'pay_freq' => trim($employee_payfreq), 'pyear' => trim($request->pay_year), 'pmonth' => trim($pay_month_name), 'total_days' => $total_days_of_month, 'division' => trim($request->division), 'month_number' => $request->pay_month];

            $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);


            try {
                //add
                array_push($array, $final_data);
                //add ot details

                //DB::commit();
            } catch (\Illuminate\Database\QueryException $ex) {
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }

        //return attendance summary after insertion
       // $processed_summarized_dtr = $this->fetchExtractedData($request, $pay_month_name);
        return $array;
        //return response()->json(['message' => 'DTR has been successfully extracted!', 'data' => $processed_summarized_dtr, 'status' => 200], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function getDTRrecords(string $employee_id, object $date_periods, object $employee_details)
    {
        $dtr_records = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')->get();

        $additional_data = $this->computeTotalHoursWorked($dtr_records, $employee_details, $date_periods);

        return $additional_data;
    }

    public function computeTotalHoursWorked(object $dtr_records, object $employee_details, object $date_periods)
    {
        //Variables

        $data = array();

        //loop through employee's dtr to review final summary of attendance
        foreach ($dtr_records as $dtr) {
            //used to set current rest day (to avoid nesting inside of multiple if else)

            //data from dtr
            $today = date('w', strtotime($dtr->trdate));
            $absent = (float) $dtr->absent;
            $ob = (float) $dtr->ob;
            $tr_date = date('Y-m-d', strtotime($dtr->trdate));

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

            //get rest day based on time id
            if ($absent <= 0.5) {
                if ($rest_day[$today] == 10) {
                    if ($ob >= 0.5) {
                        $mins = 'OBOB';
                        array_push($data, $mins);
                    } else {
                        $mins = $this->getTotalMinutes($dtr->in1, $dtr->out1, $tr_date);
                        array_push($data, $mins);
                    }
                }
            }
        }

        return ['employee_details' => $employee_details, 'minutes' => $data];
    }

    public function getTotalMinutes($date1, $date2, $tr_date)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        $total_minutes = (floatval($diff->h) * 60) + floatval($diff->i);

        return (object) ['date' => $tr_date, 'total_minutes' => $total_minutes];
    }

    public function computeOBMinutes($tr_date)
    {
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
}
