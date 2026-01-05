<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LeaveHistory;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use App\Models\PayrollExtraction\AttendanceSummary;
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
    private HelpersCtrl $helper;

    public function __construct()
    {
        $this->helper = new HelpersCtrl();
    }

    protected $rules = [
        'vlearned' => ['required', 'numeric'],
        'slearned' => ['required', 'numeric'],
    ];

    protected $messages = [
        'numeric' => 'Values must be proper numeric values!',
        'required' => 'Please indicate values',
    ];

    public function index(Request $request)
    {
        set_time_limit(0);

        $table = $request->year < date('Y') ? 'hr_tbl_leavehist_hist' : 'hr_tbl_leavehist';

        $check_if_migrated = DB::connection('sqlsrv')
            ->table($table)
            ->select('empid')
            ->where('nyear', '=', $request->year)
            ->first();

        if (empty($check_if_migrated)) {
            $table = 'hr_tbl_leavehist';
        }

        $query = tEmployee::select(
            'tEmployee.EmpID',
            DB::raw('RTRIM(tEmployee.wname) as wname'),
            DB::raw('RTRIM(tEmployee.division) as division'),
            DB::raw('RTRIM(tEmployee.department) as department'),
            DB::raw('RTRIM(tEmployee.PayFreq) as PayFreq'),
            DB::raw("SUM(COALESCE($table.vlearned, 0)) as Earned_VL"),
            DB::raw("SUM(COALESCE($table.slearned, 0)) as Earned_SL"),
            DB::raw("SUM(COALESCE($table.vlused, 0)) as Used_VL"),
            DB::raw("SUM(COALESCE($table.slused, 0)) as Used_SL"),
            DB::raw("SUM(COALESCE($table.vlbalance, 0)) as Remaining_VL"),
            DB::raw("SUM(COALESCE($table.slbalance, 0)) as Remaining_SL"),

        )
            ->leftJoin($table, $table . '.empid', '=', 'tEmployee.EmpID')
            ->where($table . '.nyear', '=', $request->year);

        if ($request->division != '') {
            $query->where('tEmployee.Division', '=', $request->division);
        }

        $data = $query->groupBy('tEmployee.EmpID', 'tEmployee.wname', 'tEmployee.division', 'tEmployee.department', 'tEmployee.PayFreq')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        foreach ($data as &$value) {
            // $used_leave = $this->getUserLeave($request->year, $value['EmpID']);

            // $earned_vl  = $value['Earned_VL'] ? $value['Earned_VL'] : 0;
            // $earned_sl = $value['Earned_SL'] ? $value['Earned_SL'] : 0;

            // $value['Used_VL'] = floatval($used_leave->sum_vl);
            // $value['Used_SL'] = floatval($used_leave->sum_sl);

            // $value['Remaining_VL'] = floatval($earned_vl) - (floatval($used_leave->sum_vl));
            // $value['Remaining_SL'] = floatval($earned_sl) - (floatval($used_leave->sum_sl));

            $value['used_leave'] = $this->getDetailed($value['EmpID'], $request->year);
        }

        return response()->json($data);
    }

    public function getLeaveDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'EmpID' => 'required',
            'month' => 'required',
            'year' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = LeaveHist::select('LeaveType', DB::raw('CAST(StartDate as date) as StartDate'), DB::raw('CAST(EndDate as date) as EndDate'), 'NoOfDays', 'Reason', DB::raw("CASE WHEN COALESCE(is_deleted,0) = 1 THEN 'Cancelled' WHEN FinalStatus = 0 THEN 'Pending' WHEN FinalStatus = 1 THEN 'Approved' ELSE 'Disapproved' END as  Status"))
            ->where('EmpID', '=', $request->EmpID)
            ->whereYear('StartDate', '=', $request->year)
            ->whereMonth('StartDate', '=', $request->month)
            ->orderBy('StartDate', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getUserLeave($year, $empid)
    {
        $summary_of_leave = AttendanceSummary::selectRaw(
            'SUM(COALESCE(vacation_leave, 0) + COALESCE(emergency_leave, 0)) as sum_vl, SUM(COALESCE(sick_leave, 0)) as sum_sl'
        )
            ->where('empid', '=', $empid)
            ->where('pyear', '=', $year)
            ->first();

        return !empty($summary_of_leave) ? $summary_of_leave : (object) [
            'sum_vl' => 0,
            'sum_sl' => 0,
        ];
    }

    public function getDetailed($empid, $year)
    {
        $data = [
            [
                'empid' => $empid,
                'Month' => 'February',
                'val' => '1',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'March',
                'val' => '2',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'April',
                'val' => '3',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'May',
                'val' => '4',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'June',
                'val' => '5',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'July',
                'val' => '6',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'August',
                'val' => '7',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'September',
                'val' => '8',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'October',
                'val' => '9',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'November',
                'val' => '10',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'December',
                'val' => '11',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
            [
                'empid' => $empid,
                'Month' => 'January',
                'val' => '12',
                'EL' => 0,
                'VL' => 0,
                'SL' => 0,
            ],
        ];

        foreach ($data as &$val) {
            $total_leave = AttendanceSummary::selectRaw(
                'SUM(COALESCE(vacation_leave, 0)) as sum_vl, SUM(COALESCE(emergency_leave, 0)) as sum_el, SUM(COALESCE(sick_leave, 0)) as sum_sl'
            )
                ->where('pmonth', '=', $val['Month'])
                ->where('pyear', '=', $val['val'] == 12 ? ($year + 1) : $year)
                ->where('empid', '=', $empid)
                ->first();

            $val['VL'] = $total_leave->sum_vl ? $total_leave->sum_vl : 0;
            $val['SL'] = $total_leave->sum_sl ? $total_leave->sum_sl : 0;
            $val['EL'] = $total_leave->sum_el ? $total_leave->sum_el : 0;
        }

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
        $date_periods = $this->helper->dateRangeHandler($year, 1);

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

    public function getLeaveCreditsOfAllEmployees(Request $request)
    {
        set_time_limit(0);

        $helper = new HelpersCtrl();
        $date_periods = $this->helper->dateRangeHandler($request->year, 1);

        $final_data = array();

        $ee_data = tEmployee::select('EmpID', 'wname', 'dHired', 'Positn', 'Division')
            ->where('PayFreq', '=', $request->pay_freq)
            ->where('Division', '=', $request->Branches)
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
                'total_months' => $this->helper->getMonths($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => $this->helper->getDays($ee->date_hired),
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

        $date_periods = $this->helper->dateRangeHandler($request->year, 1);

        $final_data = array();

        if ($request->type == 1) {
            $date_periods = (object) [
                'start_period' => ($request->year - 1) . '-01-01',
                'end_period' => ($request->year - 1) . '-12-31',
            ];
        }

        $query = tEmployee::select('EmpID', 'wname', 'dHired', 'Positn', 'Division')
            ->where('PayFreq', '=', $request->pay_freq);


        if ($request->Branches != '' || $request->Branches != null) {
            $query->where('Division', '=', $request->Branches);
        }

        $ee_data = $query->whereBetween('dHired', [$date_periods->start_period, $date_periods->end_period])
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
                'total_months' => $this->helper->getMonths($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => $this->helper->getDays($ee->date_hired),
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
    public function uploadAuditedLeaveCredits(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
            'year' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = ['remaining_sl', 'remaining_vl', 'empid', 'earned_sl', 'earned_vl', 'used_sl', 'used_vl'];
        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);
            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'vlearned' => (is_array($data) && isset($data['earned_vl'])) ? $data['earned_vl'] : (is_object($data) && isset($data->earned_vl) ? $data->earned_vl : 0),
                    'slearned' => (is_array($data) && isset($data['earned_sl'])) ? $data['earned_sl'] : (is_object($data) && isset($data->earned_sl) ? $data->earned_sl : 0),
                    'slbalance' => (is_array($data) && isset($data['remaining_sl'])) ? $data['remaining_sl'] : (is_object($data) && isset($data->remaining_sl) ? $data->remaining_sl : 0),
                    'vlbalance' => (is_array($data) && isset($data['remaining_vl'])) ? $data['remaining_vl'] : (is_object($data) && isset($data->remaining_vl) ? $data->remaining_vl : 0),
                    'vlused' => (is_array($data) && isset($data['used_vl'])) ? $data['used_vl'] : (is_object($data) && isset($data->used_vl) ? $data->used_vl : 0),
                    'slused' => (is_array($data) && isset($data['used_sl'])) ? $data['used_sl'] : (is_object($data) && isset($data->used_sl) ? $data->used_sl : 0),
                    'remarks' => 'Uploaded Credits from Excel by ' . $request->UserID . ' - on ' . date('Y-m-d'),
                    'nyear' => $request->year,
                ];

                $EmpID = (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null);

                if ($EmpID != null) {
                    LeaveHistory::updateOrCreate(['empid' => $EmpID], $data_array);
                }
            }

            return response()->json(['message' => 'Leave credits has been successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
