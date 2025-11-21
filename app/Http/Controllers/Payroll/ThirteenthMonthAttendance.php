<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\HistoryTracker;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\AttendanceSummaryThirtheent;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TempDTRFinal;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class ThirteenthMonthAttendance extends Controller
{
    //
    public function extractToExcel(Request $request)
    {
        set_time_limit(0);

        $final_data = array();

        $extracted_employees = AttendanceSummaryThirtheent::select(
            'tEmployee.EmpID',
            'tEmployee.wname',
            'tEmployee.division',
            'tEmployee.payfreq',
            'tEmployee.payco',
            'zxbsamt.bsamt',
            'tEmployee.LevelID',
            DB::raw('CAST(tEmployee.dHired as date) as dHired'),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfThirtheenthMonth.EmpID')
            ->leftJoin('zxbsamt', 'zxbsamt.EmpID', '=', 'tEmployee.EmpID')
            ->where('crediting_year', '=', $request->year)
            ->where('pay_freq', '=', $request->pay_freq)
            ->distinct('tEmployee.EmpID')
            ->orderBy('tEmployee.EmpID', 'asc')
            ->get();

        foreach ($extracted_employees as $emp) {
            $employee_id = (int) $emp['EmpID'];
            $name = (string) trim($emp['wname']);
            $division = (string) $emp['division'];
            $pay_freq = (string) $emp['payfreq'];
            $date_hired = $emp['dHired'];
            $payco = (string) $emp['payco'];
            $basic_salary = (float) $emp['bsamt'];
            $level_id = (int) $emp['LevelID'];

            $total = AttendanceSummaryThirtheent::select(
                DB::raw('SUM(days_worked) as days_worked'),
                DB::raw('SUM(absences) as absences'),
                DB::raw('SUM(suspensions) as suspensions'),
                DB::raw('SUM(vacation_leave) as vacation_leave'),
                DB::raw('SUM(sick_leave) as sick_leave'),
                DB::raw('SUM(maternity_leave) as maternity_leave'),
                DB::raw('SUM(paternity_leave) as paternity_leave'),
                DB::raw('SUM(bereavement_leave) as bereavement_leave'),
                DB::raw('SUM(emergency_leave) as emergency_leave'),
            )
                ->where('crediting_year', '=', $request->year)
                ->where('EmpID', '=', $employee_id)
                ->first();

            $monthly_breakdown = AttendanceSummaryThirtheent::select(
                'days_worked',
                'pay_month',
                'pay_year',
                'suspensions',
                'absences',
                'vacation_leave',
                'sick_leave',
                'paternity_leave',
                'maternity_leave',
                'bereavement_leave',
                'emergency_leave',
            )
                ->where('crediting_year', '=', $request->year)
                ->where('EmpID', '=', $employee_id)
                ->orderBy('uid', 'asc')
                ->get();

            $final_details = (object) [
                'EmpID' => $employee_id,
                'name' => $name,
                'payco' => $payco,
                'basic_salary' => $level_id >= 3 ? $basic_salary : 0,
                'date_hired' => $date_hired,
                'division' => $division,
                'pay_freq' => $pay_freq,
                'absences' => (float) $total->absences,
                'total_days_worked' => (float) $total->days_worked +
                    (float) $total->emergency_leave +
                    (float) $total->bereavement_leave +
                    (float) $total->paternity_leave +
                    (float) $total->maternity_leave +
                    (float) $total->sick_leave +
                    (float) $total->vacation_leave,
                'total_suspensions' => (float) $total->suspensions,
                'crediting_year' => $request->year,
            ];

            foreach ($monthly_breakdown as $breakdown) {
                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-days_worked';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['days_worked'];

                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-suspensions';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['suspensions'];


                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-absences';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['absences'];

                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-el';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['emergency_leave'];

                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-vl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['vacation_leave'];

                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-sl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }
                $final_details->$property_name = $breakdown['sick_leave'];

                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-pl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }
                $final_details->$property_name = $breakdown['paternity_leave'];
                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-ml';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['maternity_leave'];
                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-bl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['bereavement_leave'];
            }

            if ($division == 'Eternal Gardens - Head Office') {
                $final_data['ho'][] = $final_details;
            } else {
                $final_data['branch'][] = $final_details;
            }
        }

        return response()->json($final_data, 200);
    }

    public function getYearlySummary(int $year)
    {
        set_time_limit(0);

        $final_data = array();

        $extracted_employees = AttendanceSummaryThirtheent::select(
            'tEmployee.EmpID',
            'tEmployee.wname',
            'tEmployee.division',
            'tEmployee.payfreq',
            'tEmployee.payco',
            'zxbsamt.bsamt',
            'tEmployee.LevelID',
            'tEmployee.dHired',
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfThirtheenthMonth.EmpID')
            ->leftJoin('zxbsamt', 'zxbsamt.EmpID', '=', 'tEmployee.EmpID')
            ->where('crediting_year', '=', $year)
            ->distinct('tEmployee.EmpID')
            ->orderBy('tEmployee.EmpID', 'asc')
            ->get();

        foreach ($extracted_employees as $emp) {
            $employee_id = (int) $emp['EmpID'];
            $name = (string) trim($emp['wname']);
            $division = (string) $emp['division'];
            $pay_freq = (string) $emp['payfreq'];
            $date_hired = $emp['dHired'];
            $payco = (string) $emp['payco'];
            $basic_salary = (float) $emp['bsamt'];

            $level_id = (int) $emp['LevelID'];

            $total = AttendanceSummaryThirtheent::select(
                DB::raw('SUM(days_worked) as days_worked'),
                DB::raw('SUM(absences) as absences'),
                DB::raw('SUM(suspensions) as suspensions'),
                DB::raw('SUM(vacation_leave) as vacation_leave'),
                DB::raw('SUM(sick_leave) as sick_leave'),
                DB::raw('SUM(paternity_leave) as paternity_leave'),
                DB::raw('SUM(maternity_leave) as maternity_leave'),
                DB::raw('SUM(bereavement_leave) as bereavement_leave'),
                DB::raw('SUM(emergency_leave) as emergency_leave'),
            )
                ->where('crediting_year', '=', $year)
                ->where('EmpID', '=', $employee_id)
                ->first();

            $monthly_breakdown = AttendanceSummaryThirtheent::select(
                'pay_month',
                'pay_year',
                'absences',
                'suspensions',
                'vacation_leave',
                'sick_leave',
                'paternity_leave',
                'maternity_leave',
                'bereavement_leave',
                'emergency_leave'
            )
                ->where('crediting_year', '=', $year)
                ->where('EmpID', '=', $employee_id)
                ->orderBy('uid', 'asc')
                ->get();

            $final_details = (object) [
                'EmpID' => $employee_id,
                'name' => $name,
                'payco' => $payco,
                'basic_salary' => $level_id >= 3 ? $basic_salary : 0,
                'date_hired' => $date_hired,
                'division' => $division,
                'pay_freq' => $pay_freq,
                'absences' => (float) $total->absences,
                'total_suspensions' => (float) $total->suspensions,
                'total_days_worked' => (float) $total->days_worked +
                    (float) $total->emergency_leave +
                    (float) $total->bereavement_leave +
                    (float) $total->maternity_leave +
                    (float) $total->paternity_leave +
                    (float) $total->sick_leave +
                    (float) $total->vacation_leave,
                'crediting_year' => $year,
                'breakdown' => $monthly_breakdown,
            ];

            array_push($final_data, $final_details);
        }

        return response()->json($final_data, 200);
    }

    public function showBreakdown(string $EmpID, int $year)
    {
        $check_if_extracted = AttendanceSummaryThirtheent::select('EmpID')
            ->where('crediting_year', '=', $year)
            ->where('EmpID', '=', $EmpID)
            ->first();

        if (!empty($check_if_extracted)) {
            $total = AttendanceSummaryThirtheent::select(DB::raw('SUM(days_worked) as days_worked'))
                ->where('crediting_year', '=', $year)
                ->where('EmpID', '=', $EmpID)
                ->first();

            $monthly_breakdown = AttendanceSummaryThirtheent::select('pay_month', 'pay_year', 'absences', 'suspensions', 'vacation_leave', 'sick_leave', 'paternity_leave', 'maternity_leave', 'bereavement_leave')
                ->where('crediting_year', '=', $year)
                ->where('EmpID', '=', $EmpID)
                ->orderBy('uid', 'asc')
                ->get();

            $final_details = (object) [
                'total_days_worked' => (float) $total->days_worked,
                'crediting_year' => $year,
                'breakdown' => $monthly_breakdown,
            ];

            return response()->json($final_details, 200);
        }

        return response()->json(['message' => 'No Data'], 400);
    }

    private function dateRangeHandler($date)
    {
        //define post data
        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($date));
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function extractionOfThirteenthMonth(Request $request)
    {
        set_time_limit(0);

        $attendance_summary = new AttendanceSummaryCtrl();

        //assume 2 pay_months where 1 is start of month and other is last day of month
        $start_period = new DateTime($request->pay_from);
        $start_period->modify('first day of this month');
        $end_period = new DateTime($request->pay_to);
        $end_period->modify('first day of next month');
        $interval = DateInterval::createFromDateString('1 month');

        //to get which year you are processing for 13th month
        $crediting_year = date('Y', strtotime($request->pay_to));

        $period = new DatePeriod($start_period, $interval, $end_period);

        //date handling
        DB::connection('sqlsrv')->beginTransaction();
        try {
            foreach ($period as $dt) {
                $real_pay_month = date('F', strtotime('+1 month ' . $dt->format("Y-m-d")));
                $real_pay_year = date('Y', strtotime('+1 month ' .  $dt->format("Y-m-d")));

                $pay_month_name = date('F', strtotime($dt->format("Y-m-d")));
                $year = date('Y', strtotime($dt->format("Y-m-d")));
                $monthInt = date('m', strtotime($dt->format("Y-m-d")));

                $pay_month_name = date('F', strtotime($dt->format("Y-m-d")));
                $year = date('Y', strtotime($dt->format("Y-m-d")));
                $date_periods = $this->dateRangeHandler($dt->format("Y-m-d"));

                $total_days_of_month = date('t', strtotime($date_periods->start_period));

                //fetch finalized data from tk to extract attendance summary
                $emp_included = DTRFinal::select('DtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.PayCo', 'tEmployee.dHired', 'tEmployee.division', 'tEmployee.TimeID', 'zxbsamt.bsamt')
                    ->join('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
                    ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee.EmpID')
                    ->where('tEmployee.PayFreq', '=', $request->PayFreq)
                    ->where('tEmployee.eRem', '=', 'Active')
                    ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
                    ->where('tEmployee.EmpID', '<', 4000)
                    ->distinct('DtrFinal.empid')
                    ->orderBy('DtrFinal.empid', 'asc')
                    ->get();

                if (count($emp_included) == 0) {
                    $emp_included = TempDTRFinal::select('tempDtrFinal.empid', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.PayCo', 'tEmployee.dHired', 'tEmployee.division', 'tEmployee.TimeID', 'zxbsamt.bsamt')
                        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tempDtrFinal.empid')
                        ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee.EmpID')
                        ->where('tEmployee.PayFreq', '=', $request->PayFreq)
                        ->where('tEmployee.eRem', '=', 'Active')
                        ->whereBetween('tempDtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
                        ->where('tEmployee.EmpID', '<', 4000)
                        ->distinct('tempDtrFinal.empid')
                        ->orderBy('tempDtrFinal.empid', 'asc')
                        ->get();
                }

                //empty data
                if (count($emp_included) <= 0) {
                    continue;
                }

                //if dtr final has entries then loop through each individual employee
                foreach ($emp_included as $emp) {
                    $pay_freq = trim($emp->PayFreq);
                    $employee_id = trim($emp->empid);
                    $division = trim($emp->division);

                    $sum_val = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT empid, trdate, wsus, ob, late, nd, ut, sus, absent, hol, el, vl, sl, bl, pl, ml, wfh
                    FROM DTRFinal
                    WHERE empid = ?
                    AND trdate BETWEEN ? AND ?) as unique_entries"))
                        ->select(
                            DB::raw("SUM(wsus) as sum_wsus"),
                            DB::raw("SUM(ob) as sum_ob"),
                            DB::raw("SUM(sus) as sum_sus"),
                            DB::raw("SUM(late) as sum_late"),
                            DB::raw("SUM(nd) as sum_nd"),
                            DB::raw("SUM(ut) as sum_ut"),
                            DB::raw("SUM(absent) as sum_absent"),
                            DB::raw("SUM(hol) as sum_hol"),
                            DB::raw("SUM(el) as sum_el"),
                            DB::raw("SUM(vl) as sum_vl"),
                            DB::raw("SUM(sl) as sum_sl"),
                            DB::raw("SUM(bl) as sum_bl"),
                            DB::raw("SUM(pl) as sum_pl"),
                            DB::raw("SUM(ml) as sum_ml"),
                            DB::raw("SUM(wfh) as sum_wfh")
                        )
                        ->setBindings([$employee_id, $date_periods->start_period, $date_periods->end_period])
                        ->first();

                    if (empty($sum_val)) {
                        $sum_val = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT empid, trdate, wsus, ob, late, nd, ut, sus, absent, hol, el, vl, sl, bl, pl, ml, wfh
                        FROM tempDTRFinal
                        WHERE empid = ?
                        AND trdate BETWEEN ? AND ?) as unique_entries"))
                            ->select(
                                DB::raw("SUM(wsus) as sum_wsus"),
                                DB::raw("SUM(ob) as sum_ob"),
                                DB::raw("SUM(sus) as sum_sus"),
                                DB::raw("SUM(late) as sum_late"),
                                DB::raw("SUM(nd) as sum_nd"),
                                DB::raw("SUM(ut) as sum_ut"),
                                DB::raw("SUM(absent) as sum_absent"),
                                DB::raw("SUM(hol) as sum_hol"),
                                DB::raw("SUM(el) as sum_el"),
                                DB::raw("SUM(vl) as sum_vl"),
                                DB::raw("SUM(sl) as sum_sl"),
                                DB::raw("SUM(bl) as sum_bl"),
                                DB::raw("SUM(pl) as sum_pl"),
                                DB::raw("SUM(ml) as sum_ml"),
                                DB::raw("SUM(wfh) as sum_wfh")
                            )
                            ->setBindings([$employee_id, $date_periods->start_period, $date_periods->end_period])
                            ->first();
                    }

                    $employee_details = (object) ['empid' => $employee_id, 'time_id' => $emp->TimeID, 'wname' => trim($emp->Wname), 'pay_freq' => trim($emp->PayFreq), 'pyear' => trim($year), 'pmonth' => trim($pay_month_name), 'total_days' => $total_days_of_month, 'division' => trim($division), 'month_number' => $monthInt, 'date_periods' => $date_periods];

                    $processedDTR = $attendance_summary->getDTRrecords($employee_id, $date_periods, $sum_val, $employee_details, false);

                    if (!isset($processedDTR['bereavement_leave'])) {

                        return $processedDTR;
                    }

                    // //cut off and employee details
                    $final_data = [
                        'EmpID' => $employee_id,
                        'division' => $division,
                        'pay_freq' => $pay_freq,
                        'crediting_year' => $crediting_year,
                        'pay_year' => $year,
                        'pay_month' => $pay_month_name,
                        'days_worked' =>  $processedDTR['days_work'] >= 0 ? ($processedDTR['days_work'] + $processedDTR['official_business'] + $processedDTR['rendered_LH'] + $processedDTR['unrendered_LH']) : 0,
                        'absences' =>  $processedDTR['absent'] ? $processedDTR['absent'] : 0,
                        'suspensions' =>  $processedDTR['suspension'] ? $processedDTR['suspension'] : 0,
                        'vacation_leave' =>  $processedDTR['vacation_leave'] ? $processedDTR['vacation_leave'] : 0,
                        'sick_leave' =>  $processedDTR['sick_leave'] ? $processedDTR['sick_leave'] : 0,
                        'paternity_leave' => $processedDTR['paternity_leave'] ? $processedDTR['paternity_leave'] : 0,
                        'maternity_leave' => $processedDTR['maternity_leave'] ? $processedDTR['maternity_leave'] : 0,
                        'bereavement_leave' => $processedDTR['bereavement_leave'] ? $processedDTR['bereavement_leave '] : 0,
                        'emergency_leave' =>  $processedDTR['emergency_leave'] ? $processedDTR['emergency_leave'] : 0,
                        'updated_by' => 'MIS AUTO 2025-11-12 2PM',
                    ];

                    AttendanceSummaryThirtheent::where('pay_month', '=', $pay_month_name)
                        ->where('crediting_year', '=', $crediting_year)
                        ->where('EmpID', '=', $employee_id)
                        ->delete();

                    $attendance = AttendanceSummaryThirtheent::where('pay_year', '=', $year)
                        ->where('pay_month', '=', $pay_month_name)
                        ->where('EmpID', '=', $employee_id);

                    $is_created = $attendance->first();

                    if (!empty($is_created)) {
                        $attendance->update($final_data);
                    } else {
                        AttendanceSummaryThirtheent::create($final_data);
                    }
                }
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => '13th Month Summary has been successfully extracted for the year ' . $crediting_year . '!'], 200);
        } catch (\Illuminate\Database\QueryException $ex) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
