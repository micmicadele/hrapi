<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimeLogsCtrl extends Controller
{
    public function getCutOff(Request $request)
    {
        $type = $request->type;
        $particulars = $request->particulars;

        $query = DTRFinal::select(
            DB::raw('RTRIM(DtrFinal.pmonth) as month'),
            DB::raw('RTRIM(DtrFinal.pyear) as year'),
            DB::raw("
            DATEPART(
                MONTH,
                PARSE(
                    LEFT(DtrFinal.pmonth, CHARINDEX(' ', DtrFinal.pmonth + '' ) - 1)
                    + ' 1 '
                    + CAST(DtrFinal.pyear AS varchar(4))
                    AS datetime
                )
            ) as month_order
        ")
        )
            ->leftJoin('tEmployee', 'DtrFinal.empid', '=', 'tEmployee.EmpID');

        if ($type == 'division') {
            $query->where(DB::raw('RTRIM(tEmployee.Division)'), '=', $particulars);
        } else {
            $query->where('DtrFinal.empid', '=', $particulars);
        }

        $all_summary = $query
            ->whereNotNull('DtrFinal.pmonth')
            ->whereNotNull('DtrFinal.pyear')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month_order', 'desc')
            ->get();

        return response($all_summary, 200);
    }

    public function printAllLogs(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();
        $final_array = (array) [];

        $query = DTRFinal::select(
            DB::raw('RTRIM(DtrFinal.pmonth) as month'),
            DB::raw('RTRIM(DtrFinal.pyear) as year'),
            DB::raw("
            DATEPART(
                MONTH,
                PARSE(
                    LEFT(DtrFinal.pmonth, CHARINDEX(' ', DtrFinal.pmonth + '' ) - 1)
                    + ' 1 '
                    + CAST(DtrFinal.pyear AS varchar(4))
                    AS datetime
                )
            ) as month_order
        ")
        )
            ->leftJoin('tEmployee', 'DtrFinal.empid', '=', 'tEmployee.EmpID');

        if ($request->type == 'division') {
            $query->where(DB::raw('RTRIM(tEmployee.Division)'), '=', $request->particulars);
        } else {
            $query->where('DtrFinal.empid', '=', $request->particulars);
        }

        $all_summary = $query
            ->whereNotNull('DtrFinal.pmonth')
            ->whereNotNull('DtrFinal.pyear')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month_order', 'desc')
            ->get();

        foreach ($all_summary as $val) {

            if ($request->type == 'division') {
                //get all employees of division
                $employeeList = EmployeeInformation::select('EmpID')
                    ->where('Division', '=', $request->particulars)
                    ->orderBy('Wname', 'asc')
                    ->get();

                foreach ($employeeList as $emps) {

                    $month = trim($val->month_order);
                    $year = $val->year;

                    $month_name = date("F", strtotime($year . '-' . ((int) $month - 1) . '-01'));

                    $date_periods = $helper->dateRangeHandler($year, (int) $month - 1);

                    $data = $this->finalizedDtr($emps->EmpID, $date_periods);

                    $head = $ee->getEmployeeInformation($emps->EmpID)->getData();

                    $head->month = $month_name;
                    $head->start_period = $date_periods->start_period;
                    $head->end_period = $date_periods->end_period;
                    //compute manager's attendance if == 1 and 2
                    $managers = null;

                    if ($head->LevelID <= 2) {
                        //
                        $managers = $this->computeManagersHours($data->dtr, $head);
                    }

                    array_push($final_array, ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks, 'manager' => $managers]);
                }
            } else {

                $month = trim($val->month_order);
                $year = $val->year;

                $month_name = date("F", strtotime($year . '-' . ((int) $month - 1) . '-01'));

                $date_periods = $helper->dateRangeHandler($year, (int) $month - 1);

                $data = $this->finalizedDtr($request->particulars, $date_periods);

                $head = $ee->getEmployeeInformation($request->particulars)->getData();

                $head->month = $month_name;
                $head->start_period = $date_periods->start_period;
                $head->end_period = $date_periods->end_period;
                //compute manager's attendance if == 1 and 2
                $managers = null;

                if ($head->LevelID <= 2) {
                    //
                    $managers = $this->computeManagersHours($data->dtr, $head);
                }

                array_push($final_array, ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks, 'manager' => $managers]);
            }
        }

        if ($request->typeOfDoc == 'print') {

            $pdf = Pdf::loadView('TimeKeeper.print_tk_range', ['main' => $final_array])->setPaper('legal', 'portrait');
            return $pdf->stream('compiled_daily_time_record_.' . $request->particulars . ".pdf"); // ->download
        } else {
            return response()->json($final_array);
        }
    }

    public function printLogs(Request $request)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $all_data = [];

        $year = $request->year;
        $month = $request->month;

        $month_int = date("m", strtotime($year . '-' . $month . '-01'));

        $date_periods = $helper->dateRangeHandler($year, $month_int - 1);

        $query = EmployeeInformation::select('EmpID');

        if ($request->type == 'division') {
            $query->where(DB::raw('RTRIM(Division)'), '=', $request->particulars);
        } else {
            $query->where('EmpID', '=', $request->particulars);
        }

        $employees = $query->orderBy('Wname', 'asc')
            ->get();

        foreach ($employees as $employee) {
            $data = $this->finalizedDtr($employee->EmpID, $date_periods);

            if (count($data->dtr) == 0) {

                if (count($employees) > 1) {
                    continue;
                } else {
                    return response()->json(['message' => 'No Finalized DTR for the selected date'], 400);
                }
            }

            $head = $ee->getEmployeeInformation($employee->EmpID)->getData();

            $head->month = $month;
            $head->start_period = $date_periods->start_period;
            $head->end_period = $date_periods->end_period;

            //compute manager's attendance if == 1 and 2
            $managers = null;

            if ($head->LevelID <= 2) {
                //
                $managers = $this->computeManagersHours($data->dtr, $head);
            }

            $all_data[] = ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks, 'manager' => $managers];
        }

        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['data' => $all_data])->setPaper('legal', 'portrait');
        return $pdf->stream('daily_time_record_.' . $request->particulars . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }

    //
    public function printRange(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();
        $final_array = (array) [];

        $start_date = $request->start_period;
        $end_date = $request->end_period;

        if (new DateTime($start_date) > new DateTime($end_date)) {
            return response()->json(['message' => 'Invalid Date Range, please try again.'], 400);
        }

        $query = DTRFinal::select(
            DB::raw('RTRIM(DtrFinal.pmonth) as month'),
            DB::raw('RTRIM(DtrFinal.pyear) as year'),
            DB::raw("
            DATEPART(
                MONTH,
                PARSE(
                    LEFT(DtrFinal.pmonth, CHARINDEX(' ', DtrFinal.pmonth + '' ) - 1)
                    + ' 1 '
                    + CAST(DtrFinal.pyear AS varchar(4))
                    AS datetime
                )
            ) as month_order
        ")
        )
            ->leftJoin('tEmployee', 'DtrFinal.empid', '=', 'tEmployee.EmpID');

        if ($request->type == 'division') {
            $query->where(DB::raw('RTRIM(tEmployee.Division)'), '=', $request->particulars);
        } else {
            $query->where('DtrFinal.empid', '=', $request->particulars);
        }

        $all_summary = $query
            ->whereNotNull('DtrFinal.pmonth')
            ->whereNotNull('DtrFinal.pyear')
            ->whereBetween('DtrFinal.trdate', [$start_date, $end_date])
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month_order', 'desc')
            ->get();

        foreach ($all_summary as $val) {

            if ($request->type == 'division') {
                //get all employees of division
                $employeeList = EmployeeInformation::select('EmpID')
                    ->where('Division', '=', $request->particulars)
                    ->orderBy('Wname', 'asc')
                    ->get();

                foreach ($employeeList as $emps) {

                    $month = trim($val->month_order);
                    $year = $val->year;

                    $month_name = date("F", strtotime($year . '-' . ((int) $month - 1) . '-01'));

                    $date_periods = $helper->dateRangeHandler($year, (int) $month - 1);

                    $data = $this->finalizedDtr($emps->EmpID, $date_periods);

                    $head = $ee->getEmployeeInformation($emps->EmpID)->getData();

                    $head->month = $month_name;
                    $head->start_period = $date_periods->start_period;
                    $head->end_period = $date_periods->end_period;
                    //compute manager's attendance if == 1 and 2
                    $managers = null;

                    if ($head->LevelID <= 2) {
                        //
                        $managers = $this->computeManagersHours($data->dtr, $head);
                    }

                    array_push($final_array, ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks, 'manager' => $managers]);
                }
            } else {

                $month = trim($val->month_order);
                $year = $val->year;

                $month_name = date("F", strtotime($year . '-' . ((int) $month - 1) . '-01'));

                $date_periods = $helper->dateRangeHandler($year, (int) $month - 1);

                $data = $this->finalizedDtr($request->particulars, $date_periods);

                $head = $ee->getEmployeeInformation($request->particulars)->getData();

                $head->month = $month_name;
                $head->start_period = $date_periods->start_period;
                $head->end_period = $date_periods->end_period;
                //compute manager's attendance if == 1 and 2
                $managers = null;

                if ($head->LevelID <= 2) {
                    //
                    $managers = $this->computeManagersHours($data->dtr, $head);
                }

                array_push($final_array, ['head' => $head, 'body' => $data->dtr, 'time_schedules' => $data->time_id, 'remarks' => $data->remarks, 'manager' => $managers]);
            }
        }

        if (count($final_array) == 0) {
            return response()->json(['message' => 'No Finalized DTR found on selected date range.'], 400);
        }

        if ($request->typeOfDoc == 'print') {
            $pdf = Pdf::loadView('TimeKeeper.print_tk_range', ['main' => $final_array])->setPaper('legal', 'portrait');
            return $pdf->stream('compiled_daily_time_record_.' . $request->particulars . ".pdf"); // ->download
        } else {
            return response()->json($final_array);
        }
    }

    public function finalizedDtr($employee_id, $date_periods)
    {
        $table_to_use = 'DtrFinal';
        $dtr = [];

        $posted_dtr = DTRFinal::select(
            DB::raw('SUM(uniqueid) as id'),
            'empid',
            'in1',
            'out1',
            'in2',
            'out2',
            'trdate',
            'late',
            'ut',
            'ot',
            'otcode',
            'ut',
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
            'wsus',
        )
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->groupBy(
                'empid',
                'in1',
                'out1',
                'in2',
                'out2',
                'trdate',
                'late',
                'ut',
                'ot',
                'otcode',
                'ut',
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
                'wsus',
            )
            ->orderBy('DtrFinal.trdate', 'asc')
            ->get();

        $temp_dtr = TempDTRFinal::select(
            DB::raw('SUM(uniqueid) as id'),
            'empid',
            'in1',
            'out1',
            'in2',
            'out2',
            'trdate',
            'late',
            'ut',
            'ot',
            'otcode',
            'ut',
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
            'wsus',
        )
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->groupBy(
                'empid',
                'in1',
                'out1',
                'in2',
                'out2',
                'trdate',
                'late',
                'ut',
                'ot',
                'otcode',
                'ut',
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
                'wsus',
            )
            ->orderBy('tempDtrFinal.trdate', 'asc')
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
                'Sunday' => is_null($time_schedule?->timeinsun1) && is_null($time_schedule?->timeoutsun1) ? 0 : 10,
                'Monday' => is_null($time_schedule?->timein1) && is_null($time_schedule?->timeout1) ? 1 : 10,
                'Tuesday' => is_null($time_schedule?->timeintue1) && is_null($time_schedule?->timeouttue1) ? 2 : 10,
                'Wednesday' => is_null($time_schedule?->timeinwed1) && is_null($time_schedule?->timeoutwed1) ? 3 : 10,
                'Thursday' => is_null($time_schedule?->timeinthu1) && is_null($time_schedule?->timeoutthu1) ? 4 : 10,
                'Friday' => is_null($time_schedule?->timeinfri1) && is_null($time_schedule?->timeoutfri1) ? 5 : 10,
                'Saturday' => is_null($time_schedule?->timeinsat1) && is_null($time_schedule?->timeoutsat1) ? 6 : 10,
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

    public function computeManagersHours($data, $employee_details)
    {

        $total_array = (array) [
            'total_rendered_hours' => 0,
            'required_rendered_hours' => 0,
            'lost_hours' => 0,
            'excess_hours' => 0,
        ];

        $data_fetch = new DataFetchCtrl();

        foreach ($data as $value) {
            $work_suspension = $data_fetch->getWorkSuspension($value['trdate'], $employee_details->Division);

            $required_logs = $data_fetch->getRequiredLogs($value['trdate'], $employee_details, (object) $value, $work_suspension);

            $official_business_trip = $data_fetch->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);

            $trdate = date('Y-m-d', strtotime($value['trdate']));

            //still show original log but set in1 to 8:00 AM if it is less than 8:00 AM
            $in = null;
            if (!empty($value['in1']) && new DateTime($value['in1']) < new DateTime($trdate . ' 08:00:00')) {
                $in = $trdate . ' 08:00:00';
            } else {
                $in = !empty($value['in1']) ? $value['in1'] : null;
            }

            //set logs
            $logs = [
                !empty($in) ? new DateTime($in) : null,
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
                $min_max_logs = ['max' =>  max($filtered_logs), 'min' => min($filtered_logs)];

                $ob_time1 = 0;
                $ob_time2 = 0;

                if (!empty($official_business_trip)) {
                    $ob_time1 = new DateTime($official_business_trip->dDepTime);
                    $ob_time2 = new DateTime($official_business_trip->dArvTime);
                }

                $in = $min_max_logs['min'];
                $out = $min_max_logs['max'];

                if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $value['ml'] == 0.5 || $value['pl'] == 0.5 || $value['bl'] == 0.5) {

                    if (date('N', strtotime($value['trdate'])) == 5) {
                        $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                    } else {
                        $total_hours = $this->getTotalHours($in, $out);
                    }
                } else {
                    $total_hours = $this->getTotalHours($in, $out);

                    // check if late
                    if ($in->format('H:i') > "10:00" && !empty($ob_time1) && $ob_time1->format('H:i') > "10:00") {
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
                    if (min($filtered_logs)->format('H:i') != max($filtered_logs)->format('H:i')) {

                        if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $value['ml'] == 0.5 || $value['pl'] == 0.5 || $value['bl'] == 0.5) {
                            if (date('N', strtotime($value['trdate'])) == 5) {
                                $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                            } else {
                                $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                            }
                        } else {
                            // check if late
                            if ($in->format('H:i') > "10:00" && $ob_time1->format('H:i') > "10:00") {
                                if (date('N', strtotime($value['trdate'])) == 5) {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 0, 0), $out);
                                } else {
                                    $total_hours = $this->getTotalHours($in->setTime(13, 30, 0), $out);
                                }
                            } else if ($ob_time1->format('H:i') <= $in->format('H:i')) {
                                $total_hours = $this->getTotalHours($ob_time1, $out);
                            } else {
                                $total_hours = $this->getTotalHours($in, $out);
                            }
                        }

                        $rendered_hours = ($total_hours->format('%h') * 60) + $total_hours->format('%i');
                    }

                    // if ee have log1 and ob arrival, arrival time will the log2
                    else if (min($filtered_logs)->format('H:i') == max($filtered_logs)->format('H:i')) {
                        // if ee did not yet set their ob arr, then make rendered automatic to 8hrs -krbx
                        if (empty($official_business_trip->dArvTime)) {
                            if ($value['ob'] == .5) {
                                $rendered_hours = 300; // set to 5hrs, may minus 60 sa baba as lunch break -krbx
                            } else if ($value['ob'] == 1) {
                                if ($employee_details->Division == 'Eternal Gardens - Head Office') {
                                    $rendered_hours = 540; // set to 9hrs, may minus 60 sa baba as lunch break -krbx
                                } else {
                                    $rendered_hours = 480; // set to 8hrs, may minus 60 sa baba as lunch break -krbx
                                }
                            }
                        } else {
                            // $param_hour = 4;
                            // $total_sample_rendered = $this->getTotalHours($ob_time1, $out);

                            $logs_with_ob = (array) [
                                min($filtered_logs),
                                max($filtered_logs),
                                $ob_time1,
                                $ob_time2,
                            ];

                            $filtered_logs = array_filter($logs_with_ob);
                            $total_hours = $this->getTotalHours(min($filtered_logs), max($filtered_logs));
                            $rendered_hours = ($total_hours->format('%h') * 60) + $total_hours->format('%i');
                            // if (($total_sample_rendered->format('%h')) > $param_hour) {
                            //     $total_hours = $this->getTotalHours($ob_time1, $out);
                            //     $rendered_hours = $total_hours->format('%h') * 60 + $total_hours->format('%i');
                            // } else {
                            //     $total_hours = $this->getTotalHours($in, $ob_time2);
                            //     $rendered_hours = $total_hours->format('%h') * 60 + $total_hours->format('%i');
                            // }
                        }
                    }
                }

                if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $value['ml'] == 0.5 || $value['pl'] == 0.5 || $value['bl'] == 0.5 || $in->format('H:i') > "10:00") {
                    $rendered_hours = $rendered_hours > 0 ?  $rendered_hours : 0;
                } else {
                    $rendered_hours = $rendered_hours > 0 ?  $rendered_hours - 60 : 0;
                }
            } elseif ($value['wfh'] >= 0.5) {
                if ($value['wfh'] == 1) {
                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                        $rendered_hours = 540; // 9 hours
                    } else {
                        $rendered_hours = 480; // 8 hours
                    }
                } elseif ($value['wfh'] == .5) {
                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                        $rendered_hours = 270; // 4.5 hours
                    } else {
                        $rendered_hours = 240; // 4 hours
                    }
                }
            } elseif ($value['ob'] >= 0.5 && !empty($official_business_trip)) {
                $ob_time1 = new DateTime($official_business_trip->dDepTime);
                $ob_time2 = new DateTime($official_business_trip->dArvTime);

                if ($value['ob'] == 1) {
                    if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                        $total_hours = 9;
                    } else {
                        $total_hours = 8;
                    }

                    $rendered_hours =  $total_hours * 60;
                } elseif ($value['ob'] == .5) {
                    $total_hours = $this->getTotalHours($ob_time1, $ob_time2);
                    $rendered_hours = ($total_hours->format('%h') * 60) + $total_hours->format('%i');
                }
            } else {
                $rendered_hours = (count($filtered_logs) === 0) ? 0 : $rendered_hours;
            }

            //reset required to 0 if no logs and with holvlslel
            if ($required_logs['no_of_logs'] === 0 || $value['hol'] > 0) {
                $required_hours = 0;
            } else if ($value['sl'] > 0 || $value['vl'] > 0 || $value['el'] > 0 || $value['ml'] > 0 || $value['pl'] > 0 || $value['bl'] > 0) {
                if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                    $required_hours = 540; // 9 hours
                } else {
                    $required_hours = 480; // 8 hours
                }
            } else {
                if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                    $required_hours = 540; // 9 hours
                } else {
                    $required_hours = 480; // 8 hours
                }
            }

            if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) === 5 && $value['sl'] <= 0 && $value['vl'] <= 0 && $value['el'] <= 0 && $value['ml'] <= 0 && $value['pl'] <= 0 && $value['bl'] <= 0 && $value['hol'] <= 0) {
                $required_hours = 480; // 8 hours
            }

            if ($value['sl'] == 0.5 || $value['vl'] == 0.5 || $value['el'] == 0.5 || $value['ml'] == 0.5 || $value['pl'] == 0.5 || $value['bl'] == 0.5) {
                if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) == 5) {
                    $rendered_hours += 270;
                } else {
                    $rendered_hours += 240;
                }
            }

            if ($value['sl'] == 1 || $value['vl'] == 1 || $value['el'] == 1 || $value['ml'] == 1 || $value['pl'] == 1 || $value['bl'] == 1) {
                if ($employee_details->Division == 'Eternal Gardens - Head Office' && date('N', strtotime($value['trdate'])) !== 5) {
                    $rendered_hours = 540; // 9 hours
                } else {
                    $rendered_hours = 480; // 8 hours
                }
            }

            $lost_hours = ((float)$required_hours > (float) $rendered_hours) ? ((float)$required_hours - (float)$rendered_hours) : 0;

            if ($rendered_hours > 0) {
                if ((float)$rendered_hours < (float)($required_hours)) {
                    if ((float) $lost_hours >= 60) {

                        $total_lost = ((float)$required_hours > (float) $rendered_hours) ? ((float)$required_hours - (float)$rendered_hours) : 0;
                        $total_lost = (float) $total_lost / 60;
                        $totalhr = explode('.', $total_lost)[0];
                        $totalmin = explode('.', $total_lost)[1] ?? 0;

                        if ((float) $totalmin > 0) {
                            $lost_hours = ((float) $totalhr * 60) + (floatval("0." . (string) $totalmin) * 60);
                        } else {
                            $lost_hours = (float) $totalhr * 60;
                        }
                    } else {
                        $lost_hours = (float) $lost_hours;
                    }
                }
            }

            if ($value['sl'] > 0 || $value['vl'] > 0 || $value['hol'] > 0 || $value['wfh'] == 1 || $value['el'] > 0 || $value['ml'] > 0 || $value['pl'] > 0 || $value['bl'] > 0) {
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
            $discreps = $rd_hol + (float) $value['el'] + (float) $value['absent'] + (float) $value['vl'] + (float) $value['sl'] + (float) $value['ml'] + (float) $value['pl'] + (float) $value['bl']
                + (float) $value['wfh'];

            //others
            $total_array['total_rendered_hours'] += ((float) $rendered_hours + (float) $excess_hours) > 0 ? (((float) $rendered_hours + (float) $excess_hours) - (float) $lost_hours) : 0;
            $total_array['required_rendered_hours'] +=  (float) $required_hours;
        }

        $difference = $total_array['total_rendered_hours'] - $total_array['required_rendered_hours'];

        $total_array['excess_hours'] = ($difference > 0 ? $difference : 0);
        $total_array['lost_hours'] = $difference < 0 ? $difference * -1 : 0;

        return $total_array;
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

    public function fetchDTRCustom()
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_int = 7;

        $date_periods = $helper->dateRangeHandler(2025, $month_int);

        $all_data = [];

        $employees = EmployeeInformation::select('EmpID')
            ->where('eRem', '=', 'Active')
            ->whereIn('Division', ['Eternal Gardens - Head Office', 'Eternal Chapels - Head Office', 'Eternal Gardens - Baesa', 'Eternal Chapels - Baesa', 'Eternal Crematory - Baesa'])
            ->where('Department', '=', 'MIS')
            ->orderBy('Wname', 'asc')
            ->get();

        foreach ($employees as $emp) {

            $employee_id = $emp->EmpID;

            $data = $this->finalizedDtr($employee_id, $date_periods);

            if (count($data->dtr) == 0) {
                continue;
            }

            $head = $ee->getEmployeeInformation($employee_id)->getData();

            $head->month = 'July';
            $head->start_period = $date_periods->start_period;
            $head->end_period = $date_periods->end_period;

            //compute manager's attendance if == 1 and 2
            $managers = null;

            if ($head->LevelID <= 2) {
                //
                $managers = $this->computeManagersHours($data->dtr, $head);
            }

            $data = (array) [
                'head' => $head,
                'body' => $data->dtr,
                'time_schedules' => $data->time_id,
                'remarks' => $data->remarks,
                'managers' => $managers
            ];

            $all_data[] = $data;
        }

        return $all_data;

        $pdf = Pdf::loadView('TimeKeeper.print_tk_multiple_ee', ['all_data' => $all_data,])->setPaper('legal', 'portrait');
        return $pdf->stream('daily_time_record_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }
}
