<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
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
use Exception;
use Illuminate\Database\QueryException;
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
            $level_id =  $emp['LevelID'];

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
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-days_worked';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['days_worked'];

                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-suspensions';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['suspensions'];


                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-absences';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['absences'];

                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-el';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['emergency_leave'];

                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-vl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['vacation_leave'];

                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-sl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }
                $final_details->$property_name = $breakdown['sick_leave'];

                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-pl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }
                $final_details->$property_name = $breakdown['paternity_leave'];
                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-ml';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['maternity_leave'];
                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-bl';

                // Check if the property exists, and if not, create it
                if (!property_exists($final_details, $property_name)) {
                    $final_details->$property_name = new stdClass();
                }

                $final_details->$property_name = $breakdown['bereavement_leave'];

                // Create a dynamic property name
                $property_name = trim($breakdown['pay_month']) . '-' . $breakdown['pay_year'] . '-mcl';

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

            $level_id =  $emp['LevelID'];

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
        DB::connection('sqlsrv')->beginTransaction();
        try {
            $employee = EmployeeInformation::select('EmpID', 'PayFreq', 'Division')
                ->where('eRem', 'Active')
                ->get();

            foreach ($employee as $ee) {
                $employee_id = $ee->EmpID;

                //start
                $previousYear = (int) $request->year - 1;
                $currentYear = (int) $request->year;

                $summary = AttendanceSummary::selectRaw('
                        empid,
                        pmonth,
                        pyear,
                        days_work + official_business + rendered_SH + unrendered_LH + rendered_LH as days_worked,
                        absent as absences,
                        suspension as suspensions,
                        vacation_leave as vacation_leave,
                        emergency_leave as emergency_leave,
                        sick_leave as sick_leave,
                        paternity_leave as paternity_leave,
                        maternity_leave as maternity_leave,
                        bereavement_leave as bereavement_leave,
                        magna_carta_leave as magna_carta_leave
                    ')
                    ->where('empid', $employee_id)
                    ->where(function ($query) use ($previousYear, $currentYear) {
                        $query->where(function ($q) use ($previousYear) {
                            $q->where('pyear', $previousYear)
                                ->whereIn('pmonth', [
                                    'November',
                                    'December',
                                ]);
                        })
                            ->orWhere(function ($q) use ($currentYear) {
                                $q->where('pyear', $currentYear)
                                    ->whereIn('pmonth', [
                                        'January',
                                        'February',
                                        'March',
                                        'April',
                                        'May',
                                        'June',
                                        'July',
                                        'August',
                                        'September',
                                        'October',
                                    ]);
                            });
                    })
                    ->orderBy('uniqueid', 'asc')
                    ->get();

                foreach ($summary as $summ) {
                    AttendanceSummaryThirtheent::where('pay_month', '=', $summ->pmonth)
                        ->where('crediting_year', '=', $summ->pyear)
                        ->where('EmpID', '=', $employee_id)
                        ->delete();

                    $final_data = (array) [
                        'EmpID' => $employee_id,
                        'division' => $ee->Division ?? null,
                        'crediting_year' => $currentYear,
                        'pay_year' => $summ->pyear,
                        'pay_month' => $summ->pmonth,
                        'pay_freq' => $ee->PayFreq,
                        'days_worked' => $summ->days_worked ?? 0,
                        'absences' => $summ->absences ?? 0,
                        'suspensions' => $summ->suspensions ?? 0,
                        'vacation_leave' => $summ->vacation_leave ?? 0,
                        'emergency_leave' => $summ->emergency_leave ?? 0,
                        'sick_leave' => $summ->sick_leave ?? 0,
                        'paternity_leave' => $summ->paternity_leave ?? 0,
                        'maternity_leave' => $summ->maternity_leave ?? 0,
                        'bereavement_leave' => $summ->bereavement_leave ?? 0,
                        'magna_carta_leave' => $summ->magna_carta_leave ?? 0,
                        'updated_by' => $request->updated_by,
                    ];

                    $attendance = AttendanceSummaryThirtheent::where('pay_year', '=', $summ->pyear)
                        ->where('pay_month', '=', $summ->pmonth)
                        ->where('EmpID', '=', $employee_id);

                    $is_created = (clone $attendance)->first();

                    if (!empty($is_created)) {
                        $attendance->update($final_data);
                    } else {
                        AttendanceSummaryThirtheent::create($final_data);
                    }
                }
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => '13th Month Summary has been successfully extracted for the year ' . $request->year . '!'], 200);
        } catch (QueryException | Exception $ex) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
