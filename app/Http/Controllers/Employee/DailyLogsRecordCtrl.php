<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\DateDifferenceService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingApplicationLookupService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingComputationService;
use App\Services\Common\TimekeepingCreditService;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Services\Common\TimekeepingRecordLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TempDTRFinal;
use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use Exception;
use Illuminate\Http\Request;

class DailyLogsRecordCtrl extends Controller
{
    public function printDTR(Request $request)
    {
        $EmpID = $request->EmpID;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserID = $request->UserID;

        $history_data = (object) [
            'program_name' => 'PeopleHub DTR PER EMP',
            'action_type' => 'Extract DTR of Employee #' . $EmpID,
            'UserID' => $UserID,
            'employee' => $EmpID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $date_periods = (object) ['start_period' => $start_period, 'end_period' => $end_period];

        $head = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($EmpID);

        if (empty($head)) {
            return response()->json(['message' => 'Employee does not exist, please try again!'], 400);
        }

        $head->start_period = $date_periods->start_period;
        $head->end_period = $date_periods->end_period;

        $data = $this->processDTR($EmpID, $date_periods);

        $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_emp', ['head' => $head, 'data' => $data])->setPaper('legal', 'portrait');
        return $pdf->stream('daily-time-record-per-emp-.' . $EmpID . ".pdf"); // ->download
    }

    public function printBranchDTR(Request $request)
    {
        $main_array = (array) [];

        $division = $request->division;
        $pay_freq = $request->pay_freq;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserID = $request->UserID;

        $employees = EmployeeInformation::select('EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.Division', '=', trim($division))
            ->where('tEmployee.PayFreq', '=', trim($pay_freq))
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tEmployee.EmpID', 'asc')
            ->get();

        if (count($employees) == 0) {
            return response()->json(['message' => 'No Employees found on the selected branch!'], 400);
        }

        foreach ($employees as $emp) {
            $history_data = (object) [
                'program_name' => 'PeopleHub DTR PER EMP',
                'action_type' => 'Extract DTR of Branch -' . $division,
                'UserID' => $UserID,
                'employee' => $emp->EmpID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            $date_periods = (object) ['start_period' => $start_period, 'end_period' => $end_period];

            $head = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($emp->EmpID);

            $head->start_period = $date_periods->start_period;
            $head->end_period = $date_periods->end_period;

            $data = $this->processDTR($emp->EmpID, $date_periods);

            array_push($main_array, ['head' => $head, 'data' => $data]);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_branch', ['main' => $main_array])->setPaper('legal', 'portrait');
        return $pdf->stream('daily-time-record-per-branch-.' . $division . ".pdf"); // ->download
    }

    public function processDTR(string $employee_id, $date_periods)
    {
        set_time_limit(0);

        $applicationLookup = app(TimekeepingApplicationLookupService::class);
        $attendanceCalendar = app(AttendanceCalendarService::class);
        $attendanceContext = app(TimekeepingAttendanceContextService::class);
        $timekeepingComputation = app(TimekeepingComputationService::class);
        $timekeepingCredit = app(TimekeepingCreditService::class);
        $timekeepingMath = app(TimekeepingMathService::class);
        $renderedLogService = app(TimekeepingRenderedLogService::class);
        $recordLookup = app(TimekeepingRecordLookupService::class);

        //check if there is finalized data
        $is_finalized = $this->getFinalizedDTR($employee_id, $date_periods);

        if (!empty($is_finalized) && count($is_finalized?->rows) > 0) {
            return $is_finalized;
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

        try {
            $employee_details = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($employee_id);

            $real_division = $employee_details->Division;

            //get total credits remaining
            $total_emergency_leave = (float) $recordLookup->getTotalEL($employee_id, $start_period->format('Y-m-d'), $employee_details->Division);
            $total_vacation_leave = (float) $employee_details->VL;
            $total_sick_leave = (float) $employee_details->SL;

            $placeholder_for_total_VL = $total_vacation_leave;
            $placeholder_for_total_SL = $total_sick_leave;

            //to monitor max BL
            $used_bereavement_leave = 0;

            $date_hired = $employee_details->dHired;

            foreach ($days as $key => $value) {
                $tr_date = $value->format('Y-m-d');

                //check if temporary branch assignment
                $tempo = TemporaryBranchAssignment::where('EmpID', '=', $employee_id)
                    ->where(function ($query) use ($tr_date) {
                        $query->whereNull('To')
                            ->orWhere('To', '<=', $tr_date);
                    })
                    ->first();

                if (!empty($tempo)) {
                    //
                    $employee_details->Division = $tempo->Division;
                } else {
                    $employee_details->Division = $real_division;
                }

                //change rest day update log
                $filed_crd = $recordLookup->getChangeRestDay($tr_date, $employee_details->EmpID);

                //update if approved
                if (!empty($filed_crd)) {
                    $recordLookup->changeTimeIdFromCRD($tr_date, $employee_id, $filed_crd);

                    $employee_details->TimeID = $filed_crd->TimeId1;
                }

                //dtr info

                $work_suspension = $attendanceCalendar->getWorkSuspension($tr_date, $employee_details->Division);
                $rendered_logs = $renderedLogService->getRenderedLogs($tr_date, $employee_details);
                $required_logs = $attendanceContext->getRequiredLogs($tr_date, $employee_details, $rendered_logs['dtr_info'], $work_suspension);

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
                $filed_ot = $applicationLookup->getOvertime($tr_date, $employee_details->EmpID, $nextday_rendered_out);

                $filed_ot_desc_nd = $applicationLookup->getOvertimeForNightDiff($tr_date, $employee_details->EmpID, $isNextDayLogOut);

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

                //computations
                $overtime = $timekeepingComputation->computeOverTime($tr_date, $required_logs, $rendered_logs, $filed_ob, $holiday['is_holiday'], $filed_ot, $filed_wfh, $employee_details, $ee_leave);
                $overtime_code = ($overtime > 0) ? $timekeepingCredit->getOTCodes($required_logs, $holiday, $work_suspension) : 0;
                $late = $timekeepingComputation->computeLates($employee_details, $holiday, $rendered_logs, $required_logs, $filed_ob);
                $undertime = $timekeepingComputation->computeUnderTime($employee_details, $required_logs, $holiday, $rendered_logs, $filed_wfh, $filed_time_adjustment, $filed_business_lunch, $filed_ot, $filed_ob);

                $flexi_time = $timekeepingComputation->computeFlexiTime($required_logs, $rendered_logs, $filed_ob, $isFlexi, $holiday['is_holiday']);

                $night_differential = $timekeepingComputation->computeNightDiff($tr_date, $employee_details, $rendered_logs, $required_logs, $filed_ob, $filed_ot_desc_nd, $holiday['is_holiday'], $isFlexi);

                $total_hours_rendered = $timekeepingMath->getTotalHours($rendered_logs['min_and_max_logs']);

                //OBT SL VL EL
                $obt = $timekeepingCredit->computeBusinessTrip($employee_details, $filed_ob, $rendered_logs, $tr_date);
                $sick_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'SICK'), $total_sick_leave, $obt, $filed_ot);

                $vacation_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'VACATION'), $total_vacation_leave, $obt, $filed_ot);
                $emergency_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'EMERGENCY'), $total_vacation_leave, $obt, $filed_ot);

                //PML and BL
                $pm_ternity_leave = count($recordLookup->getLeave($employee_id, $tr_date, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'ATERNITY'))) > 0 ? 1 : 0;
                $bereavement_leave = count($recordLookup->getLeave($employee_id, $tr_date, $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'BEREAVEMENT'))) > 0 ? 1 : 0;

                //BL and SUS
                $business_lunch = is_null($filed_business_lunch) ? 0 : 1;
                $suspension = count($rendered_suspension) > 0 ? 1 : 0;

                //GET WFH
                $work_from_home = $timekeepingCredit->computeWFH($filed_wfh, $required_logs, $employee_details);

                //absent
                $absent = $timekeepingComputation->computeAbsent($tr_date, $employee_details, $required_logs, $rendered_logs, $filed_time_adjustment, $rendered_suspension, $isFlexi, $holiday['is_holiday'], $filed_ob, $filed_ot);

                if (trim($employee_details->eStatus) === 'Probationary') {
                    $bereavement_leave = 0;
                }

                //if with profiled el exemption
                $leaveIsExempted = $recordLookup->isEmergencyLeaveExempted($employee_details->Division, $tr_date);

                if ($leaveIsExempted) {
                    $vacation_leave = $emergency_leave;
                    $emergency_leave = 0;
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
                if ($sick_leave > 0 && $total_sick_leave <= 0 && !$total_hours_rendered >= 8) {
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

                if ($total_vacation_leave <= 0 || $emergency_leave > 0) {
                    $vacation_leave = 0;
                } elseif ($total_vacation_leave == 0.5 && $vacation_leave > 0) {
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
                            if ($vacation_leave >= 0.5 && $absent === 0.5) {
                                $vacation_leave -= $absent;
                                $absent = 0;
                            } elseif ($sick_leave >= 0.5 && $absent === 0.5) {
                                $sick_leave -= $absent;
                                $absent = 0;
                            } elseif ($emergency_leave >= 0.5 && $absent === 0.5) {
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

                    if ($absent >= 1 && $total_hours_rendered >= 3) {
                        $absent = 0.5;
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
                        $undertime = $requiredMins - $renderedMins;

                        if ($undertime >= $halfRequiredMins) {
                            $absent = 1;
                            $undertime = 0;
                        } elseif ($undertime >= 120) {
                            $undertime = 0;
                            $absent = 0.5;
                        } elseif ($undertime < 120) {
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
                            if ($undertime <= 120 && $late <= 120) {
                                $sick_leave = 0;
                                $vacation_leave = 0;
                                $emergency_leave = 0;
                            } else {
                                $undertime = 0;
                                $late = 0;
                            }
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
                    $leave_reset_values = ['sick_leave', 'vacation_leave', 'emergency_leave', 'pm_ternity_leave'];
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

                //boss ramos bawal awop
                if ($employee_details->EmpID == 59 || $employee_details->EmpID == 1113 || $employee_details->EmpID == 1264) {
                    $absent = 0;
                    $undertime = 0;
                    $late = 0;
                }

                $pay_month_and_year = $value;

                //modified
                $modified = 1;

                if ($current_date <= $value) {
                    $modified = 0;
                }
                //added some data to throw to ui
                $data = (array) [
                    "empid" => $employee_id,
                    "in1" => $rendered_logs['renderedLogs']['LOG1']?->format('Y-m-d H:i'),
                    "out1" => $rendered_logs['renderedLogs']['LOG2']?->format('Y-m-d H:i'),
                    "in2" => $rendered_logs['renderedLogs']['LOG3']?->format('Y-m-d H:i'),
                    "out2" => $rendered_logs['renderedLogs']['LOG4']?->format('Y-m-d H:i'),
                    "in1Loc" => $rendered_logs['dtr_info']->in1brcode ? "[" . substr(($rendered_logs['dtr_info']->in1brcode), 8) . "]" : '',
                    "out1Loc" => $rendered_logs['dtr_info']->out1brcode ? "[" . substr(($rendered_logs['dtr_info']->out1brcode), 8) . "]" : '',
                    "in2Loc" => $rendered_logs['dtr_info']->in2brcode ? "[" . substr(($rendered_logs['dtr_info']->in2brcode), 8) . "]" : '',
                    "out2Loc" => $rendered_logs['dtr_info']->out2brcode ? "[" . substr(($rendered_logs['dtr_info']->out2brcode), 8) . "]" : '',
                    "trdate" => $tr_date,
                    "late" => $timekeepingMath->formatNumbers($late),
                    "ut" => $timekeepingMath->formatNumbers($undertime),
                    "otcode" => ($overtime > 0) ? $overtime_code : 0,
                    "ot" => $timekeepingMath->formatNumbers($overtime),
                    "otInfo" => $filed_ot, // Newly Added Jp
                    "nd" => $timekeepingMath->formatNumbers($night_differential),
                    "absent" => $timekeepingMath->formatNumbers($absent),
                    "sl" => $timekeepingMath->formatNumbers($sick_leave),
                    "slInfo" => $slInfo,
                    "noSL" => $noSL,
                    "el" => $timekeepingMath->formatNumbers($emergency_leave),
                    "elInfo" => $elInfo,
                    "noEL" => $noEL,
                    "vl" => $timekeepingMath->formatNumbers($vacation_leave),
                    "vlInfo" => $vlInfo,
                    "noVL" => $noVL,
                    "bl" => $timekeepingMath->formatNumbers($bereavement_leave),
                    "blInfo" => $recordLookup->getLeave($employee_details->EmpID, $tr_date, 'BEREAVEMENT'), // Newly Added Jp
                    "pl" => $employee_details->Sex == 'Male' ? $timekeepingMath->formatNumbers($pm_ternity_leave) : 0,
                    "ml" => $employee_details->Sex == 'Female' ? $timekeepingMath->formatNumbers($pm_ternity_leave) : 0,
                    "sus" => $timekeepingMath->formatNumbers($suspension),
                    "ob" => $timekeepingMath->formatNumbers($obt),
                    "obInfo" => [$filed_ob], // Newly Added Jp
                    "wfh" => $timekeepingMath->formatNumbers($work_from_home),
                    "wfhInfo" => $filed_wfh, // Newly Added Jp
                    "timeid" => $rendered_logs['dtr_info']->timeid,
                    "hol" => (float) $holiday['is_holiday'] == true ? 1 : 0,
                    "pmonth" => $pay_month_and_year->modify('first day of next month')->format('F'),
                    "pyear" => $pay_month_and_year->modify('first day of next month')->format('Y'),
                    "Remarks" => $rendered_logs['dtr_info']?->Remarks,
                    'worksus' => is_null($work_suspension) ? 0 : 1,
                    'wsus' => is_null($work_suspension) ? 0 : 1,
                    'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                    'is_work_sus' => is_null($work_suspension) ? 0 : 1,
                    'is_early_dismissal' => !empty($early_dismissal) ? 1 : 0,
                    'is_business_lunch' => $business_lunch,
                    "next_day_out" => $required_logs['schedule']->NextDayLogOut,
                    'modified' => $modified,
                ];

                array_push($final_array, $data);
            }

            return (object) ['rows' => $final_array, 'is_finalized' => 0];
        } catch (Exception $e) {
            return (object) ['rows' => [], 'is_finalized' => 0];
        }
    }

    public function getFinalizedDTR(string $employee_id, object $date_periods)
    {
        $final_array = array();
        $applicationLookup = app(TimekeepingApplicationLookupService::class);
        $attendanceContext = app(TimekeepingAttendanceContextService::class);
        $timekeepingMath = app(TimekeepingMathService::class);
        $renderedLogService = app(TimekeepingRenderedLogService::class);
        $recordLookup = app(TimekeepingRecordLookupService::class);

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

        if ($temp_dtr_final->isNotEmpty() || $dtr_final->isNotEmpty()) {

            $dtr_details = $temp_dtr_final->isNotEmpty() ? $temp_dtr_final : $dtr_final;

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

                $data = (object) [
                    "empid" => $value['empid'],
                    "in1" => $value['in1'],
                    "out1" => $value['out1'],
                    "in2" => $value['in2'],
                    "out2" => $value['out2'],
                    "in1Loc" => $rendered_logs['dtr_info']->in1brcode ? "[" . substr(($rendered_logs['dtr_info']->in1brcode), 8) . "]" : '',
                    "out1Loc" => $rendered_logs['dtr_info']->out1brcode ? "[" . substr(($rendered_logs['dtr_info']->out1brcode), 8) . "]" : '',
                    "in2Loc" => $rendered_logs['dtr_info']->in2brcode ? "[" . substr(($rendered_logs['dtr_info']->in2brcode), 8) . "]" : '',
                    "out2Loc" => $rendered_logs['dtr_info']->out2brcode ? "[" . substr(($rendered_logs['dtr_info']->out2brcode), 8) . "]" : '',
                    "trdate" => $value['trdate'],
                    "late" => $timekeepingMath->formatNumbers($value['late']),
                    "ut" => $timekeepingMath->formatNumbers($value['ut']),
                    "otcode" => $value['ot'] > 0 ? $value['otcode'] : 0,
                    "ot" => $timekeepingMath->formatNumbers($value['ot']),
                    "otInfo" => $filed_ot, // Newly Added Jp
                    "nd" => $timekeepingMath->formatNumbers($value['nd']),
                    "absent" => $timekeepingMath->formatNumbers($value['absent']),
                    "sl" => $timekeepingMath->formatNumbers($value['sl']),
                    "slInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'SICK'), // Newly Added Jp
                    "noSL" => 0,
                    "el" => $timekeepingMath->formatNumbers($value['el']),
                    "elInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'EMERGENCY'), // Newly Added Jp
                    "noEL" => 0,
                    "vl" => $timekeepingMath->formatNumbers($value['vl']),
                    "vlInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'VACATION'), // Newly Added Jp
                    "noVL" => 0,
                    "bl" => $timekeepingMath->formatNumbers($value['bl']),
                    "blInfo" => $recordLookup->getLeave($value['empid'], $value['trdate'], 'BEREAVEMENT'), // Newly Added Jp
                    "pl" => $timekeepingMath->formatNumbers($value['pl']),
                    "ml" => $timekeepingMath->formatNumbers($value['ml']),
                    "sus" => $timekeepingMath->formatNumbers($value['sus']),
                    "ob" => $timekeepingMath->formatNumbers($value['ob']),
                    "obInfo" => [$filed_ob],
                    "wfh" => $timekeepingMath->formatNumbers($value['wfh']),
                    "wfhInfo" => $filed_wfh,
                    "timeid" => (float) $value['timeid'],
                    "hol" => (float) $value['hol'],
                    "pmonth" => $value['pmonth'],
                    "pyear" => $value['pyear'],
                    "Remarks" => trim($recordLookup->getTKRemarks($value['empid'], $value['trdate'])?->remarks),
                    'worksus' => (float) $value['worksus'],
                    'is_rest_day' => $required_logs['no_of_logs'] === 0 ? 1 : 0,
                    'is_work_sus' => is_null($work_suspension) ? 0 : 1,
                    'is_early_dismissal' => !empty($early_dismissal) ? 1 : 0,
                    'is_business_lunch' => is_null($filed_business_lunch) ? 0 : 1,
                    "next_day_out" => $required_logs['schedule']->NextDayLogOut,
                ];

                array_push($final_array, $data);
            }

            return (object) ['rows' => $final_array, 'is_finalized' => 1];
        }

        return (object) ['rows' => [], 'is_finalized' => 0];
    }
}
