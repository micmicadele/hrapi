<?php

namespace App\Http\Controllers\Payroll\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\OTDetails;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AttendanceSummHelperCtrl extends Controller
{
    public function generateSummary(object $request)
    {
        //add
        $emp = EmployeeInformation::find($request->employee_id);
        //if dtr final has entries then loop through each individual employee

        if (empty($emp)) {
            return response()->json(['message' => 'Employee not found, please try again!'], 500);
        }

        $division = trim($emp->Division);
        $employee_name = trim($emp->Wname);
        $employee_payfreq = trim($emp->PayFreq);
        $employee_id = trim($emp->EmpID);
        $time_id = $emp->TimeID;

        $sum_val = DTRFinal::select(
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
            ->whereBetween('trdate', [$request->start_period, $request->end_period])
            ->first();

        $date_periods = (object) ['start_period' => $request->start_period, 'end_period' => $request->end_period];

        //cut off and employee details
        $employee_details = (object) ['empid' => $employee_id, 'time_id' => $time_id, 'wname' => $employee_name, 'pay_freq' => trim($employee_payfreq), 'pyear' => trim($request->pay_year), 'pmonth' => trim($request->pay_month), 'total_days' => date('t', strtotime($request->start_period)), 'division' => trim($division), 'month_number' => $request->pay_month, 'date_periods' => $date_periods];

        // $is_new_hire = $this->checkIfNewHire($date_periods, $employee_id, $employee_payfreq);
        $is_new_hire = false;

        //Review all sum val and adjust according to rd/hol/ob/wfh/abs/sus
        if (!$is_new_hire) {
            //added this condition
            $this->getOvertimeDetails($employee_id, $date_periods, $request->pay_year, $request->pay_month, trim($division));
        }

        $final_data = $this->getDTRrecords($employee_id, $date_periods, $sum_val, $employee_details, $is_new_hire);

        $check_if_existing = AttendanceSummary::where('pmonth', $request->pay_month)
            ->where('pyear', $request->pay_year)
            ->where('empid', $employee_id)
            ->first();

        if (empty($check_if_existing)) {
            AttendanceSummary::create($final_data);
        }
        //add ot details
        //return attendance summary after insertion

        $processed_summarized_dtr = AttendanceSummary::where('pmonth', $request->pay_month)
            ->where('pyear', $request->pay_year)
            ->where('empid', $employee_id)
            ->first();

        $processed_summarized_dtr->start_period = $date_periods->start_period;

        return $processed_summarized_dtr;
    }

    private function checkIfNewHire($date_period, $empid, $employee_payfreq)
    {
        $is_true = false;

        $start_period = date('Y-m-01', strtotime($date_period->start_period));
        $end_period = date('Y-m-t', strtotime($date_period->start_period));

        $check_if_new_hire = EmployeeInformation::whereBetween(DB::raw('CAST(dHired as date)'), [$start_period, $end_period])
            ->where('empid', '=', $empid)
            ->first();

        if (!empty($check_if_new_hire) && $employee_payfreq == 'Semi-Monthly') {
            $is_true = true;
        }

        return $is_true;
    }

    private function getDTRrecords(string $employee_id, object $date_periods, object $sum_val, object $employee_details, bool $is_new_hire)
    {
        $dtr_records = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')->get();

        $additional_data = $this->getDaysWorked($dtr_records, $sum_val, $employee_details, $date_periods, $is_new_hire);

        return $additional_data;
    }

    private function getHolidays($tr_date)
    {
        //fetch if transaction date is a holiday
        $holiday = Holiday::where('CalDate', '=', $tr_date)->get();

        return $holiday;
    }

    private function getOvertimeDetails($empid, object $date_periods, $pay_year, $pay_month, $division)
    {
        $ot_rendered = DTRFinal::select('DtrFinal.otcode', 'lbovtype.ovdesc', 'DtrFinal.ot as overtime_minutes')
            ->join('lbovtype', 'lbovtype.ovid', '=', 'DtrFinal.otcode')
            ->where('DtrFinal.empid', '=', $empid)
            ->where('DtrFinal.otcode', '>', 0)
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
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

    private function getOvertimeRendered($empid, object $date_periods)
    {
        //count overtime on each type
        $rd_ot = DTRFinal::select('otcode as rd_ot')
            ->where('ot', '>=', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        $legal_ot = DTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        $special_ot = DTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '>=', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        //less than 8 hours
        //count overtime on each type
        $rd_less_8_ot = DTRFinal::select('otcode as rd_ot')
            ->where('ot', '<', 480)
            ->where('ob', '=', 0)
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [2])->count();

        $legal_less_8_ot = DTRFinal::select('otcode as legal_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [8, 7, 4, 3])->count();

        $special_less_8_ot = DTRFinal::select('otcode as special_ot')
            ->where('empid', '=', $empid)
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereIn('otcode', [5, 6, 7, 8])->count();

        return ['rd_ot' => $rd_ot, 'special_ot' => $special_ot, 'legal_ot' => $legal_ot, 'rd_less_8_ot' => $rd_less_8_ot, 'legal_less_8_ot' => $legal_less_8_ot, 'special_less_8_ot' => $special_less_8_ot];
    }


    private function isNewlyHired(object $employee_details)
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

    private function getDaysWorked(object $dtr_records, object $sum_val, object $employee_details, object $date_periods, bool $is_new_hire)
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
}
