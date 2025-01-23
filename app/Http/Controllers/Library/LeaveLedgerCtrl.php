<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\LeaveHistory;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\tEmployee;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LeaveLedgerCtrl extends Controller
{
    protected $rules = [
        'vlearned' => ['required', 'numeric'],
        'slearned' => ['required', 'numeric'],

    ];

    protected $messages = [
        'numeric' => 'Values must be proper numeric values!',
        'required' => 'Please indicate values',
    ];

    public function index($year)
    {
        $table = $year < date('Y') ? 'hr_tbl_leavehist_hist' : 'hr_tbl_leavehist';

        $data = tEmployee::select(
            'tEmployee.EmpID',
            DB::raw('RTRIM(tEmployee.wname) as wname'),
            DB::raw('RTRIM(tEmployee.division) as division'),
            DB::raw('RTRIM(tEmployee.department) as department'),
            DB::raw('RTRIM(tEmployee.PayFreq) as PayFreq'),
            DB::raw("SUM(" . $table . ".vlearned)  as Earned_VL"),
            DB::raw("SUM(" . $table . ".slearned)  as Earned_SL"),
        )
            ->leftJoin($table, $table . '.empid', '=', 'tEmployee.EmpID')
            ->where($table . '.nyear', '=', $year)
            ->groupBy('tEmployee.EmpID', 'tEmployee.wname', 'tEmployee.division', 'tEmployee.department', 'tEmployee.PayFreq')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        foreach ($data as &$value) {

            $used_leave = $this->getUserLeave($year, $value['EmpID']);

            $earned_vl  = $value['Earned_VL'] ? $value['Earned_VL'] : 0;
            $earned_sl = $value['Earned_SL'] ? $value['Earned_SL'] : 0;

            $value['Used_VL'] = floatval($used_leave->sum_vl) +  floatval($used_leave->sum_el);
            $value['Used_SL'] = floatval($used_leave->sum_sl);

            $value['Remaining_VL'] = floatval($earned_vl) - (floatval($used_leave->sum_vl) +  floatval($used_leave->sum_el));
            $value['Remaining_SL'] = floatval($earned_sl) - (floatval($used_leave->sum_sl));

            $value['adj'] = $this->getAdjustedLeave($value['EmpID'], $year, $value['PayFreq'])->getData();
        }

        return response()->json($data);
    }

    public function getUserLeave($year, $empid)
    {
        $query = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT
                        DTRFinal.empid as empid,
                        RTRIM(Lname) + ' ' + RTRIM(Fname) + ' ' + LEFT(Mname, 1) as Wname,
                        tEmployee.Division,
                        DTRFinal.trdate,
                        COALESCE(DTRFinal.el, 0) as el,
                        COALESCE(DTRFinal.vl, 0) as vl,
                        COALESCE(DTRFinal.sl, 0) as sl
                  FROM DTRFinal
                  LEFT JOIN tEmployee
                  ON DTRFinal.empid = tEmployee.EmpID
                  WHERE tEmployee.EmpID = ?
                  AND YEAR(DTRFinal.trdate) = ?
                  AND (DTRFinal.vl > 0 OR DTRFinal.el > 0 OR DTRFinal.sl > 0)
                ) as unique_entries"));

        $data = $query->select(
            DB::raw("SUM(el) as sum_el"),
            DB::raw("SUM(vl) as sum_vl"),
            DB::raw("SUM(sl) as sum_sl")
        )->setBindings([$empid, $year])
            ->first();

        return $data;
    }

    public function update(Request $request, string $EmpID)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $leave = LeaveHistory::find($EmpID);

            $leave->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "Leave credits has been successfully updated!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getAdjustedLeave($empid, $year, $pay_freq)
    {
        $date_periods = $this->dateRangeHandler($year, 1);

        if ($pay_freq == 'Monthly') {
            $data = Adjustment::selectRaw("minday as total, adjnumber, adjid, RTRIM(descript) as descript, uid, RTRIM(pmonth) as date")
                ->where('empid', '=', $empid)
                ->where('pyear', '=', $year)
                ->whereIn('adjid', ['5', '6'])
                ->orderBy('adjnumber')
                ->get();
        } else {
            $data = SMAdjustment::selectRaw('minday as total, adjid, adjnumber, RTRIM(descript) as descript, RTRIM(startperiod) as date')
                ->where('startperiod', '=', $date_periods->start_period)
                ->where('endperiod', '=', $date_periods->end_period)
                ->whereIn('adjid', ['5', '6'])
                ->orderBy('adjnumber')
                ->get();
        }

        return response()->json($data);
    }

    public function show($EmpID, $year)
    {
        try {
            $table = $year < date('Y') ? 'hr_tbl_leavehist_hist' : 'hr_tbl_leavehist';

            $data = tEmployee::select(
                'tEmployee.EmpID',
                'tEmployee.wname',
                'tEmployee.division',
                'tEmployee.department',
                'tEmployee.PayFreq',
                DB::raw("SUM($table.vlused)  as Used_VL"),
                DB::raw("SUM($table.slused)  as Used_SL"),
                DB::raw("SUM($table.vlearned)  as Earned_VL"),
                DB::raw("SUM($table.slearned)  as Earned_SL"),
                'tEmployee.vl as Remaining_VL',
                'tEmployee.sl as Remaining_SL',
            )
                ->leftJoin('hr_tbl_leavehist', $table . '.empid', '=', 'tEmployee.EmpID')
                ->where('tEmployee.empid', '=', $EmpID)
                ->where($table . '.nyear', '=', $year)
                ->where('tEmployee.eRem', '=', 'Active')
                ->groupBy('tEmployee.EmpID', 'tEmployee.wname', 'tEmployee.division', 'tEmployee.department', 'tEmployee.PayFreq', 'tEmployee.Remaining_VL', 'tEmployee.Remaining_SL')
                ->get();

            if (count($data) > 0) {
                foreach ($data as &$value) {
                    $value['adj'] = $this->getAdjustedLeave($EmpID, $year, $value['PayFreq']);
                }
            }

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function getLeaveCreditsOfAllEmployees(Request $request)
    {
        set_time_limit(0);

        $helper = new HelpersCtrl();
        $date_periods = $this->dateRangeHandler($request->year, 1);

        $final_data = array();

        $ee_data = tEmployee::select('EmpID', 'wname', 'dHired', 'Positn', 'Division')
            ->where('eRem', '=', 'Active')
            ->orderBy('wname', 'asc')
            ->get();

        foreach ($ee_data as $value) {
            $computed_leave = 0;

            $ee = (object) [
                'date_hired' => date('Y-m-d', strtotime($value['dHired'])),
                'EmployeeID' => trim($value['EmpID']),
                'Name' => trim($value['wname']),
                'Position' => trim($value['Positn']),
                'Division' => trim($value['Division']),
            ];

            $data = (object) [
                'total_days_of_hiring_month' => date('t', strtotime($ee->date_hired)),
                'total_months' => $this->getMonths($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => $this->getDays($ee->date_hired),
            ];

            $first_val = 1.25 * $data->total_months;
            $second_val = ($data->days_hired_minus_total / 31) * 1.25;

            $year =  $helper->getInfoBetweenDate($ee->date_hired, $date_periods->start_period);

            if ((int) $year->y >= 1) {
                $computed_leave = 15.00;
            } else {
                $computed_leave = round($first_val + $second_val, 2);
            }

            //add vl and sl credits to object
            $ee->vacation_leave = $computed_leave;
            $ee->sick_leave = $computed_leave;

            array_push($final_data, $ee);
        }

        return response()->json($final_data);
    }

    public function getLeaveCreditsOnDateRange(Request $request)
    {
        set_time_limit(0);

        $date_periods = $this->dateRangeHandler($request->year, 1);

        $final_data = array();

        $ee_data = tEmployee::select('EmpID', 'wname', 'dHired', 'Positn', 'Division')
            ->whereBetween('dHired', [$date_periods->start_period, $date_periods->end_period])
            ->where('eRem', '=', 'Active')
            ->orderBy('wname', 'asc')
            ->get();

        foreach ($ee_data as $value) {
            $ee = (object) [
                'date_hired' => date('Y-m-d', strtotime($value['dHired'])),
                'EmployeeID' => trim($value['EmpID']),
                'Name' => trim($value['wname']),
                'Position' => trim($value['Positn']),
                'Division' => trim($value['Division']),
            ];

            $data = (object) [
                'total_days_of_hiring_month' => date('t', strtotime($ee->date_hired)),
                'total_months' => $this->getMonths($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => $this->getDays($ee->date_hired),
            ];

            $first_val = 1.25 * $data->total_months;
            $second_val = ($data->days_hired_minus_total / 31) * 1.25;

            $computed_leave = round($first_val + $second_val, 2);

            //add vl and sl credits to object
            $ee->vacation_leave = $computed_leave;
            $ee->sick_leave = $computed_leave;

            array_push($final_data, $ee);
        }

        return response()->json($final_data);
    }

    public function getDays($date_hired)
    {
        $end_of_hire_month = date('Y-m-t', strtotime($date_hired));

        $datetime1 = new DateTime($date_hired);
        $datetime2 = new DateTime($end_of_hire_month);
        $interval = $datetime1->diff($datetime2);
        $elapsed = $interval->format('%d');

        return (int) $elapsed;
    }

    public function getMonths($date_hired, $end_period)
    {
        $datetime1 = new DateTime($date_hired);
        $datetime2 = new DateTime($end_period);
        $interval = $datetime1->diff($datetime2);
        $elapsed = $interval->format('%m');

        return (int) $elapsed;
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pmonth = $pay_month;

        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pmonth . '-' . '01';
        $end_period =  date('Y-m-t', strtotime($pay_year . '-12-31'));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function getPaidLeave(Request $request, $type)
    {

        if (($type == 'detailed') || ($type == 'total')) {
            $data = $this->totalQuery($request, $type);
        } else {
            $data = $this->adjustedLeave($request);
        }

        return response()->json($data);
    }

    public function adjustedLeave($request)
    {
        $date_periods = (object) [
            'start_period' => $request->from,
            'end_period' => $request->to,
        ];

        if ($request->from > $request->to) {
            return response()->json(['message' => 'Invalid date range, please try again!'], 400);
        }

        $query = AdjustmentRequest::selectRaw("tAdjRequest.empid, RTRIM(Lname)+' ' + RTRIM(Fname)+' '+LEFT(Mname,1) AS Wname, tEmployee.Division, REPLACE(REPLACE(tAdjRequest.adjustment, '6', 'Vacation Leave'), '5', 'Sick Leave') as adjustment,  CAST(tAdjRequest.adjdate as date) adjdate, tAdjRequest.day, reason, remarks, CAST(startperiod as date) startperiod")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAdjRequest.empid')
            ->where('eRem', '=', $request->employment_status)
            ->whereIn('tAdjRequest.adjustment', [5, 6])
            ->where('tEmployee.PayFreq', '=', $request->pay_freq)
            ->where('tAdjRequest.status', '=', 6)
            ->whereBetween('tAdjRequest.startperiod', [$date_periods->start_period, $date_periods->end_period]);

        if (empty($request->Branches)) {
            //do nothing
        } else {
            $query->where('tEmployee.Division', '=', $request->Branches);
        }

        $data = $query->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->orderBy('tAdjRequest.adjdate')
            ->get();

        return $data;
    }

    public function totalQuery($request, $type)
    {
        $date_periods = (object) [
            'start_period' => $request->from,
            'end_period' => $request->to,
        ];

        if ($request->from > $request->to) {
            return response()->json(['message' => 'Invalid date range, please try again!'], 400);
        }

        $condition = '=';

        if (empty($request->Branches)) {
            $condition = "!=";
            $request['Branches'] = 'All';
        }

        $query = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT
                        DTRFinal.empid as empid,
                        RTRIM(Lname) + ' ' + RTRIM(Fname) + ' ' + LEFT(Mname, 1) as Wname,
                        tEmployee.Division,
                        DTRFinal.trdate,
                        COALESCE(DTRFinal.el, 0) as el,
                        COALESCE(DTRFinal.vl, 0) as vl,
                        COALESCE(DTRFinal.sl, 0) as sl
                  FROM DTRFinal
                  LEFT JOIN tEmployee
                  ON DTRFinal.empid = tEmployee.EmpID
                  WHERE tEmployee.PayFreq = ?
                  AND tEmployee.Division " . $condition . " ?
                  AND tEmployee.eRem = ?
                  AND DTRFinal.trdate BETWEEN ? AND ?
                  AND (DTRFinal.vl > 0 OR DTRFinal.el > 0 OR DTRFinal.sl > 0)
                ) as unique_entries"));

        if ($type == 'total') {
            $query->select(
                'empid',
                'Wname',
                'Division',
                DB::raw("SUM(el) as sum_el"),
                DB::raw("SUM(vl) as sum_vl"),
                DB::raw("SUM(sl) as sum_sl")
            )
                ->groupBy('empid', 'Wname', 'Division');
        } else {
            $query->select(
                'empid',
                'Wname',
                'Division',
                DB::raw('CAST(trdate as date) as trdate'),
                'el',
                'vl',
                'sl'
            );
        }

        $data = $query->setBindings([$request->pay_freq, $request->Branches, $request->employment_status, $date_periods->start_period, $date_periods->end_period])
            ->get();

        return $data;
    }

    public function extractDiscrepancies()
    {
        set_time_limit(0);

        $ee_involved = LVMgt::select('tLvMgt.EmpID', DB::raw('RTRIM(tEmployee.Wname ) as Name'), 'tEmployee.Division')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLvMgt.EmpID')
            ->whereNotIn('tLvMgt.LvType', ['BEREAVEMENT LEAVE', 'MATERNITY LEAVE', 'PATERNITY LEAVE'])
            ->whereBetween('tLvMgt.dFrom', ['2024-01-01', '2024-12-31'])
            ->where('tEmployee.Division', '!=', 'Eternal Gardens - Head Office')
             ->where('tEmployee.PayFreq', '=', 'Monthly')
            ->distinct('tLvMgt.EmpID')
            ->orderBy('tLvMgt.EmpID')
            ->get();

        foreach ($ee_involved as &$ee) {
            $used_sl = 0;
            $used_vl = 0;

            $total_earned = DB::connection('sqlsrv')
                ->table('hr_tbl_leavehist_hist')
                ->selectRaw('CAST(vlearned as float) as earned_vl, CAST(slearned as float) as earned_sl')
                ->where('empid', '=', $ee['EmpID'])
                ->where('nyear', '=', 2024)
                ->first();

            $filed_leave = LVMgt::select('LvType', 'dFrom', 'dTo', 'NumDays')
                ->whereNotIn('LvType', ['BEREAVEMENT LEAVE', 'MATERNITY LEAVE', 'PATERNITY LEAVE'])
                ->whereBetween('dFrom', ['2024-01-01', '2024-12-31'])
                ->where('EmpID', '=', $ee['EmpID'])
                ->orderBy('dFrom')
                ->get();

            foreach ($filed_leave as $leave) {

                $date_from = date('Y-m-d', strtotime($leave->dFrom));
                $date_to = date('Y-m-d', strtotime($leave->dTo));

                $col = $leave['LvType'] == 'SICK LEAVE' ? 'sl' : ($leave['LvType'] == 'VACATION LEAVE' ? 'vl' : 'el');


                $dtr = DTRFinal::selectRaw("empid, trdate, COALESCE($col,0) as $col, absent")
                    ->whereBetween('trdate', [$date_from, $date_to])
                    ->where('empid', '=', $ee['EmpID'])
                    ->distinct()
                    ->groupBy("empid", "trdate", $col, "absent")
                    ->get();

                if ($leave['LvType'] != 'EMERGENCY LEAVE') {
                    $cred = floatval($dtr->sum($col));

                    if ($leave['LvType'] == 'SICK LEAVE') {
                        $used_sl += $cred;
                    } else {
                        $used_vl += $cred;
                    }
                }

                if ($leave['LvType'] == 'EMERGENCY LEAVE') {

                    foreach ($dtr as $tr) {
                        if ((float) $tr->$col >= 0.5) {
                            $used_vl += floatval($tr->$col);
                        } elseif ((float) $tr->$col == 0 && (float) $tr->absent == 0) {
                            $used_vl += (float) $leave['NumDays'] == 0.5 ? 0.5 : 1;
                        }
                    }
                }
            }

            $ee['earned_sl'] = round($total_earned?->earned_sl ? $total_earned->earned_sl : 0, 2);
            $ee['earned_vl'] = round($total_earned?->earned_vl ? $total_earned->earned_vl : 0, 2);
            $ee['used_sl'] = round($used_sl, 2);
            $ee['used_vl'] = round($used_vl, 2);
            $ee['remaining_sl'] = round(floatval($total_earned?->earned_sl ? $total_earned->earned_sl : 0) - $used_sl, 2);
            $ee['remaining_vl'] = round(floatval($total_earned?->earned_vl ? $total_earned->earned_vl : 0) - $used_vl, 2);
        }

        return $ee_involved;
    }
}
