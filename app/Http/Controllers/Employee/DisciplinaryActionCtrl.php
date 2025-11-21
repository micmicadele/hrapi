<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Libraries\ExecutivePositions;
use App\Models\Libraries\ViolationPenalty;
use App\Models\Libraries\ViolationSubTypes;
use App\Models\Libraries\ViolationTypes;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\TempDTRFinal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DisciplinaryActionCtrl extends Controller
{
    //
    protected $rules = [
        'Employee' => ['required'],
        'violationtype' => ['required'],
        'description' => ['required'],
        'vid' => ['required'],
        'vdate' => ['required'],
        'penalty' => ['required'],
    ];

    protected $messages = [
        'Employee.required' => 'Please indicate Employee.',
        'violationtype.required' => 'Please indicate Violation Type.',
        'description.required' => 'Please indicate description.',
        'vid.required' => 'Please indicate Violation.',
        'vdate.required' => 'Please indicate offense date.',
        'penalty.required' => 'Please indicate penalty.',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $violations = EmployeeViolations::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tViolation.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tViolation.empid')
            ->whereYear('vdate', $year)
            ->orderBy('UniqueId')
            ->get();

        return response()->json($violations);
    }

    public function getEmployeeViolations($EmpID)
    {
        $data = EmployeeViolations::selectRaw('UniqueId, CAST(vdate as date) as offenseDate, RTRIM(violationtype) as violationtype, RTRIM(description) as description, RTRIM(penalty) as penalty, RTRIM(susdates) as suspensionDates, COALESCE(cancel,0) as cancel')
            ->where('empid', $EmpID)
            ->orderBy('UniqueId', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        //check if violation is served to prevent update
        $violation = EmployeeViolations::where('UniqueId', $request->UniqueId)
            ->whereNotNull('memoserved')
            ->first();

        if (!empty($violation)) {
            return response()->json(['message' => 'This Disciplinary Action has already been served! Data was not saved.'], 400);
        }

        $is_duplicate = $this->checkIfDuplicate((object) $request->all(), $request?->UniqueId);

        if ($is_duplicate) {
            return response()->json(['message' => 'This Disciplinary action is already filed. Data was not saved!'], 400);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $request['empid'] = $request->Employee;
            $request['datefiled'] = date('Y-m-d H:i');

            if ((int) $request['vid'] !== 0) {
                $viol_type = ViolationTypes::find($request['vid']);

                if (empty($viol_type)) {
                    $request['violationtype'] = '';
                }

                $request['violationtype'] = trim($viol_type->vtype);
            }

            EmployeeViolations::updateOrCreate(
                ['UniqueId' => $request->UniqueId],
                $request->all()
            );

            $history_data = (object) [
                'program_name' => 'HRv2 Disciplinary Action',
                'action_type' => 'Disciplinary Action',
                'UserID' => $request?->UserID,
                'employee' => $request->Employee,
                'transaction_date' => date('Y-m-d'),
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => "Disciplinary action details has been saved!"]);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $violations = EmployeeViolations::find($id);

            if (empty($violations)) {
                return response()->json(['message' => 'Violation not found!'], 404);
            }

            return response()->json($violations);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            DB::connection('sqlsrv')->beginTransaction();

            $violations = EmployeeViolations::find($id);

            if (empty($violations)) {
                return response()->json(['message' => 'Violation not found!'], 404);
            }

            if ($violations->cancel == 1) {
                return response()->json(['message' => 'This Disciplinary Action has already been cancelled!'], 400);
            }

            // if ($violations->memoserved !== null && $violations->memoserved !== '') {
            //     return response()->json(['message' => 'This Disciplinary Action has already been served!'], 400);
            // }

            $violations->update(['cancel' => $request->cancel, 'cancelby' => $request->UserID]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => "Disciplinary Action has been cancelled!"]);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function checkIfDuplicate(object $violation, $id)
    {
        $is_existing = EmployeeViolations::select('UniqueId')
            ->where('empid', '=', $violation->Employee)
            ->whereDate('vdate', '=', $violation->vdate)
            ->where('vid', '=', $violation->vid)
            ->where('penalty', '=', $violation->penalty)
            ->where('cancel', '!=', 1)
            ->where('UniqueId', '!=', $id)
            ->first();

        if (!empty($is_existing)) {
            return true;
        }

        return false;
    }

    public function getPreviousViolations($vid, $vdate, $empid)
    {
        $year = date('Y', strtotime($vdate));
        $is_cancelled = 0;

        $data = (object) [
            'last_ordinal' => 0,
            'v_type' => '',
        ];

        $violation_details = $this->getViolationTypes($vid);

        $violation_count = EmployeeViolations::select(
            DB::raw('COUNT(vid) as count'),
            'violationtype',
            DB::raw("'' as PrevVio")
        )
            ->where('empid', $empid)
            ->where('vid', $vid)
            ->whereYear('vdate', $year)
            ->where(function ($query) use ($is_cancelled) {
                $query->where('cancel', '=', null)
                    ->orWhere('cancel', '=', $is_cancelled);
            })
            ->groupBy('violationtype')
            ->first();

        if ($violation_count !== null && $violation_count->count > 0) {
            $data->last_ordinal = (int) $violation_count->count;
            $data->v_type = $violation_details['sub_type']->violationtype;
            $violation_details['PrevVio'] = EmployeeViolations::select('UniqueId')
                ->where('empid', $empid)
                ->where('vid', $vid)
                ->whereYear('vdate', $year)
                ->where(function ($query) use ($is_cancelled) {
                    $query->where('cancel', '=', null)
                        ->orWhere('cancel', '=', $is_cancelled);
                })
                ->orderBy('UniqueId', 'desc')
                ->first();
        }

        $final_details = $this->getPenalty($vid, $data->last_ordinal);

        return response()->json(['penalty_details' => $violation_details, 'other_details' => $final_details]);
    }

    public function getPenalty($vid, $count)
    {
        $current_penalty = $count;
        $next_penalty = 0;

        $data = (object) [
            'current_penalty' => '',
            'current_ordinal' => '',
            'next_penalty' => '',
        ];

        $penalty = ViolationPenalty::select('ordinal')
            ->where('vid', $vid)
            ->orderBy('uniqueid', 'desc')
            ->first();

        $penalty = !empty($penalty) ? (object) [
            'ordinal' => $penalty->ordinal,
        ] : (object) [
            'ordinal' => 0,
        ];

        //order of penalty
        $current_penalty += 1;
        $next_penalty = $current_penalty + 1;

        //get current
        if ((int) $current_penalty <= (int) $penalty->ordinal) {
            $curr_pen = $this->getPenaltyDetails($vid, $current_penalty);

            $data->current_penalty = $curr_pen->penalty;
            $data->current_ordinal = $curr_pen->ordinal;
        }

        //get next
        if ((int) $next_penalty <= (int) $penalty->ordinal) {
            $next_pen = $this->getPenaltyDetails($vid, $next_penalty);

            $data->next_penalty = 'REPITITION OF THE SAME OFFENSE WOULD MEAN: ' . trim($next_pen->penalty);
        }

        return $data;
    }

    public function getPenaltyDetails($vid, $new_ordinal)
    {
        $penalty = ViolationPenalty::select('penalty', 'ordinal')
            ->where('vid', $vid)
            ->where('ordinal', $new_ordinal)
            ->orderBy('uniqueid', 'asc')
            ->first();

        return !empty($penalty) ? (object) [
            'penalty' => $penalty->penalty,
            'ordinal' => $penalty->ordinal,
        ] : (object) [
            'penalty' => '',
            'ordinal' => '',
        ];
    }

    public function getViolationTypes($vid)
    {
        $violation_type = ViolationTypes::select('vid', 'vtype')
            ->where('vid', $vid)
            ->first();

        $sub_type = ViolationSubTypes::where('vid', $vid)
            ->first();

        return (array) ['type' => $violation_type, 'sub_type' => $sub_type];
    }

    public function printViolation($id, $UserID)
    {
        set_time_limit(0);

        $helper = new HelpersCtrl();

        $head = EmployeeInformation::select(
            DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname), ' ',LEFT(tEmployee.Mname,1), '.') as Wname"),
            'tEmployee.Positn',
            'tEmployee.Division',
            'lbBranch.Company',
            'tViolation.*'
        )
            ->leftJoin('tViolation', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('UniqueId', $id)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        $second_violation = null;

        if ($head?->PrevVio > 0) {
            $second_violation = EmployeeViolations::where('UniqueId', $head->PrevVio)
                ->first();
        }

        $approver_signatory = (array) [
            'EGMPC' => '5',
            'KIA' => '276',
            'VENTURES' => '5',
            'MORTUARY' => '5',
            'CREMATORY' => '5',
            'GARDEN PAWS' => '1113',
            'GARDEN SPRINGS' => '5',
        ];

        $signatories = (object) [
            'prepared' => $helper->getEmployeeDetails($UserID),
            'noted' => $helper->getEmployeeDetails(350),
            'approved' => $this->getCompanyApprover(trim($head->Company), isset($approver_signatory[trim($head->Company)]) ? $approver_signatory[trim($head->Company)] : 0),
            'received' => $helper->getEmployeeDetails($head->empid),
        ];

        if ($head->memoserved === null || $head->memoserved === '') {
            EmployeeViolations::where('UniqueId', $id)
                ->update(['memoserved' => date('Y-m-d H:i:s')]);

            $head->memoserved = date('Y-m-d H:i:s');
        }

        $pdf = Pdf::loadView('DisciplinaryAction.print_disciplinary_action_new', ['head' => $head, 'second_violation' => $second_violation, 'signatories' => $signatories])->setPaper('legal', 'portrait');
        return $pdf->stream("DISCIPLINARY_ACTION_REPORT_" . $head->empid . "_" . $id . ".pdf");
    }

    public function getCompanyApprover($company, $empid)
    {
        $approver = ExecutivePositions::where('company', $company)
            ->where('EmpID', $empid)
            ->first();

        return (array) ['Positn' => $approver?->position ? $approver->position : '', 'Wname' => $approver?->name ? $approver->name : ''];
    }

    public function summaryOfViolations($EmpID, $start_date, $end_date)
    {
        $violations = EmployeeViolations::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tViolation.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tViolation.empid')
            ->where('tEmployee.EmpID', $EmpID)
            ->whereBetween(DB::raw('CAST(tViolation.vdate as date)'), [$start_date, $end_date])
            ->where('tViolation.cancel', '!=', 1)
            ->orderBy('UniqueId')
            ->get();

        return response()->json($violations);
    }

    private function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($pay_year . '-' . $pay_month . '-' . '01'));
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function extractForDA(Request $request)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();

        $date_periods = $helper->dateRangeHandler($request->pay_year, $request->pay_month);

        $is_processed = DTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $no_finalized_data = TempDTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();


        $table = 'tempDtrFinal';

        if (empty($is_processed) && empty($no_finalized_data)) {
            $table = 'tDtrBranch';
        }

        if (!empty($is_processed)) {
            $table = 'DtrFinal';
        };

        $details = (object) [
            'start_period' => $date_periods->start_period,
            'end_period' => $date_periods->end_period,
            'pay_freq' => $request->pay_freq,
            'table' => $table,
            'type' => $request->type,
            'type_meaning' => $request->type_meaning,
            'query_mode' => $request->query_mode,
        ];

        //late filing
        if ($request->category == 'LATE') {
            $data = $this->getLateFilings($details);
        } else if ($request->category == 'TARDINESS') {
            $data = $this->getTardiness($details);
        } else if ($request->category == 'NON') {
            //non filing
            $data = $this->getNonFilings($details);
        } else {
            //habitual
            $data = $this->getHabitual($details);
        }

        return response()->json($data);
    }

    public function getTardiness($details)
    {
        $select_cols = $details?->table . "trdate,
                COALESCE(" . $details?->table . ".late, 0) as late,
                COALESCE(" . $details?->table . ".sus, 0) as sus,
                COALESCE(" . $details?->table . ".absent, 0) as absent,
                COALESCE(" . $details?->table . ".sl, 0) as sl,
                COALESCE(" . $details?->table . ".el, 0) as el,
                COALESCE(" . $details?->table . ".vl, 0) as vl,
                COALESCE(" . $details?->table . ".pl, 0) as pl,
                COALESCE(" . $details?->table . ".ml, 0) as ml,
                COALESCE(" . $details?->table . ".bl, 0) as bl,
                COALESCE(" . $details?->table . ".ot, 0) as ot";

        $query = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT
                    " . $details?->table . ".empid as empid,
                    tEmployee.Division,
                     " . $select_cols . "

              FROM " . $details?->table . "
              LEFT JOIN tEmployee
              ON " . $details?->table . ".empid = tEmployee.EmpID
              WHERE " . $details?->table . ".trdate between ? and ? ) as unique_entries"));

        $query->selectRaw("tEmployee.EmpID, RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname, SUM(late) as total_late, count(late) late_freq");

        $lates = $query->setBindings([$details->start_period, $details->end_period])
            ->where(DB::raw('CAST(late as float)'), '>', 0)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereIn('tEmployee.LevelID', [3, 4])
            ->where('tEmployee.PayFreq', '=', $details?->pay_freq)
            ->groupBy('tEmployee.EmpID', 'tEmployee.Lname', 'tEmployee.Fname')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        foreach ($lates as $key => $late) {
            if ($late->total_late < 60 && $late->late_freq < 7) {
                unset($lates[$key]);
            }
        }

        return $lates;
    }

    public function getNonFilings($details)
    {
        $col = (array) [
            'LV' => 'absent',
            'UT' => 'ut',
        ];

        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'UT' => "tLBT_UtHist",
        ];

        $query = (array) [
            'LV' => " between StartDate and EndDate",
            'UT' => " = CAST(UtDate as date)",
        ];

        $employees = EmployeeInformation::selectRaw(
            "RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname,
            tEmployee.EmpID,
            RTRIM(tEmployee.Division) as Division,
            CAST(dHired as DATE) as date_hired"
        )
            ->where('PayFreq', '=', $details->pay_freq)
            ->where('eRem', '=', 'Active')
            ->whereIn('LevelID', [3, 4])
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        foreach ($employees as $key => &$emp) {
            $hire_date = date('Y-m-d', strtotime($emp->date_hired));
            $start_date = ($hire_date > $details->start_period) ? $hire_date : $details->start_period;

            $non_filing = DB::connection('sqlsrv')
                ->table($details?->table)
                ->select($details?->table . ".trdate")
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $details?->table . '.empid')
                ->whereBetween($details?->table . '.trdate', [$start_date, $details->end_period])
                ->where(DB::raw('CAST(' . $col[$details->type] . ' as float)'), '>', 0)
                ->where('tEmployee.eRem', '=', 'Active')
                ->whereIn('tEmployee.LevelID', [3, 4])
                ->where('tEmployee.PayFreq', '=', $details?->pay_freq)
                ->groupBy('tEmployee.EmpID', 'tEmployee.Lname', 'tEmployee.Fname', 'trdate')
                ->orderBy('tEmployee.Lname', 'asc')
                ->get();

            $no_filings = 0;
            $particulars = '';
            foreach ($non_filing as $row) {
                $date = date('Y-m-d', strtotime($row->trdate));

                $filing = DB::connection('sqlsrv')
                    ->table($tables[$details->type])
                    ->select("EmpId")
                    ->where('EmpId', '=', $emp->EmpID)
                    ->whereRaw("'" . $date . "'" . $query[$details->type])
                    ->get();

                if (count($filing) > 0) {
                    $no_filings++;
                    $particulars .= $date . '/';
                }
            }

            if ($no_filings == 0) {
                unset($employees[$key]);
            } else {
                $emp['details'] = $particulars;
            }
        }

        return $employees;
    }

    public function getHabitual($details)
    {
        $employees = EmployeeInformation::selectRaw(
            "RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname,
            tEmployee.EmpID,
            RTRIM(tEmployee.Division) as Division,
            CAST(dHired as DATE) as date_hired"
        )
            ->where('PayFreq', '=', $details->pay_freq)
            ->where('eRem', '=', 'Active')
            ->whereIn('LevelID', [3, 4])
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        foreach ($employees as $key => &$emp) {
            $hire_date = date('Y-m-d', strtotime($emp->date_hired));
            $start_date = ($hire_date > $details->start_period) ? $hire_date : $details->start_period;

            $absents = DB::connection('sqlsrv')
                ->table($details?->table)
                ->selectRaw("STUFF((SELECT CONCAT(CAST(trdate as date), '/') FROM " . $details?->table . " WHERE CAST(absent as float) > 0 and empid = " . $emp->EmpID . " and trdate between '" . $start_date . "' AND '" . $details->end_period . "' FOR XML PATH('')), 1, 2, '') AS details, SUM(cast(absent as float)) as total")
                ->whereBetween('trdate', [$start_date, $details->end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(absent as float)'), '>', 0)
                ->first();

            $sl = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date),'/',CAST(dTo as date) , '/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'SICK LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $details->end_period . "' FOR XML PATH('')), 1, 2, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $details->end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>', 0)
                ->where('LvType', '=', 'SICK LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->first();

            $vl = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date),'/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'VACATION LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $details->end_period . "' FOR XML PATH('')), 1, 2, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $details->end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>', 0)
                ->where('LvType', '=', 'VACATION LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->where(function ($query) {
                    $query->where('Description', 'like', '%resched%')
                        ->orWhere('Description', 'like', '%re-sched%')
                        ->orWhere('Description', 'like', '%re-filed%')
                        ->orWhere('Description', 'like', '%refiled%');
                })
                ->first();

            $el = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date), '/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'EMERGENCY LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $details->end_period . "' FOR XML PATH('')), 1, 2, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $details->end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>', 0)
                ->where('LvType', '=', 'EMERGENCY LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->first();

            if (($absents->total + $sl->total + $vl->total + $el->total) < 4) {
                unset($employees[$key]);
                continue;
            } else {
                $emp['awop'] = $absents?->total > 0 ? $absents?->details : '';
                $emp['sl'] = $sl?->total > 0 ? $sl?->details : '';
                $emp['vl'] = $vl?->total > 0 ? $vl?->details : '';
                $emp['el'] = $el?->total > 0 ? $el?->details : '';
            }
        }

        return $employees;
    }

    public function getLateFilings($details)
    {
        //query mode
        // 1 - DateFile > Start
        // 2 - Date File > End Date
        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'OBT' => "tLBT_ObHist",
            'OT' => "tLBT_OtHist",
            'UT' => "tLBT_UtHist",
            'WFH' => "tLBT_WfhHist",
        ];

        $col_names = (array) [
            'LV' => " CAST(StartDate as DATE) as start_date, CAST(EndDate as DATE) as end_date, DateFiled",
            'OBT' => " CAST(DepDate as DATETIME) as start_date, CASE WHEN ArvDate IS NULL THEN '' ELSE CAST(ArvDate as DATETIME) END AS end_date, DateFiled",
            'OT' => " CAST(StartTime as DATETIME) as start_date, CAST(EndTime as DATETIME) as end_date, DateFiled",
            'UT' => " CAST(UtDate as DATE) as start_date, CAST(UtTime as DATETIME) as end_date, DateFiled",
            'WFH' => " CAST(StartTime as DATE) as start_date, CAST(EndTime as DATE) as end_date, DateFiled",
        ];

        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'WFH' => "StartTime",
        ];

        $query = DB::connection('sqlsrv')
            ->table($tables[$details?->type])
            ->selectRaw(
                "RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname,
            tEmployee.EmpID,
            RTRIM(tEmployee.Division) as Division,"
                    . $col_names[$details?->type]
            )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $tables[$details?->type] . '.EmpId')
            ->where($tables[$details?->type] . '.FinalStatus', '=', 1)
            ->whereIn('tEmployee.LevelID', [3, 4])
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tEmployee.PayFreq', '=', $details->pay_freq)
            ->whereBetween(DB::raw('CAST(' . $tables[$details?->type] . '.' . $where_param[$details?->type] . ' as DATE)'), [date('Y-m-d', strtotime($details?->start_period)), date('Y-m-d', strtotime($details?->end_period))]);

        //if leave
        if ($details->type == 'LV') {
            $query->where('tLBT_LvHist.Reason', 'not like', "%refiled%")
                ->where('tLBT_LvHist.LeaveType', '=', $details->type_meaning);
        }

        //if datefiled query must be > start date
        if ($details->query_mode == 1) {
            $query->whereRaw("CAST(DateFiled as DATE) > " . $tables[$details?->type] . '.' . $where_param[$details?->type]);
        }

        $final = $query->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        if ($details->query_mode == 2) {
            foreach ($final as $key => $val) {
                $EmpID = $val->EmpID;
                $End_Date = date('Y-m-d', strtotime($val->end_date));
                $File_Date = date('Y-m-d', strtotime($val->DateFiled));

                $dtr = DB::connection('sqlsrv')
                    ->table($details?->table)
                    ->select('trdate')
                    ->whereDate('trdate', '>', $End_Date)
                    ->where('EmpID', '=', $EmpID)
                    ->where(function ($query) {
                        $query->whereNotNull('in1')
                            ->orWhere('in1', '!=', '');
                    })
                    ->where('wsus', '=', 0)
                    ->orderBy('trdate', 'asc')
                    ->first();

                //if SL must check if the difference of the file data and start date is >= 4 before proceeding to other checks
                if ($details->type_meaning == 'SL' || $details->type_meaning == 'EL') {
                    if (!empty($dtr)) {
                        $Compare_Date = date('Y-m-d', strtotime($dtr->trdate));

                        if ($File_Date <= $Compare_Date) {
                            unset($final[$key]);
                        }
                    }
                }
            }
        }

        return $final;
    }

    public function fetchEmployeeDAList($empid, $date_from, $date_to, $cancelled = 0)
    {
        set_time_limit(0);

        $helper = new HelpersCtrl();

        $da = EmployeeViolations::selectRaw("RTRIM(violationtype) as violationtype, RTRIM(description) as description, CAST(vdate as date) as offense_date,penalty, susdates")
            ->where('empid', '=', $empid)
            ->whereBetween('vdate', [$date_from, $date_to])
            ->where(DB::raw("COALESCE(cancel,0)"), '=', $cancelled)
            ->orderBy('vdate', 'asc')
            ->get();

        if (count($da) == 0) {
            return response()->json(['message' => 'No Violations found!'], 400);
        }

        $head = $helper->getEmployeeDetails($empid);

        if (empty($head)) {
            return response()->json(['message' => 'Employee not found!'], 400);
        }

        $pdf = Pdf::loadView('DisciplinaryAction.print_summary_of_da', ['head' => $head, 'data' => $da])->setPaper('portrait', 'landscape');
        return $pdf->stream("DISCIPLINARY_ACTION_REPORT_SUMMARY_" . $empid  . ".pdf");
    }
}
