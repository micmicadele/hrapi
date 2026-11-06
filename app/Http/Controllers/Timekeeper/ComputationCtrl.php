<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\DateRangeService;
use App\Services\Common\DateDifferenceService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingApplicationLookupService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingCreditService;
use App\Services\Common\TimekeepingLogPreparationService;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingNightDiffService;
use App\Services\Common\TimekeepingOvertimeService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Services\Common\TimekeepingRecordLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\NonReportingEmployees;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Libraries\EarlyDismissal;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\TKRemarks;
use App\Services\Common\TimeScheduleService;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ComputationCtrl extends Controller
{
    public function resetValue(&$value, $condition)
    {
        if ($condition) {
            $value = 0;
        } elseif ($value == 0.5 && $condition) {
            $value = 0;
        }
    }

    public function getUnExtractedEmployees(object $data)
    {
        $missing = array();

        $employees = TDTRBranch::select('tDtrBranch.empid', 'tEmployee.Wname')
            ->leftJoin('tEmployee', 'tDtrBranch.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.PayFreq', '=', $data->PayFreq)
            ->where('tEmployee.Division', '=', $data->Division)
            ->where('tEmployee.EmpID', '<', 4000)
            ->where(function ($query) use ($data) {
                $query->where('tEmployee.separatedate', '=', null)
                    ->orWhereDate('tEmployee.separatedate', '>', $data->start_period);
            })
            ->whereNotNull('tDtrBranch.pmonth')
            ->distinct('tDtrBranch.empid')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        foreach ($employees as $value) {
            $is_extracted = TDTRBranch::select('empid')
                ->whereBetween('trdate', [$data->start_period, $data->end_period])
                ->where('empid', '=', $value['empid'])
                ->where('modified', '=', 0)
                ->get();

            if (count($is_extracted) > 0) {
                $dt = [
                    'EmpID' => $value['empid'],
                    'Wname' => $value['Wname'],
                ];

                array_push($missing, $dt);
            }
        }

        return $missing;
    }

    public function checkUnextracted(Request $request)
    {
        set_time_limit(0);

        $date_periods = app(DateRangeService::class)->monthRange((int) $request->year, (int) $request->month);

        $params = (object) [
            'start_period' => $date_periods->start_period,
            'end_period' => $date_periods->end_period,
            'Division' => $request->division,
            'PayFreq' => $request->PayFreq,
        ];

        $is_not_extracted = $this->getUnExtractedEmployees($params);

        $message = count($is_not_extracted) > 0 ? 'Some employees has not been extracted yet.' : 'All Employees are Extracted';

        return response()->json(['message' => $message, 'employees' => $is_not_extracted]);
    }

    public function finalizeData(Request $request)
    {
        set_time_limit(0);

        $date_periods = app(DateRangeService::class)->monthRange((int) $request->year, (int) $request->month);

        $is_finalized = DTRFinal::select('DtrFinal.empid')
            ->leftJoin('tEmployee', 'DtrFinal.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.Division', '=', trim($request->division))
            ->where('tEmployee.PayFreq', '=', trim($request->PayFreq))
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->first();

        $temp_is_finalized = TempDTRFinal::select('tempDtrFinal.empid')
            ->leftJoin('tEmployee', 'tempDtrFinal.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.Division', '=', trim($request->division))
            ->where('tEmployee.PayFreq', '=', trim($request->PayFreq))
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->first();

        $is_completely_finalized = TDTRBranch::select('tDtrBranch.*')
            ->leftJoin('tEmployee', 'tDtrBranch.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.Division', '=', trim($request->division))
            ->where('tEmployee.PayFreq', '=', trim($request->PayFreq))
            ->whereBetween('tDtrBranch.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', '=', 0)
            ->first();

        if (!empty($is_finalized) || (!empty($temp_is_finalized) && empty($is_completely_finalized))) {
            return response()->json(['message' => 'Division is already finalized for this pay period.']);
        }

        //if not yet finalized then continue
        $data = TDTRBranch::select('tDtrBranch.*', DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname)) as name"))
            ->leftJoin('tEmployee', 'tDtrBranch.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.Division', '=', trim($request->division))
            ->where('tEmployee.PayFreq', '=', trim($request->PayFreq))
            ->whereBetween('tDtrBranch.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', '=', 0)
            ->whereNotNull('tDtrBranch.pmonth')
            ->orderBy('tDtrBranch.empid', 'asc')
            ->orderBy('tDtrBranch.trdate', 'asc')
            ->get();

        $employees_finalized = [];

        if (count($data) > 0) {
            $recordLookup = app(TimekeepingRecordLookupService::class);

            try {
                DB::beginTransaction();
                foreach ($data as $value) {

                    $curr_row = TDTRBranch::find($value['uniqueid']);

                    $dtr = (array) [
                        "empid" => (int) $value['empid'],
                        "in1" => $value['in1'],
                        "out1" => $value['out1'],
                        "in2" => $value['in2'],
                        "out2" => $value['out2'],
                        "trdate" => $value['trdate'],
                        "late" => (float) ($value['late']),
                        "ut" => (float) ($value['ut']),
                        "otcode" => (int) $value['ot'] > 0 ? $value['otcode'] : 0,
                        "ot" => (float) ($value['ot']),
                        "nd" => (float) ($value['nd']),
                        "absent" => (float) ($value['absent']),
                        "sl" => (float) ($value['sl']),
                        "el" => (float) ($value['el']),
                        "vl" => (float) ($value['vl']),
                        "bl" => (float) ($value['bl']),
                        "pl" => (float) ($value['pl']),
                        "ml" => (float) ($value['ml']),
                        "mcl" => (float) ($value['mcl']),
                        "sus" => (float) ($value['sus']),
                        "ob" => (float) ($value['ob']),
                        "wfh" => (float) ($value['wfh']),
                        "wsus" => (int) ($value['wsus']),
                        "timeid" => (float) $value['timeid'],
                        "hol" => (float) $value['hol'],
                        "pmonth" => $value['pmonth'],
                        "pyear" => $value['pyear'],
                        "Remarks" => trim($recordLookup->getTKRemarks($value['empid'], $value['trdate'])?->remarks ?? $value['Remarks']),
                    ];

                    $check_if_existing = TempDTRFinal::select('empid')
                        ->where('empid', '=', $value['empid'])
                        ->whereDate('trdate', '=', $value['trdate'])
                        ->orderBy('trdate')
                        ->first();

                    $susQuery =  EmployeeSuspensions::where('empid', '=', $value['empid'])
                        ->whereDate('dFrom', '=', $value['trdate']);

                    $suspension_details = (clone $susQuery)->first();

                    if (!empty($suspension_details)) {
                        if ((int) $value['sus'] > 0) {
                            (clone $susQuery)->update(['done' => 1]);
                        } else {
                            Notification::create([
                                'EmpID' => 1521,
                                'transaction_id' => $suspension_details->uid,
                                'transaction_type' => '24',
                                'remarks' => 'Unrendered Suspension!',
                                'status' => 0,
                            ]);
                        }
                    }

                    if (empty($check_if_existing)) {
                        TempDTRFinal::create($dtr);

                        if (!array_search($value['empid'], array_column($employees_finalized, 'empid'))) {
                            $employees_finalized[] = ['empid' => $value['empid'], 'name' => $value['name']];
                        }
                    }

                    $curr_row->update(['posted' => 1]);
                }

                EarlyDismissal::where('branch', '=', trim($request->division))
                    ->whereBetween(DB::raw('CAST(dateDismiss as date)'), [$date_periods->start_period, $date_periods->end_period])
                    ->where('status', '!=', 2)
                    ->where(DB::raw('COALESCE(posted,0)'), '=', 0)
                    ->update(['posted' => 1, 'status' => 1]);

                $history_data = (object) [
                    'program_name' => 'PeopleHub Time Keeper',
                    'action_type' => 'Finalize DTR of ' . $request?->division,
                    'UserID' => $request?->UserID,
                    'employee' => null,
                ];

                app(TransactionHistoryService::class)->record($history_data);

                //commit data
                DB::commit();
                return response()->json(['message' => 'The DTR for ' . trim($request->division) . ' has been Finalized', 'employees' => $employees_finalized]);
            } catch (Exception $e) {
                DB::rollback();
                return response()->json($e, 400);
            }
        } else {
            return response()->json(['message' => "No existing DTR data for this branch."], 400);
        }
    }

    public function processDTR(string $employee_id, $month_or_date_periods, $year = null, $UserID = null)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $applicationLookup = app(TimekeepingApplicationLookupService::class);
        $attendanceCalendar = app(AttendanceCalendarService::class);
        $renderedLogService = app(TimekeepingRenderedLogService::class);
        $isDateRangeRequest = is_object($month_or_date_periods)
            && isset($month_or_date_periods->start_period, $month_or_date_periods->end_period);
        $date_periods = $isDateRangeRequest
            ? $month_or_date_periods
            : app(DateRangeService::class)->monthRange((int) $year, (int) $month_or_date_periods);

        // check if there is finalized data
        $is_finalized = $this->getFinalizedDTR($employee_id, $date_periods);

        if (!empty($is_finalized) && count($is_finalized->getData()?->rows) > 0) {
            return $isDateRangeRequest ? $is_finalized->getData() : response()->json($is_finalized->getData());
        }

        //continue
        $start_period = new DateTime($date_periods->start_period);
        $end_period = new DateTime($date_periods->end_period);

        //loopable date range
        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        $current_date = new DateTime();

        ////commented momentarily the date period because it does not work for me
        $final_array = array();

        if (!$isDateRangeRequest) {
            $history_data = (object) [
                'program_name' => 'PeopleHub Time Keeper',
                'action_type' => 'Attempt Extraction of Employee #' . $employee_id,
                'UserID' => $UserID,
                'employee' => $employee_id,
            ];

            app(TransactionHistoryService::class)->record($history_data);
        }

        try {

            $employee_details = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($employee_id);
            $attendanceContext = app(TimekeepingAttendanceContextService::class);
            $recordLookup = app(TimekeepingRecordLookupService::class);

            if (empty($employee_details)) {
                if ($isDateRangeRequest) {
                    return (object) ['rows' => [], 'is_finalized' => 0];
                }

                return response()->json(['message' => 'Employee not found.'], 404);
            }

            //check logs if next day out then fix
            $is_sorted = app(TimekeepingLogPreparationService::class)->sortLogs($employee_id, $date_periods);
            $is_arranged = app(TimekeepingLogPreparationService::class)->arrangeLogs($employee_id, $date_periods);

            if (!$is_arranged || !$is_sorted) {
                return response()->json(['message' => 'Something is wrong with his/her logs, please try again.'], 400);
            }

            //get total credits remaining
            $total_emergency_leave = (float) $recordLookup->getTotalEL($employee_id, $start_period->format('Y-m-d'), $employee_details->Division);
            $total_vacation_leave = (float) $employee_details->VL;
            $total_sick_leave = (float) $employee_details->SL;

            $placeholder_for_total_VL = $total_vacation_leave;
            $placeholder_for_total_SL = $total_sick_leave;

            //to monitor max BL
            $used_bereavement_leave = 0;

            $date_hired = $employee_details->dHired;

            $real_division = $employee_details->Division;

            foreach ($days as $key => $value) {

                $tr_date = $value->format('Y-m-d');

                //check if temporary branch assignment
                $tempo = TemporaryBranchAssignment::where('EmpID', $employee_id)
                    ->where(function ($query) use ($tr_date) {
                        $query->whereNull('To')
                            ->orWhere('To', '>=', $tr_date);
                    })
                    ->first();

                if (!empty($tempo)) {
                    $employee_details->Division = $tempo->Division;
                } else {
                    $employee_details->Division = $real_division;
                }

                //change rest day update log
                $filed_crd = $recordLookup->getChangeRestDay($tr_date, $employee_details->EmpID);

                //update if approved
                if (!empty($filed_crd)) {
                    $recordLookup->changeTimeIdFromCRD($tr_date, $employee_id, $filed_crd);
                    $employee_details->TimeID = $filed_crd->TimeId2;
                }

                $work_suspension = $attendanceCalendar->getWorkSuspension($tr_date, $employee_details->Division);

                //dtr info
                $rendered_logs = $renderedLogService->getRenderedLogs($tr_date, $employee_details);
                $required_logs = $attendanceContext->getRequiredLogs($tr_date, $employee_details, $rendered_logs['dtr_info'], $work_suspension);

                if (!empty($filed_crd)) {
                    if (!str_contains($rendered_logs['dtr_info']->Remarks, 'Change Rest Day')) {
                        $rendered_logs['dtr_info']->Remarks = $rendered_logs['dtr_info']->Remarks ? (' | Change Rest Day: to ' . $filed_crd->TimeId2) : ('Change Rest Day: to ' . $filed_crd->TimeId2);
                    }
                }

                $isConsidered = $recordLookup->hasApprovedLateConsideration($employee_details->EmpID, $rendered_logs['dtr_info']->trdate);

                if ($isConsidered) {
                    $rendered_logs['dtr_info']->Remarks = $rendered_logs['dtr_info']->Remarks
                        ? ($rendered_logs['dtr_info']->Remarks . ' | With Approved Late Arrival Consideration')
                        : 'With Approved Late Arrival Consideration';
                } else {

                    $target = 'With Approved Late Arrival Consideration';

                    $rendered_logs['dtr_info']->Remarks = str_replace([
                        ' | ' . $target,
                        $target . ' | ',
                        $target
                    ], '', $rendered_logs['dtr_info']->Remarks);
                }

                // check if pre-hire
                $isPreHire = (new DateTime($date_hired))->format('Y-m-d') > $tr_date;

                $isFlexi = $required_logs['schedule']->isFlexi;

                $isNextDayLogOut = $required_logs['schedule']->NextDayLogOut;

                // case: 1587- ANDRES, JONELLE GONZALES jan 27th 2025
                // not just check schedule if next dayout, also check if rendered logs is nextday out
                $nextday_rendered_out = $required_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['max']->format('Y-m-d') != $tr_date;

                //filings, holidays, dismissals, adjustments etc
                $early_dismissal = $attendanceContext->getDismissal($tr_date, $employee_details->Division);
                $holidayDetails = $attendanceCalendar->getHoliday($tr_date, $employee_details->Division);
                $holiday = (array) ['details' => $holidayDetails, 'is_holiday' => !empty($holidayDetails)];

                $filed_time_adjustment = $recordLookup->getApprovedTimeAdjustment($employee_details->EmpID, $tr_date);
                $filed_ot = $applicationLookup->getOvertime($tr_date, $employee_details->EmpID, $nextday_rendered_out, $rendered_logs);

                $filed_ot_desc_nd = $applicationLookup->getOvertimeForNightDiff($tr_date, $employee_details->EmpID, $isNextDayLogOut, $rendered_logs);

                $filed_wfh = $applicationLookup->getWFH($employee_details->EmpID, $tr_date);
                $filed_ob = $attendanceContext->getBusinessTrip($employee_details->EmpID, $tr_date, $employee_details->LevelID);
                $filed_business_lunch = $applicationLookup->getBusinessLunch($tr_date, $employee_details->EmpID);
                $rendered_suspension = $applicationLookup->getSuspension($employee_details->EmpID, $tr_date);

                $year = app(DateDifferenceService::class)->between($date_hired, $tr_date);

                if ((int) $year->y == 0) {
                    $total_vacation_leave = 0;
                    $total_sick_leave = 0;
                } elseif ((int) $year->y >= 1) {
                    $total_vacation_leave = $placeholder_for_total_VL;
                    $total_sick_leave = $placeholder_for_total_SL;
                }

                $ee_leave = (object) [
                    'sl' => $total_sick_leave,
                    'vl' => $total_vacation_leave,
                    'el' => $total_emergency_leave,
                ];

                // cancel out work sus when in ot
                // $work_suspension = ($overtime > 0 || $rendered_logs['no_of_logs'] > 0) ? null : $work_suspension;

                //OBT SL VL EL
                // Computed here (moved up from below the OT call) so the
                // refactored OT engine can be given a plain hasLeaveCredits
                // bool instead of re-running these same three DB queries
                // itself. Legacy keeps its own copies of this block.
                $obt = app(TimekeepingCreditService::class)->computeBusinessTrip($employee_details, $filed_ob, $rendered_logs, $tr_date);
                $sick_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'SICK'), $total_sick_leave, $obt, $filed_ot);

                $vacation_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'VACATION'), $total_vacation_leave, $obt, $filed_ot);
                $emergency_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'EMERGENCY'), $total_vacation_leave, $obt, $filed_ot);

                // TODO(HR): mirrors legacy's own leave_credits rule exactly,
                // including emergency leave being checked against the EL
                // balance while its usage is computed against the VL
                // balance a few lines up — confirm this is intentional.
                $hasLeaveCredits = !(
                    ($emergency_leave > 0 && $ee_leave->el > 5)
                    || ($sick_leave > 0 && $ee_leave->sl <= 0)
                    || ($vacation_leave > 0 && $ee_leave->vl <= 0)
                );

                //computations
                // Work suspensions cause getRequiredLogs to blank the schedule (no_of_logs = 0),
                // which makes the OT/ND engine treat a regular working day as a rest day.
                // Fetch the real schedule (without the suspension override) for OT and ND only —
                // lates/undertimes/absent still use the blanked $required_logs as intended.
                $required_logs_for_ot = (!empty($work_suspension) && !empty($filed_ot))
                    ? $attendanceContext->getRequiredLogs($tr_date, $employee_details, $rendered_logs['dtr_info'], null)
                    : $required_logs;

                $overtime = $this->resolveOverTime($tr_date, $required_logs_for_ot, $rendered_logs, $filed_ob, $holiday['is_holiday'], $filed_ot, $filed_wfh, $employee_details, $ee_leave, $hasLeaveCredits);

                $overtime_code = ($overtime > 0) ? app(TimekeepingCreditService::class)->getOTCodes($required_logs, $holiday, $work_suspension) : 0;

                $late = $this->computeLates($employee_details, $holiday, $rendered_logs, $required_logs, $filed_ob);
                $undertime = $this->computeUnderTime($employee_details, $required_logs, $holiday, $rendered_logs, $filed_wfh, $filed_time_adjustment, $filed_business_lunch, $filed_ot, $filed_ob);

                $flexi_time = $this->computeFlexiTime($required_logs, $rendered_logs, $filed_ob, $isFlexi, $holiday['is_holiday']);

                $night_differential = $this->resolveNightDiff($tr_date, $employee_details, $rendered_logs, $required_logs_for_ot, $filed_ob, $filed_ot_desc_nd, $holiday['is_holiday'], $isFlexi);

                $total_hours_rendered = $this->getTotalHours($rendered_logs['min_and_max_logs']);

                //PML and BL and Magna carta
                $pm_ternity_leave = count($recordLookup->getLeave($employee_id, $tr_date, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'ATERNITY'))) > 0 ? 1 : 0;
                $bereavement_leave = count($recordLookup->getLeave($employee_id, $tr_date, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'BEREAVEMENT'))) > 0 ? 1 : 0;
                $magna_carta_leave = count($recordLookup->getLeave($employee_id, $tr_date, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'MAGNA CARTA'))) > 0 ? 1 : 0;

                //BL and SUS
                $business_lunch = is_null($filed_business_lunch) ? 0 : 1;
                $suspension = count($rendered_suspension) > 0 ? 1 : 0;

                //GET WFH
                $work_from_home = app(TimekeepingCreditService::class)->computeWFH($filed_wfh, $required_logs, $employee_details);

                //absent
                $absent = $this->computeAbsent($tr_date, $employee_details, $required_logs, $rendered_logs, $filed_time_adjustment, $rendered_suspension, $isFlexi, $holiday['is_holiday'], $filed_ob, $filed_ot);

                if (trim($employee_details->eStatus) === 'Probationary') {
                    $bereavement_leave = 0;
                }

                //if with profiled el exemption
                $leaveIsExempted = $recordLookup->isEmergencyLeaveExempted($employee_details->Division, $tr_date);

                if ($leaveIsExempted) {
                    if ($emergency_leave >= 0.5 && $vacation_leave <= 0) {
                        $vacation_leave = $emergency_leave;
                        $emergency_leave = 0;
                    }
                }

                $noVL = 0;
                $noEL = 0;
                $noSL = 0;

                if ($emergency_leave >= 0.5) {
                    $total_emergency_leave += 1;
                }

                // reset sl and vl if less than .5 (not usable)
                if ($total_sick_leave < 0.5) {
                    $total_sick_leave = 0;
                }

                if ($total_vacation_leave < 0.5) {
                    $total_vacation_leave = 0;
                }

                //policy (if total number of filing or days whichever comes first is > or = to 5 tag as AWOP)
                if ($bereavement_leave >= 0.5) {
                    $used_bereavement_leave += 1;
                }

                if ($used_bereavement_leave > 3) {
                    $bereavement_leave = 0;
                }

                //indicate no credits
                if ($emergency_leave > 0 && $total_vacation_leave <= 0 && $total_emergency_leave > 5 && $rendered_logs['no_of_logs'] == 0) {
                    $noEL = 1;
                }

                if ($emergency_leave > 0 && $total_vacation_leave <= 0 && $rendered_logs['no_of_logs'] == 0) {
                    $noEL = 1;
                }

                if ($total_emergency_leave >= 6 && $emergency_leave > 0 && $rendered_logs['no_of_logs'] == 0) {
                    $noEL = 1;
                }

                if ($emergency_leave == 0.5 && ($total_emergency_leave < 5 || $total_vacation_leave >= 0.5)) {
                    $emergency_leave = 0.5;
                }

                if ($total_emergency_leave > 5) {
                    $absent += $emergency_leave;
                    if ($absent > 1) $absent = 1;
                }

                if ($emergency_leave > 0 && ($total_emergency_leave > 5 || $total_vacation_leave <= 0)) {
                    $noEL = 1;
                    $emergency_leave = 0;
                }

                // SL
                if ($sick_leave > 0 && $total_sick_leave <= 0 && !($total_hours_rendered >= 8)) {
                    $noSL = 1;
                }

                if ($total_sick_leave < 0.5) {
                    if ($obt > 0 && $sick_leave > 0) {
                        $absent = $sick_leave;
                        if (!$noSL)
                            $obt -= $sick_leave;
                        $sick_leave = 0;
                    } else {
                        $sick_leave = 0;
                    }
                } elseif ($total_sick_leave < 1 && $sick_leave > 0) {
                    $sick_leave = 0.5;
                }

                // VL
                if ($vacation_leave >= 0.5 && $total_vacation_leave <= 0 && !$holiday['is_holiday']) {

                    $parameter = $employee_details->Division == 'Eternal Gardens - Head Office' ? 7 : 6;

                    if ($rendered_logs['no_of_logs'] == $required_logs['no_of_logs'] && $total_hours_rendered >= $parameter) {
                        $noVL = 0;
                        $absent = 0;
                    } else {

                        $noVL = 1;
                        // pass the value to absent and minus it to wfh -kerbs
                        // basically, kapag nag vl sila tas walang credit
                        // dapat may absent and bawas yung wfh kung meron man.
                        $absent = $vacation_leave;
                        $work_from_home -= $vacation_leave;
                    }
                }

                if ($total_vacation_leave <= 0 || $emergency_leave >= 0.5) {
                    $vacation_leave = 0;
                } elseif ($total_vacation_leave == 0.5 && $vacation_leave >= 0.5) {
                    $vacation_leave = 0.5;
                }

                //if not holiday then deduct total sl and vl
                if (!$holiday['is_holiday']) {
                    $total_sick_leave -= $sick_leave;
                    $total_vacation_leave -= $vacation_leave + $emergency_leave;

                    // possible kase pumasok si ee kahit naka leave, dapat di ma-deduct ang leave kapag ganun -krbx
                    if ($rendered_logs['no_of_logs'] == 0) {
                        $placeholder_for_total_SL -= $sick_leave;
                        $placeholder_for_total_VL -= $vacation_leave + $emergency_leave;
                    }
                }

                if (!empty($early_dismissal)) {
                    if ($rendered_logs['no_of_logs'] === 0) {
                        if ((!$vacation_leave == 0 || !$sick_leave == 0 || !$emergency_leave == 0)) {
                            $absent = 0.5;
                        } elseif ($total_vacation_leave >= 0.5 || $total_sick_leave >= 0.5  || $total_emergency_leave < 5) {
                            if ($vacation_leave > 0.5 && $absent === 0.5) {
                                $vacation_leave -= $absent;
                                $absent = 0;
                            } elseif ($sick_leave > 0.5 && $absent === 0.5) {
                                $sick_leave -= $absent;
                                $absent = 0;
                            } elseif ($emergency_leave > 0.5 && $absent === 0.5) {
                                $emergency_leave -= $absent;
                                $absent = 0;
                            }
                        }
                    } else {
                        if ($undertime > 0 && ($total_hours_rendered >= floatval($early_dismissal->hoursRequired))) {
                            $undertime = 0;
                        }
                    }
                }

                // SL/VL/EL filed but credits exhausted: the leave filing explains
                // the morning absence, so convert late to AWOP instead of leaving
                // it as raw minutes. Only applies when late <= 120 (a half-day
                // absence) and absent isn't already set.
                if ($noSL == 1 && $late > 0 && $late <= 120 && $absent < 0.5) {
                    $absent = 0.5;
                    $late = 0;
                }

                /////Handling Lates
                if ($late > 120 && $undertime > 120) {
                    $absent = 1;
                    $late = 0;
                    $undertime = 0;
                } else {

                    if ($late > 120 && $absent <= 0.5) {
                        $absent += 0.5;
                        $late = 0;

                        if (!empty($filed_time_adjustment) && $filed_time_adjustment?->status == 3) {
                            $absent = 0;
                            $late = 120;
                        }
                    }

                    if ($undertime > 120 && $absent <= 0.5) {
                        $absent += 0.5;
                        $undertime = 0;
                    }

                    if ($undertime == 120 && $absent == 0.5 && $total_hours_rendered >= 6) {
                        $absent = 0;
                    }

                    $missedHours = $late + $undertime;
                    if ($absent == 0.5 && $missedHours >= 120) {
                        $absent = 0;
                    }

                    if (!$isPreHire && $absent >= 1 && $total_hours_rendered >= 3) {
                        $absent = 0.5;
                        $undertime = 0;
                    }
                }

                if (!empty($work_suspension) || $holiday['is_holiday']) {
                    $hired = new DateTime($date_hired);

                    if ($hired->format('Y-m-d') > $tr_date) {
                        $absent = 1;
                    } else {
                        $absent = 0;
                    }

                    // if work suspension, late and undertime is zero -krbs
                    $late = 0;
                    $undertime = 0;
                    $vacation_leave = 0;
                    $sick_leave = 0;
                    $emergency_leave = 0;
                    $pm_ternity_leave = 0;
                    $bereavement_leave = 0;
                    $magna_carta_leave = 0;
                    // dtr shows filed leaves even tho its holi -krbs
                    $noSL = 0;
                    $noVL = 0;
                    $noEL = 0;
                }

                //added chcker for no of logs
                if ($obt > 0) {
                    if ($rendered_logs['no_of_logs'] > 0 && $required_logs['no_of_logs']) {
                        $min_rendered = $rendered_logs['min_and_max_logs']['min'];
                        $max_rendered = $rendered_logs['min_and_max_logs']['max'];
                        $min_required = $required_logs['min_and_max_logs']['min'];
                        $max_required = $required_logs['min_and_max_logs']['max'];
                        $ob_start = new DateTime($filed_ob->dDepTime);
                        $ob_end = new DateTime($filed_ob->dArvTime);

                        // dapat icheck kung may late or undertime parin
                        if ($rendered_logs['no_of_logs'] > 0) {
                            if ($min_rendered < $min_required && $ob_start < $min_required) {
                                $late = 0;
                            }

                            if ($max_rendered > $max_required && $ob_end > $max_required) {
                                $undertime = 0;
                            }
                        }
                    }

                    if ($absent >= 0.5 && $obt >= 0.5) {
                        if (!$noSL && !$noVL && !$noEL) {
                            $absent = 0;
                        } else if ($total_hours_rendered <= 6 && $absent >= 1) {
                            $absent -= $obt;
                        }
                    }

                    if ($obt >= 1 && ($sick_leave >= 1 || $vacation_leave >= 1 || $emergency_leave >= 1)) {
                        $obt = 0;
                    } elseif (($obt >= 0.5 && ($sick_leave == 0.5 || $vacation_leave == 0.5 || $emergency_leave == 0.5))) {
                        if ($obt > 0.5) $obt -= 0.5;
                    }
                }

                if ($absent >= 0.5) {
                    // Reset variables if absent equals 1
                    if ($absent == 1 && $undertime == 120) {
                        $undertime = 120;
                        $late = 0;
                        $absent = 0;
                    } elseif ($absent == 1) {
                        $undertime = 0;
                        $late = 0;
                    }

                    // Handle different types of leave
                    $leave_types = [
                        'magna_carta_leave' => $magna_carta_leave,
                        'pm_ternity_leave' => $pm_ternity_leave,
                        'bereavement_leave' => $bereavement_leave,
                        'sick_leave' => $sick_leave,
                        'vacation_leave' => $vacation_leave,
                        'emergency_leave' => $emergency_leave,
                    ];

                    foreach ($leave_types as $leave_type => $leave) {
                        if ($$leave_type == $absent) {
                            $absent = 0;
                        } elseif ($$leave_type > 0) {
                            if ($$leave_type > $absent) {
                                $$leave_type = $absent;
                                $absent = 0;
                            } else {
                                $absent = $$leave_type;
                            }
                        }
                    }

                    // Handle WFH
                    // check if merong wfh and no vl -kerbs
                    if ($work_from_home > 0 && $noVL != 1) {
                        $late = 0;
                        $undertime = 0;
                        $absent = 0;
                    }
                }

                // Update absent based on flexiTime
                if ($flexi_time->isFlexi == 1 && $required_logs['schedule']->isFlexi == 1) {
                    if ($flexi_time->isAbsent == 1) {
                        // check if ee have credits for leave and filed leave
                        if (
                            ($total_vacation_leave <= 0 || $total_sick_leave <= 0 || $total_emergency_leave > 5) &&
                            $vacation_leave <= 0 &&
                            $sick_leave <= 0 &&
                            $emergency_leave <= 0 &&
                            empty($work_suspension)
                        ) {
                            $absent = 1;
                        }
                    } elseif ($flexi_time->requiredMins <= $flexi_time->renderedMins) {
                        $undertime = 0;
                        $absent = 0;
                    } elseif (
                        $flexi_time->requiredMins > $flexi_time->renderedMins &&
                        ($total_vacation_leave <= 0 || $total_sick_leave <= 0 || $total_emergency_leave > 5) &&
                        $vacation_leave <= 0 &&
                        $sick_leave <= 0 &&
                        $emergency_leave <= 0 &&
                        empty($work_suspension)
                    ) {

                        $requiredMins = $flexi_time->requiredMins;
                        $halfRequiredMins = $requiredMins - 120;
                        $renderedMins = $flexi_time->renderedMins;
                        $unrendered_mins = $requiredMins - $renderedMins;

                        if ($unrendered_mins >= $halfRequiredMins) {
                            $absent = 1;
                            $undertime = 0;
                        } elseif ($unrendered_mins >= 120) {
                            $undertime = 0;
                            $absent = 0.5;
                        } elseif ($unrendered_mins < 120) {
                            $absent = 0;
                        }
                    }

                    $late = 0;
                }

                // Handle leaves
                $lv_types = [
                    'sick_leave' => $sick_leave,
                    'vacation_leave' => $vacation_leave,
                    'emergency_leave' => $emergency_leave,
                ];
                //Jp's Changes , Made it so when the employee has any type of leave it will return absent as zero
                // added condition, if rendered logs or ob is existing si ee, tas may leave na .5. this is not a awop-kerbs
                if ($rendered_logs['no_of_logs'] > 0 || !empty($filed_ob)) {
                    foreach ($lv_types as $leave_type => $leave) {
                        if ($leave_type === 1 || $leave_type == 0.5) {
                            $absent = 0;
                            $undertime = 0;
                            $late = 0;
                        }

                        if ($leave_type == 0.5 && $absent == 0.5) {
                            $absent -= 0.5;
                        }
                    }

                    // means, nag leave ka pero wala kang credits
                    // dahil nag-zero na $emergency_leave, $sick_leave, $vacation_leave sa itaas
                    // dapat mag-check ng noSL noVL noEL as temporary value na nag leave si employee -krbs
                    if (($noVL == 1 || $noSL == 1 || $noEL == 1) && $absent >= 0.5) {
                        $late = 0;
                        $undertime = 0;
                    }
                }

                // Adjust absent value based on total logs
                if ($total_hours_rendered < 8 && $total_hours_rendered >= 6) {
                    if ($vacation_leave || $emergency_leave || $sick_leave) {
                        if ($undertime || $late) {

                            if ($undertime <= 120 && $late <= 120) {
                                $sick_leave = 0;
                                $vacation_leave = 0;
                                $emergency_leave = 0;
                            } else {
                                $undertime = 0;
                                $late = 0;
                            }
                        }
                    }
                } elseif ($total_hours_rendered >= 8) {
                    $suspension = 0;

                    if ($vacation_leave || $emergency_leave || $sick_leave) {
                        if ($undertime || $late) {
                            // feb 7 2026 - january dtr 1169 jan 2 el must reflect
                            // if ($undertime <= 120 && $late <= 120) {
                            //     $sick_leave = 0;
                            //     $vacation_leave = 0;
                            //     $emergency_leave = 0;
                            // } else {
                            $undertime = 0;
                            $late = 0;
                            // }
                        } else {
                            // not just check ob / ot but also check if total rendered is equal or more than 8 hours
                            if (!empty($filed_ob) || (count($filed_ot) == 0 && (float) $total_hours_rendered >= 8)) {
                                $sick_leave = 0;
                                $vacation_leave = 0;
                                $emergency_leave = 0;
                            }
                        }
                    }
                }

                //if there is leave and wfh or ob
                if (($vacation_leave || $emergency_leave || $sick_leave) && ($obt || $work_from_home)) {
                    $total_leave = $vacation_leave + $emergency_leave + $sick_leave;

                    // Subtract the total leave
                    $work_from_home -= $total_leave;
                    if ($rendered_logs['no_of_logs'] > 1 && $obt > 0.5) $obt -= $total_leave;
                }

                // Reset values for WFH
                // check if merong wfh and no vl -kerbs
                if ($work_from_home >= 0.5 && $noVL != 1) {
                    $late = 0;
                    $undertime = 0;
                    $absent = 0;
                }

                // Adjust absent based on suspension
                if ($suspension > 0) {
                    $reset_values = ['absent', 'vacation_leave', 'emergency_leave', 'sick_leave'];
                    foreach ($reset_values as $values) {
                        $$values = 0;
                    }
                }

                // Reset leave values if no required logs
                if ($required_logs['no_of_logs'] == 0) {
                    $leave_reset_values = ['sick_leave', 'vacation_leave', 'emergency_leave', 'pm_ternity_leave', 'magna_carta_leave'];
                    foreach ($leave_reset_values as $leave) {
                        $$leave = 0;
                    }
                }

                // Adjust absent value for filed OB lunch without logs for out
                if ($absent > 0 && $business_lunch > 0) {
                    if (is_null($rendered_logs['renderedLogs']['LOG3']) || is_null($rendered_logs['renderedLogs']['LOG4'])) {
                        $absent = 0.5;
                    }
                }

                if ($rendered_logs['no_of_logs'] == $required_logs['no_of_logs'] && $total_hours_rendered >= 8) {
                    $sick_leave = 0;
                    $vacation_leave = 0;
                    $emergency_leave = 0;
                }

                $slInfo = [];
                $vlInfo = [];
                $elInfo = [];

                // check pending leave
                $pending_el = $applicationLookup->getDtrPendingLeave($employee_id, $tr_date, 'EL');
                $pending_sl = $applicationLookup->getDtrPendingLeave($employee_id, $tr_date, 'SL');
                $pending_vl = $applicationLookup->getDtrPendingLeave($employee_id, $tr_date, 'VL');

                if (count($pending_el) <= 0 && count($pending_sl) <= 0 && count($pending_vl) <= 0) {
                    $slInfo = $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'SICK'); // Newly Added Jp
                    $elInfo = $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'EMERGENCY'); // Newly Added Jp
                    $vlInfo = $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'VACATION'); // Newly Added Jp
                } else {
                    if (count($pending_el) > 0) {
                        $noEL = 2;
                        $elInfo = $pending_el;
                    } elseif (count($pending_sl) > 0) {
                        $noSL = 2;
                        $slInfo = $pending_sl;
                    } elseif (count($pending_vl) > 0) {
                        $noVL = 2;
                        $vlInfo = $pending_vl;
                    }
                }

                // Rule Set: Managerial/Flexi schedule exceptions. LevelID 2
                // and any flexi-schedule employee: undertime is disregarded
                // once rendered hours hit 8, and logging in at 10:01 AM or
                // later forfeits the morning as a half-day absence, with
                // official working time starting at 1:00 PM. Checked last
                // (after the leave/OB adjustments above) so it reads their
                // final state for the day, and skipped entirely on a
                // suspension or holiday.
                if (
                    $attendanceContext->isManagerialOrFlexi($employee_details, $required_logs['schedule'])
                    && $required_logs['no_of_logs'] > 0
                    && empty($work_suspension)
                    && !$holiday['is_holiday']
                ) {
                    if ($total_hours_rendered >= 8) {
                        $undertime = 0;
                    }

                    $firstIn = $rendered_logs['min_and_max_logs']['min'];

                    if (
                        $firstIn instanceof DateTime
                        && $attendanceContext->isHalfDayLogin($firstIn)
                        && empty($filed_ob)
                        && $sick_leave < 0.5 && $vacation_leave < 0.5 && $emergency_leave < 0.5
                    ) {
                        $absent = max($absent, 0.5);
                        $late = $this->computeMinutes(
                            new DateTime($tr_date . ' ' . TimekeepingAttendanceContextService::HALF_DAY_AFTERNOON_START),
                            $firstIn,
                            1,
                        );
                    }
                }

                //boss ramos bawal awop
                if ($employee_details->EmpID == 59 || $employee_details->EmpID == 1113 || $employee_details->EmpID == 1264) {
                    $absent = 0;
                    $undertime = 0;
                    $late = 0;
                }

                //modified
                $modified = 1;

                if ($current_date <= $value) {
                    $modified = 0;
                }

                $pay_month_and_year = $value;

                $pay_month_and_year->modify('first day of next month');


                $isNonReporting = NonReportingEmployees::where('empid', $employee_details->EmpID)
                    ->whereRaw('? BETWEEN CAST(periodFrom as date) AND CAST(periodTo as date)', [$tr_date])
                    ->where('status', 1)
                    ->first();

                $nonReportingTypes = (array) [
                    0 =>  'No Contact Yet',
                    1 =>  'Contacted - No Response',
                    2 =>  'Leave in Progress (For Filing)',
                    3 =>  'AWOL Candidate',
                ];

                if (!empty($isNonReporting)) {
                    if ($absent >= 0.5 && count($slInfo) == 0 && count($vlInfo) == 0 && count($elInfo) == 0 && $bereavement_leave == 0 && $magna_carta_leave == 0 && $pm_ternity_leave == 0) {
                        $rendered_logs['dtr_info']->Remarks = $rendered_logs['dtr_info']->Remarks
                            ? ($rendered_logs['dtr_info']->Remarks . ' | Non Reporting - ' . $nonReportingTypes[$isNonReporting->type])
                            : ('Non Reporting - ' . $nonReportingTypes[$isNonReporting->type]);
                    } else {
                        $target = 'Non Reporting - ' . ($nonReportingTypes[$isNonReporting->type] ?? '');

                        $rendered_logs['dtr_info']->Remarks = str_replace([
                            ' | ' . $target,
                            $target . ' | ',
                            $target
                        ], '', $rendered_logs['dtr_info']->Remarks);
                    }
                }

                // Rule Set 1: Work Suspension leave charging (v2). A
                // company-wide Work Suspension charges exactly one leave
                // type — VL (whole day only) first, then SL, then EL —
                // falling back to AWOP, but only for employees who didn't
                // actually work that day (no rendered logs, no OB, no
                // WFH). Applied last, after every earlier reset/adjustment
                // block above, so nothing here gets wiped by them.
                if (
                    !empty($work_suspension)
                    && !$holiday['is_holiday']
                    && $rendered_logs['no_of_logs'] === 0
                    && empty($filed_ob)
                    && count($filed_wfh) === 0
                    && new DateTime($date_hired) <= new DateTime($tr_date)
                ) {
                    $scheduledLogs = $attendanceContext->getRequiredLogs($tr_date, $employee_details, $rendered_logs['dtr_info'], null);
                    $suspendedDays = $attendanceContext->workSuspensionDays($work_suspension, $scheduledLogs);

                    if ($suspendedDays > 0) {
                        $charge = app(TimekeepingCreditService::class)->allocateWorkSuspensionCharge(
                            $suspendedDays,
                            $total_vacation_leave,
                            $total_sick_leave,
                            $total_emergency_leave,
                        );

                        $vacation_leave = $charge['vl'];
                        $sick_leave = $charge['sl'];
                        $emergency_leave = $charge['el'];
                        $absent = $charge['awop'];

                        $total_vacation_leave -= $charge['vl'] + $charge['el'];
                        $placeholder_for_total_VL -= $charge['vl'] + $charge['el'];
                        $total_sick_leave -= $charge['sl'];
                        $placeholder_for_total_SL -= $charge['sl'];

                        if ($charge['el'] > 0) {
                            $total_emergency_leave += 1;
                        }

                        // Flag any leave the employee FILED for this day but
                        // that wasn't the one charged, so the UI still shows
                        // why it's AWOP (the "Exhausted" warning icon) rather
                        // than leaving it looking unexplained.
                        if (count($vlInfo) > 0 && $charge['vl'] <= 0) {
                            $noVL = 1;
                        }
                        if (count($slInfo) > 0 && $charge['sl'] <= 0) {
                            $noSL = 1;
                        }
                        if (count($elInfo) > 0 && $charge['el'] <= 0) {
                            $noEL = 1;
                        }

                        $suspensionRemark = sprintf(
                            'Work Suspension: charged VL %.1f / SL %.1f / EL %.1f / AWOP %.1f',
                            $charge['vl'],
                            $charge['sl'],
                            $charge['el'],
                            $charge['awop'],
                        );

                        $currentRemarks = $rendered_logs['dtr_info']->Remarks ?? '';

                        if (!str_contains($currentRemarks, $suspensionRemark)) {
                            $rendered_logs['dtr_info']->Remarks = $currentRemarks
                                ? $currentRemarks . ' | ' . $suspensionRemark
                                : $suspensionRemark;
                        }
                    }
                }

                //added some data to throw to ui
                $data = (array) [
                    "empid" => $employee_id,
                    "in1" => $rendered_logs['renderedLogs']['LOG1']?->format('Y-m-d H:i'),
                    "out1" => $rendered_logs['renderedLogs']['LOG2']?->format('Y-m-d H:i'),
                    "in2" => $rendered_logs['renderedLogs']['LOG3']?->format('Y-m-d H:i'),
                    "out2" => $rendered_logs['renderedLogs']['LOG4']?->format('Y-m-d H:i'),
                    "in1Loc" => $rendered_logs['dtr_info']->in1brcode ? "[" . substr(trim($rendered_logs['dtr_info']->in1brcode), 8) . "]" : '',
                    "out1Loc" => $rendered_logs['dtr_info']->out1brcode ? "[" . substr(trim($rendered_logs['dtr_info']->out1brcode), 8) . "]" : '',
                    "in2Loc" => $rendered_logs['dtr_info']->in2brcode ? "[" . substr(trim($rendered_logs['dtr_info']->in2brcode), 8) . "]" : '',
                    "out2Loc" => $rendered_logs['dtr_info']->out2brcode ? "[" . substr(trim($rendered_logs['dtr_info']->out2brcode), 8) . "]" : '',
                    "trdate" => $tr_date,
                    "late" => $this->formatNumbers($late),
                    "ut" => $this->formatNumbers($undertime),
                    "otcode" => ($overtime > 0) ? $overtime_code : 0,
                    "ot" => $this->formatNumbers($overtime),
                    "otInfo" => $filed_ot, // Newly Added Jp
                    "nd" => $this->formatNumbers($night_differential),
                    "absent" => $this->formatNumbers($absent),
                    "sl" => $this->formatNumbers($sick_leave),
                    "slInfo" => $slInfo,
                    "noSL" => $noSL,
                    "el" => $this->formatNumbers($emergency_leave),
                    "elInfo" => $elInfo,
                    "noEL" => $noEL,
                    "vl" => $this->formatNumbers($vacation_leave),
                    "vlInfo" => $vlInfo,
                    "noVL" => $noVL,
                    "pml" => $this->formatNumbers($pm_ternity_leave),
                    "pmlInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'ATERNITY'), // Newly Added den
                    "bl" => $this->formatNumbers($bereavement_leave),
                    "blInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'BEREAVEMENT'), // Newly Added Jp
                    "pl" => $employee_details->Sex == 'Male' ? $this->formatNumbers($pm_ternity_leave) : 0,
                    "plInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'PATERNITY'), // Newly Added den
                    "ml" => $employee_details->Sex == 'Female' ? $this->formatNumbers($pm_ternity_leave) : 0,
                    "mlInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'MATERNITY'), // Newly Added den
                    "mcl" =>  $employee_details->Sex == 'Female' ? $this->formatNumbers($magna_carta_leave) : 0,
                    "mclInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'MAGNA CARTA'), // Newly Added den
                    "sus" => $this->formatNumbers($suspension),
                    "ob" => $this->formatNumbers($obt),
                    "obInfo" => [$filed_ob], // Newly Added Jp
                    "wfh" => $this->formatNumbers($work_from_home),
                    "wfhInfo" => $filed_wfh, // Newly Added Jp
                    "timeid" => $rendered_logs['dtr_info']->timeid,
                    "hol" => (float) $holiday['is_holiday'] == true ? 1 : 0,
                    "pmonth" => $pay_month_and_year->format('F'),
                    "pyear" => $pay_month_and_year->format('Y'),
                    "Remarks" => $rendered_logs['dtr_info']?->Remarks,
                    // changed work sus reading to dtr, changed december 02, 2025
                    'worksus' => (!is_null($work_suspension) && $rendered_logs['no_of_logs'] == 0 && $overtime == 0) ? 1 : 0,
                    'wsus' => (!is_null($work_suspension) && $rendered_logs['no_of_logs'] == 0 && $overtime == 0) ? 1 : 0,
                    'is_rest_day' => (
                        $required_logs['no_of_logs'] == 0) && (is_null($work_suspension)) ? 1 : 0,
                    'is_work_sus' => (!is_null($work_suspension) && $rendered_logs['no_of_logs'] == 0 && $overtime == 0) ? 1 : 0,
                    'is_early_dismissal' => !empty($early_dismissal) ? 1 : 0,
                    'is_business_lunch' => $business_lunch,
                    "next_day_out" => $required_logs['schedule']->NextDayLogOut,
                    'modified' => $modified,
                ];

                if (!$isDateRangeRequest) {
                    $remarks_query = TKRemarks::where('empid', '=', $employee_id)
                        ->whereDate('trdate', '=', date('Y-m-d', strtotime($tr_date)));

                    $remarks = (clone $remarks_query)->first();

                    if (!empty($remarks)) {
                        (clone $remarks_query)->update(['remarks' => $rendered_logs['dtr_info']?->Remarks, 'dateModified' => date('Y-m-d H:i:s')]);
                    } else {
                        TKRemarks::create(['empid' => $employee_id, 'trdate' => $tr_date, 'remarks' => $rendered_logs['dtr_info']?->Remarks, 'dateModified' => date('Y-m-d H:i:s')]);
                    }

                    // Finalized/paid days are immutable — never auto-rewrite
                    // them on re-extraction. The computed row still returns
                    // in the response below; only the save is skipped.
                    if ((int) ($rendered_logs['dtr_info']->posted ?? 0) !== 1) {
                        TDTRBranch::updateOrCreate(
                            [
                                'uniqueid' => $rendered_logs['dtr_info']->uniqueid,
                            ],
                            $data,
                        );
                    }
                }

                array_push($final_array, $data);
            }

            if (!$isDateRangeRequest) {
                $finished_extraction = (object) [
                    'program_name' => 'PeopleHub Time Keeper',
                    'action_type' => 'Successful Extraction of Employee #' . $employee_id,
                    'UserID' => $UserID,
                    'employee' => $employee_id,
                ];

                app(TransactionHistoryService::class)->record($finished_extraction);

                return response()->json(['rows' => $final_array, 'is_finalized' => 0]);
            }

            return (object) ['rows' => $final_array, 'is_finalized' => 0];
        } catch (Exception $e) {
            if ($isDateRangeRequest) {
                return (object) ['rows' => [], 'is_finalized' => 0];
            }

            Log::error("DTR extraction failed for EmpID {$employee_id}: " . $e->getMessage(), ['exception' => $e]);

            return response()->json(['message' => 'DTR extraction failed.', 'error' => $e->getMessage()], 500);
        }
    }

    public function formatNumbers($val)
    {
        return app(TimekeepingMathService::class)->formatNumbers($val);
    }

    public function getFinalizedDTR(string $employee_id, object $date_periods)
    {
        $final_array = array();
        $applicationLookup = app(TimekeepingApplicationLookupService::class);
        $renderedLogService = app(TimekeepingRenderedLogService::class);

        $temp_dtr_final = TempDTRFinal::select(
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
            'mcl',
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
                'mcl',
                'timeid',
                'hol',
                'pmonth',
                'pyear',
            )
            ->get();

        $dtr_final = DTRFinal::select(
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
            'mcl',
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
                'mcl',
                'timeid',
                'hol',
                'pmonth',
                'pyear',
            )
            ->get();

        if ($temp_dtr_final->isNotEmpty() || $dtr_final->isNotEmpty()) {

            $dtr_details = $temp_dtr_final->isNotEmpty() ? $temp_dtr_final : $dtr_final;
            $attendanceContext = app(TimekeepingAttendanceContextService::class);
            $recordLookup = app(TimekeepingRecordLookupService::class);

            foreach ($dtr_details as $value) {
                $employee_details = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($employee_id);
                $early_dismissal = $attendanceContext->getDismissal($value['trdate'], $employee_details->Division);
                $rendered_logs = $renderedLogService->getRenderedLogs($value['trdate'], $employee_details);
                $work_suspension = app(AttendanceCalendarService::class)->getWorkSuspension($value['trdate'], $employee_details->Division);
                $required_logs = $attendanceContext->getRequiredLogs($value['trdate'], $employee_details, $rendered_logs['dtr_info'], $work_suspension);
                $filed_business_lunch = $applicationLookup->getBusinessLunch($value['trdate'], $employee_details->EmpID);
                $isNextDayLogOut = $required_logs['schedule']->NextDayLogOut;
                $filed_ot = $applicationLookup->getOvertime($value['trdate'], $employee_details->EmpID, $isNextDayLogOut);
                $filed_wfh = $applicationLookup->getWFH($employee_details->EmpID, $value['trdate']);
                $filed_ob = $attendanceContext->getBusinessTrip($employee_details->EmpID, $value['trdate'], $employee_details->LevelID);
                $obt = app(TimekeepingCreditService::class)->computeBusinessTrip($employee_details, $filed_ob, $rendered_logs, $value['trdate']);

                // check sl and absent
                $noSL = 0;
                $noVL = 0;
                $noEL = 0;

                $filed_sl = count($recordLookup->getLeave($value['empid'], $value['trdate'], 'SICK')) > 0;
                $filed_vl = count($recordLookup->getLeave($value['empid'], $value['trdate'], 'VACATION')) > 0;
                $filed_el = count($recordLookup->getLeave($value['empid'], $value['trdate'], 'EMERGENCY')) > 0;

                if ((int) $value['absent'] > 0) {
                    if ($filed_sl) {
                        $noSL = 2;
                    } elseif ($filed_vl) {
                        $noVL = 2;
                    } elseif ($filed_el) {
                        $noEL = 2;
                    }
                }

                $data = (array) [
                    "empid" => $value['empid'],
                    "in1" => $value['in1'],
                    "out1" => $value['out1'],
                    "in2" => $value['in2'],
                    "out2" => $value['out2'],
                    "in1Loc" => '',
                    "out1Loc" => '',
                    "in2Loc" => '',
                    "out2Loc" => '',
                    "trdate" => $value['trdate'],
                    "late" => $this->formatNumbers($value['late']),
                    "ut" => $this->formatNumbers($value['ut']),
                    "otcode" => $value['ot'] > 0 ? $value['otcode'] : 0,
                    "ot" => $this->formatNumbers($value['ot']),
                    "otInfo" => $filed_ot, // Newly Added Jp
                    "nd" => $this->formatNumbers($value['nd']),
                    "absent" => $this->formatNumbers($value['absent']),
                    "sl" => $this->formatNumbers($value['sl']),
                    "slInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'SICK'), // Newly Added Jp
                    "noSL" => $noSL,
                    "el" => $this->formatNumbers($value['el']),
                    "elInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'EMERGENCY'), // Newly Added Jp
                    "noEL" => $noEL,
                    "vl" => $this->formatNumbers($value['vl']),
                    "vlInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'VACATION'), // Newly Added Jp
                    "noVL" => $noVL,
                    "bl" => $this->formatNumbers($value['bl']),
                    "blInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'BEREAVEMENT'), // Newly Added Jp
                    "pl" => $this->formatNumbers($value['pl']),
                    "plInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'PATERNITY'), // Newly Added Jp
                    "pml" => $this->formatNumbers($value['ml'] + $value['pl']),
                    "pmlInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'ATERNITY'), // Newly Added Jp
                    "ml" => $this->formatNumbers($value['ml']),
                    "mlInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'MATERNITY'), // Newly Added Jp
                    "mcl" => $this->formatNumbers($value['mcl']),
                    "mclInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'MAGNA CARTA'), // Newly Added Jp=
                    "sus" => $this->formatNumbers($value['sus']),
                    "ob" => $this->formatNumbers($obt),
                    "obInfo" => [$filed_ob],
                    "wfh" => $this->formatNumbers($value['wfh']),
                    "wfhInfo" => $filed_wfh,
                    "timeid" => (float) $value['timeid'],
                    "hol" => (float) $value['hol'],
                    "pmonth" => $value['pmonth'],
                    "pyear" => $value['pyear'],
                    "Remarks" => trim($recordLookup->getTKRemarks($value['empid'], $value['trdate'])?->remarks ?? $value['Remarks']),
                    // changed work sus reading to dtr, changed december 02, 2025
                    'worksus' => (float) $value['worksus'],
                    'is_rest_day' => (
                        $required_logs['no_of_logs'] == 0) && (is_null($work_suspension)) ? 1 : 0,
                    'is_work_sus' => (!is_null($work_suspension) && $rendered_logs['no_of_logs'] == 0 && $value['ot'] == 0) ? 1 : 0,
                    'is_early_dismissal' => !empty($early_dismissal) ? 1 : 0,
                    'is_business_lunch' => is_null($filed_business_lunch) ? 0 : 1,
                    "next_day_out" => $required_logs['schedule']->NextDayLogOut,
                ];

                array_push($final_array, $data);
            }

            return response()->json(['rows' => $final_array, 'is_finalized' => 1]);
        }
    }

    public function computeFlexiTime($time_id_details, $rendered_logs, $ob, $isFlexi, $isHoliday)
    {
        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';

        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if (!$isAbsent) {
            $isNoLogOut = $minRenderedLogs->format('H:i m-d-y') == $maxRenderedLogs->format('H:i m-d-y');
        }

        if ($isRestDay) {
            return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
        }

        // added !isHoliday
        // ito binabasa kapag pumasok flexi kahit holiday. nagkaka-awop
        // ps. eg- cabuyao - 614 - ms. punsalan, novina - kerbs
        if ($isFlexi && !$isAbsent && !$isNoLogOut && !$isHoliday) {
            // $requiredMinLog = '';
            // $requiredMaxLog = '';
            $minRendered = $rendered_logs['min_and_max_logs']['min'];
            $maxRendered = $rendered_logs['min_and_max_logs']['max'];
            $renderMinsInterval = '';

            // if ($time_id_details['no_of_logs'] == 4) {
            //     $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            //     $requiredMaxLog = $time_id_details['requiredLogs']['LOG4'];
            // }
            // if ($time_id_details['no_of_logs'] == 2) {
            //     $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            //     $requiredMaxLog = $time_id_details['requiredLogs']['LOG2'];
            // }

            if (!$isRestDay && empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $requiredMins = $this->computeRequiredHours($time_id_details);
            }

            if (!empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $estNumDays = $ob->EstNumDays;
                if ($estNumDays >= 0.5) { //Changes Jp March 26, 2024
                    return (object) ['isFlexi' => 1, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                } elseif ($estNumDays < 1) {
                    $requiredMins = $this->computeRequiredHours($time_id_details) / 2;
                }
            }

            $renderedMins = $renderMinsInterval->format('%h') * 60 + $renderMinsInterval->format('%i');
            $flexiTimeObject = (object) [
                'isFlexi' => $isFlexi,
                'requiredMins' => $requiredMins,
                'renderedMins' => $renderedMins,
                'isAbsent' => 0,
            ];
            return $flexiTimeObject;
        }

        if ($isFlexi && $isAbsent && !$isRestDay && !$isHoliday) {

            if (empty($ob)) {
                $flexiTimeObject = (object) [
                    'isFlexi' => 1,
                    'requiredMins' => 0,
                    'renderedMins' => 0,
                    'isAbsent' => 1,
                ];
                return $flexiTimeObject;
            }
        }
        //Added condition for managers that are flexi time and has holidays
        if ($isFlexi && $isAbsent && $isHoliday) {

            if (empty($ob)) {
                $flexiTimeObject = (object) [
                    'isFlexi' => 1,
                    'requiredMins' => 0,
                    'renderedMins' => 0,
                    'isAbsent' => 0,
                ];
                return $flexiTimeObject;
            }
        }
        //Changed that when OB has value over or equal to 0.5
        if ($isNoLogOut) {
            if (!empty($ob)) {
                $estNumDays = $ob->EstNumDays;
                if ($estNumDays >= 0.5) {
                    return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                }
            }

            $flexiTimeObject = (object) [
                'isFlexi' => 1,
                'requiredMins' => 400,
                'renderedMins' => 0,
                'isAbsent' => 0,
            ];

            return $flexiTimeObject;
        }

        return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
    }

    /**
     * Route overtime computation to the engine named by
     * config('timekeeper.overtime_engine'). See config/timekeeper.php.
     *
     * $hasLeaveCredits replaces the raw $leave object for the refactored
     * engine: the caller (see the computations block above) now derives it
     * once from the SAME sick/vacation/emergency leave figures legacy
     * re-derives internally via three extra DB queries per employee-day.
     */
    private function resolveOverTime(string $tr_date, $required_logs, $rendered_logs, $ob, $isHoliday, $overtime, $isWFH, $ee_info, $leave, bool $hasLeaveCredits)
    {
        return match (config('timekeeper.overtime_engine')) {
            'refactored' => app(TimekeepingOvertimeService::class)->computeOverTime(
                $tr_date,
                $required_logs,
                $rendered_logs,
                $ob,
                $isHoliday,
                $overtime,
                $isWFH,
                $ee_info,
                $hasLeaveCredits
            ),
            default => $this->computeOverTime(
                $tr_date,
                $required_logs,
                $rendered_logs,
                $ob,
                $isHoliday,
                $overtime,
                $isWFH,
                $ee_info,
                $leave
            ),
        };
    }

    /**
     * Route night-differential computation to the engine named by
     * config('timekeeper.overtime_engine'). See config/timekeeper.php.
     */
    private function resolveNightDiff(string $tr_date, object $ee_info, $rendered_logs, $required_logs, $ob, $overtime, $isHoliday, $isFlexi)
    {
        return match (config('timekeeper.overtime_engine')) {
            'refactored' => app(TimekeepingNightDiffService::class)->computeNightDiff(
                $tr_date,
                $required_logs,
                $rendered_logs,
                $ob,
                $overtime,
                $isHoliday
            ),
            default => $this->computeNightDiff(
                $tr_date,
                $ee_info,
                $rendered_logs,
                $required_logs,
                $ob,
                $overtime,
                $isHoliday,
                $isFlexi
            ),
        };
    }

    /**
     * @deprecated Legacy night-differential engine. FROZEN — do not modify.
     * Rollback target for config('timekeeper.overtime_engine'). The refactored
     * implementation lives in TimekeepingOvertimeService. Scheduled for removal
     * once the refactored engine has run clean for two full payroll periods.
     */
    public function computeNightDiff(string $tr_date, object $ee_info, $rendered_logs, $required_logs, $ob, $overtime, $isHoliday, $isFlexi)
    {
        $total = 0;
        $date1 = null;
        $date2 = null;
        $computed_nd_in_regular_day = false;
        $isNoLogOut = '';

        $startND = new DateTime($tr_date);
        $startND->setTime(22, 00);
        $endND = new DateTime($startND->format('Y-m-d H:i'));
        $endND->setTime(06, 00);

        $nextDay = $required_logs['schedule']->NextDayLogOut == 1 ? true : false;

        $isRestDay = $required_logs['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;

        $maxRequiredLogs = $required_logs['min_and_max_logs']['max'];
        $minRequiredLogs = $required_logs['min_and_max_logs']['min'];

        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');
        }

        // return zero if 2 of them is missing // must be restday and holiday
        if ((int) $isAbsent + empty($ob) + (count($overtime) == 0) > 1 && ($isRestDay || $isHoliday)) {
            return 0;
        }

        // remove duplicate tFrom and tTo
        // use unique as collection manipulation that targets the duplicate tfrom and tto
        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        // check first if time logs is within the nd
        if (!$isRestDay && !$isHoliday && !$isAbsent) {

            $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
            $temp_endND->modify('+1 day');

            // this will act as nd regular day if ee have ob but no logout
            if (!empty($ob) && $isNoLogOut) {
                $ob_time1 = new DateTime($ob->dDepTime);
                $ob_time2 = new DateTime($ob->dArvTime);

                $date1 = $minRequiredLogs >= $ob_time1 ? $minRequiredLogs : $ob_time1;
                $date2 = $maxRequiredLogs <= $ob_time2 ? $maxRequiredLogs : $ob_time2;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

            // late night out regular day sched of nd
            if ($this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') > 21) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // morning out, next day regular sched of nd
            else if ($this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date2 >= $endND) {
                    $date2 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // check if regular day is beyond the night diff
            else if ($minRequiredLogs <= $startND && $maxRequiredLogs >= $temp_endND) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // check if regular day early night diff
            else if ($this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $minRequiredLogs < $endND && $maxRequiredLogs > $endND) {
                $date1 = $minRenderedLogs > $minRequiredLogs ? $minRenderedLogs : $minRequiredLogs;
                $date2 = $endND;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // chec if regular day morning nd logout
            else if ($this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs < $startND ? $startND : $minRequiredLogs;
                $date2 = $maxRequiredLogs;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

            // check if total is greater than 0
            if ($total > 0) {
                $computed_nd_in_regular_day = true;
            }
        }

        if (count($overtime) > 0) {

            foreach ($overtime as $ot) {

                $ot_from = new DateTime($ot->tFrom);
                $ot_to = new DateTime($ot->tTo);

                $isEarlyOTND = false;
                $isLateOTND = false;
                $inBetweenND = false;
                $isNextDayOTND = false;

                $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
                $temp_endND->modify('+1 day');

                if ($ot_from->format('Y-m-d') == $tr_date) {

                    if ($this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        // this is have rendered
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($minRenderedLogs->format('Y-m-d H:i')) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        // this is no rendered
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

                    // this will check if time is in between night diff
                    if ($inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from > $date1) {
                                $date1 = $ot_from;
                            }

                            if ($ot_to < $date2) {
                                $date2 = $ot_to;
                            }
                        }

                        if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

                    // this will check if time within night diff and above 6am
                    if ($isEarlyOTND && $ot_from->format('H') < 6 && !$inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from >= $date1) {
                                $date1 = $ot_from;
                            }

                            $date2 = $ot_to <= $date2 ? $ot_to : $date2;

                            if ($date2 > $endND && $date2->format('Y-m-d') > $tr_date) {
                                $date2 = new DateTime($endND->format('Y-m-d H:i'));
                                $date2->modify('+1 day'); // +1d
                            } else if ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            //if there are rendered logs
                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    // this will check if time is below night diff (10pm) and within night diff
                    if ($isLateOTND && !$inBetweenND) {

                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0 || $rendered_logs['no_of_logs'] == 1) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot_from >= $ob_from ? $ot_from : $ob_from;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                            $date2 = $date2 > $temp_endND ? $temp_endND : $date2;

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($isNextDayOTND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            //if there are rendered logs
                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $date1 = $ot_from;
                            $date2 = $ot_to;

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot->tFrom >= $ob_from ? $ob_from : $ot->tFrom;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot->tTo <= $ob_to ? $ob_to : $ot->tTo;
                            $date2 = $startND >= $date2 ? $startND : $date2;

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($rendered_logs['no_of_logs'] > 0) {
                        // this will check if OT exceeds below 10pm and above 6am nextday -kerbs
                        if (($ot_from <= $startND && $ot_to >= $temp_endND) && ($minRenderedLogs <= $startND && $maxRenderedLogs >= $temp_endND)) {
                            $total += $this->computeFullOT($startND, $temp_endND, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }

                if ($ot_from->format('Y-m-d') == $temp_endND->format('Y-m-d')) {

                    if ($this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        // this is have rendered
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom);
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        // this is no rendered
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

                    // this will check if time is in between night diff
                    if ($inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from > $date1) {
                                $date1 = $ot_from;
                            }

                            if ($ot_to < $date2) {
                                $date2 = $ot_to;
                            }
                        }

                        if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

                    // this will check if time within night diff and above 6am
                    if ($isEarlyOTND && $ot_from->format('H') < 6 && !$inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from >= $date1) {
                                $date1 = $ot_from;
                            }

                            $date2 = $ot_to <= $date2 ? $ot_to : $date2;

                            if ($date2 > $endND && $date2->format('Y-m-d') > $tr_date) {
                                $date2 = new DateTime($endND->format('Y-m-d H:i'));
                                $date2->modify('+1 day'); // +1d
                            } else if ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            //if there are rendered logs
                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }
                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }
            }
        } else {

            if ($nextDay == true && $computed_nd_in_regular_day == false) {

                $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
                $temp_endND->modify('+1 day');

                if (!$isAbsent && $temp_endND->format('Y-m-d') == $maxRenderedLogs->format('Y-m-d')) {
                    //if there are rendered logs
                    $date1 = $minRenderedLogs <= $startND ? $startND : $minRenderedLogs;
                    $date2 = $maxRenderedLogs >= $temp_endND ? $temp_endND : $maxRenderedLogs;

                    $total += $this->computeFullOT($minRenderedLogs, $maxRenderedLogs, 'ND', $required_logs, $isHoliday);
                } else if ($isAbsent) {
                    //if there are no rendered logs
                    if (empty($ob)) {
                        return $total;
                    }

                    //if there are no rendered logs
                    $ob_from = new DateTime($ob->dDepTime);
                    $ob_to = new DateTime($ob->dArvTime);

                    $isEarlyND = $this->isBetweenNightDiff($ob_from->format('Y-m-d H:i')) ? true : false;
                    $isLateND = $this->isBetweenNightDiff($ob_to->format('Y-m-d H:i')) ? true : false;

                    if ($isEarlyND || $isLateND) {
                        $total += $this->computeFullOT($ob_from, $ob_to, 'ND', $required_logs, $isHoliday);
                    }
                }
            }
        }

        if ($total > 480) {
            return 480;
        }

        return $total;
    }

    /**
     * @deprecated Legacy overtime engine. FROZEN — do not modify.
     * Rollback target for config('timekeeper.overtime_engine'). The refactored
     * implementation lives in TimekeepingOvertimeService. Scheduled for removal
     * once the refactored engine has run clean for two full payroll periods.
     */
    public function computeOverTime(string $tr_date, $required_logs, $rendered_logs, $ob, $isHoliday, $overtime, $isWFH, $ee_info, $leave)
    {
        $recordLookup = app(TimekeepingRecordLookupService::class);

        // CHECKER OF LEAVE IF THERES LEAVE CREDIT
        $leave_credits = 1;

        // get leaves
        $obt = app(TimekeepingCreditService::class)->computeBusinessTrip($ee_info, $ob, $rendered_logs, $tr_date);
        $sick_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'SICK'), $leave->sl, $obt, $overtime);
        $vacation_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'VACATION'), $leave->vl, $obt, $overtime);
        $emergency_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'EMERGENCY'), $leave->vl, $obt, $overtime);

        if ($emergency_leave > 0 && $leave->el > 5) {
            $leave_credits = 0;
        }

        if ($sick_leave > 0 && $leave->sl <= 0) {
            $leave_credits = 0;
        }

        if ($vacation_leave > 0 && $leave->vl <= 0) {
            $leave_credits = 0;
        }

        $current_date = new DateTime($tr_date);

        // KUNIN NA LEAVE HERE?
        // CHECK LANG KUNG MAY FILED

        $isRestDay = $required_logs['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = false;
        $totalOt = 0;
        $total_Ot = 0;
        // added next day out -kerbs
        $nextDay = $required_logs['schedule']->NextDayLogOut == 1;
        $nextday_required_out = $required_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['max']->format('Y-m-d') != $tr_date;

        // Check if user is absent and there is no log out
        if (!$isAbsent) {
            $formatted_min_rendered = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y');
            $formatted_max_rendered = $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');

            $rendered_no_of_logs = $rendered_logs['no_of_logs'];

            // condition tells us that no. of logs already are 3
            if ($rendered_no_of_logs == 3) {

                $logs = [
                    $rendered_logs['renderedLogs']['LOG1'],
                    $rendered_logs['renderedLogs']['LOG2'],
                    $rendered_logs['renderedLogs']['LOG3'],
                    $rendered_logs['renderedLogs']['LOG4'],
                ];

                $valid_logs = array_filter($logs, function ($log) {
                    return $log !== null;
                });

                // check if one of the logs are the same to other one
                for ($i = 0; $i < count($valid_logs) - 1; $i++) {
                    $current_log = $logs[$i];
                    $next_log = $logs[$i + 1];

                    if ($current_log->format('H') == $next_log->format('H')) {
                        $rendered_no_of_logs = 2;
                    }
                }
            }

            if ($rendered_no_of_logs == 3 && (int) $ee_info->LevelID == 4 ||  $formatted_min_rendered == $formatted_max_rendered) {
                $isNoLogOut = 1;
            }
        }

        // Initialize variables for required minimum and maximum logs
        $requiredMinLog = $required_logs['min_and_max_logs']['min'];
        $requiredMaxLog = $required_logs['min_and_max_logs']['max'];
        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if ($rendered_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['min']) {
            $required_max_by_hour = $required_logs['min_and_max_logs']['max']->format('H:i');
            $required_min_by_hour = $required_logs['min_and_max_logs']['min']->format('H:i');
        }

        $log1 = $rendered_logs['renderedLogs']['LOG1'];
        $log2 = $rendered_logs['renderedLogs']['LOG2'];
        $log3 = $rendered_logs['renderedLogs']['LOG3'];
        $log4 = $rendered_logs['renderedLogs']['LOG4'];

        $total_hours_rendered = $this->getTotalHours($rendered_logs['min_and_max_logs']);

        $breaktime1 = 0;
        $breaktime2 = 0;

        if ($required_logs['no_of_logs'] == 4) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG4'];

            $breaktime1 = $required_logs['requiredLogs']['LOG2'];
            $breaktime2 = $required_logs['requiredLogs']['LOG3'];
        }
        if ($required_logs['no_of_logs'] == 2) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG2'];
        }

        if (!$isRestDay && !$isHoliday) {
            // Check if there is no log out and no OB
            if ($isNoLogOut && !$ob) {
                return 0;
            }
        }

        // remove duplicate tFrom and tTo
        // use unique as collection manipulation that targets the duplicate tfrom and tto
        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        // no ob, and is absent / no rendered logs
        if ($isAbsent && !$ob && !$isWFH) {
            return 0;
        }

        if (count($overtime) == 0) {
            return 0;
        }

        if (count($overtime) > 0) {

            $check_total_ot = 0;

            //checks if ot is less than 1 hour (POLICY STATES THAT OVERTIME MUST BE ATLEAST 60 MINUTES)
            foreach ($overtime as $ot) {
                $ot_date1 = new DateTime($ot->tFrom);
                $ot_date2 = new DateTime($ot->tTo);

                $check_total_ot = $this->computeFullOT($ot_date1, $ot_date2, null, $required_logs, $isHoliday);
            }

            // move checker for overtime
            if ($check_total_ot < 60) {
                return 0;
            }

            // check if supervisor or higher rank and ot is less than 3 hrs -kerbs remove cuz ayaw na nila mag adjustment for promotions, maybe prevent nalang this on filing
            // if ($ee_info->LevelID <= 3 && $check_total_ot < 180) {
            //     return 0;
            // }

            $temp_nextday = new DateTime($tr_date);
            $temp_nextday->modify('+1 day');

            // starts ot computation
            foreach ($overtime as $ot) {
                $totalOt = 0;
                $date1 = null;
                $date2 = null;
                $is_night_diff = false;

                $earlyOt = 0;
                $lateOt = 0;

                $ot_date1 = new DateTime($ot->tFrom);
                $ot_date2 = new DateTime($ot->tTo);

                if ($ot_date1->format('Y-m-d') == $current_date->format('Y-m-d')) {

                    if (!empty($ob)) {
                        $date1 = $ot_date1;
                        $date2 = $ot_date2;

                        $ob_time1 = new DateTime($ob->dDepTime);
                        $ob_time2 = new DateTime($ob->dArvTime);

                        // kapag may ot ob rendered?
                        if (!$isAbsent) {

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            // check if ob is greater or less
                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            // $maxRenderedLogs < $requiredMaxLog why?
                            // matik naman na may ob na, ngayon dapat siguraduhin na walang logout si ee
                            // and dapat ang ob ay lagpas sa required logs
                            if ($maxRenderedLogs && $requiredMaxLog && $maxRenderedLogs < $requiredMaxLog && ($ob_time1 > $maxRenderedLogs && $ob_time1 > $requiredMaxLog)) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            $total_ob_hours = 0;
                            $interval = $ob_time1->diff($ob_time2);
                            $total_ob_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);

                            // case: jun 12, 2025 - Balinton (1489)
                            // if walang login or logout si ee, official business trip ang basehan ng logs
                            // yung isang log lang ang basehan, dito i-identify if yung only log is logout or login
                            if ($rendered_no_of_logs == 1 && $ob && ($isRestDay || $isHoliday)) {
                                if ($total_ob_hours <= 24) {
                                    if ($minRenderedLogs > $ob_time2) {
                                        $date1 = $ob_time1; // considered as login
                                        $date2 = $minRenderedLogs; // considered as logout
                                    }

                                    if ($minRenderedLogs < $ob_time1) {
                                        $date1 = $minRenderedLogs; // considered as login
                                        $date2 = $ob_time2; // considered as logout
                                    }
                                } else {
                                    $date1 = $ot_date1;
                                    $date2 = $ot_date2;
                                }
                            }

                            if ($total_ob_hours <= 24) {

                                // case of mendoza (329) june
                                if ((!$isRestDay || !$isHoliday) && $minRenderedLogs && $requiredMinLog) {
                                    // early ob and overtime
                                    if ($minRenderedLogs > $requiredMinLog) {
                                        if ($ob_time1 < $requiredMinLog) {
                                            $date1 = $ob_time1;
                                        }
                                        $date2 = $maxRenderedLogs;
                                    }

                                    // late ob and overtime
                                    if ($maxRenderedLogs < $requiredMaxLog) {
                                        if ($ob_time2 > $requiredMaxLog) {
                                            $date2 = $ob_time2;

                                            if ($maxRenderedLogs < $ob_time2) {
                                                // Only clip to renderedOut when the last punch falls within
                                                // the OB window (employee returned early). When renderedOut
                                                // is before obFrom, the employee went on OB after their last
                                                // punch — use obTo as the window end instead.
                                                if ($maxRenderedLogs >= $ob_time1) {
                                                    $date2 = $maxRenderedLogs;
                                                }
                                            }
                                        }
                                        $date1 = $minRenderedLogs;
                                    }
                                }

                                // case of lumanglas (1395) june
                                if (($isHoliday || $isRestDay) && ($minRenderedLogs && $maxRenderedLogs)) {

                                    if ($minRenderedLogs != $maxRenderedLogs) {
                                        // early ob
                                        if ($ob_time1 < $minRenderedLogs && $ob_time2 < $maxRenderedLogs) {
                                            if ($ob_time1 < $minRenderedLogs) {
                                                $date1 = $ot_date1;
                                            }
                                            $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                        }

                                        // late ob
                                        if ($ob_time2 > $maxRenderedLogs && $ob_time1 > $minRenderedLogs) {
                                            if ($ot_date2 > $ob_time2) {
                                                $date2 = $ob_time2; // here is the issue

                                                if ($maxRenderedLogs > $date2) {
                                                    $date2 = $maxRenderedLogs;
                                                }
                                            }
                                            $date1 = $minRenderedLogs;
                                        }
                                    }
                                }
                            }
                        } else if ($isAbsent) {
                            // use this if no rendered
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        // has ot, ob, and not rd
                        if (!$isRestDay && !$isHoliday) {
                            // IS NO LOGOUT
                            if ($rendered_logs['no_of_logs'] == 0) {

                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            } else if ($isNoLogOut && $rendered_logs['no_of_logs'] == 1) {

                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    // condition for ff: MARIANO, SAMSON (1144) MAR 15, 2025
                                    // if next day ang overtime out ni ee
                                    // if in between ang overtime out ni ee sa required logs
                                    // we add this bcause hindi dapat kasama sa overtime ang next day regular logs
                                    if ($nextday_required_out && $date2->format('H:i') > $required_min_by_hour  &&  $date2->format('H:i') < $required_max_by_hour) {
                                        $date2 = $requiredMinLog->modify('+1 day');
                                    }

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                            // HAVE COMPLETE LOGS
                            else if ($rendered_logs['no_of_logs'] > 1) {

                                // OLD CODE
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                                if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                    // check the breaks of middle logs to see of the ot is separated from required logs
                                    $logs = ['min' => $log2, 'max' => $log3];

                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }

                                // half day leave then nag overtime
                                if ($leave_credits && $total_hours_rendered < 8 && $total_hours_rendered >= 5) {
                                    // EARLY OT
                                    if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                        $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                        $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                        $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                    }

                                    // LATE OT
                                    if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                        $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                        $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                        $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                    }
                                }
                            }
                        }
                        // ee's restday or holi
                        else {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                    // no ob, just a regular ot
                    else {

                        // also check wfh
                        if (count($isWFH) >= 1) {
                            $date1 = $ot_date1;
                            $date2 = $ot_date2;
                        } else {
                            if ($isAbsent) {
                                return 0;
                            }

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;
                        }

                        if ($isRestDay || $isHoliday) {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                            // remove this because computation of overtime by schedule nextday out is not necessary here
                            // need lang lowest time_from and highest time_to
                            // check if next day out
                            // if ($nextDay) $is_night_diff = "ND";
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {

                            // OLD CODE
                            // EARLY OT
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // LATE OT
                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                            // sample case: 1619 HILARIO RYAN - EC BATANGAS
                            // WHOLE DAY OT; MUST CHECK BY LOGS
                            if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                // check the breaks of middle logs to see of the ot is separated from required logs
                                $logs = ['min' => $log2, 'max' => $log3];

                                // also check if log1 != log2 is same hour && log3 != log4
                                // case ni boss abi lopez, naninigurado ng logs
                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            // half day leave then nag overtime
                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                }

                // here we will check nextdayout and also ot
                else if ($ot_date1->format('Y-m-d') == $temp_nextday->format('Y-m-d')) {
                    if (!empty($ob)) {
                        $date1 = $ot_date1;
                        $date2 = $ot_date2;

                        $ob_time1 = new DateTime($ob->dDepTime);
                        $ob_time2 = new DateTime($ob->dArvTime);

                        // kapag may ot ob rendered?
                        // ot vs
                        if (!$isAbsent) {
                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            // check if ob is greater or less
                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }
                        } else if ($isAbsent) {
                            // use this if no rendered
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        // has ot, ob, and not rd
                        if (!$isRestDay && !$isHoliday) {
                            // IS NO LOGOUT
                            if ($isNoLogOut) {

                                $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            } else {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        }
                        // ee's restday or holi
                        else {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;
                            $totalOt += $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                    // no ob, just a regular ot
                    else {
                        // also check wfh
                        if (count($isWFH) >= 1) {
                            $date1 = $ot_date1;
                            $date2 = $ot_date2;
                        } else {
                            if ($isAbsent) {
                                return 0;
                            }

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;
                        }

                        if ($isRestDay || $isHoliday) {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;
                            // check if next day out
                            if ($nextDay) $is_night_diff = "ND";
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {

                            // OLD CODE
                            // EARLY OT
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // LATE OT
                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;
                                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                            if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                // check the breaks of middle logs to see of the ot is separated from required logs
                                $logs = ['min' => $log2, 'max' => $log3];

                                // also check if log1 != log2 is same hour && log3 != log4
                                // case ni boss abi lopez, naninigurado ng logs
                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            // half day leave then nag overtime
                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }

                            $totalOt += $earlyOt + $lateOt;
                        }
                    }
                }

                $total_Ot += $totalOt;
            }

            // para sure
            if ($total_Ot < 60) {
                return 0;
            }

            // check if supervisor or higher rank and ot is less than 3 hrs (180mins)
            if ($ee_info->LevelID <= 3 && $total_Ot < 180) {
                return 0;
            }

            return $total_Ot;
        }
    }

    public function computeFullOT(DateTime $from, DateTime $to, string $type = null, $time_id_details, $holiday)
    {
        $timekeepingMath = app(TimekeepingMathService::class);

        $ot = 0;

        $datetime_from = new DateTime($from->format('Y-m-d H:i'));

        $datetime_to = new DateTime($to->format('Y-m-d H:i'));

        $interval = $datetime_from->diff($datetime_to);

        if ($datetime_from->format('Y-m-d H:i') > $datetime_to->format('Y-m-d H:i')) {
            return 0;
        }

        if ((int) $interval->days > 0) {
            $ot += ((int) $interval->days * 24) * 60;
        }

        // manipulate datetime_from, this will round up to the nearest 15min mark
        if ((int) $interval->i > 15) {
            $from_minutes = (int) $datetime_from->format('i'); // 20m
            $from_hours = (int) $datetime_from->format('H'); // 17h
            $from_rounded = ceil($from_minutes / 15) * 15;

            if ($from_rounded === 60) {
                $datetime_from->setTime($from_hours + 1, 0);
            } else {
                $datetime_from->setTime($from_hours, $from_rounded);
            }
        }

        // Check if $datetime_from and $datetime_to have the same minutes
        if ((int) $datetime_from->format('i') == (int) $datetime_to->format('i')) {
            // compute ot and undertime minutes
            $ot += (int) $interval->format('%h') * 60;
        } elseif ((int) $datetime_from->format('i') < (int) $datetime_to->format('i')) {
            $ot += (int) $interval->format('%h') * 60;
            $base = (int) $datetime_to->format('i') - (int) $datetime_from->format('i');
            $ot += (int) $timekeepingMath->computeOTUndertime($base);
        } else {
            $ot += (int) $interval->format('%h') * 60;
            $ot += (60 - (int) $timekeepingMath->computeOTLates($datetime_from->format('i')));
            $ot += (int) $timekeepingMath->computeOTUndertime($datetime_to->format('i'));
        }

        // this is for restday or holiday or night diff
        if (($time_id_details['no_of_logs'] == 0 || $holiday) && is_null($type)) {
            // Less 1 hour break if rendered hours is greater than 4
            if ($interval->format('%h') >= 5 && $type !== "ND") {
                $ot -= 60;
            }

            // added if ot interval day is more than zero
            if ((int) $interval->days > 0) {
                $ot -= (int) $interval->days * 60;
            }
        }

        return ($ot > 0) ? $ot : 0;
    }

    public function computeOBT(object $ee_info, $ob, $rendered_logs)
    {

        $isExecutive = $ee_info->LeveID <= 2;

        if (!$ob) {
            return 0;
        } else {
            if (floatval($ob->EstNumDays) == 0.5) {
                return 0.5;
            } else {
                $d1 = new Carbon($ob->dDepTime);
                $d2 = new Carbon($ob->dArvTime);

                if ($isExecutive) {
                    $d2 = new Carbon($ob->ExecArvDate);
                }

                $interval = $d1->diff($d2);

                if ($d2 > $d1 && $d2->format('m-d-y') != $d1->format('m-d-y')) {
                    return 1;
                }

                if ($d2 > $d1 && $interval->format('%h') <= 5 && $interval->format('%d') <= 1) {
                    return 0.5;
                }

                if (strpos($ob->EstNumDays, '.5') !== false) {
                    if ($rendered_logs['no_of_logs'] > 0) {
                        if ($this->getTotalHours($rendered_logs['min_and_max_logs']) <= 5) {
                            return 0.5;
                        } else {
                            return 1;
                        }
                    } else {
                        return 1;
                    }
                } else {
                    return 1;
                }
            }
        }
    }

    public function computeAbsent(string $tr_date, object $ee_info, $time_id_details, $rendered_logs, $time_adjustment, $suspension, $is_Flexi, $isHoliday, $ob, $ot)
    {

        $date = new DateTime($tr_date);

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isNoLogOut = '';
        $incomplete_logs = '';

        if (($isHoliday || $isRestDay) && (empty($ob) || count($ot) == 0)) {
            return 0;
        }

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');

            // if supervisor or higher rank and dalawang beses nag logs
            // kase marahil "iniisip nila na required logs nila ay dalawa" -kerbs
            if ($ee_info->LevelID < 4 && $rendered_logs['no_of_logs'] == 2 && (int) $this->getTotalHours($rendered_logs['min_and_max_logs']) == 0) {
                $isNoLogOut = true;
            }
        }

        // possible ba na magkaconflict sa no of logs dpende sa levelid? - kerbs
        if (empty($ob) && $rendered_logs['no_of_logs'] != $time_id_details['no_of_logs']) {
            if ($ee_info->LevelID < 4) {
                $incomplete_logs = $rendered_logs['no_of_logs'] != 2;
            }

            if ((int) $ee_info->LevelID == 4) {
                $incomplete_logs = $rendered_logs['no_of_logs'] != 4;
            }
        }

        $isTaApprove = $time_adjustment;

        if (($isNoLogOut || $incomplete_logs) && !is_null($isTaApprove)) {
            if ($isTaApprove?->status == 3) {
                return 0;
            }
        }

        $dateHired = new Carbon($ee_info->dHired);
        if ($dateHired->greaterThan($date)) {
            return 1;
        }

        if ($time_id_details['no_of_logs'] == 0 || count($suspension) > 0) {
            return 0;
        }

        // A filed OB that spans the scheduled workday means the employee was on
        // official business; missing or single physical punches must not be
        // charged as absent. Uses the schedule bounds (not the OB credit) because
        // "covers the day" is a different question than computeBusinessTrip's
        // 5-hour credit rule.
        if (!empty($ob)) {
            $obDep = new DateTime($ob->dDepTime);
            $obArv = new DateTime($ob->dArvTime);
            $schedMin = $time_id_details['min_and_max_logs']['min'];
            $schedMax = $time_id_details['min_and_max_logs']['max'];

            if (
                $schedMin instanceof DateTime && $schedMax instanceof DateTime
                && $obDep <= $schedMin && $obArv >= $schedMax
            ) {
                return 0;
            }
        }

        $absent = 0;
        $renderedHours = (float) $this->getTotalHours($rendered_logs['min_and_max_logs']);

        if ($rendered_logs['no_of_logs'] <= 1) {
            return 1;
        }

        if ($rendered_logs['no_of_logs'] > 1) {
            if ($renderedHours <= (int) ($this->getTotalHours($time_id_details['min_and_max_logs']) - 3)) {
                //changed to < 2 becuase sometimes time in is no exact example 1447 sept 29 12:46 - 3:02
                if ($renderedHours >= 0 && $renderedHours < 2) {
                    $absent = 1;
                } else {
                    $absent = 0.5;
                }
            } else {
                $absent = 0;
            }
        }

        return $absent;
    }

    public function computeUnderTime(object $ee_info, $time_id_details, $holiday, $rendered_logs, $WFH, $time_adjustment, $ob_lunch, $overtime, $ob)
    {

        $req_no_of_logs = $time_id_details['no_of_logs'];
        $req_max = $time_id_details['min_and_max_logs']['max'];

        $ren_no_of_logs = $rendered_logs['no_of_logs'];
        $ren_min =  $rendered_logs['min_and_max_logs']['min'];
        $ren_max = $rendered_logs['min_and_max_logs']['max'];

        $ob1 = null;
        $ob2 = null;
        $end_time = $ren_max;

        if ($ob) {
            $ob1 = new DateTime($ob?->dDepTime);
            $ob2 = new DateTime($ob?->dArvTime);
        }

        if (($ob1 && $ob2 && $req_max) && $ob2 >= $req_max && $ob1 < $req_max) {
            $end_time = $ob2;
        }

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = false;

        // if kulang ng time sched si employee, for example timesched1 = 8am - timesched2 = null -krbs
        if ($req_no_of_logs == 1) {
            foreach ($time_id_details['requiredLogs'] as $key => $logs) {
                $time_id_details['requiredLogs'][$key] = $time_id_details['min_and_max_logs']['min'];
            }
        }

        //if not absent check if there is logout
        if (!$isAbsent) {
            $isNoLogOut = $ren_min->format('H:i m-d-y') == $ren_max->format('H:i m-d-y');
        }

        /////change the return of timeadjustment to null , because even if it returned false it will count as not null and will look for status object
        if ($isNoLogOut && !empty($time_adjustment)) {
            if ($time_adjustment?->status == '3' || $time_adjustment?->status == 3) {
                return 120;
            }
        }

        if ($req_no_of_logs === 4 && $ren_no_of_logs === 3 && !empty($time_adjustment)) {
            if ($time_adjustment?->status == '3' || $time_adjustment?->status == 3) {
                return 120;
            }
        }

        if (count($WFH) > 0) {
            return 0;
        }

        $totalUnderTime = 0;

        if ($isNoLogOut && $req_no_of_logs == 0) {
            return 0;
        }

        if ($req_no_of_logs == 0 || $ren_no_of_logs <= 1 || !$ren_min || ($holiday['is_holiday'])) {
            return 0;
        }

        if ($req_no_of_logs == 4) {
            //initial check for time id logs
            if ($ee_info->LevelID < 4) {
                //check if supervisory
                if ($req_no_of_logs == 4) {
                    if ($ren_no_of_logs < 4) {
                        if ($ren_min->format('A') == "AM") {
                            $base = $end_time <= $time_id_details['requiredLogs']['LOG2'] ? $time_id_details['requiredLogs']['LOG2'] : $req_max;
                            $totalUnderTime += $this->computeMinutes($base, $end_time, 2);
                        } else {
                            $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                        }
                    }
                } else {
                    //this means half day
                    if ($ren_min->format('A') == "AM") {
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                }
            } else {
                if ($ren_no_of_logs < 4) {
                    if ($ren_min->format('A') == "AM") {
                        $base = $end_time <= $time_id_details['requiredLogs']['LOG2'] ? $time_id_details['requiredLogs']['LOG2'] : $req_max;
                        $totalUnderTime += $this->computeMinutes($base, $end_time, 2);
                    } else {
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                } else {
                    if (count($overtime) > 0) {
                        if ($overtime[0]->tTo <= $time_id_details['requiredLogs']['LOG1']) {
                            // problem scenario: reads rendered log2 and required log2
                            // ot 12am to 1am
                            // req. logs 8am to 5pm
                            // log1 12am, log2 1am, log3 8am, log4 11pm
                            if ($rendered_logs['renderedLogs']['LOG2'] > $time_id_details['requiredLogs']['LOG1']) {
                                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                                $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                            }
                        } else {
                            $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                            $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                        }
                    } else {
                        $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                }
            }
        } else {
            // if timeid logs == 2 but rendered logs is > 2
            if ($req_no_of_logs == 2 && $ren_no_of_logs > 2) {
                $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
            }
            // this will check also if morning leave occur. -kerbs
            elseif (!$rendered_logs['renderedLogs']['LOG1'] && !$rendered_logs['renderedLogs']['LOG2']) {
                $totalUnderTime += $this->computeMinutes($req_max, $rendered_logs['renderedLogs']['LOG4'], 2);
            }
            // if walang log2 and log3 si ee -krbx
            elseif (!$rendered_logs['renderedLogs']['LOG2'] && !$rendered_logs['renderedLogs']['LOG3']) {
                $totalUnderTime += $this->computeMinutes($req_max, $rendered_logs['renderedLogs']['LOG4'], 2);
            }
            // if walang log2, jump to log3 -krbs
            else if ($req_no_of_logs == 2 && !$rendered_logs['renderedLogs']['LOG2']) {
                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG3'], 2);
            } else {
                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
            }
        }

        //if employee has ob lunch and required logs has 4 and has also rendered atleast 1 log
        if (!empty($ob_lunch)) {
            if ($req_no_of_logs === 4 && $ren_no_of_logs > 0) {
                return 0;
            }
        }

        return $totalUnderTime;
    }

    public function computeLates(object $employee_details, $holiday, $rendered_logs, $time_id_details, $ob)
    {
        //check date if with late arrival consideration
        if (app(TimekeepingRecordLookupService::class)->hasApprovedLateConsideration($employee_details->EmpID, $rendered_logs['dtr_info']->trdate)) {
            return 0;
        }

        $totalLates = 0;
        $req_no_of_logs = $time_id_details['no_of_logs'];
        $timeid_min = $time_id_details['min_and_max_logs']['min'];

        $rendered_min = $rendered_logs['min_and_max_logs']['min'];
        $rendered_max = $rendered_logs['min_and_max_logs']['max'];
        $ren_no_of_logs = $rendered_logs['no_of_logs'];

        $ob1 = null;
        $ob2 = null;
        $start_time = $rendered_min;

        if ($ob) {
            $ob1 = new DateTime($ob?->dDepTime);
            $ob2 = new DateTime($ob?->dArvTime);
        }

        if (($ob1 && $ob2 && $timeid_min) && $ob1 <= $timeid_min) {
            $start_time = $ob1;
        }

        // if kulang ng time sched si employee, for example timesched1 = 8am - timesched2 = null -krbs
        if ($req_no_of_logs == 1) {
            foreach ($time_id_details['requiredLogs'] as $key => $logs) {
                $time_id_details['requiredLogs'][$key] = $timeid_min;
            }
        }

        if ($req_no_of_logs == 0 || $ren_no_of_logs <= 1 || ($holiday['is_holiday'])) {
            // If Restday
            return 0;
        }

        if ($req_no_of_logs == 4) {
            if ($employee_details->LevelID < 4) {
                if ($start_time->format('A') == "AM") {
                    $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                } else {
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $start_time, 1);
                }
            } else {
                if ($ren_no_of_logs < 4) {
                    if ($start_time->format('A') == "AM") {
                        $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                    } else {
                        $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $start_time, 1);
                    }
                } else {
                    //
                    $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $rendered_logs['renderedLogs']['LOG3'], 1);
                }
            }
        } else {

            if (!$start_time) {
                return 0;
            }

            if ($start_time->format('A') == "AM") {
                // F8: this used to branch on
                // $time_id_details['schedule']->isNextDayLogOut, a property
                // that doesn't exist (the column is NextDayLogOut) — that
                // comparison was always false, so this branch always ran.
                // Late is measured against the scheduled In, matching the
                // day-shift rule below.
                $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $start_time, 1);
            } else {
                $totalLates += $this->computeMinutes($req_no_of_logs == 2 ? $time_id_details['requiredLogs']['LOG1'] : $time_id_details['requiredLogs']['LOG3'], $rendered_min, 1);
            }
        }

        return $totalLates;
    }

    public function getTotalHours($logs)
    {
        return app(TimekeepingMathService::class)->getTotalHours($logs);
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

    public function isBetweenNightDiff($tr_date)
    {

        $nightdiff_time = [1, 2, 3, 4, 5, 22, 23, 00];

        $date = new DateTime($tr_date);
        $time = $date->format('H:i');
        $hour = $date->format('H');

        // lowest dapat
        // scenario; 'di consider as night diff
        // 1. from: 1pm --- to: 22:05
        if ($time <= "22:15" && $date->format('H') == "22") {
            return false;
        }

        return in_array((int) $hour, $nightdiff_time);
    }

    public function isBetweenRequiredLogs($tr_date, $required_logs)
    {
        $regular_log_time = [];

        for (
            $h = $required_logs['min_and_max_logs']['min']->format('H');
            $h < $required_logs['min_and_max_logs']['max']->format('H');
            $h++
        ) {
            $regular_log_time[] = (int) $h;
        }

        $date = new DateTime($tr_date);
        $time = $date->format('H');

        return in_array((int) $time, $regular_log_time);
    }

    // get overtime intervals compare to logs
    public function getOTIntervalsByLogs(DateTime $start, DateTime $end, DateTime $ot_date1, DateTime $ot_date2, $required_logs, $holiday)
    {

        $req_min = new DateTime($required_logs['min_and_max_logs']['min']->format('Y-m-d H:i'));
        $req_max = new DateTime($required_logs['min_and_max_logs']['max']->format('Y-m-d H:i'));

        // reminder: partner ang log1 and log2 / log3 and log4
        // # check ob - if may ob, walang logs, ob vs ot
        // # check logs - if may logs, regardless na ob, logs vs ot
        // # check ot - ob/logs vs ot
        // check kung ano mas mataas before regular time and mas mababa after regular time

        $ot = 0;
        $earlyOt = 0;
        $lateOt = 0;
        $date1 = $start;
        $date2 = $end;

        // EARLY OT
        if ($date1 < $req_min && $date1 <= $req_max) {
            $temp_date2 = $req_min <= $ot_date2 ? $req_min : $ot_date2;
            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? "ND" : null;

            $req_max_this_day = clone $req_max;
            $req_max_this_day->modify('-1 day');

            if ($date1 < $req_min && $date1 < $req_max_this_day) {
                $date1 = $req_max_this_day;
            }

            $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $holiday);
        }

        // LATE OT
        if ($date2 >= $req_min && $date2 >= $req_max) {

            if ($ot_date2 > $req_max) {
                $temp_date1 = $req_max >= $ot_date1 ? $req_max : $ot_date1;
                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? "ND" : null;

                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $holiday);
            }
        }

        $ot += $earlyOt + $lateOt;

        return $ot;
    }

    public function computeRequiredHours($time_id_details)
    {
        $totalRequiredHours = 0;

        $minLog = $time_id_details['min_and_max_logs']['min'];
        $maxLog = $time_id_details['min_and_max_logs']['max'];

        $interval = $minLog->diff($maxLog);

        $totalRequiredHours += (int) $interval->format('%h') * 60;
        $totalRequiredHours += (int) $interval->format('%i');

        return $totalRequiredHours - 60;
    }
}
