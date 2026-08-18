<?php

namespace App\Http\Controllers\Payroll;

use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\Notification;
use App\Models\Libraries\LateArrivalConsiderationHist;
use App\Models\Libraries\EarlyDismissal;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\RefinalizationRequest;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\tEmployeeStatus;
use App\Models\Reports\HRTmane;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AttendanceSummaryCtrl extends Controller
{
    //
    public function finalizationOfDTR(Request $request)
    {
        set_time_limit(0);

        //variables for summary
        //pay month from UI is -1 because we extract the timelogs from the past month and then set the pay month to the current
        //date handling
        //date handling
        $pay_month_name = DateTime::createFromFormat('!m', intval($request->pay_month))->format('F');

        $date_periods = $this->dateRangeHandler($request->pay_month <= 1 ? $request->pay_year - 1 : $request->pay_year, $request->pay_month <= 1 ? 12 : $request->pay_month - 1);

        $total_days_of_month = date('t', strtotime($date_periods->start_period));

        $is_processed = PayMaster::where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $request->pay_year)
            ->where('spay', '=', 1)
            ->first();

        if (!empty($is_processed)) {
            //start of process (check if already extracted);
            $processed_summarized_dtr = $this->fetchExtractedData($request, $pay_month_name);

            //end process, return already finalized dtr to avoid re extracting which takes awfully long
            return response()->json(['message' => 'Data has already been processed!', 'data' => $processed_summarized_dtr, 'status' => 200], 200);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Finalization of ' . $request->pay_freq . ' - ' . $request->division . ' on pay period - month of ' . $pay_month_name . ' on year ' . $request->pay_year,
            'UserID' => $request?->UserID ? $request->UserID : '',
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $details = (object) [
            'pmonth' => $pay_month_name,
            'pyear' => $request->pay_year,
            'division' => trim($request->division),
            'pay_freq' => $request->pay_freq,
        ];

        $this->reFinalizeDTR($details);

        $this->updatePayrollStatus($request);

        $end_period = $date_periods->end_period;
        $new_date = strtotime('+1 month', strtotime($end_period));

        //fetch finalized data from tk to extract attendance summary
        $emp_included = TempDTRFinal::select('tempDtrFinal.empid', 'tEmployee.wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tempDtrFinal.empid')
            ->where('tEmployee.eRem', 'Active')
            ->where('tEmployee.division', '=', trim($request->division))
            ->where('tEmployee.PayFreq', '=', trim($request->pay_freq))
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->where(function ($query) use ($new_date) {
                $query->where('tEmployee.PayrollCutoff', '=', null)
                    ->orWhere('tEmployee.PayrollCutoff', '<=', date('Y-m-15', ($new_date)));
            })
            ->whereBetween('tempDtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->distinct('tempDtrFinal.empid')
            ->orderBy('tempDtrFinal.empid', 'asc')
            ->get();

        //empty DTR Final
        if (count($emp_included) == 0) {
            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'ATTENDANCE EXTRACTION of ' . $request->pay_freq . ' - ' . $request->division,
            'UserID' => $request->UserID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        DB::beginTransaction();
        //if dtr final has entries then loop through each individual employee
        foreach ($emp_included as $emp) {
            $division = trim($emp->Division);
            $employee_name = trim($emp->wname);
            $employee_payfreq = trim($emp->PayFreq);
            $employee_id = trim($emp->empid);
            $time_id = $emp->TimeID;

            $sum_val = TempDTRFinal::select(
                DB::raw("SUM(wsus) as sum_wsus"),
                DB::raw("SUM(ob) as sum_ob"),
                DB::raw("SUM(sus) as sum_sus"),
                DB::raw("SUM(absent) as sum_absent"),
                DB::raw("SUM(late) as sum_late"),
                DB::raw("SUM(nd) as sum_nd"),
                DB::raw("SUM(ut) as sum_ut"),
                DB::raw("SUM(hol) as sum_hol"),
                DB::raw("SUM(vl) as sum_vl"),
                DB::raw("SUM(el) as sum_el"),
                DB::raw("SUM(sl) as sum_sl"),
                DB::raw("SUM(bl) as sum_bl"),
                DB::raw("SUM(pl) as sum_pl"),
                DB::raw("SUM(ml) as sum_ml"),
                DB::raw("SUM(wfh) as sum_wfh"),
                DB::raw("SUM(mcl) as sum_mcl"),
            )
                ->where('empid', '=', $employee_id)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->first();

            //cut off and employee details
            $employee_details = (object) ['empid' => $employee_id, 'time_id' => $time_id, 'wname' => $employee_name, 'pay_freq' => trim($employee_payfreq), 'pyear' => trim($request->pay_year), 'pmonth' => trim($pay_month_name), 'total_days' => $total_days_of_month, 'division' => trim($division), 'month_number' => $request->pay_month, 'date_periods' => $date_periods];

            $is_new_hire = $this->checkIfNewHire($date_periods, $employee_id, $employee_payfreq);

            //Review all sum val and adjust according to rd/hol/ob/wfh/abs/sus
            if (!$is_new_hire) {
                //added this condition
                $this->getOvertimeDetails($employee_id, $date_periods, $request->pay_year, $pay_month_name, $request->division);
            }

            $final_data = $this->getDTRrecords($employee_id, $date_periods, $sum_val, $employee_details, $is_new_hire);

            try {
                //add

                AttendanceSummary::create($final_data);
                //add ot details

            } catch (QueryException $ex) {
                DB::rollBack();
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }
        DB::commit();
        //return attendance summary after insertion
        $processed_summarized_dtr = $this->fetchExtractedData($request, $pay_month_name);

        return response()->json(['message' => 'DTR has been successfully extracted!', 'data' => $processed_summarized_dtr, 'status' => 200], 200);
    }

    public function getDTRrecords($employee_id, object $date_periods, object $sum_val, object $employee_details, bool $is_new_hire)
    {
        $dtr_records = TempDTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')->get();

        $additional_data = $this->getDaysWorked($dtr_records, $sum_val, $employee_details, $date_periods, $is_new_hire);

        return $additional_data;
    }

    public function getHolidays($tr_date)
    {
        //fetch if transaction date is a holiday
        $holiday = Holiday::where('CalDate', '=', $tr_date)->get();

        return $holiday;
    }

    public function getOvertimeDetails($empid, object $date_periods, $pay_year, $pay_month, $division)
    {
        $ot_rendered = TempDTRFinal::select('tempDtrFinal.otcode', 'lbovtype.ovdesc', 'tempDtrFinal.ot as overtime_minutes')
            ->join('lbovtype', 'lbovtype.ovid', '=', 'tempDtrFinal.otcode')
            ->where('tempDtrFinal.empid', '=', $empid)
            ->where('tempDtrFinal.otcode', '>', 0)
            ->whereBetween('tempDtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->get();

        foreach ($ot_rendered as $ot) {
            $ot_details = OTDetails::where('pmonth', '=', $pay_month)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $empid)
                ->where('ot_code', '=', $ot->otcode)
                ->first();

            $under_8 = 0;
            $excess_8 = 0;
            $total = $ot->overtime_minutes;

            if ($ot->otcode == 1) {
                $under_8 = $ot->overtime_minutes;
                $excess_8 = 0;
            } else {
                if ((float) $ot->overtime_minutes > 480) {
                    $under_8 += 480;
                    $excess_8 += (float) $ot->overtime_minutes - 480;
                } else {
                    $under_8 += (float) $ot->overtime_minutes;
                }
            }

            if (is_null($ot_details)) {
                $data = ['total_minutes' => $total, 'under_8' => $under_8, 'excess_8' => $excess_8, 'ot_code' => $ot->otcode, 'ov_desc' => trim($ot->ovdesc), 'pyear' => $pay_year, 'pmonth' => trim($pay_month), 'division' => trim($division)];
                OTDetails::create($data + ['empid' => $empid]);
            } else {
                $data = ['total_minutes' => $total + $ot_details->total_minutes, 'under_8' => $under_8 + $ot_details->under_8, 'excess_8' => $excess_8 + $ot_details->excess_8];
                OTDetails::where('uid', '=', $ot_details->uid)->update($data);
            }
        }
    }

    public function getOvertimeRendered($empid, object $date_periods)
    {
        //count overtime on each type
        $rd_ot = TempDTRFinal::select('otcode as rd_ot')
            ->where('ot', '>=', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        $legal_ot = TempDTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        $special_ot = TempDTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        //less than 8 hours
        //count overtime on each type
        $rd_less_8_ot = TempDTRFinal::select('otcode as rd_ot')
            ->where('ot', '<', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        $legal_less_8_ot = TempDTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        $special_less_8_ot = TempDTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        return ['rd_ot' => $rd_ot, 'special_ot' => $special_ot, 'legal_ot' => $legal_ot, 'rd_less_8_ot' => $rd_less_8_ot, 'legal_less_8_ot' => $legal_less_8_ot, 'special_less_8_ot' => $special_less_8_ot];
    }

    public function getDaysWorked(object $dtr_records, object $sum_val, object $employee_details, object $date_periods, bool $is_new_hire)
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
            $ob = (float) $dtr->ob;
            $ot = (float) $dtr->ot;
            $wfh = (float) $dtr->wfh;
            $sus = (float) $dtr->sus;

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

                //if semi and is rd/holiday deduct ob to prevent overpayment
                //remove ob if restday or holiday on ot semi monthly
                if ($rest_days == $today || $is_holiday == 1) {
                    if (trim($employee_details->pay_freq) == 'Semi-Monthly' && $ot > 0 && $ob > 0) {
                        $ob = 0;
                    }
                }
                //

                //HOLIDAY WORK
                //if inside holiday, deduct ob,wfh,rd,sus count
                if ($is_holiday >= 1 && $sus <= 0) {

                    if ($ob > 0) {
                        $total_ob -= $ob;
                    }

                    if ($wfh > 0) {
                        $total_wfh -= $wfh;
                    }

                    if ($rest_days == $today) {

                        $total_rest_days -= 1;
                    }

                    $holidates = [];

                    //check holiday type
                    if (!empty($holiday)) {
                        //loop through holidays and check if local or national
                        foreach ($holiday as $data) {
                            if (trim($data->Branch) == trim($employee_details->division) || $data->Branch == null) {
                                $holiday_type = trim($data->HolType);
                                $holidate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->CalDate)));

                                if ($sus > 0) {
                                    continue;
                                }

                                //check if date was ran down, avoid double
                                if (in_array($holidate, $holidates)) {
                                    continue;
                                }

                                $holidates[] = $holidate;

                                if ($holiday_type == "Legal") {
                                    $legal_holiday += 1;
                                } elseif ($holiday_type == "Special") {
                                    $special_holiday += 1;
                                }
                            }
                        }
                    }
                } else {
                    //deduct total rest day if employee has ot today
                    if ($rest_days == $today && $sus > 0) {
                        $total_rest_days = $total_rest_days;
                    } elseif ($rest_days == $today && ($ot_code == 2 || $ot_code == 4 || $ot_code == 5 || $ot_code == 8)) {
                        //if ob is 0.5
                        if ($ob >= 0.5) {
                            $total_rest_days -= $ob;
                        } else {
                            $total_rest_days -= 1;
                        }
                    } elseif ($rest_days == $today && $ob >= 0.5) {
                        $total_rest_days -= $ob;
                    }

                    if ($ob >= 0.5 && $wfh >= 0.5) {
                        if ($ob == 1 && $wfh == 1) {
                            $total_ob -= 1;
                        }

                        if ($ob == 0.5 && $wfh == 0.5) {
                            $total_ob -= 0.5;
                        }
                    }
                }
            }
            //end loop
        }

        $special_holiday -= $ot_rendered['special_ot'];
        $legal_holiday -= $ot_rendered['legal_ot'];

        $less_8_discreps = 0;

        //remove issue: + $ot_rendered['legal_less_8_ot']  + $ot_rendered['special_less_8_ot'] added back the less 8 ot (overpayment issue march 2026)
        if (trim($employee_details->pay_freq) == 'Semi-Monthly') {
            $less_8_discreps = $ot_rendered['rd_less_8_ot'];
        }

        $discreps = $sum_val->sum_absent + $total_ob + $sum_val->sum_sus + $total_rest_days +
            $sum_val->sum_vl + $sum_val->sum_el + $sum_val->sum_sl + $sum_val->sum_bl + $total_wfh + $sum_val->sum_ml + $sum_val->sum_mcl +
            $sum_val->sum_pl + $special_holiday + $legal_holiday + $ot_rendered['legal_ot'] + $ot_rendered['special_ot'] +
            $ot_rendered['rd_ot'] + $less_8_discreps;

        //add up total days worked
        $total_days_worked = (float) $employee_details->total_days - (float) $discreps;

        if (trim($employee_details->pay_freq) == 'Semi-Monthly' && $is_new_hire) {
            $new_hire_attendance = $this->isNewlyHired($employee_details);

            return $new_hire_attendance;
        }

        $final_data = array(
            'empid' => trim($employee_details->empid),
            'wname' => trim($employee_details->wname),
            'days_work' => $total_days_worked,
            'absent' => $sum_val->sum_absent,
            'suspension' => $sum_val->sum_sus,
            'late' => $sum_val->sum_late,
            'ot_count' => $ot_rendered['rd_ot'] + $ot_rendered['rd_less_8_ot'],
            'undertime' => $sum_val->sum_ut,
            'night_diff' => $sum_val->sum_nd,
            'work_from_home' => $total_wfh,
            'official_business' => $total_ob,
            'work_suspension' => $sum_val->sum_wsus,
            'vacation_leave' => $sum_val->sum_vl,
            'emergency_leave' => $sum_val->sum_el,
            'sick_leave' => $sum_val->sum_sl,
            'paternity_leave' => $sum_val->sum_pl,
            'maternity_leave' => $sum_val->sum_ml,
            'magna_carta_leave' => $sum_val->sum_mcl,
            'bereavement_leave' => $sum_val->sum_bl,
            'unrendered_SH' => $special_holiday,
            'rendered_SH' => $ot_rendered['special_ot'],
            'unrendered_LH' => $legal_holiday,
            'rendered_LH' => $ot_rendered['legal_ot'],
            'rest_days' => $total_rest_days,
            'total' => $employee_details->total_days,
            'pmonth' => trim($employee_details->pmonth),
            'pyear' => trim($employee_details->pyear),
            'division' => trim($employee_details->division),
            'pay_freq' => trim($employee_details->pay_freq),
        );

        return $final_data;
    }

    // public function setAdjustment($EmpID, $UserID, $date_periods)
    // {
    //     $start = date('Y-m-d', strtotime('+1 month', strtotime($date_periods->start_period)));
    //     $end = date('Y-m-d', strtotime('+1 month', strtotime($date_periods->start_period)));

    //     $adjustment = AdjustmentRequest::create(
    //         [
    //             'dateencode' => date('Y-m-d h:i:s'),
    //             'encodedby' => $UserID . ' | AUTO ADJUSTED BY ATTENDANCE SUMMARY | ' . date('h:i:s'),
    //             'startperiod' => date('Y-m-d', $start),
    //             'endperiod' => date('Y-m-d', $end),
    //         ] +
    //             $request->all(),
    //     );

    //     //insert into adjdetails
    //     AdjustmentDetails::create(
    //         [
    //             'AdjID' => $adjustment->adjid,
    //             'EmpID' => $EmpID,
    //             'Approver' => 350,
    //             'ApprLevel' => 2,
    //             'Trdate' => $start,
    //             'noted' => 'Auto Adjust from Attendance Summary',
    //             'HrId' =>  $UserID,
    //         ]
    //     );

    //     $history_data = (object) [
    //         'program_name' => 'PeopleHub',
    //         'action_type' => 'Adjustment Request Entry from Attendance Summary with ADJ#:' . $adjustment->adjid,
    //         'UserID' => $UserID,
    //     ];

    //     app(TransactionHistoryService::class)->record($history_data);
    // }

    public function checkIfNewHire($date_period, $empid, $employee_payfreq)
    {
        $is_true = false;

        $start_period = date('Y-m-01', strtotime($date_period->start_period));
        $end_period = date('Y-m-t', strtotime($date_period->start_period));

        $check_if_new_hire = tEmployee::whereBetween(DB::raw('CAST(dHired as date)'), [$start_period, $end_period])
            ->where('empid', '=', $empid)
            ->first();

        if (!empty($check_if_new_hire) && $employee_payfreq == 'Semi-Monthly') {
            $is_true = true;
        }

        return $is_true;
    }

    public function isNewlyHired(object $employee_details)
    {
        $final_data = array(
            'empid' => trim($employee_details->empid),
            'wname' => trim($employee_details->wname),
            'days_work' => 26,
            'absent' => 0,
            'suspension' => 0,
            'late' => 0,
            'ot_count' => 0,
            'undertime' => 0,
            'night_diff' => 0,
            'work_from_home' => 0,
            'official_business' => 0,
            'work_suspension' => 0,
            'vacation_leave' => 0,
            'emergency_leave' => 0,
            'sick_leave' => 0,
            'paternity_leave' => 0,
            'maternity_leave' => 0,
            'bereavement_leave' => 0,
            'magna_carta_leave' => 0,
            'unrendered_SH' => 0,
            'rendered_SH' => 0,
            'unrendered_LH' => 0,
            'rendered_LH' => 0,
            'rest_days' => $employee_details->total_days - 26,
            'total' => $employee_details->total_days,
            'pmonth' => trim($employee_details->pmonth),
            'pyear' => trim($employee_details->pyear),
            'division' => trim($employee_details->division),
            'pay_freq' => trim($employee_details->pay_freq),
        );

        return $final_data;
    }

    public function fetchExtractedData(object $request, $pay_month_name)
    {
        $merged_attendance_and_ot = array();

        //fetch all data included in extraction
        $data = AttendanceSummary::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $request->pay_year)
            ->where('division', '=', trim($request->division))
            ->where('pay_freq', '=', trim($request->pay_freq))
            ->orderBy('wname')
            ->get();

        //attach ot details para hindi mahirapan si marvin
        foreach ($data as $ot) {
            $ot_details = OTDetails::where('empid', '=', $ot->empid)
                ->where('pmonth', '=', trim($pay_month_name))
                ->where('pyear', '=', $request->pay_year)
                ->where('division', '=', trim($request->division))
                ->get();

            array_push($merged_attendance_and_ot, ['attendance' => $ot] + ['ot' => $ot_details]);
        }

        return $merged_attendance_and_ot;
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pmonth = $pay_month;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-d', strtotime($pay_year . '-' . $pmonth . '-' . '01'));
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function updatePayrollStatus($request)
    {
        $pay_month = $request->pay_month;
        $pay_year = $request->pay_year;

        $date_periods = $this->dateRangeHandler($pay_year, $pay_month);

        // -1 month on start period
        $start_period = date('Y-m-d', strtotime('-1 month ' . $date_periods->start_period));
        $end_period = $date_periods->end_period;

        tEmployeeStatus::where(function ($query) use ($start_period, $end_period) {
            $query->whereBetween('tEmployee_status.include', [$start_period, $end_period])
                ->orWhereBetween('tEmployee_status.exclude', [$start_period, $end_period]);
        })
            ->where(DB::raw("COALESCE(tEmployee_status.cancel,0)"), '=', 0)
            ->update(['Posted' => 0, 'postdate' => '']);

        $employee_info = tEmployeeStatus::select('empid')
            ->where('posted', '=', 0)
            ->where(DB::raw("COALESCE(tEmployee_status.cancel,0)"), '=', 0)
            ->where(function ($query) use ($start_period, $end_period) {
                $query->whereBetween('tEmployee_status.include', [$start_period, $end_period])
                    ->orWhereBetween('tEmployee_status.exclude', [$start_period, $end_period]);
            })
            ->distinct('empid')
            ->orderBy('empid', 'asc')
            ->get();

        foreach ($employee_info as $emp) {
            $status = tEmployeeStatus::select(DB::raw("CAST(payrollcutoff as DATETIME) as payrollcutoff"), 'in_payroll')
                ->where('empid', '=', $emp->empid)
                ->where('posted', '=', 0)
                ->where(DB::raw("COALESCE(tEmployee_status.cancel,0)"), '=', 0)
                ->where(function ($query) use ($start_period, $end_period) {
                    $query->whereBetween('tEmployee_status.include', [$start_period, $end_period])
                        ->orWhereBetween('tEmployee_status.exclude', [$start_period, $end_period]);
                })
                ->orderBy('uid', 'desc')
                ->first();

            if (empty($status)) {
                continue;
            }

            tEmployee::where('empid', '=', $emp->empid)
                ->update(['PayrollCutoff' => ($status->in_payroll == 1) ? ($status->payrollcutoff) : null, 'payrollinclusion' => $status->in_payroll]);

            tEmployeeStatus::where('empid', '=', $emp->empid)
                ->where('posted', '=', 0)
                ->where(DB::raw("COALESCE(tEmployee_status.cancel,0)"), '=', 0)
                ->where(function ($query) use ($start_period, $end_period) {
                    $query->whereBetween('tEmployee_status.include', [$start_period, $end_period])
                        ->orWhereBetween('tEmployee_status.exclude', [$start_period, $end_period]);
                })
                ->update(['posted' => 1, 'postdate' => date('Y-m-d')]);
        }
    }

    public function getCutOff($year)
    {
        $all_summary = AttendanceSummary::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
            DB::raw('RTRIM(pay_freq) as pay_freq'),
            DB::raw('RTRIM(division) as division')
        )
            ->where('pyear', '=', $year)
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->orderBy('division', 'asc')
            ->get();

        return response($all_summary, 200);
    }

    public function reFinalizeDTR(object $details)
    {
        $conditions = [
            ['pmonth', '=', $details->pmonth],
            ['pyear', '=', $details->pyear],
            ['division', '=', $details->division],
        ];

        // Fetch employee IDs based on conditions
        $attendanceEmpIds = AttendanceSummary::where($conditions)
            ->where('pay_freq', '=', $details->pay_freq)
            ->pluck('empid')
            ->toArray();

        if (!empty($attendanceEmpIds)) {
            // Delete OT Details
            OTDetails::where($conditions)
                ->whereIn('empid', $attendanceEmpIds)
                ->delete();

            // Delete Attendance Summary
            AttendanceSummary::where($conditions)
                ->where('pay_freq', '=', $details->pay_freq)
                ->whereIn('empid', $attendanceEmpIds)
                ->delete();
        }
    }

    public function getAbsencesReport($month, $year, $UserID)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'EXTRACTED SUMMARY OF ABSENCES',
            'UserID' => $UserID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $data = AttendanceSummary::select(
            DB::raw("RTRIM(tSummOfAttendance.Division) as Division"),
            DB::raw("SUM(tSummOfAttendance.absent) as sum_absent"),
            DB::raw("SUM(tSummOfAttendance.suspension) as sum_suspension"),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tEmployee.eRem', 'Active')
            ->where('tSummOfAttendance.pmonth', $month)
            ->where('tSummOfAttendance.pyear', $year)
            ->groupBy('tSummOfAttendance.Division')
            ->orderBy('tSummOfAttendance.Division')
            ->get();

        return response()->json($data);
    }

    public function getTMANEReport($month, $year, $UserID)
    {
        set_time_limit(0);
        $pay_month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $date_periods = $this->dateRangeHandler($month <= 1 ? $year - 1 : $year, $month <= 1 ? 12 : $month - 1);

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'EXTRACTED TOTAL MONTHLY AVG NO. OF EMPLOYEES ' . $pay_month_name . ' - ' . $year,
            'UserID' => $UserID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $total = $this->getTMANE($pay_month_name, $year);

        $tmane_table = HRTmane::where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $year);

        if (!empty($tmane_table->first())) {
            $tmane_table->update(['ho' => $total['ho'], 'branch' => $total['branch']]);
        } else {
            HRTmane::create(['ho' => $total['ho'], 'branch' => $total['branch'], 'pmonth' => $pay_month_name, 'pyear' => $year]);
        }

        $report_details = (array) [
            'TARDINESS' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of late employees',
                    'freq' => 'Frequency',
                    'total' => 'Total man-hours-lost'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'SUSPENSION' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of suspended employees',
                    'total' => 'Total man-hours-lost'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'ABSENTEEISM' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of absent employees',
                    'total' => 'Total man-hours-lost'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'SICK LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'VACATION LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'MATERNITY LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'PATERNITY LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'BEREAVEMENT LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'MAGNA CARTA LEAVE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who availed',
                    'total' => 'Number of man-days availed'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'PERFECT ATTENDANCE' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees',
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
            'OVERTIME' => (array) [
                'categ' => (array) [
                    'ee_count' => 'Number of employees who worked overtime',
                    'total' => 'Total O.T hours worked'
                ],
                'details' => (array) [
                    'ho' => [],
                    'branch' => [],
                ]
            ],
        ];

        foreach ($report_details as $type_key => $types) {
            //type
            //send array of monthly and semi to query builder
            foreach ($types['details'] as $key => $value) {
                $result = $this->queryBuilder($type_key, $date_periods, $key);

                $report_details[$type_key]['details'][$key] = $result;
            }
        }

        $signatories = (object) [
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
            'noted' => app(EmployeeLookupService::class)->getEmployeeDetails(350),
        ];

        $pdf = Pdf::loadView('TimeKeeper.print_tmane_report', ['tmane' => $total, 'all' => $report_details, 'date_period' => $date_periods, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream('TMANE_REPORT-.' . $pay_month_name . '-' . $year . ".pdf"); // ->download
    }

    public function queryBuilder($type, $date_periods, $key)
    {
        if ($type == 'PERFECT ATTENDANCE') {
            $data = $this->perfectAttendance($date_periods, $key);

            return $data;
        }

        $queries = (array) [
            'TARDINESS' => (object) ['query' => 'AND (DtrFinal.late > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(late) as freq, FLOOR(SUM(late) / 60) as total'],
            'SUSPENSION' => (object) ['query' => ' AND (DtrFinal.sus > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(sus) as freq, SUM(sus) as total'],
            'ABSENTEEISM' => (object) ['query' => ' AND (DtrFinal.absent>0 and DtrFinal.Excused=0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(absent) as freq, SUM(absent) as total'],
            'SICK LEAVE' => (object) ['query' => ' AND (DtrFinal.sl > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(sl) as freq, SUM(sl) as total'],
            'VACATION LEAVE' => (object) ['query' => ' AND (DtrFinal.vl > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(vl) as freq, SUM(vl) as total'],
            'MATERNITY LEAVE' => (object) ['query' => ' AND (DtrFinal.ml > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(ml) as freq, SUM(ml) as total'],
            'PATERNITY LEAVE' => (object) ['query' => ' AND (DtrFinal.pl > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(pl) as freq, SUM(pl) as total'],
            'MAGNA CARTA LEAVE' => (object) ['query' => ' AND (DtrFinal.mcl > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(mcl) as freq, SUM(mcl) as total'],
            'BEREAVEMENT LEAVE' => (object) ['query' => ' AND (DtrFinal.bl > 0)', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(bl) as freq, SUM(bl) as total'],
            'OVERTIME' => (object) ['query' => 'AND DtrFinal.ot > 0', 'select' => 'COUNT(DISTINCT(empid)) as ee_count, COUNT(ot) as freq, FLOOR(SUM(ot) / 60) as total'],
        ];

        $select_cols =
            'DTRFinal.trdate,
                    COALESCE(DTRFinal.late, 0) as late,
                    COALESCE(DTRFinal.sus, 0) as sus,
                    COALESCE(DTRFinal.absent, 0) as absent,
                    COALESCE(DTRFinal.sl, 0) as sl,
                    COALESCE(DTRFinal.el, 0) as el,
                    COALESCE(DTRFinal.vl, 0) as vl,
                    COALESCE(DTRFinal.pl, 0) as pl,
                    COALESCE(DTRFinal.mcl, 0) as mcl,
                    COALESCE(DTRFinal.ml, 0) as ml,
                    COALESCE(DTRFinal.bl, 0) as bl,
                    COALESCE(DTRFinal.ot, 0) as ot';

        $query = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT
                        DTRFinal.empid as empid,
                        tEmployee.Division,
                         " . $select_cols . "

                  FROM DTRFinal
                  LEFT JOIN tEmployee
                  ON DTRFinal.empid = tEmployee.EmpID
                  WHERE DTRFinal.trdate between ? and ?
                 " . $queries[$type]->query . "
                ) as unique_entries"));

        $query->selectRaw(
            $queries[$type]->select
        );

        $data = $query->setBindings([$date_periods->start_period, $date_periods->end_period])
            ->where('Division', $key == 'ho' ? '=' : '!=', 'Eternal Gardens - Head Office')
            ->first();

        return $data;
    }

    public function getTMANE($month, $year)
    {
        $data = (array) ['ho' => '', 'branch' => ''];

        foreach ($data as $key => &$value) {
            $monthlies = PayMaster::selectRaw("count(DISTINCT(tPayMaster.empid)) as count")
                ->where('tPayMaster.Division', $key == 'ho' ? '=' : '!=', 'Eternal Gardens - Head Office')
                ->where('pmonth', '=', $month)
                ->where('pyear', '=', $year)
                ->first();

            $semi = SMPayMaster::selectRaw("count(DISTINCT(tSMPayMaster.empid)) as count")
                ->leftJoin('tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.EmpID')
                ->where('tEmployee.Division', $key == 'ho' ? '=' : '!=', 'Eternal Gardens - Head Office')
                ->where('pmonth', '=', $month)
                ->where('pyear', '=', $year)
                ->first();

            $value = $monthlies->count + $semi->count;
        }

        return $data;
    }

    public function perfectAttendance($date_periods, $key)
    {
        $employee_attendance = array();
        $discrepancies = array();

        $Employees = EmployeeInformation::select('EmpID', DB::raw('RTRIM(Wname)'), 'Division', 'PayFreq')
            ->where('LevelID', '>=', 3)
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
                ->whereIn('LeaveType', ['SL', 'EL', 'ML', 'PL', 'BL', 'MCL'])
                ->whereBetween('StartDate', [$date_periods->start_period, $date_periods->end_period])
                ->first();

            //check leavehist checker
            if (empty($with_leave)) {
                //then check attendance
                $dtr = DTRFinal::select(
                    DB::raw('SUM(late+absent+sus+ut+wfh) as total_discreps'),
                    'late',
                    'sl',
                    'sus',
                    'ut',
                    'absent',
                    'trdate',
                    'wfh',
                    'vl',
                )
                    ->where('empid', '=', $ee->EmpID)
                    ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                    ->groupBy('trdate', 'sl', 'sus', 'absent', 'late', 'wfh', 'ut', 'vl')
                    ->get();

                //loop dtr to get info
                foreach ($dtr as $records) {
                    $trdate = date('Y-m-d', strtotime($records->trdate));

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
                        } else if ((float) $records->vl >= 0.5) {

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

        $ee = EmployeeInformation::selectRaw('COUNT(EmpID) as total')
            ->whereIn('EmpID', $final_emp)
            ->where('Division', $key == 'ho' ? '=' : '!=', 'Eternal Gardens - Head Office')
            ->first();

        return (object) ['ee_count' => $ee->total, 'freq' => 0, 'total' => 0];
    }

    protected $rules = [
        'pay_month' => ['required'],
        'pay_year' => ['required'],
        'division' => ['required'],
    ];

    protected $messages = [
        'pay_month.required' => 'Please indicate pay month!',
        'pay_year.required' => 'Please indicate pay year!',
        'division.required' => 'Please indicate division!',
    ];

    public function requestForRefinalization(Request $request)
    {
        $pay_month_name = DateTime::createFromFormat('!m', intval($request->pay_month))->format('F');

        $is_processed = PayMaster::where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $request->pay_year)
            ->first();

        if (!empty($is_processed)) {
            //end process
            return response()->json(['message' => 'Data has already been processed, can`t request for refinalization!'], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Request for re-finalization of ' . $request->division . ' division(s) on pay period - month of ' . $pay_month_name . ' on year ' . $request->pay_year,
            'UserID' => $request?->UserID ? $request->UserID : '',
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $check_if_requested = $this->checkIfDuplicate($request);

        if ($check_if_requested) {
            return response()->json(['message' => 'This request has already been made, please check and try again!'], 400);
        }

        try {

            $save = RefinalizationRequest::create($request->all() + ['approver' => 350]);

            if ($save) {
                Notification::create([
                    'EmpID' => 350,
                    'transaction_id' => $save->id,
                    'transaction_type' => '13',
                    'remarks' => 'Request for refinalization of DTR!',
                    'status' => 0,
                ]);
            }

            return response()->json(['message' => 'Request for re-finalization has been fowarded, please wait for approval!'], 200);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function approveRequest(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $next_approver = (array) [
                    350 => null,

                ];

                $id = $value['id'];

                $refinalization = RefinalizationRequest::find($id);

                if (empty($refinalization)) {
                    return response()->json(['message' => 'Record not found!, please try again!'], 400);
                }

                $pay_month_name = DateTime::createFromFormat('!m', intval($refinalization->pay_month))->format('F');

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $status = 1;

                    $is_processed = PayMaster::where('pmonth', '=', $pay_month_name)
                        ->where('pyear', '=', $refinalization->pay_year)
                        ->first();

                    if (empty($is_processed)) {

                        $attendanceEmpIds = TempDTRFinal::leftJoin('tEmployee', 'tempDtrFinal.empid', '=', 'tEmployee.EmpID')
                            ->where('tempDtrFinal.pmonth', '=', $pay_month_name)
                            ->where('tempDtrFinal.pyear', '=', $refinalization->pay_year)
                            ->where('tEmployee.Division', '=', $refinalization->division)
                            ->where('tEmployee.PayFreq', '=', $refinalization->pay_freq)
                            ->distinct('tempDtrFinal.empid')
                            ->pluck('tempDtrFinal.empid')
                            ->toArray();

                        if (!empty($attendanceEmpIds)) {
                            // Delete OT Details
                            OTDetails::where('pmonth', '=', $pay_month_name)
                                ->where('pyear', '=', $refinalization->pay_year)
                                ->where('division', '=', $refinalization->division)
                                ->whereIn('empid', $attendanceEmpIds)
                                ->delete();

                            // Delete Attendance Summary
                            AttendanceSummary::where('pmonth', '=', $pay_month_name)
                                ->where('pyear', '=', $refinalization->pay_year)
                                ->where('division', '=', $refinalization->division)
                                ->where('pay_freq', '=', $refinalization->pay_freq)
                                ->whereIn('empid', $attendanceEmpIds)
                                ->delete();

                            // Delete TempDTRFinal
                            TempDTRFinal::where('pmonth', '=', $pay_month_name)
                                ->where('pyear', '=', $refinalization->pay_year)
                                ->whereIn('empid', $attendanceEmpIds)
                                ->delete();

                            //tag for refinalization
                            TDTRBranch::where('pmonth', '=', $pay_month_name)
                                ->where('pyear', '=', $refinalization->pay_year)
                                ->whereIn('empid', $attendanceEmpIds)
                                ->update(['posted' => 0]);
                        }
                    } else {
                        $status = 3;
                    }
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;
                }

                //update notif
                $this->disableNotif($id);
                $refinalization->update(['approver' => $approver, 'status' => $status]);
            }

            return response()->json(['message' => 'DTR Refinalization request(s) has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 13)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function checkIfDuplicate($data)
    {
        $is_duplicate = false;

        $data = RefinalizationRequest::where('pay_freq', '=', $data['pay_freq'])
            ->where('pay_month', '=', $data['pay_month'])
            ->where('pay_year', '=', $data['pay_year'])
            ->where('division', '=', $data['division'])
            ->where('status', '=', 0)
            ->first();

        if (!empty($data)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    public function fetchAllRequests($month, $year)
    {
        $pay_month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $data = RefinalizationRequest::where('pay_year', '=', $year)
            ->where('pay_month', '=', $pay_month_name)
            ->get();

        return response()->json($data);
    }

    public function forApproval($empid)
    {
        $data = RefinalizationRequest::where('status', '=', 0)
            ->where('approver', '=', $empid)
            ->get();

        return response()->json($data);
    }

    public function autoAdjustNewHire()
    {
        $date_period = (object) [
            'start_period' => '2025-02-01',
            'mid_period' => '2025-02-15',
            'half_period' => '2025-02-16',
            'end_period' => '2025-02-28'
        ];

        $query = tEmployeeStatus::select('tEmployee_status.empid', 'zxBSAmt.BSAmt')
            ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tEmployee_status.empid')
            ->where('tEmployee_status.reason', '=', 'NEW HIRED')
            ->where('tEmployee_status.in_payroll', '=', 1)
            ->where('tEmployee_status.payfreq', '=', 'Semi-Monthly');

        $employees_on_15th = (clone $query)->whereBetween(DB::raw("CAST(tEmployee_status.include as date)"), [$date_period->start_period, $date_period->mid_period])
            ->orderBy('tEmployee_status.empid', 'asc')
            ->get();

        $employees_on_end = (clone $query)->whereBetween(DB::raw("CAST(tEmployee_status.include as date)"), [$date_period->half_period, $date_period->end_period])
            ->orderBy('tEmployee_status.empid', 'asc')
            ->get();

        foreach ($employees_on_15th as &$ee_15th) {
            $all_absences = TempDTRFinal::select(
                DB::raw("SUM(absent) as sum_absent"),
            )
                ->where('empid', '=', $ee_15th->empid)
                ->whereBetween('trdate', [date('Y-m-01', strtotime('-1 month ' . $date_period->start_period)), date('Y-m-t', strtotime('-1 month ' . $date_period->start_period))])
                ->first();

            $ee_15th->absent_amount = 0;
            $ee_15th->absences = 0;

            if (!empty($all_absences)) {
                $ee_15th->remarks = 'Overpaid from previous payroll.';
                $ee_15th->absences = $all_absences->sum_absent;
                $ee_15th->absent_amount = floatval($ee_15th->BSAmt) * floatval($all_absences->sum_absent);
            }
        }

        return ['15th' => $employees_on_15th, 'end' => $employees_on_end];
    }

    public function getOvertimeMinutes(Request $request)
    {
        $checkIfWithData = OTDetails::select('empid')
            ->where('tOTdetails.pmonth', '=', $request->pmonth)
            ->where('tOTdetails.pyear', '=', $request->pyear)
            ->first();

        if (empty($checkIfWithData)) {
            return response()->json(['message' => 'No Attendance Summary was found for this period.'], 404);
        }

        $query = OTDetails::select('tEmployee.PayFreq', 'tOTdetails.division', DB::raw('SUM(tOTdetails.total_minutes) as minutes'))
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tOTdetails.empid');

        if ($request->pmonth && $request->pyear) {
            $query->where('tOTdetails.pmonth', '=', $request->pmonth)
                ->where('tOTdetails.pyear', '=', $request->pyear);
        }

        $data = $query->groupBy('tEmployee.PayFreq', 'tOTdetails.division')
            ->orderBy('tEmployee.PayFreq')
            ->orderBy('tOTdetails.division')
            ->get();

        return response()->json($data);
    }

    public function getOvertimeCutoffs()
    {
        $all_summary = OTDetails::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
        )
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->get();

        return response()->json($all_summary);
    }
}
