<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee\TemporaryBranchAssignment;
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
                DB::raw('SUM(magna_carta_leave) as magna_carta_leave'),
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
                'magna_carta_leave',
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
                    (float) $total->vacation_leave +
                    (float) $total->magna_carta_leave,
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

                // Create a dynamic property name
                $property_name = $breakdown['pay_month'] . '-' . $breakdown['pay_year'] . '-mcl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['magna_carta_leave'];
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
                DB::raw('SUM(magna_carta_leave) as magna_carta_leave'),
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
                'emergency_leave',
                'magna_carta_leave',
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
                    (float) $total->vacation_leave +
                    (float) $total->magna_carta_leave,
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

            $monthly_breakdown = AttendanceSummaryThirtheent::select('pay_month', 'pay_year', 'absences', 'suspensions', 'vacation_leave', 'sick_leave', 'paternity_leave', 'maternity_leave', 'bereavement_leave', 'magna_carta_leave', 'solo_parent_leave')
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

    public function extractionOfThirteenthMonth(Request $request)
    {
        set_time_limit(0);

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
                $pay_month_name = date('F', strtotime($dt->format("Y-m-d")));
                $year = date('Y', strtotime($dt->format("Y-m-d")));
                $date_periods = $this->dateRangeHandler($dt->format("Y-m-d"));
                $total_days_of_month = date('t', strtotime($date_periods->start_period));

                //fetch finalized data from tk to extract attendance summary
                $emp_included = DTRFinal::select('DtrFinal.empid', 'tEmployee.PayFreq', 'tEmployee.PayCo', 'tEmployee.dHired', 'tEmployee.division', 'tEmployee.TimeID', 'zxbsamt.bsamt')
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
                    $emp_included = TempDTRFinal::select('tempDtrFinal.empid', 'tEmployee.PayFreq', 'tEmployee.PayCo', 'tEmployee.dHired', 'tEmployee.division', 'tEmployee.TimeID', 'zxbsamt.bsamt')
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

                    $employee_details = (object) [
                        'empid' => $employee_id,
                        'division' => $division,
                        'crediting_year' => $crediting_year,
                        'pay_year' => $year,
                        'pay_month' => trim($pay_month_name),
                        'pay_freq' => $pay_freq,
                        'updated_by' => $request->updated_by,
                        'total_days' => $total_days_of_month,
                        'time_id' => $emp->TimeID,
                    ];

                    AttendanceSummaryThirtheent::where('pay_month', '=', $pay_month_name)
                        ->where('crediting_year', '=', $crediting_year)
                        ->where('EmpID', '=', $employee_id)
                        ->delete();

                    $sum_val = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT empid, trdate, wsus, ob, sus, absent, hol, el, vl, sl, bl, pl, ml, wfh
                    FROM DTRFinal
                    WHERE empid = ?
                    AND trdate BETWEEN ? AND ?) as unique_entries"))
                        ->select(
                            DB::raw("SUM(wsus) as sum_wsus"),
                            DB::raw("SUM(ob) as sum_ob"),
                            DB::raw("SUM(sus) as sum_sus"),
                            DB::raw("SUM(absent) as sum_absent"),
                            DB::raw("SUM(hol) as sum_hol"),
                            DB::raw("SUM(el) as sum_el"),
                            DB::raw("SUM(vl) as sum_vl"),
                            DB::raw("SUM(sl) as sum_sl"),
                            DB::raw("SUM(bl) as sum_bl"),
                            DB::raw("SUM(pl) as sum_pl"),
                            DB::raw("SUM(ml) as sum_ml"),
                            DB::raw("SUM(wfh) as sum_wfh"),
                            DB::raw("SUM(mcl) as sum_mcl")
                        )
                        ->setBindings([$employee_id, $date_periods->start_period, $date_periods->end_period])
                        ->first();

                    if (empty($sum_val)) {
                        $sum_val = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT empid, trdate, wsus, ob, sus, absent, hol, el, vl, sl, bl, pl, ml, wfh
                        FROM tempDTRFinal
                        WHERE empid = ?
                        AND trdate BETWEEN ? AND ?) as unique_entries"))
                            ->select(
                                DB::raw("SUM(wsus) as sum_wsus"),
                                DB::raw("SUM(ob) as sum_ob"),
                                DB::raw("SUM(sus) as sum_sus"),
                                DB::raw("SUM(absent) as sum_absent"),
                                DB::raw("SUM(hol) as sum_hol"),
                                DB::raw("SUM(el) as sum_el"),
                                DB::raw("SUM(vl) as sum_vl"),
                                DB::raw("SUM(sl) as sum_sl"),
                                DB::raw("SUM(bl) as sum_bl"),
                                DB::raw("SUM(pl) as sum_pl"),
                                DB::raw("SUM(ml) as sum_ml"),
                                DB::raw("SUM(wfh) as sum_wfh"),
                                DB::raw("SUM(mcl) as sum_mcl")
                            )
                            ->setBindings([$employee_id, $date_periods->start_period, $date_periods->end_period])
                            ->first();
                    }

                    $final_data = $this->getDTRrecords($employee_id, $date_periods, $sum_val, $employee_details);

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


    public function getDTRrecords($employee_id, object $date_periods, object $sum_val, object $employee_details)
    {
        $dtr_records = DTRFinal::select(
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
            'mcl',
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
                'mcl',
                'wfh',
                'sus',
                'timeid',
                'hol',
                'wsus',
            )
            ->orderBy('DtrFinal.trdate', 'asc')
            ->get();

        if (count($dtr_records) == 0) {
            $dtr_records = TempDTRFinal::select(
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
                'mcl',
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
                    'mcl',
                    'ob',
                    'wfh',
                    'sus',
                    'timeid',
                    'hol',
                    'wsus',
                )
                ->orderBy('tempDtrFinal.trdate', 'asc')
                ->get();
        }

        $additional_data = $this->getDaysWorked($dtr_records, $sum_val, $employee_details, $date_periods);

        return $additional_data;
    }

    public function getHolidays($tr_date)
    {
        //fetch if transaction date is a holiday
        $holiday = Holiday::where('CalDate', '=', $tr_date)->get();

        return $holiday;
    }

    public function getOvertimeRendered($empid, object $date_periods)
    {
        //count overtime on each type
        $rd_ot = DTRFinal::select('otcode as rd_ot')
            ->where('ot', '>=', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        if ($rd_ot == 0) {
            $rd_ot = TempDTRFinal::select('otcode as rd_ot')
                ->where('ot', '>=', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [2])->count();
        }

        $legal_ot = DTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        if ($legal_ot == 0) {
            $legal_ot =  TempDTRFinal::select('otcode as legal_ot')
                ->where('ot', '>=', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [8, 7, 4, 3])->count();
        }

        $special_ot = DTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        if ($special_ot == 0) {
            $special_ot = TempDTRFinal::select('otcode as special_ot')
                ->where('ot', '>=', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [5, 6, 7, 8])->count();
        }

        //less than 8 hours
        //count overtime on each type
        $rd_less_8_ot = DTRFinal::select('otcode as rd_ot')
            ->where('ot', '<', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        if ($rd_less_8_ot == 0) {
            $rd_less_8_ot = TempDTRFinal::select('otcode as rd_ot')
                ->where('ot', '<', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [2])->count();
        }

        $legal_less_8_ot = DTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        if ($legal_less_8_ot == 0) {
            $legal_less_8_ot = TempDTRFinal::select('otcode as legal_ot')
                ->where('ot', '<', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [8, 7, 4, 3])->count();
        }

        $special_less_8_ot = DTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        if ($special_less_8_ot == 0) {
            $special_less_8_ot = TempDTRFinal::select('otcode as special_ot')
                ->where('ot', '<', 480)
                ->where('ob', '=', 0)
                ->where('empid', '=', $empid)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->whereIn('otcode', [5, 6, 7, 8])->count();
        }

        return ['rd_ot' =>  $rd_ot, 'special_ot' =>  $special_ot, 'legal_ot' =>  $legal_ot, 'rd_less_8_ot' => $rd_less_8_ot, 'legal_less_8_ot' => $legal_less_8_ot, 'special_less_8_ot' => $special_less_8_ot];
    }

    public function getDaysWorked(object $dtr_records, object $sum_val, object $employee_details, object $date_periods)
    {
        //Variables
        $total_rest_days = 0;
        $legal_holiday = 0;
        $special_holiday = 0;

        //data from summation of values
        $total_ob = $sum_val->sum_ob;
        $total_wfh = $sum_val->sum_wfh;

        //get overtime
        $ot_rendered = $this->getOvertimeRendered($employee_details->empid, $date_periods);


        $real_division = $employee_details->division;
        //loop through employee's dtr to review final summary of attendance
        foreach ($dtr_records as $dtr) {
            //used to set current rest day (to avoid nesting inside of multiple if else)
            $rest_days = 10;
            //data from dtr
            $today = date("w", strtotime($dtr->trdate));
            $is_holiday = (int) $dtr->hol;
            $holiday = $this->getHolidays($dtr->trdate);
            $absent = (float) $dtr->absent;
            $ot_code = (int) $dtr->otcode;
            $ot_minutes = (int) $dtr->ot;
            $ob = (float) $dtr->ob;
            $wfh = (float) $dtr->wfh;
            $sus = (float) $dtr->sus;

            $trdate = strtotime(str_replace([':AM', ':PM'], '', $dtr->trdate));

            //check if temporary branch assignment
            $tempo = TemporaryBranchAssignment::where('EmpID', $employee_details->empid)
                ->where(function ($query) use ($trdate) {
                    $query->whereNull('To')
                        ->orWhere('To', '>=', date('Y-m-d', $trdate));
                })
                ->first();

            if (!empty($tempo)) {
                $employee_details->division = $tempo->Division;
            } else {
                $employee_details->division = $real_division;
            }

            foreach ($holiday as $data) {
                if ((trim($data->Branch) == trim($employee_details->division)) || $data->Branch == null) {
                    $is_holiday = 1;
                }
            }

            //get rest day based on time id
            if ($absent <= 0.5) {

                $time_schedule = TimeSchedLibrary::where('timeid', '=', $dtr->timeid)->first();

                if (empty($time_schedule)) {
                    $time_schedule = TimeSchedLibrary::where('timeid', '=', $employee_details->time_id)->first();
                }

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
                    $rest_days = 0;
                    $total_rest_days++;
                } elseif ($rest_day->Monday == $today) {
                    $rest_days = 1;
                    $total_rest_days++;
                } elseif ($rest_day->Tuesday == $today) {
                    $rest_days = 2;
                    $total_rest_days++;
                } elseif ($rest_day->Wednesday == $today) {
                    $rest_days = 3;
                    $total_rest_days++;
                } elseif ($rest_day->Thursday == $today) {
                    $rest_days = 4;
                    $total_rest_days++;
                } elseif ($rest_day->Friday == $today) {
                    $rest_days = 5;
                    $total_rest_days++;
                } elseif ($rest_day->Saturday == $today) {
                    $rest_days = 6;
                    $total_rest_days++;
                }

                //HOLIDAY WORK
                //if inside holiday, deduct ob,wfh,rd,sus count
                if (($is_holiday >= 1) && $sus <= 0) {

                    if ($ob > 0) {
                        $total_ob -= $ob;
                    }

                    if ($wfh > 0) {
                        $total_wfh -= $wfh;
                    }

                    if ($rest_days == $today) {
                        $total_rest_days -= 1;
                    }

                    //loop through holidays and check if local or national
                    foreach ($holiday as $data) {
                        if ((trim($data->Branch) == trim($employee_details->division)) || $data->Branch == null) {
                            $holiday_type = trim($data->HolType);

                            if ($holiday_type == "Legal") {
                                $legal_holiday += 1;
                            } elseif ($holiday_type == "Special") {
                                $special_holiday += 1;
                            }
                        }
                    }
                } else {
                    //deduct total rest day if employee has ot today
                    if ($rest_days == $today && $sus >= 0.5) {
                        $total_rest_days -= $sus;
                    } elseif ($rest_days == $today && ($ot_code == 2 || $ot_code == 4 || $ot_code == 5 || $ot_code == 8) && $ot_minutes >= 480) {
                        //if ob is 0.5
                        if ($ob >= 0.5) {
                            $total_rest_days -= $ob;
                        } else {
                            $total_rest_days -= 1;
                        }
                    } elseif ($rest_days == $today && $ob >= 0.5 && $ot_minutes > 0) {
                        $total_rest_days -= $ob;
                    }

                    if ($ob >= 0.5 && $wfh >= 0.5) {
                        $total_ob -= $wfh;
                    }
                }
            }
            //end loop
        }

        $special_holiday -= $ot_rendered['special_ot'];
        $legal_holiday -= $ot_rendered['legal_ot'];

        $less_8_discreps = 0;

        //remove issue:
        // if (trim($employee_details->pay_freq) == 'Semi-Monthly') {
        //     $less_8_discreps = $ot_rendered['rd_less_8_ot'] + $ot_rendered['legal_less_8_ot']  + $ot_rendered['special_less_8_ot'];
        // }

        $discreps = $sum_val->sum_absent + $total_ob + $sum_val->sum_sus + $total_rest_days +
            $sum_val->sum_vl + $sum_val->sum_el + $sum_val->sum_sl + $sum_val->sum_bl + $total_wfh + $sum_val->sum_ml + $sum_val->sum_mcl +
            $sum_val->sum_pl + $special_holiday + $legal_holiday + $ot_rendered['legal_ot'] + $ot_rendered['special_ot'] +
            $ot_rendered['rd_ot'] + $less_8_discreps;

        //add up total days worked
        $total_days_worked = (float) $employee_details->total_days - (float) $discreps;

        $final_data = array(
            'EmpID' => $employee_details->empid,
            'division' => $employee_details->division,
            'pay_freq' => $employee_details->pay_freq,
            'crediting_year' => $employee_details->crediting_year,
            'pay_year' => $employee_details->pay_year,
            'pay_month' => $employee_details->pay_month,
            'days_worked' => ($total_days_worked + $legal_holiday + $ot_rendered['legal_ot'] + $total_ob),
            'absences' =>  $sum_val->sum_absent ? $sum_val->sum_absent : 0,
            'suspensions' =>  $sum_val->sum_sus ? $sum_val->sum_sus : 0,
            'vacation_leave' =>  $sum_val->sum_vl ? $sum_val->sum_vl  : 0,
            'sick_leave' =>  $sum_val->sum_sl ? $sum_val->sum_sl : 0,
            'paternity_leave' => $sum_val->sum_pl ? $sum_val->sum_pl : 0,
            'maternity_leave' => $sum_val->sum_ml ? $sum_val->sum_ml : 0,
            'bereavement_leave' =>  $sum_val->sum_bl ? $sum_val->sum_bl : 0,
            'emergency_leave' =>  $sum_val->sum_el ? $sum_val->sum_el : 0,
            'magna_carta_leave' =>  $sum_val->sum_mcl ? $sum_val->sum_mcl : 0,
            'updated_by' => $employee_details->updated_by,
        );

        return $final_data;
    }

    private function dateRangeHandler($date)
    {
        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($date));
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
