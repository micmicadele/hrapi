<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeViolations;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\ViolationPenalty;
use App\Models\Libraries\ViolationSubTypes;
use App\Models\Libraries\ViolationTypes;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Tasks\ELExempt;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DateTime;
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

        // a served DA only accepts corrections to the violation, particulars and remarks
        $served_violation = EmployeeViolations::where('UniqueId', $request->UniqueId)
            ->whereNotNull('memoserved')
            ->first();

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
                    DB::connection('sqlsrv')->rollBack();
                    return response()->json(['message' => 'Please select a Violation from the list.'], 400);
                }

                $request['violationtype'] = trim($viol_type->vtype);
            }

            if ($served_violation) {
                $served_violation->update($request->only(['violationtype', 'vid', 'detail', 'remarks']));
            } else {
                EmployeeViolations::updateOrCreate(
                    ['UniqueId' => $request->UniqueId],
                    $request->all()
                );
            }

            $history_data = (object) [
                'program_name' => 'PeopleHub Disciplinary Action',
                'action_type' => 'Disciplinary Action',
                'UserID' => $request?->UserID,
                'employee' => $request->Employee,
                'transaction_date' => date('Y-m-d'),
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            $message = $served_violation
                ? 'Already served: only Violation, Particulars and Remarks were saved.'
                : 'Disciplinary action details has been saved!';

            return response()->json(['message' => $message]);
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
            'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
            'noted' => app(EmployeeLookupService::class)->getEmployeeDetails(350),
            'approved' => app(EmployeeLookupService::class)->getCompanyApprover(trim($head->Company), isset($approver_signatory[trim($head->Company)]) ? $approver_signatory[trim($head->Company)] : 0, '', ''),
            'received' => app(EmployeeLookupService::class)->getEmployeeDetails($head->empid),
        ];

        if ($head->memoserved === null || $head->memoserved === '') {
            EmployeeViolations::where('UniqueId', $id)
                ->update(['memoserved' => date('Y-m-d H:i:s')]);

            $head->memoserved = date('Y-m-d H:i:s');
        }

        $pdf = Pdf::loadView('DisciplinaryAction.print_disciplinary_action_new', ['head' => $head, 'second_violation' => $second_violation, 'signatories' => $signatories])->setPaper('legal', 'portrait');
        return $pdf->stream("DISCIPLINARY_ACTION_REPORT_" . $head->empid . "_" . $id . ".pdf");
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

    public function extractForDA(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make(
            $request->all(),
            ['dateFrom' => 'required', 'dateTo' => 'required', 'type' => 'required'],
            ['dateFrom.required' => 'Please complete data period.', 'dateTo.required' => 'Please complete data period.', 'type.required' => 'Please select a type.']
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $date_periods = (object) [
            'start_period' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateFrom))),
            'end_period' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateTo))),
        ];

        $is_processed = DTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $no_finalized_data = TempDTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $table = 'tempDtrFinal';

        if (empty($is_processed) && empty($no_finalized_data)) {
            return response()->json(['message' => 'No Finalized data yet, please try a different period.'], 400);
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

    public function printForDA(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make(
            $request->all(),
            ['dateFrom' => 'required', 'dateTo' => 'required', 'type' => 'required'],
            ['dateFrom.required' => 'Please complete data period.', 'dateTo.required' => 'Please complete data period.', 'type.required' => 'Please select a type.']
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $date_periods = (object) [
            'start_period' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateFrom))),
            'end_period' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateTo))),
        ];

        $is_processed = DTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $no_finalized_data = TempDTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->first();

        $table = 'tempDtrFinal';

        if (empty($is_processed) && empty($no_finalized_data)) {
            return response()->json(['message' => 'No Finalized data yet, please try a different period.'], 400);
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
            'category' => $request->category,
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

        $signatories = (object) [
            'preparedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->userID),
        ];

        $pdf = Pdf::loadView('DisciplinaryAction.print_extracted_da_report', ['head' => $details, 'details' => $data,  'signatories' => $signatories,])->setPaper('portrait', 'landscape');
        return $pdf->stream("EXTRACTED_DISCIPLINARY_ACTION_REPORT" . ".pdf");
    }

    private function getTardiness($details)
    {
        $with_violations = array();

        $select_cols = $details?->table . ".trdate,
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

        $query->selectRaw("tEmployee.EmpID, RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname, tEmployee.Division, SUM(late) as total_late, count(late) late_freq, CONCAT('Total tardiness of ', SUM(late), ' minutes across ', count(late), ' instances.') as particulars");

        $query->setBindings([$details->start_period, $details->end_period])
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'unique_entries.empid')
            ->where(DB::raw('CAST(late as float)'), '>', 0)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereIn('tEmployee.LevelID', [3, 4]);

        if ($details?->pay_freq) {
            $query->where('tEmployee.PayFreq', '=', $details?->pay_freq);
        }

        $lates = $query->groupBy('tEmployee.EmpID', 'tEmployee.Lname', 'tEmployee.Fname', 'tEmployee.Division')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        foreach ($lates as $late) {
            if ($late->total_late > 60 || $late->late_freq > 7) {

                $with_violations[] = [
                    'EmpID' => $late->EmpID,
                    'Wname' => $late->Wname,
                    'Division' => $late->Division,
                    'particulars' => $late->particulars,
                    'type' => 'emp',
                    'year' => date('Y', strtotime('+1 month ' . $details->start_period)),
                    'month' => date('m', strtotime('+1 month ' . $details->start_period))
                ];
            }
        }

        return $with_violations;
    }

    private function getNonFilings($details)
    {
        $with_violations = array();

        $col = (array) [
            'LV' => 'absent',
            'UT' => 'ut',
        ];

        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'UT' => "tLBT_UtHist",
        ];

        $query = (array) [
            'LV' => " between CAST(StartDate as date) and CAST(EndDate as date)",
            'UT' => " = CAST(UtDate as date)",
        ];

        $ee_query = EmployeeInformation::selectRaw(
            "RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname,
            tEmployee.EmpID,
            RTRIM(tEmployee.Division) as Division,
            CAST(dHired as DATE) as date_hired"
        );

        if ($details->pay_freq) {
            $ee_query->where('PayFreq', '=', $details->pay_freq);
        }

        $employees = $ee_query->where('eRem', '=', 'Active')
            ->whereIn('LevelID', [3, 4])
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        foreach ($employees as $key => &$emp) {
            $hireDate = Carbon::parse(str_replace([':AM', ':PM'], '', $emp->date_hired))->startOfDay();
            $startPeriod = Carbon::parse(str_replace([':AM', ':PM'], '', $details->start_period))->startOfDay();
            $endPeriod = Carbon::parse(str_replace([':AM', ':PM'], '', $details->end_period))->startOfDay();

            //check if resigned or awol

            $start_date = $hireDate->greaterThan($startPeriod)
                ? $hireDate
                : $startPeriod;

            $end_period = $endPeriod;

            $start_date = $start_date->format('Y-m-d');
            $end_period = $end_period->format('Y-m-d');

            $main_query = DB::connection('sqlsrv')
                ->table($details?->table)
                ->select($details?->table . ".trdate")
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $details?->table . '.empid')
                ->whereBetween($details?->table . '.trdate', [$start_date, $end_period])
                ->where(DB::raw('CAST(' . $col[$details->type] . ' as float)'), '>=', 0.5)
                ->where('tEmployee.eRem', '=', 'Active')
                ->where('tEmployee.EmpID', $emp->EmpID)
                ->whereIn('tEmployee.LevelID', [3, 4]);

            if ($details?->pay_freq) {
                $main_query->where('tEmployee.PayFreq', '=', $details?->pay_freq);
            }

            $non_filing = $main_query->groupBy('tEmployee.EmpID', 'tEmployee.Lname', 'tEmployee.Fname', 'trdate')
                ->orderBy('tEmployee.Lname', 'asc')
                ->get();

            if (count($non_filing) == 0) {
                continue;
            }

            $no_filings = 0;
            $particulars = '';
            $dates = [];

            foreach ($non_filing as $row) {
                $date = date('Y-m-d', strtotime($row->trdate));

                $filing = DB::connection('sqlsrv')
                    ->table($tables[$details->type])
                    ->select("EmpId")
                    ->where('EmpId', '=', $emp->EmpID)
                    ->whereRaw("CAST('" . $date . "' as date)" . $query[$details->type])
                    ->where('is_deleted', 0)
                    ->get();

                if (count($filing) == 0) {
                    $no_filings++;
                    $dates[] = $date;
                }
            }

            if ($no_filings > 0) {
                $particulars = implode(' / ', $dates);

                $with_violations[] = [
                    'EmpID' => $emp->EmpID,
                    'Wname' => $emp->Wname,
                    'Division' => $emp->Division,
                    'particulars' => $particulars,
                    'type' => 'emp',
                    'year' => date('Y', strtotime('+1 month ' . $details->start_period)),
                    'month' => date('m', strtotime('+1 month ' . $details->start_period))
                ];
            }
        }

        return $with_violations;
    }

    private function getHabitual($details)
    {
        $with_violations = array();

        $query = EmployeeInformation::selectRaw(
            "RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) as Wname,
            tEmployee.EmpID,
            RTRIM(tEmployee.Division) as Division,
            CAST(dHired as DATE) as date_hired"
        );

        if ($details->pay_freq) {
            $query->where('PayFreq', '=', $details->pay_freq);
        }

        $employees = $query->where('eRem', '=', 'Active')
            ->whereIn('LevelID', [3, 4])
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        foreach ($employees as $key => &$emp) {
            $hireDate = Carbon::parse(str_replace([':AM', ':PM'], '', $emp->date_hired))->startOfDay();
            $startPeriod = Carbon::parse(str_replace([':AM', ':PM'], '', $details->start_period))->startOfDay();
            $endPeriod = Carbon::parse(str_replace([':AM', ':PM'], '', $details->end_period))->startOfDay();

            $start_date = $hireDate->greaterThan($startPeriod)
                ? $hireDate
                : $startPeriod;

            $end_period = $endPeriod;

            $start_date = $start_date->format('Y-m-d');
            $end_period = $end_period->format('Y-m-d');

            $absents = DB::connection('sqlsrv')
                ->table($details?->table)
                ->selectRaw("STUFF((SELECT CONCAT(CAST(trdate as date), '/') FROM " . $details?->table . " WHERE CAST(absent as float) > 0 and empid = " . $emp->EmpID . " and trdate between '" . $start_date . "' AND '" . $end_period . "' FOR XML PATH('')), 1,0, '') AS details, SUM(cast(absent as float)) as total")
                ->whereBetween('trdate', [$start_date, $end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(absent as float)'), '>=', 0.5)
                ->first();

            $sl = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date),' - ',CAST(dTo as date) , '/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'SICK LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $end_period . "' FOR XML PATH('')), 1,0, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>=', 0.5)
                ->where('LvType', '=', 'SICK LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->first();

            $vl = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date),'/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'VACATION LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $end_period . "' FOR XML PATH('')), 1,0, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>=', 0.5)
                ->where('LvType', '=', 'VACATION LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->where(function ($query) {
                    $query->where('Description', 'like', '%resched%')
                        ->orWhere('Description', 'like', '%re-sched%')
                        ->orWhere('Description', 'like', '%re-filed%')
                        ->orWhere('Description', 'like', '%refiled%');
                })
                ->first();

            $el = LVMgt::selectRaw("STUFF((SELECT CONCAT(CAST(dFrom as date), '/') FROM tLvMgt WHERE CAST(NumDays as float) > 0 and LvType = 'EMERGENCY LEAVE' and EmpID = " . $emp->EmpID . " and dFrom between '" . $start_date . "' AND '" . $end_period . "' FOR XML PATH('')), 1,0, '') AS details, SUM(cast(NumDays as float)) as total")
                ->whereBetween('dFrom', [$start_date, $end_period])
                ->where('EmpID', '=', $emp->EmpID)
                ->where(DB::raw('CAST(NumDays as float)'), '>=', 0.5)
                ->where('LvType', '=', 'EMERGENCY LEAVE')
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->first();

            if (($absents->total + $sl->total + $vl->total + $el->total) > 4) {

                $with_violations[] = [
                    'EmpID' => $emp->EmpID,
                    'Wname' => $emp->Wname,
                    'Division' => $emp->Division,
                    'particulars' => ($absents?->total > 0 ? 'AWOP: ' . $absents?->details : '') . ($sl?->total > 0 ? ' SL: ' .  $sl?->details : '') . ($vl?->total > 0 ? ' VL: ' .  $vl?->details : '') . ($el?->total > 0 ? ' EL: ' .  $el?->details : ''),
                    'type' => 'emp',
                    'year' => date('Y', strtotime('+1 month ' . $start_date)),
                    'month' => date('m', strtotime('+1 month ' . $start_date)),
                    'start' => $start_date,
                    'end' => $end_period,
                ];
            }
        }

        return $with_violations;
    }

    private function getLateFilings($details)
    {
        $with_violations = array();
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
            ->where($tables[$details?->type] . '.is_deleted', '=', 0)
            ->whereBetween(DB::raw('CAST(' . $tables[$details?->type] . '.' . $where_param[$details?->type] . ' as DATE)'), [date('Y-m-d', strtotime($details?->start_period)), date('Y-m-d', strtotime($details?->end_period))]);

        if ($details->pay_freq) {
            $query->where('tEmployee.PayFreq', '=', $details->pay_freq);
        }

        //if leave
        if ($details->type == 'LV') {
            $query->where('tLBT_LvHist.Reason', 'not like', "%refile%")
                ->where('tLBT_LvHist.Reason', 'not like', "%refiled%")
                ->where('tLBT_LvHist.Reason', 'not like', "%re-filed%")
                ->where('tLBT_LvHist.LeaveType', '=', $details->type_meaning);
        }

        //if datefiled query must be > start date
        if ($details->query_mode == 1) {
            $query->whereRaw("CAST(DateFiled as DATE) > " . $tables[$details?->type] . '.' . $where_param[$details?->type]);
        }

        $final = $query->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.Wname')
            ->get();

        foreach ($final as $key => $val) {

            $startDate = Carbon::parse(str_replace([':AM', ':PM'], '', $val->start_date))->startOfDay();
            $endDate = Carbon::parse(str_replace([':AM', ':PM'], '', $val->end_date))->startOfDay();
            $fileDate = Carbon::parse(str_replace([':AM', ':PM'], '', $val->DateFiled))->startOfDay();

            if ($details->query_mode == 2) {
                $EmpID = $val->EmpID;

                $dtr = DB::connection('sqlsrv')
                    ->table($details?->table)
                    ->select('trdate', 'in1')
                    ->whereDate('trdate', '>', $endDate->format('Y-m-d'))
                    ->where('EmpID', $EmpID)
                    ->whereNotNull('in1')
                    ->where('wsus', 0)
                    ->orderBy('trdate', 'asc')
                    ->first();

                // if SL/EL, check if employee filed more than 1 day after returning to office
                if ($details->type_meaning == 'SL' || $details->type_meaning == 'EL') {

                    if (!empty($dtr)) {
                        $returnDate = Carbon::parse(str_replace([':AM', ':PM'], '', $dtr->trdate))->startOfDay();
                        $filingDate = $fileDate->copy()->startOfDay();

                        // only check if filing date is after return date
                        if ($filingDate->gt($returnDate)) {
                            $dayDiff = (int) $returnDate->diffInDays($filingDate, true);

                            if ($dayDiff > 1) {
                                $with_violations[] = [
                                    'EmpID' => $val->EmpID,
                                    'Wname' => $val->Wname,
                                    'Division' => $val->Division,
                                    'particulars' =>
                                    'Filed Leave: (' . $details->type_meaning . ') ' . $startDate->format('Y-m-d')
                                        . ' to ' . $endDate->format('Y-m-d')
                                        . ' | Returned On: ' . $returnDate->format('Y-m-d')
                                        . ' | Filed On: ' . $filingDate->format('Y-m-d')
                                        . ' | Late Filing: ' . $dayDiff . ' day(s) ' . ' test',
                                    'type' => 'emp',
                                    'year' => date('Y', strtotime('+1 month ' . $details->start_period)),
                                    'month' => date('m', strtotime('+1 month ' . $details->start_period)),
                                ];
                            }
                        }
                    }
                }
            } else {
                //non query mode 2
                $with_violations[] = [
                    'EmpID' => $val->EmpID,
                    'Wname' => $val->Wname,
                    'Division' => $val->Division,
                    'particulars' => 'Filed Leave: (' . $details->type_meaning . ') ' . $startDate->format('Y-m-d')
                        . ' to ' . $endDate->format('Y-m-d')
                        . ' | Filed On: ' . $fileDate->format('Y-m-d'),
                    'type' => 'emp',
                    'year' => date('Y', strtotime('+1 month ' . $details->start_period)),
                    'month' => date('m', strtotime('+1 month ' . $details->start_period))
                ];
            }
        }

        return $with_violations;
    }

    public function fetchEmployeeDAList($empid, $cancelled = 0)
    {
        set_time_limit(0);

        $da = EmployeeViolations::selectRaw("RTRIM(violationtype) as violationtype, RTRIM(description) as description, CAST(vdate as date) as offense_date,penalty, susdates")
            ->where('empid', '=', $empid)
            // ->whereBetween('vdate', [$date_from, $date_to])
            ->where(DB::raw("COALESCE(cancel,0)"), '=', $cancelled)
            ->orderBy('vdate', 'asc')
            ->get();

        if (count($da) == 0) {
            return response()->json(['message' => 'No Violations found!'], 400);
        }

        $head = app(EmployeeLookupService::class)->getEmployeeDetails($empid);

        $branch_details = BranchLibrary::select('BrLoc', 'Company')
            ->where('BrLoc', '=', $head->Division)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'Employee not found!'], 400);
        }

        $head->branch_details = $branch_details ?? (object) ['BrLoc' => '', 'Company' => ''];

        $pdf = Pdf::loadView('DisciplinaryAction.print_summary_of_da', ['head' => $head, 'data' => $da])->setPaper('portrait', 'landscape');
        return $pdf->stream("DISCIPLINARY_ACTION_REPORT_SUMMARY_" . $empid  . ".pdf");
    }

    public function getFiledApplications(Request $request)
    {
        $typeOfExtract = 'single';
        $final_result = array();

        $types = (array) [
            'LV',
            'OBT',
            'OT',
            'UT',
            'CRD',
            'OBL',
            'WFH',
            'LTCONSIDERATION',
        ];

        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'OBT' => "tLBT_ObHist",
            'OT' => "tLBT_OtHist",
            'UT' => "tLBT_UtHist",
            'CRD' => "tLBT_CdrHist",
            'OBL' => "tLBT_ObLunch",
            'WFH' => "tLBT_WfhHist",
            'LTCONSIDERATION' => "tLBT_LateArrivalConsideration",
        ];

        $employeeIds = [$request->empid];

        $get_ee_details = EmployeeInformation::select('EmpID', 'Wname', 'Division')
            ->whereIn('EmpID', $employeeIds)
            ->get()
            ->keyBy('EmpID');

        if ($get_ee_details->isEmpty()) {
            return response()->json([
                'message' => 'Employee does not exist, please try again.'
            ], 400);
        }

        foreach ($types as $data) {
            $col_names = (array) [
                'LV' => $tables[$data] . ".EmpId, CAST(StartDate as DATE) as first_date, CAST(EndDate as DATE) as second_date, CONCAT(RTRIM(LeaveType), ' ', NoOfDays, ' | ', Reason) as particulars",
                'OBT' => $tables[$data] . ".EmpId, CAST(DepDate as DATETIME) as first_date, CASE WHEN CAST(Edited as INT) = 0 THEN '' ELSE CAST(ArvDate as DATETIME) END AS second_date, CONCAT('OB ', EstNoDays, ' | ', Purpose) as particulars",
                'OT' => $tables[$data] . ".EmpId, CAST(StartTime as DATETIME) as first_date, CAST(EndTime as DATETIME) as second_date, Purpose as particulars",
                'UT' => $tables[$data] . ".EmpId, CAST(UtDate as DATE) as first_date, CAST(UtTime as DATETIME) as second_date, Reason as particulars",
                'CRD' => $tables[$data] . ".EmpId, CAST(Date1 as DATE) as first_date, CAST(Date2 as DATE) as second_date, Reason as particulars",
                'OBL' => $tables[$data] . ".EmpId, CAST(OBDate as DATE) as first_date, CAST(OBDate as DATE) as second_date, Purpose as particulars",
                'WFH' => $tables[$data] . ".EmpId, CAST(StartTime as DATE) as first_date, CAST(EndTime as DATE) as second_date, Reason as particulars",
                'LTCONSIDERATION' => $tables[$data] . ".EmpId, CAST(trdate as DATE) as first_date, CAST(trdate as DATE) as second_date, reason as particulars",
            ];

            $where_param = (array) [
                'LV' => "StartDate",
                'OBT' => "DepDate",
                'OT' => "StartTime",
                'UT' => "UtDate",
                'CRD' => "Date1",
                'OBL' => "OBDate",
                'WFH' => "StartTime",
                'LTCONSIDERATION' => "trdate",
            ];

            $query = DB::connection('sqlsrv')
                ->table($tables[$data])
                ->leftJoin('tEmployee', 'tEmployee.EmpID', $tables[$data] . '.EmpId')
                ->selectRaw("
            '{$data}' as typeOfFiling,
        CASE
            WHEN '{$typeOfExtract}' = 'single'
            THEN CAST(RecordNo AS VARCHAR(20))
            ELSE RTRIM(tEmployee.Wname)
        END as Others,
        RecordNo,
        DateFiled as date_filed,
        {$col_names[$data]},
        CONCAT(Approved1, ' | ', CAST(appr1date as DATE)) as first_approver,
        CONCAT(Approved2, ' | ', CAST(appr2date as DATE)) as second_approver,
        CONCAT(Approved3, ' | ', CAST(appr3date as DATE)) as third_approver,
        CONCAT(Approved4, ' | ', CAST(appr4date as DATE)) as fourth_approver,
        CONCAT(Approved5, ' | ', CAST(appr5date as DATE)) as fifth_approver,
        FinalStatus as status,
        COALESCE(is_deleted,0) as is_deleted
    ")
                ->whereBetween(
                    DB::raw('CAST(' . $where_param[$data] . ' as DATE)'),
                    [
                        date('Y-m-d', strtotime($request?->start_date)),
                        date('Y-m-d', strtotime($request?->end_date))
                    ]
                )
                ->orderBy('DateFiled', 'asc');

            if (!empty($employeeIds)) {
                $query->whereIn($tables[$data] . '.EmpId', $employeeIds);
            }

            $final_data = $query->get();

            if ($data == 'LV') {

                foreach ($final_data as &$value) {

                    if (str_contains(trim($value->particulars), 'EL')) {

                        $division = $get_ee_details[$value->EmpId]->Division ?? null;

                        if (!$division) continue;

                        $first_date = new DateTime(
                            str_replace([':AM', ':PM'], ['', ''], $value->first_date)
                        );

                        $is_exempted = ELExempt::where('status', 0)
                            ->whereRaw('? between CAST(fromDate AS DATE) and CAST(toDate AS DATE)', [
                                $first_date->format('Y-m-d')
                            ])
                            ->where(function ($query) use ($division) {
                                $query->where('divisions', $division)
                                    ->orWhere('divisions', 'All');
                            })
                            ->first();

                        if ($is_exempted) {
                            $value->particulars = str_replace(
                                'EL',
                                '(EL) - Exempted (Paid)',
                                $value->particulars
                            );
                        }
                    }
                }
            }

            $final_result = array_merge($final_result, $final_data->toArray());
        }

        return response()->json($final_result);
    }
}
