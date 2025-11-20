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
                $real_pay_month = date('F', strtotime('+1 month ' . $dt->format("Y-m-d")));
                $real_pay_year = date('Y', strtotime('+1 month ' .  $dt->format("Y-m-d")));

                $pay_month_name = date('F', strtotime($dt->format("Y-m-d")));
                $year = date('Y', strtotime($dt->format("Y-m-d")));

                //fetch finalized data from tk to extract attendance summary
                $emp_included = AttendanceSummary::selectRaw("
                    tSummOfAttendance.empid,
                    tSummOfAttendance.division,
                    tEmployee.PayFreq,
                    (tSummOfAttendance.days_work + tSummOfAttendance.official_business + tSummOfAttendance.work_from_home + tSummOfAttendance.unrendered_LH + tSummOfAttendance.rendered_LH) as total_dw,
                    tSummOfAttendance.absent,
                    tSummOfAttendance.suspension,
                    tSummOfAttendance.vacation_leave,
                    tSummOfAttendance.emergency_leave,
                    tSummOfAttendance.sick_leave,
                    tSummOfAttendance.bereavement_leave,
                    tSummOfAttendance.maternity_leave,
                    tSummOfAttendance.paternity_leave
                    ")
                    ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.EmpID')
                    ->where('pmonth', '=', $real_pay_month)
                    ->where('pyear', '=', $real_pay_year)
                    ->orderBy('tEmployee.Wname', 'asc')
                    ->get();

                //empty data
                if (count($emp_included) <= 0) {
                    continue;
                }

                //if dtr final has entries then loop through each individual employee
                foreach ($emp_included as $emp) {
                    $pay_freq = trim($emp->PayFreq);
                    $employee_id = trim($emp->empid);
                    $division = trim($emp->division);

                    AttendanceSummaryThirtheent::where('pay_month', '=', $pay_month_name)
                        ->where('crediting_year', '=', $crediting_year)
                        ->where('EmpID', '=', $employee_id)
                        ->delete();

                    //cut off and employee details
                    $final_data = [
                        'EmpID' => $employee_id,
                        'division' => $division,
                        'pay_freq' => $pay_freq,
                        'crediting_year' => $crediting_year,
                        'pay_year' => $year,
                        'pay_month' => $pay_month_name,
                        'days_worked' =>  $emp->total_dw >= 0 ? $emp->total_dw : 0,
                        'absences' =>  $emp->absent ? $emp->absent : 0,
                        'suspensions' =>  $emp->suspension ? $emp->suspension : 0,
                        'vacation_leave' =>  $emp->vacation_leave ? $emp->vacation_leave : 0,
                        'sick_leave' =>  $emp->sick_leave ? $emp->sick_leave : 0,
                        'paternity_leave' => $emp->paternity_leave ? $emp->paternity_leave : 0,
                        'maternity_leave' => $emp->maternity_leave ? $emp->maternity_leave : 0,
                        'bereavement_leave' =>  $emp->bereavement_leave ? $emp->bereavement_leave : 0,
                        'emergency_leave' =>  $emp->emergency_leave ? $emp->emergency_leave : 0,
                        'updated_by' => 'MIS AUTO 2025-11-12 2PM',
                    ];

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
