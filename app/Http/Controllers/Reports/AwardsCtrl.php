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
    public function extractBestInAttendance(string | int $quarter, string | int $year, string | int $brcode, string | int $UserID)
    {
        set_time_limit(0);

        $signatories = (object) [
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
            'checked'  => app(EmployeeLookupService::class)->getEmployeeDetails(350),
            'noted'    => app(EmployeeLookupService::class)->getEmployeeDetails(413),
            'approved' => app(EmployeeLookupService::class)->getEmployeeDetails(5),
        ];

        $branch = app(LibraryReferenceService::class)->getBranch($brcode);
        $date_periods = app(DateRangeService::class)->quarterRange($year, $quarter);

        $others = (object) [
            'date_period' => $date_periods,
            'quarter'     => $quarter,
            'branch'       => $branch->BrLoc,
        ];

        $Employees = EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(Wname) as Wname'),
            'Division',
            'PayFreq',
            'LevelID',
            'TimeID'
        )
            ->where('LevelID', '>=', 3)
            ->where('Division', '=', $branch->BrLoc)
            ->where('eRem', '=', 'Active')
            ->whereNotIn('EmpID', function ($query) {
                $query->select('EmpID')
                    ->from('tbl_ExcludedAttendance')
                    ->whereNotNull('EmpID');
            })
            ->where('EmpID', '<', 4000)
            ->orderBy('Wname')
            ->get();

        $final_emp = [];

        foreach ($Employees as $ee) {

            // Exclude employees with disqualifying leave overlapping the quarter.
            $with_leave = LeaveHist::where('EmpID', $ee->EmpID)
                ->where('FinalStatus', 1)
                ->whereIn('LeaveType', ['SL', 'EL', 'ML', 'PL', 'BL'])
                ->where('StartDate', '<=', $date_periods->end_period)
                ->where('EndDate', '>=', $date_periods->start_period)
                ->exists();

            if ($with_leave) {
                continue;
            }

            // No aggregation is necessary: validate each DTR record separately.
            $dtr = DTRFinal::select(
                'empid',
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
                'timeid'
            )
                ->where('empid', $ee->EmpID)
                ->whereBetween('trdate', [
                    $date_periods->start_period,
                    $date_periods->end_period
                ])
                ->orderBy('trdate')
                ->get();

            // Preserve the existing behavior for employees without DTR records:
            // they are not automatically qualified.
            if ($dtr->isEmpty()) {
                continue;
            }

            $employeeEligible = true;

            foreach ($dtr as $records) {

                $trdate = date('Y-m-d', strtotime($records->trdate));

                // WFH disqualifies the employee under the existing business rule.
                if ((float) $records->wfh != 0) {
                    $employeeEligible = false;
                    break;
                }

                // Count actual populated punches without filtering out "0".
                $logs = [
                    $records->in1,
                    $records->in2,
                    $records->out1,
                    $records->out2,
                ];

                $filtered_logs = array_filter($logs, function ($value) {
                    return $value !== null
                        && trim((string) $value) !== '';
                });

                // Resolve the schedule used for this DTR.
                $time_schedule = TimeSchedLibrary::where(
                    'timeid',
                    $records->timeid
                )->first();

                if (!$time_schedule) {
                    $time_schedule = TimeSchedLibrary::where(
                        'timeid',
                        $ee->TimeID
                    )->first();
                }

                // Determine whether the date is a scheduled rest day.
                $today = (int) date('w', strtotime($trdate));
                $isRestDay = false;

                if ($time_schedule) {
                    $scheduleDays = [
                        0 => [
                            $time_schedule->timeinsun1,
                            $time_schedule->timeoutsun1
                        ],
                        1 => [
                            $time_schedule->timein1,
                            $time_schedule->timeout1
                        ],
                        2 => [
                            $time_schedule->timeintue1,
                            $time_schedule->timeouttue1
                        ],
                        3 => [
                            $time_schedule->timeinwed1,
                            $time_schedule->timeoutwed1
                        ],
                        4 => [
                            $time_schedule->timeinthu1,
                            $time_schedule->timeoutthu1
                        ],
                        5 => [
                            $time_schedule->timeinfri1,
                            $time_schedule->timeoutfri1
                        ],
                        6 => [
                            $time_schedule->timeinsat1,
                            $time_schedule->timeoutsat1
                        ],
                    ];

                    [$timeIn, $timeOut] = $scheduleDays[$today];

                    $isRestDay =
                        ($timeIn === null || trim((string) $timeIn) === '')
                        && ($timeOut === null || trim((string) $timeOut) === '');
                }

                $late   = (float) $records->late;
                $absent = (float) $records->absent;
                $sus    = (float) $records->sus;
                $ut     = (float) $records->ut;
                $vl     = (float) $records->vl;
                $ob     = (float) $records->ob;

                $hasAttendanceDiscrepancy =
                    $late > 0
                    || $absent > 0
                    || $sus > 0
                    || $ut > 0;

                if ($hasAttendanceDiscrepancy) {

                    // Late arrival: an approved consideration resolves this issue.
                    if ($late > 0) {
                        $hasLateConsideration =
                            LateArrivalConsiderationHist::where(
                                'EmpId',
                                $ee->EmpID
                            )
                            ->whereDate('trdate', $trdate)
                            ->where('FinalStatus', 1)
                            ->exists();

                        if (!$hasLateConsideration) {
                            $employeeEligible = false;
                            break;
                        }
                    }

                    // Undertime: an applicable early dismissal resolves this issue.
                    if ($ut > 0) {
                        $hasEarlyDismissal = EarlyDismissal::where(
                            'branch',
                            trim($ee->Division)
                        )
                            ->whereDate('dateDismiss', $trdate)
                            ->where('status', '!=', 2)
                            ->exists();

                        if (!$hasEarlyDismissal) {
                            $employeeEligible = false;
                            break;
                        }
                    }

                    // Absence: validate against the appropriate adjustment table.
                    if ($absent > 0) {
                        $table_name = $ee->PayFreq == 'Monthly'
                            ? 'tAdjustment'
                            : 'tSMAdj';

                        $hasAdjustment = DB::table($table_name)
                            ->where('EmpId', $ee->EmpID)
                            ->whereRaw('LEFT(Remarks, 10) = ?', [$trdate])
                            ->exists();

                        if (!$hasAdjustment) {
                            $employeeEligible = false;
                            break;
                        }
                    }

                    // No exception/approval check for SUS existed in the original
                    // code, so preserve its disqualifying behavior.
                    if ($sus > 0) {
                        $employeeEligible = false;
                        break;
                    }

                    // All detected attendance discrepancies for this day
                    // have been resolved. Continue to the next DTR record.
                    continue;
                }

                // Incomplete-punch validation for Level 4+ employees.
                if (
                    $ee->LevelID >= 4
                    && count($filtered_logs) < 4
                    && count($filtered_logs) > 0
                    && $vl == 0
                    && $ob == 0
                    && !$isRestDay
                ) {
                    $hasObLunch = DB::table('tLBT_ObLunch')
                        ->where('EmpID', $ee->EmpID)
                        ->whereDate('OBDate', $trdate)
                        ->whereRaw('CAST(DateFiled as date) <= CAST(OBDate as date)')
                        ->where('FinalStatus', 1)
                        ->where('Cancelled', 0)
                        ->exists();

                    $hasWorkSuspension = DB::table('lbWorkSuspended')
                        ->where('branch', $ee->Division)
                        ->where('status', 0)
                        ->whereDate('dateSuspend', $trdate)
                        ->exists();

                    if (!$hasObLunch && !$hasWorkSuspension) {
                        $employeeEligible = false;
                        break;
                    }
                }

                // Late-filed vacation leave validation.
                if ($vl >= 0.5) {
                    $hasLateFiledLeave = DB::connection('sqlsrv')
                        ->table('tLvMgt')
                        ->where('EmpID', $ee->EmpID)
                        ->where('LvType', 'VACATION LEAVE')
                        ->whereRaw(
                            '? BETWEEN CAST(dFrom AS DATE) AND CAST(dTo AS DATE)',
                            [$trdate]
                        )
                        ->whereRaw(
                            'DATEDIFF(DAY, CAST(FileDate AS DATE), CAST(dFrom AS DATE)) < ?',
                            [3]
                        )
                        ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
                        ->exists();

                    if ($hasLateFiledLeave) {
                        $employeeEligible = false;
                        break;
                    }
                }
            }

            // Add each employee once, only after every DTR record passes.
            if ($employeeEligible) {
                $final_emp[] = $ee->EmpID;
            }
        }

        // Generate the awardee list.
        $awardees = EmployeeInformation::select(
            DB::raw('RTRIM(Wname) as Wname'),
            'Division',
            DB::raw("REPLACE(RTRIM(hobby), CHAR(160), '') as acct_code")
        )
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
