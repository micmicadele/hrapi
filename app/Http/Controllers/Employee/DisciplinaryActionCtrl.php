<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Other\LibraryCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Libraries\ExecutivePositions;
use App\Models\Libraries\ViolationPenalty;
use App\Models\Libraries\ViolationSubTypes;
use App\Models\Libraries\ViolationTypes;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DisciplinaryActionCtrl extends Controller
{
    //
    protected $rules = [
        'empid' => ['required'],
        'violationtype' => ['required'],
        'description' => ['required'],
        'vid' => ['required'],
        'vdate' => ['required'],
        'penalty' => ['required'],
        'detail' => ['required'],
        'reason' => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'Please indicate Employee.',
        'violationtype.required' => 'Please indicate Violation Type.',
        'description.required' => 'Please indicate description.',
        'vid.required' => 'Please indicate Violation.',
        'vdate.required' => 'Please indicate offense date.',
        'penalty.required' => 'Please indicate penalty.',
        'detail.required' => 'Please indicate details.',
        'reason.required' => 'Please indicate reason.',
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

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->rules(),
            $this->message()
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request, $request?->UniqueId);

        if ($is_duplicate) {
            return response()->json(['message' => 'This Disciplinary action is already profiled.'], 400);
        }

        try {
            DB::transaction(function () use ($request) {
                $violations = EmployeeViolations::updateOrCreate(
                    ['UniqueId' => $request->UniqueId],
                    $request->all()
                );

                if ($violations) {
                    if ($request->susdates !== '') {
                        $sus_date = explode(',', $request->susdates);

                        foreach ($sus_date as $date) {
                            $date_of_sus = date('Y-m-d', strtotime($date));

                            $is_already_filed = EmployeeSuspensions::select('headuid')
                                ->whereDate('dFrom', $date_of_sus)
                                ->whereDate('dTo', $date_of_sus)
                                ->where('done', 0)
                                ->where('empid', '=', $request->empid)
                                ->where('headuid', $violations->UniqueId)
                                ->get();

                            if (count($is_already_filed) == 0) {
                                EmployeeSuspensions::create([
                                    'empid' => $request->empid,
                                    'dFom' => $date_of_sus,
                                    'dTo' => $date_of_sus,
                                    'done' => 0,
                                    'headuid' => $violations->UniqueId,
                                ]);
                            }
                        }
                    }
                }
            });

            $history_data = (object) [
                'program_name' => 'HRv2 Disciplinary Action',
                'action_type' => 'Disciplinary Action',
                'UserID' => $request?->UserID,
                'employee' => $request->empid,
                'transaction_date' => date('Y-m-d'),
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            return response()->json(['message' => "Disciplinary action details has been saved!"]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $violations = EmployeeViolations::find($id);

        return response()->json($violations);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {

            DB::transaction(function () use ($request, $id) {

                $violations = EmployeeViolations::find($id);

                $violations->update(['cancel' => $request->cancel, 'cancelby' => $request->UserID]);
            });

            return response()->json(['message' => "Disciplinary Action has been cancelled!"]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function checkIfDuplicate(object $violation, $id)
    {
        $is_existing = EmployeeViolations::select('UniqueId')
            ->where([
                ['empid', '=', $violation->empid],
                ['violationtype', '=', $violation->violationtype],
                ['vdate', '=', $violation->vdate],
                ['penalty', '=', $violation->penalty],
            ])
            ->where('UniqueId', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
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
        )
            ->where('empid', $empid)
            ->where('vid', $vid)
            ->whereYear('vdate', $year)
            ->where(function ($query) use ($is_cancelled) {
                $query->where('cancel', '=', null)
                    ->orWhere('cancel', '=', $is_cancelled);
            })
            ->where('ordinal', $violation_details['sub_type']->svid)
            ->groupBy('violationtype')
            ->first();

        if ($violation_count !== null && $violation_count->count > 0) {
            $data->last_ordinal = (int) $violation_count->count;
            $data->v_type = $violation_details['sub_type']->violationtype;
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
            ->orderBy('uniqueid', 'asc')
            ->first();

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

        return $penalty;
    }

    public function getViolationTypes($vid)
    {
        $violation_type = ViolationTypes::select('vid')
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
        $libraries = new LibraryCtrl();

        $head = EmployeeInformation::select(
            DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname), ' ',LEFT(tEmployee.Mname,1), '.') as Wname"),
            'tEmployee.Positn',
            'tEmployee.Division',
            'tViolation.*'
        )
            ->leftJoin('tViolation', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('UniqueId', $id)
            ->first();

        $second_violation = null;

        if ($head?->PrevVio > 0) {
            $second_violation = EmployeeViolations::where('UniqueId', $head->PrevVio)
                ->first();
        }

        $head->branch = $libraries->getBranchByDivName($head->Division);

        $approver_signatory = (array) [
            'EGMPC' => '5',
            'KIA' => '276',
            'VENTURES' => '5',
        ];

        $company = $head->branch['BrLoc'] == 'KIA' || $head->branch['BrLoc'] == 'VENTURES' ? $head->branch : 'EGMPC';

        $signatories = (object) [
            'prepared' => $helper->getEmployeeDetails($UserID),
            'noted' => $helper->getEmployeeDetails(350),
            'approved' => $this->getCompanyApprover($company, $approver_signatory[$company]),
            'received' => $helper->getEmployeeDetails($head->empid),
        ];

        $pdf = Pdf::loadView('DisciplinaryAction.print_disciplinary_action', ['head' => $head, 'second_violation' => $second_violation, 'signatories' => $signatories])->setPaper('legal', 'portrait');
        return $pdf->stream("DISCIPLINARY_ACTION_REPORT_" . $UserID . "_" . $id . ".pdf");
    }

    public function getCompanyApprover($company, $empid)
    {
        $approver = ExecutivePositions::where('company', $company)
            ->where('EmpID', $empid)
            ->first();

        return (array) ['Positn' => $approver->position ? $approver->position : '', 'Wname' => $approver->name ? $approver->name : ''];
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
}
