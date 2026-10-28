<?php

namespace App\Http\Controllers\Reports;

use App\Services\Common\EmployeeLookupService;
use App\Services\Common\DateRangeService;
use App\Services\Common\LibraryReferenceService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\EarlyDismissal;
use App\Models\Libraries\LateArrivalConsiderationHist;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\DTRFinal;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Support\Facades\DB;

class AwardsCtrl extends Controller
{
    //
    public function extractBestInAttendance($quarter, $year, $brcode, $UserID)
    {
        set_time_limit(0);

        $signatories = (object) [
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
            'checked' => app(EmployeeLookupService::class)->getEmployeeDetails(350),
            'noted' => app(EmployeeLookupService::class)->getEmployeeDetails(413),
            'approved' => app(EmployeeLookupService::class)->getEmployeeDetails(5),
        ];

        $employee_attendance = array();
        $discrepancies = array();

        $branch = app(LibraryReferenceService::class)->getBranch($brcode);
        $date_periods = app(DateRangeService::class)->quarterRange($year, $quarter);
        $is_null = null;

        $others = (object) [
            'date_period' => $date_periods,
            'quarter' => $quarter,
            'branch' => $branch->BrLoc,
        ];

        $Employees = EmployeeInformation::select('EmpID', DB::raw('RTRIM(Wname)'), 'Division', 'PayFreq', 'LevelID', 'TimeID')
            ->where('LevelID', '>=', 3)
            ->where('Division', '=', $branch->BrLoc)
            ->where('eRem', '=', 'Active')
            ->whereNotIn('EmpID', function ($query) {
                $query->select('EmpID')
                    ->from('tbl_ExcludedAttendance');
            })
            ->where('EmpID', '<', 4000)
            ->orderBy('Wname')
            ->get();

        foreach ($Employees as $ee) {

            //if with sl,el,ml,pl,bl do not include in attendance
            $with_leave = LeaveHist::select('EmpID')
                ->where('EmpID', '=', $ee->EmpID)
                ->where('FinalStatus', '=', 1)
                ->whereIn('LeaveType', ['SL', 'EL', 'ML', 'PL', 'BL'])
                ->where('StartDate', '<=', $date_periods->end_period)
                ->where('EndDate', '>=', $date_periods->start_period)
                ->first();

            //check leavehist checker
            if (empty($with_leave)) {
                //then check attendance
                $dtr = DTRFinal::select(
                    DB::raw('SUM(late+absent+sus+ut+wfh) as total_discreps'),
                    'in1',
                    'out1',
                    'in2',
                    'out2',
                    'late',
                    'ob',
                    'sl',
                    'sus',
                    'ut',
                    'wsus',
                    'absent',
                    'trdate',
                    'wfh',
                    'vl',
                    'timeid',
                )
                    ->where('empid', '=', $ee->EmpID)
                    ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                    ->groupBy(
                        'in1',
                        'out1',
                        'in2',
                        'out2',
                        'late',
                        'ob',
                        'sl',
                        'sus',
                        'ut',
                        'wsus',
                        'absent',
                        'trdate',
                        'wfh',
                        'vl',
                        'timeid',
                    )
                    ->get();

                //loop dtr to get info
                foreach ($dtr as $records) {
                    $trdate = date('Y-m-d', strtotime($records->trdate));

                    $logs = [
                        $records->in1,
                        $records->in2,
                        $records->out1,
                        $records->out2,
                    ];

                    $filtered_logs = array_filter($logs);

                    if ((float) $records->wfh == 0) {
                        //employees with wfh are not included
                        if ((float) $records->total_discreps > 0) {
                            //for late
                            if ((float) $records->late > 0) {
                                // check if with late arrival consideration
                                $late_consideration = LateArrivalConsiderationHist::where('EmpId', $ee->EmpID)
                                    ->where('trdate', $trdate)
                                    ->where('FinalStatus', 1)
                                    ->first();

                                if (!empty($late_consideration)) {
                                    array_push($employee_attendance, $ee->EmpID);
                                } else {
                                    array_push($discrepancies, $ee->EmpID);
                                }
                            }

                            if ((float) $records->ut) {
                                $has_early_dismissal = EarlyDismissal::where('branch', trim($ee->Division))
                                    ->whereDate('dateDismiss', $trdate)
                                    ->where('status', '!=', 2)
                                    ->first();

                                if (!empty($has_early_dismissal)) {
                                    array_push($employee_attendance, $ee->EmpID);
                                } else {
                                    array_push($discrepancies, $ee->EmpID);
                                }
                            }

                            //validation of absent
                            if ((float) $records->absent > 0) {
                                $table_name = '';
                                //validate absent if with adjustment
                                switch (true) {
                                    case $ee->PayFreq == 'Monthly':
                                        $table_name = 'tAdjustment';
                                        break;

                                    default:
                                        $table_name = 'tSMAdj';
                                        break;
                                }

                                $adjustment = DB::table($table_name)
                                    ->where('EmpId', $ee->EmpID)
                                    ->whereRaw("left(Remarks,10)='$trdate'")
                                    ->first();

                                if (!empty($adjustment)) {
                                    array_push($employee_attendance, $ee->EmpID);
                                } else {
                                    array_push($discrepancies, $ee->EmpID);
                                }
                                //
                            } else {
                                array_push($discrepancies, $ee->EmpID);
                            }
                            //
                        }
                        //                  else if ($ee->LevelID >= 4 && (count($filtered_logs) < 4) && (float) $records->vl == 0 && (float) $records->ob == 0) {

                        //                     $check_if_with_obl = DB::table('tLBT_ObLunch')
                        //                         ->where('EmpID', $ee->EmpID)
                        //                         ->whereDate('OBDate', $trdate)
                        //                         ->where('FinalStatus', 1)
                        //                         ->where('Cancelled', 0)
                        //                         ->exists();

                        //                     $check_if_with_ob = DB::table('tLBT_ObHist')
                        //                         ->where('FinalStatus', 1)
                        //                         ->where('EmpID', $ee->EmpID)
                        //                         ->where('is_deleted', 0)
                        //                         ->whereRaw(
                        //                             '? BETWEEN CAST(DepDate AS date)
                        // AND COALESCE(CAST(ArvDate AS date), CAST(DepDate AS date))',
                        //                             [$trdate]
                        //                         )
                        //                         ->exists();

                        //                     //worksuspend
                        //                     $check_if_with_work_sus = DB::table('lbWorkSuspended')
                        //                         ->where('branch', $ee->Division)
                        //                         ->where('status', 0)
                        //                         ->whereDate('dateSuspend', $trdate)
                        //                         ->exists();

                        //                     //check if rd ot
                        //                     $time_schedule = TimeSchedLibrary::where('timeid', '=', $records->timeid)->first();

                        //                     if (empty($time_schedule)) {
                        //                         $time_schedule = TimeSchedLibrary::where('timeid', '=', $ee->TimeID)->first();
                        //                     }

                        //                     $today = (int) date('w', strtotime($trdate)); // Sunday = 0, Saturday = 6
                        //                     $isRestDay = false;

                        //                     if ($time_schedule) {
                        //                         $scheduleDays = [
                        //                             0 => [$time_schedule->timeinsun1, $time_schedule->timeoutsun1],
                        //                             1 => [$time_schedule->timein1, $time_schedule->timeout1],
                        //                             2 => [$time_schedule->timeintue1, $time_schedule->timeouttue1],
                        //                             3 => [$time_schedule->timeinwed1, $time_schedule->timeoutwed1],
                        //                             4 => [$time_schedule->timeinthu1, $time_schedule->timeoutthu1],
                        //                             5 => [$time_schedule->timeinfri1, $time_schedule->timeoutfri1],
                        //                             6 => [$time_schedule->timeinsat1, $time_schedule->timeoutsat1],
                        //                         ];

                        //                         [$timeIn, $timeOut] = $scheduleDays[$today];

                        //                         // Rest day when both scheduled times are null
                        //                         $isRestDay = is_null($timeIn) && is_null($timeOut);
                        //                     }

                        //                     // Add discrepancy only if NOT a rest day and no valid exemption exists
                        //                     if (
                        //                         !$isRestDay &&
                        //                         !$check_if_with_obl &&
                        //                         !$check_if_with_ob &&
                        //                         !$check_if_with_work_sus
                        //                     ) {
                        //                         array_push($discrepancies, $ee->EmpID);
                        //                     }
                        //                 }
                        else if ((float) $records->vl >= 0.5) {

                            $leave_data = DB::connection('sqlsrv')
                                ->table('tLvMgt')
                                ->where('EmpID', $ee->EmpID)
                                ->where('LvType', '=', 'VACATION LEAVE')
                                ->whereRaw('? between CAST(dFrom AS DATE) AND CAST(dTo AS DATE)', [$trdate])
                                ->whereRaw('DATEDIFF(DAY,CAST(FileDate as date),CAST(dFrom as date)) < ?', [3])
                                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                                ->first();

                            if (empty($leave_data)) {
                                array_push($employee_attendance, $ee->EmpID);
                            } else {
                                array_push($discrepancies, $ee->EmpID);
                            }
                        } else {
                            //add checker for late filing of lvobotwfh
                            array_push($employee_attendance, $ee->EmpID);
                        }
                    } else {
                        array_push($discrepancies, $ee->EmpID);
                    }
                }
            }
        }

        //check final arrays
        $final_emp = array();
        $emp_attendance = array_unique($employee_attendance);
        $discrep = array_unique($discrepancies);

        foreach ($emp_attendance as $del_val) {
            if (!in_array($del_val, $discrep)) {
                array_push($final_emp, $del_val);
            }
        }

        $awardees = EmployeeInformation::select(DB::raw('RTRIM(Wname) as Wname'), 'Division', DB::raw("REPLACE(RTRIM(hobby), CHAR(160), '') as acct_code"))
            ->whereIn('EmpID', $final_emp)
            ->orderBy('Wname')
            ->get();

        $pdf = Pdf::loadView('Awards.print_best_in_attendance', ['awardees' => $awardees, 'other_info' => $others, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream("Best_In_Attendance_Quarter_" . $quarter . "_" . $brcode . ".pdf"); // ->download

    }

    public function getServiceYearAwardees($year, $UserID)
    {
        set_time_limit(0);

        $date = date('Y-m-d', strtotime(($year) . '-12-31'));

        $signatories = (object) [
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
        ];

        $all_awardees = array();

        $branches = BranchLibrary::select('BrLoc')
            ->orderBy('brloc')
            ->get();

        foreach ($branches as $branch) {

            $awardees = EmployeeInformation::select(
                DB::raw("CONCAT(RTRIM(Lname), ',', RTRIM(Fname), ' ', LEFT(Mname, 1), '.') as Wname"),
                DB::raw('RTRIM(Positn) as Positn'),
                DB::raw('CAST(dHired as date) as hireDate'),
            )
                ->where('eRem', '=', 'Active')
                ->where('Division', '=', trim($branch['BrLoc']))
                ->where('EmpID', '<', 4000)
                ->orderBy('Wname')
                ->get();

            $branch_awardees = array();

            foreach ($awardees as $employee) {
                $base_date = new DateTime($date);
                $date_hired = new DateTime(str_replace([':AM', ':PM'], '', $employee->hireDate));

                $interval = $date_hired->diff($base_date);

                $employee->yrs_in_service = $interval->y . ($interval->y == 1 ? " year" : " year(s)");

                $yrs_in_service = (int) $interval->y % 5;

                if ((int) $yrs_in_service == 0 && (int) $interval->y > 0) {
                    array_push($branch_awardees, $employee);
                }
            }

            if (count($branch_awardees) > 0) {
                array_push($all_awardees, ['division' => $branch->BrLoc, 'awardees' => $branch_awardees]);
            }
        }

        $pdf = Pdf::loadView('Awards.print_service_year_awardees', ['awardees' => $all_awardees, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream("Service_year_awardees.pdf"); // ->download
    }

    public function getBirthdayCelebrants($month, $UserID)
    {
        set_time_limit(0);

        $signatories = (object) [
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
        ];

        $all_celebrants = array();

        $branches = BranchLibrary::select('BrLoc')
            ->orderBy('brloc')
            ->get();

        foreach ($branches as $branch) {
            $celebrants = EmployeeInformation::select(
                DB::raw("CONCAT(RTRIM(Lname), ',', RTRIM(Fname), ' ', LEFT(Mname, 1), '.') as Wname"),
                'Positn',
                'dob',
            )
                ->where('eRem', '=', 'Active')
                ->whereMonth('dob', $month)
                ->where('Division', '=', $branch['BrLoc'])
                ->orderBy('Wname')
                ->get();

            if (count($celebrants) > 0) {
                array_push($all_celebrants, ['division' => $branch->BrLoc, 'celebrants' => $celebrants]);
            }
        }

        $pdf = Pdf::loadView('Awards.print_birthday_celebrant', ['celebrants' => $all_celebrants, 'month' => date('F', strtotime('01-' . $month . '-2000')),  'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream("birthday_celebrants_for_" . date('F', strtotime('01-' . $month . '-2000')) . ".pdf");
    }
}
