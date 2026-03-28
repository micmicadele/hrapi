<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\tEmployee;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollCustomCtrl extends Controller
{
    public function finalizationOfDTR(Request $request)
    {
        set_time_limit(0);

        $requested_periods = $this->resolveRequestedPeriods($request);

        if (empty($requested_periods)) {
            return response()->json(['message' => 'No valid pay periods were provided.'], 422);
        }

        $comparison_results = array();
        $total_changed_employees = 0;
        $export_rows = array();

        foreach ($requested_periods as $period) {
            $period_result = $this->processPeriodComparison($request, $period);

            $comparison_results[] = $period_result;
            $total_changed_employees += $period_result['changed_employees'];
            $export_rows = array_merge($export_rows, $period_result['rows']);
        }

        if ($total_changed_employees === 0) {
            return response()->json(['message' => 'No employees with changes were found.'], 400);
        }

        return response()->json([

            $export_rows,
            // 'data' => $comparison_results,
        ], 200);
    }

    public function processPeriodComparison(Request $request, object $period)
    {
        $date_context = $this->buildDateContext($period);
        $pay_month_name = $date_context->pay_month_name;
        $date_periods = $date_context->date_periods;
        $total_days_of_month = $date_context->total_days_of_month;
        $new_date = $date_context->new_date;

        $emp_included = DTRFinal::select('DtrFinal.empid', 'tEmployee.wname', 'tEmployee.PayFreq', 'tEmployee.Division', 'tEmployee.TimeID')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid')
            ->where('tEmployee.eRem', 'Active')
            ->where(function ($query) use ($new_date) {
                $query->where('tEmployee.PayrollCutoff', '=', null)
                    ->orWhere('tEmployee.PayrollCutoff', '<=', date('Y-m-15', $new_date));
            })
            ->whereBetween('DtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('DtrFinal.otcode', '=', 2)
            ->where('DtrFinal.ot', '<', 480)
            ->where('tEmployee.PayFreq', '=', 'Semi-Monthly')
            ->distinct('DtrFinal.empid')
            ->orderBy('DtrFinal.empid', 'asc')
            ->get();

        $divisions = array();
        $changed_employees = 0;
        $rows = array();

        foreach ($emp_included as $emp) {
            $division = trim($emp->Division);
            $employee_name = trim($emp->wname);
            $employee_payfreq = trim($emp->PayFreq);
            $employee_id = trim($emp->empid);
            $time_id = $emp->TimeID;

            $sum_val = $this->getSummedAttendanceValues($employee_id, $date_periods);

            $employee_details = $this->buildEmployeeDetails(
                $employee_id,
                $time_id,
                $employee_name,
                $employee_payfreq,
                $period,
                $pay_month_name,
                $total_days_of_month,
                $division,
                $date_periods
            );

            $is_new_hire = $this->checkIfNewHire($date_periods, $employee_id, $employee_payfreq);
            $comparison_data = $this->getDTRrecords($employee_id, $date_periods, $sum_val, $employee_details, $is_new_hire);
            $normalized_comparison = $this->normalizeComparisonPayload(
                $comparison_data['comparison'],
                $employee_details,
                $is_new_hire
            );

            if (!$normalized_comparison['has_changes']) {
                continue;
            }

            $changed_employees++;
            $division_key = $division !== '' ? $division : 'NO DIVISION';

            if (!array_key_exists($division_key, $divisions)) {
                $divisions[$division_key] = [
                    'division' => $division_key,
                    'changed_employees' => 0,
                    'employees' => [],
                ];
            }

            $divisions[$division_key]['changed_employees']++;
            $divisions[$division_key]['employees'][] = $normalized_comparison;
            $rows = array_merge($rows, $this->flattenComparisonRows($normalized_comparison, $period, $date_periods, $division_key));
        }

        return [
            'period' => [
                'pay_month' => $pay_month_name,
                'pay_year' => $period->pay_year,
                'start_period' => $date_periods->start_period,
                'end_period' => $date_periods->end_period,
            ],
            'changed_employees' => $changed_employees,
            'divisions' => array_values($divisions),
            'rows' => $rows,
        ];
    }

    public function flattenComparisonRows(array $normalized_comparison, object $period, object $date_periods, string $division)
    {
        $rows = array();
        $employee = $normalized_comparison['employee'];
        $differences = $normalized_comparison['differences'];
        $rd_less_8_ot_dates = $normalized_comparison['rd_less_8_ot_dates'] ?? [];
        $pay_month_name = DateTime::createFromFormat('!m', intval($period->pay_month))->format('F');

        $salary = SMPayMaster::select('drate')
            ->where('empid', '=', $employee['empid'])
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $period->pay_year)
            ->first();

        $daily_rate = (float) ($salary->drate ?? 0);

        foreach ($differences as $field => $difference) {
            $delta = (float) ($difference['delta'] ?? 0);
            $days_to_deduct = $field === 'days_work' && $delta < 0 ? abs($delta) : 0;
            $total_amount_to_deduct = $days_to_deduct * $daily_rate;

            $rows[] = [
                'pay_month' => $pay_month_name,
                'pay_year' => $period->pay_year,
                'start_period' => $date_periods->start_period,
                'end_period' => $date_periods->end_period,
                'division' => $division,
                'empid' => $employee['empid'],
                'wname' => $employee['wname'],
                'is_new_hire' => $employee['is_new_hire'],
                'changed_field' => $field,
                'old_value' => $difference['old'] ?? null,
                'new_value' => $difference['new'] ?? null,
                'difference' => $difference['delta'] ?? null,
                'daily_rate' => $daily_rate,
                'days_to_deduct' => $days_to_deduct,
                'total_amount_to_deduct' => $total_amount_to_deduct,
                'dates_affected' => implode(',', $rd_less_8_ot_dates),
            ];
        }

        return $rows;
    }

    public function resolveRequestedPeriods(Request $request)
    {
        $range_periods = $this->buildPeriodsFromRange($request);

        if (!empty($range_periods)) {
            return $range_periods;
        }

        $requested_periods = $request->input('periods', [
            [
                'pay_month' => $request->pay_month,
                'pay_year' => $request->pay_year,
            ],
        ]);

        if ($this->isSinglePeriodPayload($requested_periods)) {
            $requested_periods = [$requested_periods];
        }

        $normalized_periods = array();

        foreach ($requested_periods as $period) {
            $normalized_period = $this->normalizeRequestedPeriod($period);

            if (!empty($normalized_period)) {
                $normalized_periods[] = $normalized_period;
            }
        }

        return $normalized_periods;
    }

    public function buildPeriodsFromRange(Request $request)
    {
        $start_month = $this->normalizeMonthNumber($request->input('start_month'));
        $start_year = $request->input('start_year');
        $end_month = $this->normalizeMonthNumber($request->input('end_month'));
        $end_year = $request->input('end_year');

        if (empty($start_month) || empty($end_month) || !is_numeric($start_year) || !is_numeric($end_year)) {
            return [];
        }

        $start_year = (int) $start_year;
        $end_year = (int) $end_year;
        $current_year = $start_year;
        $current_month = $start_month;
        $normalized_periods = array();

        if (($start_year * 100 + $start_month) > ($end_year * 100 + $end_month)) {
            return [];
        }

        while (($current_year * 100 + $current_month) <= ($end_year * 100 + $end_month)) {
            $normalized_periods[] = (object) [
                'pay_month' => $current_month,
                'pay_year' => $current_year,
            ];

            $current_month++;

            if ($current_month > 12) {
                $current_month = 1;
                $current_year++;
            }
        }

        return $normalized_periods;
    }

    public function isSinglePeriodPayload($periods)
    {
        if (is_string($periods)) {
            return true;
        }

        if (!is_array($periods) && !is_object($periods)) {
            return false;
        }

        $periods = (array) $periods;

        return array_key_exists('pay_month', $periods)
            || array_key_exists('month', $periods)
            || array_key_exists('pay_year', $periods)
            || array_key_exists('year', $periods);
    }

    public function normalizeRequestedPeriod($period)
    {
        if (is_string($period)) {
            $period_date = strtotime('first day of ' . trim($period));

            if ($period_date === false) {
                return null;
            }

            return (object) [
                'pay_month' => (int) date('n', $period_date),
                'pay_year' => (int) date('Y', $period_date),
            ];
        }

        if (!is_array($period) && !is_object($period)) {
            return null;
        }

        $period = (array) $period;
        $pay_month = $period['pay_month'] ?? $period['month'] ?? null;
        $pay_year = $period['pay_year'] ?? $period['year'] ?? null;
        $normalized_month = $this->normalizeMonthNumber($pay_month);

        if (empty($normalized_month) || !is_numeric($pay_year)) {
            return null;
        }

        return (object) [
            'pay_month' => $normalized_month,
            'pay_year' => (int) $pay_year,
        ];
    }

    public function normalizeMonthNumber($month)
    {
        if (is_numeric($month)) {
            $month = (int) $month;

            return $month >= 1 && $month <= 12 ? $month : null;
        }

        if (!is_string($month) || trim($month) === '') {
            return null;
        }

        $month_date = strtotime('first day of ' . trim($month));

        if ($month_date === false) {
            return null;
        }

        return (int) date('n', $month_date);
    }

    public function buildDateContext(object $period)
    {
        $pay_month_name = DateTime::createFromFormat('!m', intval($period->pay_month))->format('F');

        $date_periods = $this->dateRangeHandler(
            $period->pay_month <= 1 ? $period->pay_year - 1 : $period->pay_year,
            $period->pay_month <= 1 ? 12 : $period->pay_month - 1
        );

        return (object) [
            'pay_month_name' => $pay_month_name,
            'date_periods' => $date_periods,
            'total_days_of_month' => (int) date('t', strtotime($date_periods->start_period)),
            'new_date' => strtotime('+1 month', strtotime($date_periods->end_period)),
        ];
    }

    public function getSummedAttendanceValues($employee_id, object $date_periods)
    {
        return DTRFinal::select(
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
    }

    public function buildEmployeeDetails($employee_id, $time_id, $employee_name, $employee_payfreq, object $period, $pay_month_name, $total_days_of_month, $division, object $date_periods)
    {
        return (object) [
            'empid' => $employee_id,
            'time_id' => $time_id,
            'wname' => $employee_name,
            'pay_freq' => trim($employee_payfreq),
            'pyear' => $period->pay_year,
            'pmonth' => trim($pay_month_name),
            'total_days' => $total_days_of_month,
            'division' => trim($division),
            'month_number' => $period->pay_month,
            'date_periods' => $date_periods,
        ];
    }

    public function normalizeComparisonPayload($comparison, object $employee_details, bool $is_new_hire)
    {
        $old = $comparison['old'] ?? $comparison;
        $new = $comparison['new'] ?? $comparison;
        $differences = $this->buildComparisonDiff($old, $new);
        $rd_less_8_ot_dates = $comparison['rd_less_8_ot_dates'] ?? [];

        return [
            'employee' => [
                'empid' => trim($employee_details->empid),
                'wname' => trim($employee_details->wname),
                'is_new_hire' => $is_new_hire,
            ],
            'rd_less_8_ot_dates' => $rd_less_8_ot_dates,
            'differences' => $differences,
            'has_changes' => !empty($differences),
        ];
    }

    public function buildComparisonDiff(array $old, array $new)
    {
        $differences = array();

        foreach ($new as $field => $new_value) {
            $old_value = $old[$field] ?? null;

            if ($old_value == $new_value) {
                continue;
            }

            $difference = [
                'old' => $old_value,
                'new' => $new_value,
            ];

            if (is_numeric($old_value) && is_numeric($new_value)) {
                $difference['delta'] = (float) $new_value - (float) $old_value;
            }

            $differences[$field] = $difference;
        }

        return $differences;
    }

    public function getDTRrecords($employee_id, object $date_periods, object $sum_val, object $employee_details, bool $is_new_hire)
    {
        $dtr_records = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        return [
            'comparison' => $this->getDaysWorked($dtr_records, $sum_val, $employee_details, $date_periods, $is_new_hire),
        ];
    }

    public function getHolidays($tr_date)
    {
        return Holiday::where('CalDate', '=', $tr_date)->get();
    }

    public function getOvertimeRendered($empid, object $date_periods)
    {
        $ot_rendered = DTRFinal::selectRaw("
            SUM(CASE WHEN ob = 0 AND ot >= 480 AND otcode IN (2) THEN 1 ELSE 0 END) as rd_ot,
            SUM(CASE WHEN ob = 0 AND ot >= 480 AND otcode IN (8, 7, 4, 3) THEN 1 ELSE 0 END) as legal_ot,
            SUM(CASE WHEN ob = 0 AND ot >= 480 AND otcode IN (5, 6, 7, 8) THEN 1 ELSE 0 END) as special_ot,
            SUM(CASE WHEN ob = 0 AND ot < 480 AND otcode IN (2) THEN 1 ELSE 0 END) as rd_less_8_ot,
            SUM(CASE WHEN ob = 0 AND ot < 480 AND otcode IN (8, 7, 4, 3) THEN 1 ELSE 0 END) as legal_less_8_ot,
            SUM(CASE WHEN ob = 0 AND ot < 480 AND otcode IN (5, 6, 7, 8) THEN 1 ELSE 0 END) as special_less_8_ot
        ")
            ->where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $rd_less_8_ot_dates = DTRFinal::where('empid', '=', $empid)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('ob', '=', 0)
            ->where('ot', '<', 480)
            ->where('otcode', '=', 2)
            ->orderBy('trdate', 'asc')
            ->pluck('trdate')
            ->map(function ($trdate) {
                return date('Y-m-d', strtotime($trdate));
            })
            ->values()
            ->all();

        return [
            'rd_ot' => (int) ($ot_rendered->rd_ot ?? 0),
            'special_ot' => (int) ($ot_rendered->special_ot ?? 0),
            'legal_ot' => (int) ($ot_rendered->legal_ot ?? 0),
            'rd_less_8_ot' => (int) ($ot_rendered->rd_less_8_ot ?? 0),
            'legal_less_8_ot' => (int) ($ot_rendered->legal_less_8_ot ?? 0),
            'special_less_8_ot' => (int) ($ot_rendered->special_less_8_ot ?? 0),
            'rd_less_8_ot_dates' => $rd_less_8_ot_dates,
        ];
    }

    public function getDaysWorked(object $dtr_records, object $sum_val, object $employee_details, object $date_periods, bool $is_new_hire)
    {
        $total_rest_days = 0;
        $legal_holiday = 0;
        $special_holiday = 0;
        $total_ob = $sum_val->sum_ob;
        $total_wfh = $sum_val->sum_wfh;
        $ot_rendered = $this->getOvertimeRendered($employee_details->empid, $date_periods);

        foreach ($dtr_records as $dtr) {
            $today = (int) date('w', strtotime($dtr->trdate));
            $is_holiday = (int) $dtr->hol;
            $holiday = $this->getHolidays($dtr->trdate);
            $absent = (float) $dtr->absent;
            $ot_code = (int) $dtr->otcode;
            $ob = (float) $dtr->ob;
            $ot = (float) $dtr->ot;
            $wfh = (float) $dtr->wfh;
            $sus = (float) $dtr->sus;

            if ($absent <= 0.5) {
                $time_schedule = $this->getTimeSchedule($dtr->timeid, $employee_details->time_id);
                $rest_days = $this->getRestDayIndex($time_schedule, $today);
                $is_rest_day = !is_null($rest_days);

                if ($is_rest_day) {
                    $total_rest_days++;
                }

                if (($is_rest_day || $is_holiday == 1) && trim($employee_details->pay_freq) == 'Semi-Monthly' && $ot > 0 && $ob > 0) {
                    $ob = 0;
                }

                if ($is_holiday >= 1 && $sus <= 0) {
                    if ($ob > 0) {
                        $total_ob -= $ob;
                    }

                    if ($wfh > 0) {
                        $total_wfh -= $wfh;
                    }

                    if ($is_rest_day) {
                        $total_rest_days -= 1;
                    }

                    [$legal_increment, $special_increment] = $this->countHolidayTypes($holiday, $employee_details->division, $sus);
                    $legal_holiday += $legal_increment;
                    $special_holiday += $special_increment;
                } else {
                    if ($is_rest_day && $sus > 0) {
                        $total_rest_days = $total_rest_days;
                    } elseif ($is_rest_day && in_array($ot_code, [2, 4, 5, 8], true)) {
                        if ($ob >= 0.5) {
                            $total_rest_days -= $ob;
                        } else {
                            $total_rest_days -= 1;
                        }
                    } elseif ($is_rest_day && $ob >= 0.5) {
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
        }

        $special_holiday -= $ot_rendered['special_ot'];
        $legal_holiday -= $ot_rendered['legal_ot'];

        $less_8_discreps = 0;

        if (trim($employee_details->pay_freq) == 'Semi-Monthly') {
            $less_8_discreps = $ot_rendered['rd_less_8_ot'];
        }

        $discreps = $sum_val->sum_absent + $total_ob + $sum_val->sum_sus + $total_rest_days +
            $sum_val->sum_vl + $sum_val->sum_el + $sum_val->sum_sl + $sum_val->sum_bl + $total_wfh + $sum_val->sum_ml + $sum_val->sum_mcl +
            $sum_val->sum_pl + $special_holiday + $legal_holiday + $ot_rendered['legal_ot'] + $ot_rendered['special_ot'] +
            $ot_rendered['rd_ot'];

        $total_days_worked_old = (float) $employee_details->total_days - (float) $discreps;
        $total_days_worked_new = (float) $employee_details->total_days - ((float) $discreps + $less_8_discreps);

        if (trim($employee_details->pay_freq) == 'Semi-Monthly' && $is_new_hire) {
            $new_hire_attendance = $this->isNewlyHired($employee_details);

            return [
                'old' => $new_hire_attendance,
                'new' => $new_hire_attendance,
                'rd_less_8_ot_dates' => $ot_rendered['rd_less_8_ot_dates'],
            ];
        }

        $base_attendance_data = $this->buildAttendancePayload(
            $employee_details,
            $sum_val,
            $ot_rendered,
            $total_ob,
            $total_wfh,
            $special_holiday,
            $legal_holiday,
            $total_rest_days
        );

        return [
            'old' => ['days_work' => $total_days_worked_old] + $base_attendance_data,
            'new' => ['days_work' => $total_days_worked_new] + $base_attendance_data,
            'rd_less_8_ot_dates' => $ot_rendered['rd_less_8_ot_dates'],
        ];
    }

    public function getTimeSchedule($dtr_time_id, $employee_time_id)
    {
        $time_schedule = TimeSchedLibrary::where('timeid', '=', $dtr_time_id)->first();

        if (!empty($time_schedule)) {
            return $time_schedule;
        }

        return TimeSchedLibrary::where('timeid', '=', $employee_time_id)->first();
    }

    public function getRestDayIndex($time_schedule, int $today)
    {
        if (empty($time_schedule)) {
            return null;
        }

        $rest_day_fields = [
            0 => ['timeinsun1', 'timeoutsun1'],
            1 => ['timein1', 'timeout1'],
            2 => ['timeintue1', 'timeouttue1'],
            3 => ['timeinwed1', 'timeoutwed1'],
            4 => ['timeinthu1', 'timeoutthu1'],
            5 => ['timeinfri1', 'timeoutfri1'],
            6 => ['timeinsat1', 'timeoutsat1'],
        ];

        [$time_in_field, $time_out_field] = $rest_day_fields[$today];

        return is_null($time_schedule->{$time_in_field}) && is_null($time_schedule->{$time_out_field}) ? $today : null;
    }

    public function countHolidayTypes($holiday, $division, float $sus)
    {
        if ($sus > 0 || empty($holiday)) {
            return [0, 0];
        }

        $legal_holiday = 0;
        $special_holiday = 0;

        foreach ($holiday as $data) {
            if (!is_null($data->Branch) && trim($data->Branch) != trim($division)) {
                continue;
            }

            $holiday_type = trim($data->HolType);

            if ($holiday_type == 'Legal') {
                $legal_holiday++;
            } elseif ($holiday_type == 'Special') {
                $special_holiday++;
            }
        }

        return [$legal_holiday, $special_holiday];
    }

    public function buildAttendancePayload(object $employee_details, object $sum_val, array $ot_rendered, $total_ob, $total_wfh, $special_holiday, $legal_holiday, $total_rest_days)
    {
        return [
            'empid' => trim($employee_details->empid),
            'wname' => trim($employee_details->wname),
            'absent' => $sum_val->sum_absent,
            'suspension' => $sum_val->sum_sus,
            'late' => $sum_val->sum_late,
            'ot_count' => $ot_rendered['rd_ot'],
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
        ];
    }

    public function checkIfNewHire($date_period, $empid, $employee_payfreq)
    {
        $start_period = date('Y-m-01', strtotime($date_period->start_period));
        $end_period = date('Y-m-t', strtotime($date_period->start_period));

        $check_if_new_hire = tEmployee::whereBetween(DB::raw('CAST(dHired as date)'), [$start_period, $end_period])
            ->where('empid', '=', $empid)
            ->first();

        return !empty($check_if_new_hire) && $employee_payfreq == 'Semi-Monthly';
    }

    public function isNewlyHired(object $employee_details)
    {
        return [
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
            'magna_carta_leave' => 0,
            'bereavement_leave' => 0,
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
        ];
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        $pay_year = (int) $pay_year;
        $start_period = date('Y-m-d', strtotime($pay_year . '-' . $pay_month . '-01'));
        $end_period = date('Y-m-t', strtotime($start_period));

        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
