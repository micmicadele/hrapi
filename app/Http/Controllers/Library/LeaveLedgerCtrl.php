<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\ExcelImportService;
use App\Services\Common\DateRangeService;
use App\Services\Common\DateDifferenceService;
use App\Http\Controllers\Controller;
use App\Models\Employee\LeaveEditRequests;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LeaveHistory;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\tEmployee;
use App\Services\Common\TransactionHistoryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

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
            DB::raw('RTRIM(tEmployee.Sex) as Sex'),
            DB::raw('RTRIM(tEmployee.PayFreq) as PayFreq'),
            DB::raw("SUM(COALESCE($table.vlearned, 0)) as Earned_VL"),
            DB::raw("SUM(COALESCE($table.slearned, 0)) as Earned_SL"),
            DB::raw("SUM(COALESCE($table.vlused, 0)) as Used_VL"),
            DB::raw("SUM(COALESCE($table.slused, 0)) as Used_SL"),
            DB::raw("SUM(COALESCE($table.vlbalance, 0)) as Remaining_VL"),
            DB::raw("SUM(COALESCE($table.slbalance, 0)) as Remaining_SL"),
            DB::raw("RTRIM($table.remarks) as remarks")
        )
            ->leftJoin($table, function ($join) use ($table, $request) {
                $join->on($table . '.empid', '=', 'tEmployee.EmpID')
                    ->where($table . '.nyear', '=', $request->year);
            });

        if ($request->division != '') {
            $query->where('tEmployee.Division', '=', $request->division);
        }

        $data = $query->where('tEmployee.EmpID', '<', 4000)
            ->groupBy('tEmployee.EmpID', 'tEmployee.wname', 'tEmployee.division', 'tEmployee.department', 'tEmployee.PayFreq', $table . '.remarks', 'tEmployee.Sex')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        foreach ($data as &$value) {
            $value['used_leave'] = [];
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

    // public function update(Request $request, string $EmpID)
    // {
    //     $validator = Validator::make($request->all(), $this->rules, $this->messages);

    //     if ($validator->fails()) {
    //         return response()->json(['message' => $validator->errors()->first()], 400);
    //     }

    //     try {
    //         $leave = LeaveHistory::find($EmpID);

    //         $leave->update($request->all());

    //         DB::commit();
    //         return response()
    //             ->json(['message' => "Leave credits has been successfully updated!"]);
    //     } catch (QueryException $e) {
    //         // Something went wrong with the query
    //         DB::rollback();
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Error: ' . $e->getMessage()
    //         ]);
    //     }
    // }

    public function getAdjustedLeave($empid, $year, $pay_freq)
    {
        $date_periods = app(DateRangeService::class)->monthRange($year, 1);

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

    private function formatDate(string $date, string $format)
    {
        return date($format, strtotime(str_replace([':AM', ':PM'], '', $date)));
    }

    public function getLeaveCreditsOfAllEmployees(Request $request)
    {
        set_time_limit(0);

        $history_data = (object) [
            'program_name' => 'PeopleHub Leave Ledger',
            'action_type' => 'Extraction of All Employee Leave Credits - ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => null,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $date_periods = app(DateRangeService::class)->monthRange($request->year, 1);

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
                'total_months' => app(DateRangeService::class)->monthsBetween($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => app(DateRangeService::class)->daysUntilHireMonthEnd($ee->date_hired),
            ];

            $first_val = 1.25 * $data->total_months;
            $second_val = (((int) $this->formatDate($ee->date_hired, 't'))  -  (int) $this->formatDate($ee->date_hired, 'd') + 1) / (int) $this->formatDate($ee->date_hired, 't') * 1.25;

            $year =  app(DateDifferenceService::class)->between($ee->date_hired, $date_periods->start_period);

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

        $history_data = (object) [
            'program_name' => 'PeopleHub Leave Ledger',
            'action_type' => 'Extraction of New Employee Leave Credits - ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => null,
        ];

        app(TransactionHistoryService::class)->record($history_data);


        $date_periods = app(DateRangeService::class)->monthRange($request->year, 1);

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
                'total_months' => app(DateRangeService::class)->monthsBetween($ee->date_hired, $date_periods->end_period),
                'days_hired_minus_total' => app(DateRangeService::class)->daysUntilHireMonthEnd($ee->date_hired),
            ];

            // $first_val = 1.25 * $data->total_months;
            // $second_val = ($data->days_hired_minus_total / 31) * 1.25;

            $first_val = 1.25 * $data->total_months;
            $second_val = (((int) $this->formatDate($ee->date_hired, 't'))  -  (int) $this->formatDate($ee->date_hired, 'd') + 1) / (int) $this->formatDate($ee->date_hired, 't') * 1.25;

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
        $history_data = (object) [
            'program_name' => 'PeopleHub Leave Ledger',
            'action_type' => 'Generation of finalized leave report for all employees - ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => null,
        ];

        app(TransactionHistoryService::class)->record($history_data);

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
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub Leave Ledger',
            'action_type' => 'Uploading of Leave from Excel ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => null,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        try {
            $final_arr = [];

            $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

            app(ExcelImportService::class)->assertRequiredHeaders($data_from_excel, [
                'remaining_sl',
                'remaining_vl',
                'empid',
                'earned_sl',
                'earned_vl',
                'used_sl',
                'used_vl'
            ]);

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'nyear' => date('Y'),
                    'vlearned' => (is_array($data) && isset($data['earned_vl'])) ? $data['earned_vl'] : (is_object($data) && isset($data->earned_vl) ? $data->earned_vl : 0),
                    'slearned' => (is_array($data) && isset($data['earned_sl'])) ? $data['earned_sl'] : (is_object($data) && isset($data->earned_sl) ? $data->earned_sl : 0),
                    'vlused' => (is_array($data) && isset($data['used_vl'])) ? $data['used_vl'] : (is_object($data) && isset($data->used_vl) ? $data->used_vl : 0),
                    'slused' => (is_array($data) && isset($data['used_sl'])) ? $data['used_sl'] : (is_object($data) && isset($data->used_sl) ? $data->used_sl : 0),
                    'slbalance' => (is_array($data) && isset($data['remaining_sl'])) ? $data['remaining_sl'] : (is_object($data) && isset($data->remaining_sl) ? $data->remaining_sl : 0),
                    'vlbalance' => (is_array($data) && isset($data['remaining_vl'])) ? $data['remaining_vl'] : (is_object($data) && isset($data->remaining_vl) ? $data->remaining_vl : 0),
                    'remarks' => 'Uploaded Credits from Excel by ' . $request->UserID . ' - on ' . date('Y-m-d'),
                ];

                $EmpID = (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null);
                if ($EmpID != null) {
                    if ($request->action == 'save') {
                        LeaveHistory::updateOrCreate(['empid' => $EmpID], $data_array);
                    }

                    $final_arr[] = array_merge(['empid' => $EmpID], Arr::except($data_array, ['remarks']));
                }
            }

            return response()->json($final_arr);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function getForApproval(string $empid)
    {
        $currentYear = date('Y');

        $data = LeaveEditRequests::select(
            'tLBT_LeaveEditApproval.*',
            DB::raw("RTRIM(tEmployee.Wname) as Wname"),
            DB::raw('COALESCE(leave_hist.vlearned, 0) as current_vlearned'),
            DB::raw('COALESCE(leave_hist.slearned, 0) as current_slearned'),
            DB::raw('COALESCE(leave_hist.vlused, 0) as current_vlused'),
            DB::raw('COALESCE(leave_hist.slused, 0) as current_slused'),
            DB::raw('COALESCE(leave_hist.vlbalance, 0) as current_vlbalance'),
            DB::raw('COALESCE(leave_hist.slbalance, 0) as current_slbalance')
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_LeaveEditApproval.empid')
            ->leftJoin('hr_tbl_leavehist as leave_hist', function ($join) use ($currentYear) {
                $join->on('leave_hist.empid', '=', 'tLBT_LeaveEditApproval.empid')
                    ->where('leave_hist.nyear', '=', $currentYear);
            })
            ->where('tLBT_LeaveEditApproval.status', '=', 0)
            ->where('tLBT_LeaveEditApproval.forwarded_to', '=', $empid)
            ->get()
            ->map(function ($item) {
                $before = [
                    'vlearned' => (float) $item->current_vlearned,
                    'slearned' => (float) $item->current_slearned,
                    'vlused' => (float) $item->current_vlused,
                    'slused' => (float) $item->current_slused,
                    'vlbalance' => (float) $item->current_vlbalance,
                    'slbalance' => (float) $item->current_slbalance,
                ];

                $after = [
                    'vlearned' => (float) $item->vlearned,
                    'slearned' => (float) $item->slearned,
                    'vlused' => (float) $item->vlused,
                    'slused' => (float) $item->slused,
                    'vlbalance' => (float) $item->vlbalance,
                    'slbalance' => (float) $item->slbalance,
                ];

                $item->before = $before;
                $item->after = $after;

                return $item;
            });

        return response()->json($data);
    }

    public function editLeaveCredits(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'empid' => 'required',
            'comments' => 'required',
            'UserID' => 'required',
        ], [
            'empid.required' => 'Employee was not found, please try again.',
            'comments.required' => 'Please indicate remarks!'
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $check_if_duplicate = $this->checkIfDuplicate($request);

        if ($check_if_duplicate) {
            return response()->json(['message' => 'There`s an existing edit request!'], 422);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub Leave Ledger',
            'action_type' => 'Updating of Leave Credits ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => $request->empid,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        try {
            $approverId = 350;

            $edit_request = LeaveEditRequests::create($request->all() + ['forwarded_to' => $approverId]);

            Notification::create([
                'EmpID' => $approverId,
                'transaction_id' => $edit_request->RecordNo,
                'transaction_type' => '17',
                'remarks' => 'Leave Credit(s) Update for Approval!',
                'status' => 0,
            ]);

            //
            return response()->json(['message' => 'Leave Edit request has been sent!'], 200);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function approveEditOfLeaveCredits(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $history_data = (object) [
                    'program_name' => 'PeopleHub Leave Edit Request',
                    'action_type' => $value['action'] . ' of Leave Edit Requests ' . date('Y-m-d H:i A'),
                    'UserID' => $request->UserID,
                    'employee' => $value['EmpID'],
                ];

                app(TransactionHistoryService::class)->record($history_data);

                $next_approver = [350 => null];

                $id = $value['id'];

                $leave_edit_details = LeaveEditRequests::find($id);

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved' && !empty($leave_edit_details)) {
                    $status = 1;

                    //update hist
                    LeaveHistory::updateOrCreate(
                        ['empid' => $leave_edit_details->empid],
                        [
                            'slbalance' => $leave_edit_details->slbalance,
                            'vlbalance' => $leave_edit_details->vlbalance,
                            'vlearned' => $leave_edit_details->vlearned,
                            'slused' => $leave_edit_details->slused,
                            'vlused' => $leave_edit_details->vlused,
                            'slearned' => $leave_edit_details->slearned,
                            'remarks' => 'EDITED AND APPROVED ' . date('YmdHiA') . ' - ' . $leave_edit_details->comments,
                            'nyear' => date('Y'),
                        ]
                    );

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif (!is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    //update notif
                    Notification::where('transaction_type', '=', 17)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $leave_edit_details->update(['status' => $status, 'forwarded_to' => $approver]);
            }

            return response()->json(['message' => 'Leave Edit Requests has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 17)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    private function checkIfDuplicate($data)
    {
        $status = false;

        $data = LeaveEditRequests::where('empid', '=', $data->empid)
            ->where('status', '=', 0)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }
}
