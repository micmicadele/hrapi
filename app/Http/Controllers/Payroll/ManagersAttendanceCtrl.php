<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\BusinessTrip;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\ManagerAttendanceSummary;
use App\Models\PayrollExtraction\ManagerAttendanceSummaryDetails;
use App\Models\PayrollExtraction\TDTRBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManagersAttendanceCtrl extends Controller
{
    public function toHoursAndMinutes($totalMinutes)
    {
        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "$hours" . "h " . "$minutes" . "m";
        } elseif ($hours > 0 && $minutes === 0) {
            return "$hours" . "h";
        } elseif ($hours === 0 && $minutes > 0) {
            return "$minutes" . "m";
        }
    }

    public function getManagersAttendanceEncoder($EmpID)
    {
        $executive = (array) [
            '1516' => ['5,413,276'],
            '739' => ['158,720'],
            '1167' => ['290'],
            '1460' => ['5'],
            '307' => ['1068'],
            '522' => ['718'],
            '1578' => ['1113'],
            '1318' => ['54'],
            '1477' => ['101,57'],
            '1455' => ['158, 720'],
        ];

        $empid = isset($executive[$EmpID]) ? $executive[$EmpID] : ['1113', '67', '57', '173', '718', '176'];

        $exec = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname),', ', RTRIM(Fname), ' ', RTRIM(Mname)) as Wname"), 'tEmployee.EmpID')
            ->where('eRem', '=', 'Active')
            ->whereIn('EmpID', $empid)
            ->where('LevelID', '<=', 2)
            ->orderBy('Wname')
            ->get();

        return response()->json($exec);
    }

    public function getMonth($year, $month, $EmpID)
    {
        $helper = new HelpersCtrl();

        $date_periods = $helper->dateRangeHandler((int) $year, (int) $month);

        $start_period = new DateTime($date_periods->start_period);
        $end_period = new DateTime($date_periods->end_period);

        //loopable date range
        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        $ee_data = EmployeeInformation::select('TimeID')
            ->where('EmpID', '=', $EmpID)
            ->first();

        foreach ($days as $key => $value) {
            $tr_date = $value->format('Y-m-d');

            $check_log = TDTRBranch::select('empid')
                ->where('empid', '=', $EmpID)
                ->whereDate('trdate', '=', $tr_date)
                ->orderBy('trdate')
                ->first();

            if (empty($check_log)) {
                TDTRBranch::where('empid', '=', $EmpID)
                    ->whereDate('trdate', '=', $tr_date)
                    ->delete();

                $data = (array) [
                    'empid' => $EmpID,
                    'trdate' => $tr_date,
                    'timeid' => $ee_data->TimeID,
                ];

                TDTRBranch::create($data);
            }
        }

        $dtr_data = TDTRBranch::select('empid', 'trdate', 'timeid', 'in1', 'out1', 'in2', 'out2')
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('empid', '=', $EmpID)
            ->get();

        return response()->json($dtr_data);
    }

    public function saveManagersLogs(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Attendance Evaluator',
            'action_type' => 'Edit Time Logs of employee # ' . $request->EmpID . ' from ' . $request->old_log . ' to ' . $request->new_log,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
            'transaction_date' => $request->trdate,
        ];

        try {
            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            TDTRBranch::where('empid', '=', $request->EmpID)
                ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
                ->update([$request->column => is_null($request->new_log) ? null : date('Y-m-d H:i', strtotime($request->new_log))]);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the logs"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function printManagersAttendance($EmpID, $month, $year)
    {
        set_time_limit(0);

        $helpers = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();
        $final_array = array();

        //date handling
        $pay_month_name = $month;
        // issue: this code below return month as 01 because of strtotime -kerbs
        // $month = date("m", strtotime($pay_month_name));

        $month =  date("n", strtotime($pay_month_name));
        $pay_year = $year;

        $date_periods = $helpers->dateRangeHandler($year, intval($month));

        $total_days_of_month = date('t', strtotime($date_periods->start_period));

        //fetch finalized data from tk to extract attendance summary
        $emp = DTRFinal::select('DtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID', 'tEmployee.LevelID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('DtrFinal.empid', '=', $EmpID)
            ->first();

        //empty DTR Final
        if (empty($emp)) {
            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }

        //if dtr final has entries then loop through each individual employee
        if (!empty($emp)) {

            $employee_division = trim($emp->Division);
            $employee_id = trim($emp->empid);

            //cut off and employee details
            $employee_details = (object) ['EmpID' => $employee_id, 'Division' => $employee_division, 'TimeID' => $emp->TimeID, 'LevelID' => $emp->LevelID, 'total_days_of_month' => $total_days_of_month,  'month_number' => $month];

            $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);



            $total_array = (array) [
                'empid' => $employee_details->EmpID,
                'wname' => $emp->Wname,
                'pay_freq' => $emp->PayFreq,
                'period' => $date_periods->start_period,
                'Division' => $emp->Division,
                'pay_year' =>   $pay_year,
                'pay_month' => $pay_month_name,
                'total_days_of_month' => $total_days_of_month,
                'total_rendered_hours' => 0,
                'required_rendered_hours' => 0,
                'lost_hours' => 0,
                'excess_hours' => 0,
                'el' => 0,
                'vl' =>  0,
                'sl' => 0,
                'ob' => 0,
                'wfh' =>  0,
                "hol" => 0,
                "rd" => 0,
            ];

            foreach ($final_data as $value) {

                $required_logs = $data_fetch->getRequiredLogs($value['trdate'], $employee_details, (object) $value);
                $official_business_trip = $data_fetch->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);

                //set logs
                $logs = [
                    !empty($value['in1']) ? new DateTime($value['in1']) : null,
                    !empty($value['out1']) ? new DateTime($value['out1']) : null,
                    !empty($value['in2']) ? new DateTime($value['in2']) : null,
                    !empty($value['out2']) ? new DateTime($value['out2']) : null,
                ];

                //remove nulls
                $filtered_logs = array_filter($logs);

                $rendered_hours = 0;
                $required_hours = 0;
                $lost_hours = 0;
                $excess_hours = 0;

                if (count($filtered_logs) > 0) {
                    //make min and max
                    $min_max_logs = ['max' => max($filtered_logs), 'min' => min($filtered_logs)];

                    $ob_time1 = 0;
                    $ob_time2 = 0;

                    if (!empty($official_business_trip)) {
                        $ob_time1 = new DateTime($official_business_trip->dDepTime);
                        $ob_time2 = new DateTime($official_business_trip->dArvTime);
                    }

                    $in = $min_max_logs['min'];
                    $out = $min_max_logs['max'];

                    if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {

                        if (date('N', strtotime($value['trdate'])) == 5) {
                            $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                        } else {
                            $total_hours = $this->getTotalHours($in, $out);
                        }
                    } else {
                        $total_hours = $this->getTotalHours($in, $out);

                        // check if late
                        if ($in->format('H:i') > "10:00") {
                            if (date('N', strtotime($value['trdate'])) == 5) {
                                $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                            } else {
                                $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                            }
                        }
                    }

                    if ($total_hours->format('%h') > 0 && count($filtered_logs) > 0) {
                        $minutes = ($total_hours->format('%i') > 0 && count($logs) > 0) ? $total_hours->format('%i') : 0;
                        $rendered_hours = ($total_hours->format('%h') * 60) + $minutes;
                    }

                    if ($value['ob'] > 0 && !empty($official_business_trip)) {

                        // if ee have log1 and log2 and the rendered hours will be the log1 and log2
                        if (min($filtered_logs) != max($filtered_logs)) {

                            if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                                if (date('N', strtotime($value['trdate'])) == 5) {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                } else {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                }
                            } else {
                                $total_hours = $this->getTotalHours($in, $out);

                                // check if late
                                if ($in->format('H:i') > "10:00") {
                                    if (date('N', strtotime($value['trdate'])) == 5) {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                    } else {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                    }
                                }
                            }

                            $rendered_hours = $total_hours->format('%h') * 60;
                        }

                        // if ee have log1 and ob arrival, arrival time will the log2
                        else if (min($filtered_logs) == max($filtered_logs)) {
                            // if ee did not yet set their ob arr, then make rendered automatic to 8hrs -krbx
                            if (empty($official_business_trip->dArvTime)) {

                                if ($value['ob'] == .5) {
                                    $rendered_hours = 300; // set to 5hrs, may minus 60 sa baba as lunch break -krbx
                                } else if ($value['ob'] == 1) {
                                    $rendered_hours = 540; // set to 9hrs, may minus 60 sa baba as lunch break -krbx
                                }
                            } else {
                                $total_hours = $this->getTotalHours($in, $ob_time2);

                                $rendered_hours =  $total_hours->format('%h') * 60;
                            }
                        }
                    }

                    if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $in->format('H:i') > "10:00") {
                        $rendered_hours = $rendered_hours > 0 ?  $rendered_hours : 0;
                    } else {
                        $rendered_hours = $rendered_hours > 0 ?  $rendered_hours - 60 : 0;
                    }
                } elseif ($value['wfh'] > 0) {
                    if ($value['wfh'] == 1) {
                        $rendered_hours = 480;
                    } elseif ($value['wfh'] == .5) {
                        $rendered_hours = 240;
                    }
                } elseif ($value['ob'] > 0 && !empty($official_business_trip)) {
                    $ob_time1 = new DateTime($official_business_trip->dDepTime);
                    $ob_time2 = new DateTime($official_business_trip->dArvTime);

                    if ($value['ob'] == 1) {
                        $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                        $rendered_hours =  $total_hours->format('%h') * 60;
                    } elseif ($value['ob'] == .5) {
                        $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                        $rendered_hours =  $total_hours->format('%h') * 60;
                    }
                } else {
                    $rendered_hours = (count($filtered_logs) > 0) ? 0 : $rendered_hours;
                }

                //reset required to 0 if no logs and with holvlslel
                if ($required_logs['no_of_logs'] === 0 || $value['hol'] > 0) {
                    $required_hours = 0;
                } else if ($value['sl'] > 0 || $value['vl'] > 0 || $value['el'] > 0) {
                    if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                        $required_hours = 540;
                    } else {
                        $required_hours = 480;
                    }
                } else {
                    $required_hours = 0;
                    if (count($filtered_logs) == 0) {
                        $required_hours = 480;
                    } else {
                        if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                            $required_hours = 540;
                        } else {
                            $required_hours = 480;
                        }
                    }
                }

                if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('D', strtotime($value['trdate'])) == 'Fri' && $value['sl'] <= 0 && $value['vl'] <= 0 && $value['el'] <= 0 && $value['hol'] <= 0) {
                    $required_hours = 480;
                }

                // if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                //     if (date('N', strtotime($value['trdate'])) == 5) {
                //         $required_hours = 420;
                //     } else {
                //         $required_hours = 480;
                //     }
                // }

                $lost_hours = ((int)$required_hours > (int) $rendered_hours) ? (int)$required_hours - (int)$rendered_hours : 0;

                if ($rendered_hours > 0) {
                    if ((int)$rendered_hours < (int)($required_hours)) {
                        if ((int) $lost_hours > 60) {

                            $total_lost = $required_hours - $rendered_hours;
                            $total_lost = (float) $total_lost / 60;
                            $totalhr = explode('.', $total_lost)[0];
                            $totalmin = explode('.', $total_lost)[1] ?? 0;

                            if ((int) $totalmin > 0) {
                                $lost_hours = ((int) $totalhr * 60) + (floatval("0." . (string) $totalmin) * 60);
                            } else {
                                $lost_hours = (int) $totalhr * 60;
                            }
                        } else {
                            $lost_hours = (int) $lost_hours;
                        }
                    }
                }

                if ($value['sl'] > 0 || $value['vl'] > 0 || $value['ob'] > 0 || $value['hol'] > 0 || $value['wfh'] == 1 || $value['el'] > 0) {
                    $lost_hours = 0;
                }

                if ($required_hours == 0) {
                    if (count($filtered_logs) == 0) {
                        $excess_hours = 0;
                    } else {
                        $excess_hours = $rendered_hours;
                    }
                } else {
                    $excess_hours = $rendered_hours - $required_hours;
                    if ($excess_hours <= 0) {
                        $excess_hours = 0;
                    } else {
                        $excess_hours;
                    }
                }

                //change values of array
                //remove rd ot
                //rd and holiday working
                $rd_hol =  count($filtered_logs) > 0 ? 0 : (($required_logs['no_of_logs'] === 0 ? 1 : 0) + (float) $value['hol']);
                $discreps = $rd_hol + (float) $value['el'] + (float) $value['vl'] + (float) $value['sl']
                    + (float) $value['wfh'];

                $total_array['total_days_of_month'] -= $discreps;

                //others
                $total_array['total_rendered_hours'] +=  round((float) $rendered_hours, 2);
                $total_array['required_rendered_hours'] +=  round((float)$required_hours, 2);
                $total_array['lost_hours'] +=  round((float) $lost_hours, 2);
                $total_array['excess_hours'] += round((float) $excess_hours, 2);
                $total_array['el'] +=  (float) $value['el'];
                $total_array['vl'] +=  (float) $value['vl'];
                $total_array['sl'] +=  (float) $value['sl'];
                $total_array['ob'] += (float) $value['ob'];
                $total_array['wfh'] +=  (float) $value['wfh'];
                $total_array['hol'] +=  (float) $value['hol'];
                $total_array['rd'] +=  ($required_logs['no_of_logs'] === 0 ? 1 : 0);

                $data = (array) [
                    'trdate' => $value['trdate'],
                    'in1' => $value['in1'],
                    'out1' => $value['out1'],
                    'rendered_hours' => $rendered_hours,
                    'required_hours' => $required_hours,
                    'lost_hours' => $lost_hours,
                    'excess_hours' => $excess_hours,
                    'el' => $this->formatNumbers((float) $value['el']),
                    'vl' =>  $this->formatNumbers((float) $value['vl']),
                    'sl' =>  $this->formatNumbers((float) $value['sl']),
                    'ob' => $this->formatNumbers((float) $value['ob']),
                    'wfh' =>  $this->formatNumbers((float) $value['wfh']),
                    "timeid" => (float) $value['timeid'],
                    "hol" => (float) $value['hol'],
                    'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                ];

                array_push($final_array, $data);
            }

            // added this for excess and lost hours -kerbs
            $difference = $total_array['required_rendered_hours'] - $total_array['total_rendered_hours'];

            $total_array['lost_hours'] = $difference > 0 ? $difference : 0;
            $total_array['excess_hours'] = $difference < 0 ? $difference * -1 : 0;

            $pdf = Pdf::loadView('TimeKeeper.print_managers_attendance', ['raw' => $final_array, 'summary' => $total_array])->setPaper('a4', 'landscape');
            return $pdf->stream('managers_attendance-.' . $EmpID . '-' . $pay_month_name . '-' . $pay_year . ".pdf"); // ->download

        }
    }

    public function finalizationOfManagersAttendance(Request $request)
    {
        set_time_limit(0);

        $helpers = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();
        $final_array = array();

        //date handling
        $pay_month_name = DateTime::createFromFormat('!m', (intval($request->month) + 1 <= 12) ? (intval($request->month) + 1) : 1)->format('F');
        $pay_year = (intval($request->month) + 1 <= 12) ? $request->year : intval($request->year) + 1;

        $date_periods = $helpers->dateRangeHandler($request->year, intval($request->month));

        $total_days_of_month = date('t', strtotime($date_periods->start_period));

        //fetch finalized data from tk to extract attendance summary
        $emp = DTRFinal::select('DtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID', 'tEmployee.LevelID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('DtrFinal.empid', '=', $request->EmpID)
            ->first();

        //empty DTR Final
        if (empty($emp)) {
            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }

        //remove data
        $this->deleteData($pay_month_name, $pay_year, $request->EmpID);

        //save history of action with date and time and program name (add empid in future)
        $data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'MANAGERS ATTENDANCE',
            'UserID' => $request->UserID,
        ];

        $helpers->saveTransactionHistory($data);

        //if dtr final has entries then loop through each individual employee
        if (!empty($emp)) {

            $employee_division = trim($emp->Division);
            $employee_id = trim($emp->empid);

            //cut off and employee details
            $employee_details = (object) ['EmpID' => $employee_id, 'Division' => $employee_division, 'TimeID' => $emp->TimeID, 'LevelID' => $emp->LevelID, 'total_days_of_month' => $total_days_of_month,  'month_number' => $request->month];

            $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);

            try {

                $total_array = (array) [
                    'empid' => $employee_details->EmpID,
                    'wname' => $emp->Wname,
                    'pay_freq' => $emp->PayFreq,
                    'period' => $date_periods->start_period,
                    'Division' => $emp->Division,
                    'pay_year' =>   $pay_year,
                    'pay_month' => $pay_month_name,
                    'total_days_of_month' => $total_days_of_month,
                    'total_rendered_hours' => 0,
                    'required_rendered_hours' => 0,
                    'lost_hours' => 0,
                    'excess_hours' => 0,
                    'el' => 0,
                    'vl' =>  0,
                    'sl' => 0,
                    'ob' => 0,
                    'wfh' =>  0,
                    "hol" => 0,
                    "rd" => 0,
                ];

                foreach ($final_data as $value) {

                    $required_logs = $data_fetch->getRequiredLogs($value['trdate'], $employee_details, (object) $value);
                    $official_business_trip = $data_fetch->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);

                    //set logs
                    $logs = [
                        !empty($value['in1']) ? new DateTime($value['in1']) : null,
                        !empty($value['out1']) ? new DateTime($value['out1']) : null,
                        !empty($value['in2']) ? new DateTime($value['in2']) : null,
                        !empty($value['out2']) ? new DateTime($value['out2']) : null,
                    ];

                    //remove nulls
                    $filtered_logs = array_filter($logs);

                    $rendered_hours = 0;
                    $required_hours = 0;
                    $lost_hours = 0;
                    $excess_hours = 0;

                    if (count($filtered_logs) > 0) {
                        //make min and max
                        $min_max_logs = ['max' => max($filtered_logs), 'min' => min($filtered_logs)];

                        $ob_time1 = 0;
                        $ob_time2 = 0;

                        if (!empty($official_business_trip)) {
                            $ob_time1 = new DateTime($official_business_trip->dDepTime);
                            $ob_time2 = new DateTime($official_business_trip->dArvTime);
                        }

                        $in = $min_max_logs['min'];
                        $out = $min_max_logs['max'];

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {

                            if (date('N', strtotime($value['trdate'])) == 5) {
                                $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                            } else {
                                $total_hours = $this->getTotalHours($in, $out);
                            }
                        } else {
                            $total_hours = $this->getTotalHours($in, $out);

                            // check if late
                            if ($in->format('H:i') > "10:00") {
                                if (date('N', strtotime($value['trdate'])) == 5) {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                } else {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                }
                            }
                        }

                        if ($total_hours->format('%h') > 0 && count($filtered_logs) > 0) {
                            $minutes = ($total_hours->format('%i') > 0 && count($logs) > 0) ? $total_hours->format('%i') : 0;
                            $rendered_hours = ($total_hours->format('%h') * 60) + $minutes;
                        }

                        if ($value['ob'] > 0 && !empty($official_business_trip)) {

                            // if ee have log1 and log2 and the rendered hours will be the log1 and log2
                            if (min($filtered_logs) != max($filtered_logs)) {

                                if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                                    if (date('N', strtotime($value['trdate'])) == 5) {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                    } else {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $out);

                                    // check if late
                                    if ($in->format('H:i') > "10:00") {
                                        if (date('N', strtotime($value['trdate'])) == 5) {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                        } else {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                        }
                                    }
                                }

                                $rendered_hours = $total_hours->format('%h') * 60;
                            }

                            // if ee have log1 and ob arrival, arrival time will the log2
                            else if (min($filtered_logs) == max($filtered_logs)) {
                                // if ee did not yet set their ob arr, then make rendered automatic to 8hrs -krbx
                                if (empty($official_business_trip->dArvTime)) {

                                    if ($value['ob'] == .5) {
                                        $rendered_hours = 300; // set to 5hrs, may minus 60 sa baba as lunch break -krbx
                                    } else if ($value['ob'] == 1) {
                                        $rendered_hours = 540; // set to 9hrs, may minus 60 sa baba as lunch break -krbx
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $ob_time2);

                                    $rendered_hours =  $total_hours->format('%h') * 60;
                                }
                            }
                        }

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $in->format('H:i') > "10:00") {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours : 0;
                        } else {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours - 60 : 0;
                        }
                    } elseif ($value['wfh'] > 0) {
                        if ($value['wfh'] == 1) {
                            $rendered_hours = 480;
                        } elseif ($value['wfh'] == .5) {
                            $rendered_hours = 240;
                        }
                    } elseif ($value['ob'] > 0 && !empty($official_business_trip)) {
                        $ob_time1 = new DateTime($official_business_trip->dDepTime);
                        $ob_time2 = new DateTime($official_business_trip->dArvTime);

                        if ($value['ob'] == 1) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        } elseif ($value['ob'] == .5) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        }
                    } else {
                        $rendered_hours = (count($filtered_logs) > 0) ? 0 : $rendered_hours;
                    }

                    //reset required to 0 if no logs and with holvlslel
                    if ($required_logs['no_of_logs'] === 0 || $value['hol'] > 0) {
                        $required_hours = 0;
                    } else if ($value['sl'] > 0 || $value['vl'] > 0 || $value['el'] > 0) {
                        if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                            $required_hours = 540;
                        } else {
                            $required_hours = 480;
                        }
                    } else {
                        $required_hours = 0;
                        if (count($filtered_logs) == 0) {
                            $required_hours = 480;
                        } else {
                            if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                                $required_hours = 540;
                            } else {
                                $required_hours = 480;
                            }
                        }
                    }

                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('D', strtotime($value['trdate'])) == 'Fri' && $value['sl'] <= 0 && $value['vl'] <= 0 && $value['el'] <= 0 && $value['hol'] <= 0) {
                        $required_hours = 480;
                    }

                    // if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                    //     if (date('N', strtotime($value['trdate'])) == 5) {
                    //         $required_hours = 420;
                    //     } else {
                    //         $required_hours = 480;
                    //     }
                    // }

                    $lost_hours = ((int)$required_hours > (int) $rendered_hours) ? (int)$required_hours - (int)$rendered_hours : 0;

                    if ($rendered_hours > 0) {
                        if ((int)$rendered_hours < (int)($required_hours)) {
                            if ((int) $lost_hours > 60) {

                                $total_lost = $required_hours - $rendered_hours;
                                $total_lost = (float) $total_lost / 60;
                                $totalhr = explode('.', $total_lost)[0];
                                $totalmin = explode('.', $total_lost)[1] ?? 0;

                                if ((int) $totalmin > 0) {
                                    $lost_hours = ((int) $totalhr * 60) + (floatval("0." . (string) $totalmin) * 60);
                                } else {
                                    $lost_hours = (int) $totalhr * 60;
                                }
                            } else {
                                $lost_hours = (int) $lost_hours;
                            }
                        }
                    }

                    if ($value['sl'] > 0 || $value['vl'] > 0 || $value['ob'] > 0 || $value['hol'] > 0 || $value['wfh'] == 1 || $value['el'] > 0) {
                        $lost_hours = 0;
                    }

                    if ($required_hours == 0) {
                        if (count($filtered_logs) == 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours = $rendered_hours;
                        }
                    } else {
                        $excess_hours = $rendered_hours - $required_hours;
                        if ($excess_hours <= 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours;
                        }
                    }

                    //change values of array
                    //remove rd ot
                    //rd and holiday working
                    $rd_hol =  count($filtered_logs) > 0 ? 0 : (($required_logs['no_of_logs'] === 0 ? 1 : 0) + (float) $value['hol']);
                    $discreps = $rd_hol + (float) $value['el'] + (float) $value['vl'] + (float) $value['sl']
                        + (float) $value['wfh'];

                    $total_array['total_days_of_month'] -= $discreps;

                    //others
                    $total_array['total_rendered_hours'] +=  round((float) $rendered_hours, 2);
                    $total_array['required_rendered_hours'] +=  round((float)$required_hours, 2);
                    $total_array['lost_hours'] +=  round((float) $lost_hours, 2);
                    $total_array['excess_hours'] += round((float) $excess_hours, 2);
                    $total_array['el'] +=  (float) $value['el'];
                    $total_array['vl'] +=  (float) $value['vl'];
                    $total_array['sl'] +=  (float) $value['sl'];
                    $total_array['ob'] += (float) $value['ob'];
                    $total_array['wfh'] +=  (float) $value['wfh'];
                    $total_array['hol'] +=  (float) $value['hol'];
                    $total_array['rd'] +=  ($required_logs['no_of_logs'] === 0 ? 1 : 0);

                    $data = (array) [
                        'trdate' => $value['trdate'],
                        'in1' => $value['in1'],
                        'out1' => $value['out1'],
                        'rendered_hours' => $rendered_hours,
                        'required_hours' => $required_hours,
                        'lost_hours' => $lost_hours,
                        'excess_hours' => $excess_hours,
                        'el' => $this->formatNumbers((float) $value['el']),
                        'vl' =>  $this->formatNumbers((float) $value['vl']),
                        'sl' =>  $this->formatNumbers((float) $value['sl']),
                        'ob' => $this->formatNumbers((float) $value['ob']),
                        'wfh' =>  $this->formatNumbers((float) $value['wfh']),
                        "timeid" => (float) $value['timeid'],
                        "hol" => (float) $value['hol'],
                        'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                    ];

                    array_push($final_array, $data);
                }

                // added this for excess and lost hours -kerbs
                $difference = $total_array['required_rendered_hours'] - $total_array['total_rendered_hours'];

                $total_array['lost_hours'] = $difference > 0 ? $difference : 0;
                $total_array['excess_hours'] = $difference < 0 ? $difference * -1 : 0;

                ManagerAttendanceSummary::create($total_array);

                DB::commit();

                return response()->json(['raw' => $final_array, 'summary' => $total_array]);
            } catch (\Illuminate\Database\QueryException $ex) {
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }

        return response()->json(['message' => 'DTR has been successfully extracted!'], 200);
    }

    public function formatNumbers($val)
    {
        $value = (float) $val;

        return $value >= 0.5 ? round($value, 1) : 0;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function getDTRrecords(string $employee_id, object $date_periods)
    {
        $dtr_records = DTRFinal::select(
            'empid',
            'in1',
            'out1',
            'in2',
            'out2',
            'trdate',
            'late',
            'ut',
            'otcode',
            'ot',
            'nd',
            'absent',
            'sl',
            'el',
            'vl',
            'bl',
            'pl',
            'ml',
            'ob',
            'wfh',
            'sus',
            'timeid',
            'hol',
            'pmonth',
            'pyear',
        )
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->groupBy(
                'empid',
                'in1',
                'out1',
                'in2',
                'out2',
                'trdate',
                'late',
                'ut',
                'otcode',
                'ot',
                'nd',
                'absent',
                'sl',
                'el',
                'vl',
                'bl',
                'pl',
                'ml',
                'ob',
                'wfh',
                'sus',
                'timeid',
                'hol',
                'pmonth',
                'pyear',
            )
            ->get();

        return $dtr_records;
    }

    public function getTotalHours($log1, $log2)
    {
        $interval = $log1->diff($log2);
        return $interval;
    }

    public function computeMinutes($base_time, $end_time, $type)
    {
        $minutes = 0;

        $date1 = new DateTime($base_time->format('Y-m-d H:i'));
        $date2 = new DateTime($end_time->format('Y-m-d H:i'));
        $interval = $date1->diff($date2);
        $minutes += $interval->format('%i');
        $minutes += $interval->format('%h') * 60;

        if ($date1->format('Y-m-d H:i') > $date2->format('Y-m-d H:i')) {
            if ($type == 1) {
                return 0;
            } elseif ($type == 2) {
                return $minutes;
            }
        } else {
            if ($type == 1) {
                return $minutes;
            } elseif ($type == 2) {
                return 0;
            }
        }
    }

    public function deleteData($pay_month, $pay_year, $empid)
    {
        ManagerAttendanceSummary::where('pay_month', '=', $pay_month)
            ->where('empid', '=', $empid)
            ->where('pay_year', '=', $pay_year)
            ->delete();
    }

    public function getCutOff($empid)
    {
        $all_summary = ManagerAttendanceSummary::select(
            DB::raw('RTRIM(pay_month) as month'),
            DB::raw('RTRIM(pay_year) as year'),
            DB::raw("MONTH(pay_month + '1,1') as month_order"),
        )
            ->where('empid', '=', $empid)
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->get();

        return response()->json($all_summary);
    }

    public function printManagersAttendanceRange($EmpID)
    {
        set_time_limit(0);

        $helpers = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();
        $data_to_print = array();

        $cutoffs = $this->getCutOff($EmpID)->getData();

        foreach ($cutoffs as $val) {
            $final_array = array();
            //date handling
            $pay_month_name = $val->month;
            $pay_year = $val->year;
            $month_int = date("m", strtotime($pay_month_name));

            $date_periods = $helpers->dateRangeHandler($pay_year, $month_int);

            $total_days_of_month = date('t', strtotime($date_periods->start_period));

            //fetch finalized data from tk to extract attendance summary
            $emp = DTRFinal::select('DtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID', 'tEmployee.LevelID')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
                ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
                ->where('DtrFinal.empid', '=', $EmpID)
                ->first();

            //empty DTR Final
            if (empty($emp)) {
                //hr is not finished in finalizing dtr (optional)
                continue;
            }

            //if dtr final has entries then loop through each individual employee
            if (!empty($emp)) {

                $employee_division = trim($emp->Division);
                $employee_id = trim($emp->empid);

                //cut off and employee details
                $employee_details = (object) ['EmpID' => $employee_id, 'Division' => $employee_division, 'TimeID' => $emp->TimeID, 'LevelID' => $emp->LevelID, 'total_days_of_month' => $total_days_of_month,  'month_number' => $month_int];

                $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);

                $total_array = (array) [
                    'empid' => $employee_details->EmpID,
                    'wname' => $emp->Wname,
                    'pay_freq' => $emp->PayFreq,
                    'period' => $date_periods->start_period,
                    'Division' => $emp->Division,
                    'pay_year' =>   $pay_year,
                    'pay_month' => $pay_month_name,
                    'total_days_of_month' => $total_days_of_month,
                    'total_rendered_hours' => 0,
                    'required_rendered_hours' => 0,
                    'lost_hours' => 0,
                    'excess_hours' => 0,
                    'el' => 0,
                    'vl' =>  0,
                    'sl' => 0,
                    'ob' => 0,
                    'wfh' =>  0,
                    "hol" => 0,
                    "rd" => 0,
                ];

                foreach ($final_data as $value) {

                    $required_logs = $data_fetch->getRequiredLogs($value['trdate'], $employee_details, (object) $value);
                    $official_business_trip = $data_fetch->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);

                    //set logs
                    $logs = [
                        !empty($value['in1']) ? new DateTime($value['in1']) : null,
                        !empty($value['out1']) ? new DateTime($value['out1']) : null,
                        !empty($value['in2']) ? new DateTime($value['in2']) : null,
                        !empty($value['out2']) ? new DateTime($value['out2']) : null,
                    ];

                    //remove nulls
                    $filtered_logs = array_filter($logs);

                    $rendered_hours = 0;
                    $required_hours = 0;
                    $lost_hours = 0;
                    $excess_hours = 0;

                    if (count($filtered_logs) > 0) {
                        //make min and max
                        $min_max_logs = ['max' => max($filtered_logs), 'min' => min($filtered_logs)];

                        $in = $min_max_logs['min'];
                        $out = $min_max_logs['max'];

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {

                            if (date('N', strtotime($value['trdate'])) == 5) {
                                $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                            } else {
                                $total_hours = $this->getTotalHours($in, $out);
                            }
                        } else {
                            $total_hours = $this->getTotalHours($in, $out);

                            // check if late
                            if ($in->format('H:i') > "10:00") {
                                if (date('N', strtotime($value['trdate'])) == 5) {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                } else {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                }
                            }
                        }

                        if ($total_hours->format('%h') > 0 && count($filtered_logs) > 0) {
                            $minutes = ($total_hours->format('%i') > 0 && count($logs) > 0) ? $total_hours->format('%i') : 0;
                            $rendered_hours = ($total_hours->format('%h') * 60) + $minutes;
                        }

                        if ($value['ob'] > 0 && !empty($official_business_trip)) {

                            $ob_time1 = new DateTime($official_business_trip->dDepTime);
                            $ob_time2 = new DateTime($official_business_trip->dArvTime);

                            // if ee have log1 and log2 and the rendered hours will be the log1 and log2
                            if (min($filtered_logs) != max($filtered_logs)) {

                                if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {

                                    if (date('N', strtotime($value['trdate'])) == 5) {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                    } else {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $out);

                                    // check if late
                                    if ($in->format('H:i') > "10:00") {
                                        if (date('N', strtotime($value['trdate'])) == 5) {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                        } else {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                        }
                                    }
                                }

                                $rendered_hours = $total_hours->format('%h') * 60;
                            }

                            // if ee have log1 and ob arrival, arrival time will the log2
                            else if (min($filtered_logs) == max($filtered_logs)) {
                                // if ee did not yet set their ob arr, then make rendered automatic to 8hrs -krbx
                                if (empty($official_business_trip->dArvTime)) {

                                    if ($value['ob'] == .5) {
                                        $rendered_hours = 300; // set to 5hrs, may minus 60 sa baba as lunch break -krbx
                                    } else if ($value['ob'] == 1) {
                                        $rendered_hours = 540; // set to 9hrs, may minus 60 sa baba as lunch break -krbx
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $ob_time2);

                                    $rendered_hours =  $total_hours->format('%h') * 60;
                                }
                            }
                        }

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $in->format('H:i') > "10:00") {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours : 0;
                        } else {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours - 60 : 0;
                        }
                    } elseif ($value['wfh'] > 0) {
                        if ($value['wfh'] == 1) {
                            $rendered_hours = 480;
                        } elseif ($value['wfh'] == .5) {
                            $rendered_hours = 240;
                        }
                    } elseif ($value['ob'] > 0 && !empty($official_business_trip)) {
                        $ob_time1 = new DateTime($official_business_trip->dDepTime);
                        $ob_time2 = new DateTime($official_business_trip->dArvTime);

                        if ($value['ob'] == 1) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        } elseif ($value['ob'] == .5) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        }
                    } else {
                        $rendered_hours = (count($filtered_logs) > 0) ? 0 : $rendered_hours;
                    }

                    //reset required to 0 if no logs and with holvlslel
                    if ($required_logs['no_of_logs'] === 0 || $value['hol'] > 0) {
                        $required_hours = 0;
                    } else if ($value['sl'] > 0 || $value['vl'] > 0 || $value['el'] > 0) {
                        if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                            $required_hours = 540;
                        } else {
                            $required_hours = 480;
                        }
                    } else {
                        $required_hours = 0;
                        if (count($filtered_logs) == 0) {
                            $required_hours = 480;
                        } else {
                            if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                                $required_hours = 540;
                            } else {
                                $required_hours = 480;
                            }
                        }
                    }

                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('D', strtotime($value['trdate'])) == 'Fri' && $value['sl'] <= 0 && $value['vl'] <= 0 && $value['el'] <= 0 && $value['hol'] <= 0) {
                        $required_hours = 480;
                    }

                    // if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                    //     if (date('N', strtotime($value['trdate'])) == 5) {
                    //         $required_hours = 420;
                    //     } else {
                    //         $required_hours = 480;
                    //     }
                    // }

                    $lost_hours = ((int)$required_hours > (int) $rendered_hours) ? (int)$required_hours - (int)$rendered_hours : 0;

                    if ($rendered_hours > 0) {
                        if ((int)$rendered_hours < (int)($required_hours)) {
                            if ((int) $lost_hours > 60) {

                                $total_lost = $required_hours - $rendered_hours;
                                $total_lost = (float) $total_lost / 60;
                                $totalhr = explode('.', $total_lost)[0];
                                $totalmin = explode('.', $total_lost)[1] ?? 0;

                                if ((int) $totalmin > 0) {
                                    $lost_hours = ((int) $totalhr * 60) + (floatval("0." . (string) $totalmin) * 60);
                                } else {
                                    $lost_hours = (int) $totalhr * 60;
                                }
                            } else {
                                $lost_hours = (int) $lost_hours;
                            }
                        }
                    }

                    if ($value['sl'] > 0 || $value['vl'] > 0 || $value['ob'] > 0 || $value['hol'] > 0 || $value['wfh'] == 1 || $value['el'] > 0) {
                        $lost_hours = 0;
                    }

                    if ($required_hours == 0) {
                        if (count($filtered_logs) == 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours = $rendered_hours;
                        }
                    } else {
                        $excess_hours = $rendered_hours - $required_hours;
                        if ($excess_hours <= 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours;
                        }
                    }

                    //change values of array
                    //remove rd ot
                    //rd and holiday working
                    $rd_hol =  count($filtered_logs) > 0 ? 0 : (($required_logs['no_of_logs'] === 0 ? 1 : 0) + (float) $value['hol']);
                    $discreps = $rd_hol + (float) $value['el'] + (float) $value['vl'] + (float) $value['sl']
                        + (float) $value['wfh'];

                    $total_array['total_days_of_month'] -= $discreps;

                    //others
                    $total_array['total_rendered_hours'] +=  round((float) $rendered_hours, 2);
                    $total_array['required_rendered_hours'] +=  round((float)$required_hours, 2);
                    $total_array['lost_hours'] +=  round((float) $lost_hours, 2);
                    $total_array['excess_hours'] += round((float) $excess_hours, 2);
                    $total_array['el'] +=  (float) $value['el'];
                    $total_array['vl'] +=  (float) $value['vl'];
                    $total_array['sl'] +=  (float) $value['sl'];
                    $total_array['ob'] += (float) $value['ob'];
                    $total_array['wfh'] +=  (float) $value['wfh'];
                    $total_array['hol'] +=  (float) $value['hol'];
                    $total_array['rd'] +=  ($required_logs['no_of_logs'] === 0 ? 1 : 0);

                    $data = (array) [
                        'trdate' => $value['trdate'],
                        'in1' => $value['in1'],
                        'out1' => $value['out1'],
                        'rendered_hours' => $rendered_hours,
                        'required_hours' => $required_hours,
                        'lost_hours' => $lost_hours,
                        'excess_hours' => $excess_hours,
                        'el' => $this->formatNumbers((float) $value['el']),
                        'vl' =>  $this->formatNumbers((float) $value['vl']),
                        'sl' =>  $this->formatNumbers((float) $value['sl']),
                        'ob' => $this->formatNumbers((float) $value['ob']),
                        'wfh' =>  $this->formatNumbers((float) $value['wfh']),
                        "timeid" => (float) $value['timeid'],
                        "hol" => (float) $value['hol'],
                        'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                    ];

                    array_push($final_array, $data);
                }

                // added this for excess and lost hours -kerbs
                $difference = $total_array['required_rendered_hours'] - $total_array['total_rendered_hours'];

                $total_array['lost_hours'] = $difference > 0 ? $difference : 0;
                $total_array['excess_hours'] = $difference < 0 ? $difference * -1 : 0;
            }

            array_push($data_to_print, ['raw' => $final_array, 'summary' => $total_array]);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_managers_attendance_range', ['all' => $data_to_print])->setPaper('a4', 'landscape');
        return $pdf->stream('managers_attendance-range-.' . $EmpID . ".pdf"); // ->download
    }

    public function printManagersAttendanceDateRange($EmpID, $start_period, $end_period)
    {
        set_time_limit(0);

        $helpers = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();
        $data_to_print = array();

        $cutoffs = DTRFinal::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
        )
            ->where('empid', '=', $EmpID)
            ->whereBetween('trdate', [$start_period, $end_period])
            ->distinct()
            ->orderBy('year', 'asc')
            ->orderBy('month_order', 'asc')
            ->get();

        foreach ($cutoffs as $val) {

            $check_if_extracted = ManagerAttendanceSummary::select('uid')
                ->where('pay_month', '=', $val->month)
                ->where('pay_year', '=', $val->year)
                ->where('empid', '=', $EmpID)
                ->first();

            if (empty($check_if_extracted)) {
                continue;
            }

            $final_array = array();
            //date handling
            $pay_month_name = $val->month;
            $pay_year = $val->year;
            $month_int = date("m", strtotime($pay_month_name));

            $date_periods = $helpers->dateRangeHandler($pay_year, $month_int);

            $total_days_of_month = date('t', strtotime($date_periods->start_period));

            //fetch finalized data from tk to extract attendance summary
            $emp = DTRFinal::select('DtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID', 'tEmployee.LevelID')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
                ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
                ->where('DtrFinal.empid', '=', $EmpID)
                ->first();

            //empty DTR Final
            if (empty($emp)) {
                //hr is not finished in finalizing dtr (optional)
                continue;
            }

            //if dtr final has entries then loop through each individual employee
            if (!empty($emp)) {

                $employee_division = trim($emp->Division);
                $employee_id = trim($emp->empid);

                //cut off and employee details
                $employee_details = (object) ['EmpID' => $employee_id, 'Division' => $employee_division, 'TimeID' => $emp->TimeID, 'LevelID' => $emp->LevelID, 'total_days_of_month' => $total_days_of_month,  'month_number' => $month_int];

                $final_data = $this->getDTRrecords($employee_id, $date_periods, $employee_details);

                $total_array = (array) [
                    'empid' => $employee_details->EmpID,
                    'wname' => $emp->Wname,
                    'pay_freq' => $emp->PayFreq,
                    'period' => $date_periods->start_period,
                    'Division' => $emp->Division,
                    'pay_year' =>   $pay_year,
                    'pay_month' => $pay_month_name,
                    'total_days_of_month' => $total_days_of_month,
                    'total_rendered_hours' => 0,
                    'required_rendered_hours' => 0,
                    'lost_hours' => 0,
                    'excess_hours' => 0,
                    'el' => 0,
                    'vl' =>  0,
                    'sl' => 0,
                    'ob' => 0,
                    'wfh' =>  0,
                    "hol" => 0,
                    "rd" => 0,
                ];

                foreach ($final_data as $value) {

                    $required_logs = $data_fetch->getRequiredLogs($value['trdate'], $employee_details, (object) $value);
                    $official_business_trip = $data_fetch->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);

                    //set logs
                    $logs = [
                        !empty($value['in1']) ? new DateTime($value['in1']) : null,
                        !empty($value['out1']) ? new DateTime($value['out1']) : null,
                        !empty($value['in2']) ? new DateTime($value['in2']) : null,
                        !empty($value['out2']) ? new DateTime($value['out2']) : null,
                    ];

                    //remove nulls
                    $filtered_logs = array_filter($logs);

                    $rendered_hours = 0;
                    $required_hours = 0;
                    $lost_hours = 0;
                    $excess_hours = 0;

                    if (count($filtered_logs) > 0) {
                        //make min and max
                        $min_max_logs = ['max' => max($filtered_logs), 'min' => min($filtered_logs)];

                        $in = $min_max_logs['min'];
                        $out = $min_max_logs['max'];

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                            if (date('N', strtotime($value['trdate'])) == 5) {
                                $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                            } else {
                                $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                            }
                        } else {
                            $total_hours = $this->getTotalHours($in, $out);

                            // check if late
                            if ($in->format('H:i') > "10:00") {
                                if (date('N', strtotime($value['trdate'])) == 5) {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                } else {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                }
                            }
                        }

                        $rendered_hours = ($total_hours->format('%h') > 0 && count($filtered_logs) > 0) ? ($total_hours->format('%h') * 60) + (($total_hours->format('%i') > 0 && count($logs) > 0) ? $total_hours->format('%i') : 0) : 0;

                        if ($value['ob'] > 0 && !empty($official_business_trip)) {

                            $ob_time1 = new DateTime($official_business_trip->dDepTime);
                            $ob_time2 = new DateTime($official_business_trip->dArvTime);

                            // if ee have log1 and log2 and the rendered hours will be the log1 and log2
                            if (min($filtered_logs) != max($filtered_logs)) {

                                if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                                    if (date('N', strtotime($value['trdate'])) == 5) {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                    } else {
                                        $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $out);

                                    // check if late
                                    if ($in->format('H:i') > "10:00") {
                                        if (date('N', strtotime($value['trdate'])) == 5) {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                        } else {
                                            $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                        }
                                    }
                                }

                                $rendered_hours = $total_hours->format('%h') * 60;
                            }

                            // if ee have log1 and ob arrival, arrival time will the log2
                            else if (min($filtered_logs) == max($filtered_logs)) {
                                // if ee did not yet set their ob arr, then make rendered automatic to 8hrs -krbx
                                if (empty($official_business_trip->dArvTime)) {

                                    if ($value['ob'] == .5) {
                                        $rendered_hours = 300; // set to 5hrs, may minus 60 sa baba as lunch break -krbx
                                    } else if ($value['ob'] == 1) {
                                        $rendered_hours = 540; // set to 9hrs, may minus 60 sa baba as lunch break -krbx
                                    }
                                } else {
                                    $total_hours = $this->getTotalHours($in, $ob_time2);

                                    $rendered_hours =  $total_hours->format('%h') * 60;
                                }
                            }
                        }

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $in->format('H:i') > "10:00") {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours : 0;
                        } else {
                            $rendered_hours = $rendered_hours > 0 ?  $rendered_hours - 60 : 0;
                        }
                    } elseif ($value['wfh'] > 0) {
                        if ($value['wfh'] == 1) {
                            $rendered_hours = 480;
                        } elseif ($value['wfh'] == .5) {
                            $rendered_hours = 240;
                        }
                    } elseif ($value['ob'] > 0 && !empty($official_business_trip)) {
                        $ob_time1 = new DateTime($official_business_trip->dDepTime);
                        $ob_time2 = new DateTime($official_business_trip->dArvTime);

                        if ($value['ob'] == 1) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        } elseif ($value['ob'] == .5) {
                            $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                            $rendered_hours =  $total_hours->format('%h') * 60;
                        }
                    } else {
                        $rendered_hours = (count($filtered_logs) > 0) ? 0 : $rendered_hours;
                    }

                    //reset required to 0 if no logs and with holvlslel
                    if ($required_logs['no_of_logs'] === 0 || $value['hol'] > 0 || $value['sl'] > 0 || $value['vl'] > 0 || $value['el'] > 0) {
                        $required_hours = 0;
                    } else {
                        $required_hours = 0;
                        if (count($filtered_logs) == 0) {
                            $required_hours = 480;
                        } else {
                            if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                                $required_hours = 540;
                            } else {
                                $required_hours = 480;
                            }
                        }
                    }

                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('D', strtotime($value['trdate'])) == 'Fri' && $value['sl'] <= 0 && $value['vl'] <= 0 && $value['el'] <= 0 && $value['hol'] <= 0) {
                        $required_hours = 480;
                    }

                    if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5) {
                        if (date('N', strtotime($value['trdate'])) == 5) {
                            $required_hours = 240;
                        } else {
                            $required_hours = 270;
                        }
                    }

                    $lost_hours = ((int)$required_hours > (int) $rendered_hours) ? (int)$required_hours - (int)$rendered_hours : 0;

                    if ($rendered_hours > 0) {
                        if ((int)$rendered_hours < (int)($required_hours)) {
                            if ((int) $lost_hours > 60) {

                                $total_lost = $required_hours - $rendered_hours;
                                $total_lost = (float) $total_lost / 60;
                                $totalhr = explode('.', $total_lost)[0];
                                $totalmin = explode('.', $total_lost)[1] ?? 0;

                                if ((int) $totalmin > 0) {
                                    $lost_hours = ((int) $totalhr * 60) + (floatval("0." . (string) $totalmin) * 60);
                                } else {
                                    $lost_hours = (int) $totalhr * 60;
                                }
                            } else {
                                $lost_hours = (int) $lost_hours;
                            }
                        }
                    }

                    if ($value['sl'] > 0 || $value['vl'] > 0 || $value['ob'] > 0 || $value['hol'] > 0 || $value['wfh'] == 1 || $value['el'] > 0) {
                        $lost_hours = 0;
                    }

                    if ($required_hours == 0) {
                        if (count($filtered_logs) == 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours = $rendered_hours;
                        }
                    } else {
                        $excess_hours = $rendered_hours - $required_hours;
                        if ($excess_hours <= 0) {
                            $excess_hours = 0;
                        } else {
                            $excess_hours;
                        }
                    }

                    //change values of array
                    //remove rd ot
                    //rd and holiday working
                    $rd_hol =  count($filtered_logs) > 0 ? 0 : (($required_logs['no_of_logs'] === 0 ? 1 : 0) + (float) $value['hol']);
                    $discreps = $rd_hol + (float) $value['el'] + (float) $value['vl'] + (float) $value['sl']
                        + (float) $value['wfh'];

                    $total_array['total_days_of_month'] -= $discreps;

                    //others
                    $total_array['total_rendered_hours'] +=  round((float) $rendered_hours);
                    $total_array['required_rendered_hours'] +=  round((float)$required_hours);
                    $total_array['lost_hours'] +=  round((float) $lost_hours);
                    $total_array['excess_hours'] += round((float) $excess_hours);
                    $total_array['el'] +=  (float) $value['el'];
                    $total_array['vl'] +=  (float) $value['vl'];
                    $total_array['sl'] +=  (float) $value['sl'];
                    $total_array['ob'] += (float) $value['ob'];
                    $total_array['wfh'] +=  (float) $value['wfh'];
                    $total_array['hol'] +=  (float) $value['hol'];
                    $total_array['rd'] +=  ($required_logs['no_of_logs'] === 0 ? 1 : 0);

                    $data = (array) [
                        'trdate' => $value['trdate'],
                        'in1' => $value['in1'],
                        'out1' => $value['out1'],
                        'rendered_hours' => $rendered_hours,
                        'required_hours' => $required_hours,
                        'lost_hours' => $lost_hours,
                        'excess_hours' => $excess_hours,
                        'el' => $this->formatNumbers((float) $value['el']),
                        'vl' =>  $this->formatNumbers((float) $value['vl']),
                        'sl' =>  $this->formatNumbers((float) $value['sl']),
                        'ob' => $this->formatNumbers((float) $value['ob']),
                        'wfh' =>  $this->formatNumbers((float) $value['wfh']),
                        "timeid" => (float) $value['timeid'],
                        "hol" => (float) $value['hol'],
                        'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                    ];

                    array_push($final_array, $data);
                }

                // added this for excess and lost hours -kerbs
                $difference = $total_array['required_rendered_hours'] - $total_array['total_rendered_hours'];

                $total_array['lost_hours'] = $difference > 0 ? $difference : 0;
                $total_array['excess_hours'] = $difference < 0 ? $difference * -1 : 0;
            }

            array_push($data_to_print, ['raw' => $final_array, 'summary' => $total_array]);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_managers_attendance_range', ['all' => $data_to_print])->setPaper('a4', 'landscape');
        return $pdf->stream('managers_attendance-range-.' . $EmpID . ".pdf"); // ->download
    }

    public function extractExcelData($pay_month, $pay_year)
    {
        $pay_month_name = DateTime::createFromFormat('!m', (intval($pay_month)))->format('F');
        $pay_year = (intval($pay_month) == 1) ? (intval($pay_year) + 1) : intval($pay_year);

        $data = ManagerAttendanceSummary::selectRaw(
            'tSummOfManagersAttendance.wname as Name,
            tEmployee.Division as Branch,
            tEmployee.Positn as Position,
            tSummOfManagersAttendance.total_rendered_hours as total_rendered_in_minutes,
            tSummOfManagersAttendance.required_rendered_hours as required_hours_in_minutes,
            tSummOfManagersAttendance.pay_year,
            tSummOfManagersAttendance.pay_month'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfManagersAttendance.empid')
            ->where('tEmployee.LevelID', '<=', 2);

        if (trim($pay_month) != '99') {
            $data->where('tSummOfManagersAttendance.pay_month', '=', $pay_month_name);
        }

        $excel_data = $data->where('tSummOfManagersAttendance.pay_year', '=', $pay_year)
            ->orderByRaw("CASE WHEN Division = 'Eternal Gardens - Head Office' THEN 0 ELSE 1 END")
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        if (count($excel_data) == 0) {
            return response()->json(['message' => 'No data found for the selected parameter.'], 400);
        }

        $excel = array();

        foreach ($excel_data as &$value) {

            $date = DateTime::createFromFormat('F', $value->pay_month);
            $monthNumber = $date->format('n');
            $month_name = $date->format('F');

            if (trim($pay_month) != '99') {
                $pay_year = (intval($monthNumber) - 1) == 0 ? ($pay_year - 1) : $pay_year;
                $month_name = DateTime::createFromFormat('!m', (intval($monthNumber) - 1))->format('F');
            }

            $data_to_insert = (array) [
                'name' => trim($value->Name),
                'division' => trim($value->Branch),
                'position' => trim($value->Position),
                'pay_month' => $month_name,
                'pay_year' => $pay_year,
                'required_hours' => ($value->required_hours_in_minutes),
                'rendered_hours' => ($value->total_rendered_in_minutes),
            ];

            array_push($excel, $data_to_insert);
        }

        return response()->json($excel);
    }
}
