<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\Tasks\StaffToSupBody;
use App\Models\Tasks\StaffToSupHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StaffToSupCtrl extends Controller
{
    protected $rules = [
        'evaluator' => ['required'],
        'evaluee' => ['required'],
        'year' => ['required', 'numeric'],
        'period' => ['required', 'string', 'max:55'],

    ];

    protected $messages = [
        'evaluator.required' => 'Please indicate Evaluator!',
        'evaluee.required' => 'Please indicate supervisor to be evaluated!',
        'year.required' => 'Please indicate year!',
        'period.required' => 'Please indicate period!',

    ];

    protected $update_rules = [
        'staff_to_sup_head_id' => ['required'],
        'empid' => ['required'],
    ];

    protected $update_messages = [
        'staff_to_sup_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];

    protected $posting_rules = [
        'staff_to_sup_head_id' => ['required'],
        'empid' => ['required'],
        //g1
        'G1Q1' => ['required', 'numeric', 'between:1,4'],
        'G1Q2' => ['required', 'numeric', 'between:1,4'],
        'G1Q3' => ['required', 'numeric', 'between:1,4'],
        'G1Q4' => ['required', 'numeric', 'between:1,4'],
        'G1Q5' => ['required', 'numeric', 'between:1,4'],
        //g2
        'G2Q1' => ['required', 'numeric', 'between:1,4'],
        'G2Q2' => ['required', 'numeric', 'between:1,4'],
        'G2Q3' => ['required', 'numeric', 'between:1,4'],
        'G2Q4' => ['required', 'numeric', 'between:1,4'],
        //g3
        'G3Q1' => ['required', 'numeric', 'between:1,4'],
        'G3Q2' => ['required', 'numeric', 'between:1,4'],
        'G3Q3' => ['required', 'numeric', 'between:1,4'],
        'G3Q4' => ['required', 'numeric', 'between:1,4'],
        'G3Q5' => ['required', 'numeric', 'between:1,4'],
        'G3Q6' => ['required', 'numeric', 'between:1,4'],
        //g4
        'G4Q1' => ['required', 'numeric', 'between:1,4'],
        'G4Q2' => ['required', 'numeric', 'between:1,4'],
        'G4Q3' => ['required', 'numeric', 'between:1,4'],
        'G4Q4' => ['required', 'numeric', 'between:1,4'],
        //g5
        'G5Q1' => ['required', 'numeric', 'between:1,4'],
        'G5Q2' => ['required', 'numeric', 'between:1,4'],
        'G5Q3' => ['required', 'numeric', 'between:1,4'],
        'G5Q4' => ['required', 'numeric', 'between:1,4'],
        'G5Q5' => ['required', 'numeric', 'between:1,4'],
        'G5Q6' => ['required', 'numeric', 'between:1,4'],
    ];

    protected $data_to_update = [
        //g1
        'G1Q1',
        'G1Q2',
        'G1Q3',
        'G1Q4',
        'G1Q5',
        //g2
        'G2Q1',
        'G2Q2',
        'G2Q3',
        'G2Q4',
        //g3
        'G3Q1',
        'G3Q2',
        'G3Q3',
        'G3Q4',
        'G3Q5',
        'G3Q6',
        //g4
        'G4Q1',
        'G4Q2',
        'G4Q3',
        'G4Q4',
        //g5
        'G5Q1',
        'G5Q2',
        'G5Q3',
        'G5Q4',
        'G5Q5',
        'G5Q6',
        'language',
    ];

    protected $posting_messages = [
        'required' => 'Please complete the assessment',
        'between' => 'Please complete the assessment',
        'staff_to_sup_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];


    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = StaffToSupHead::select(
            DB::raw("STUFF((SELECT ', ' + RTRIM(tEmployee.Fname) + ' '+ RTRIM(tEmployee.Lname) FROM tStaffToSupEval left join tEmployee on tEmployee.EmpID = tStaffToSupEval.empid  where tStaffToSupEval.staff_to_sup_head_id = tStaffToSup.id and tStaffToSupEval.posted = 0 FOR XML PATH('') ), 1, 2, '') AS not_posted"),
            'tEmployee.wname as evaluee_name',
            'tEmployee.positn',
            'tStaffToSup.status',
            'tStaffToSup.evaluee',
            'tStaffToSup.year',
            'tStaffToSup.id',
            'tStaffToSup.period',
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSup.evaluee')
            ->groupBy(
                'tEmployee.wname',
                'tEmployee.positn',
                'tStaffToSup.id',
                'tStaffToSup.status',
                'tStaffToSup.evaluee',
                'tStaffToSup.year',
                'tStaffToSup.period',
                'tStaffToSup.created_at',
            )
            ->where('tStaffToSup.year', '=', $year)
            ->orderBy('tStaffToSup.created_at', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function showForEvaluation($evaluator)
    {
        $data = StaffToSupHead::select('tEmployee.wname as evaluee_name', 'tStaffToSup.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSup.evaluee')
            ->where('tStaffToSup.evaluator', '=', $evaluator)
            ->where('tStaffToSup.posted', '!=', 1)
            ->get();

        return response()->json($data, 200);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'year' => $request->year,
            'period' => $request->period,
            'evaluator' => $request->evaluator,
            'evaluee' => $request->evaluee,
        ];

        $is_existing = $this->checkForDuplicate($data);

        if ($is_existing) {
            return response()->json(['message' => 'Assessment for this period was already set.'], 400);
        }

        try {
            $head = StaffToSupHead::create($request->all() + ['created_at' => date('Y-m-d H:i:s')]);

            foreach ($request->evaluators as $value) {
                $req = [
                    'staff_to_sup_head_id' => $head->id,
                    'empid' => $value['EmpID'],
                    'created_by' => $request->created_by,
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                StaffToSupBody::create($req);
            }


            return response()->json(['message' => 'Staff to Supervisor Assessment has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkForDuplicate(object $data)
    {
        $is_existing = StaffToSupHead::where('evaluee', '=', $data->evaluee)
            ->where('evaluator', '=', $data->evaluator)
            ->where('year', '=', $data->year)
            ->where('period', '=', $data->period)
            ->get();

        return count($is_existing) > 0 ? true : false;
    }

    public function show(string $headid, string $empid)
    {
        $head = StaffToSupBody::select('tEmployee.fname as evaluee_name', 'tStaffToSupEval.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSupEval.empid')
            ->where('tStaffToSupEval.staff_to_sup_head_id', '=', $headid)
            ->where('tStaffToSupEval.empid', '=', $empid)
            ->where('tStaffToSupEval.posted', '=', 0)
            ->first();

        $visor = StaffToSupHead::select('tEmployee.wname as name', 'period', 'year')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tStaffToSup.evaluee')
            ->where('tStaffToSup.id', '=', $headid)
            ->first();

        $head->supervisor_name = ucwords(strtolower($visor->name));
        $head->period = $visor->period;
        $head->year = $visor->year;

        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "You're not Suposed to be here."], 400);
    }


    public function update(Request $request, string $headid)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->posting_messages);
        } else {
            $validator = Validator::make($request->all(), $this->update_rules, $this->update_messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $posted = $request->is_posting == true ? 1 : 0;

        try {
            StaffToSupBody::where('staff_to_sup_head_id', '=', $headid)
                ->where('empid', '=', $request->empid)
                ->update($request->only($this->data_to_update) + ['posted' => $posted, 'updated_at' => date('Y-m-d H:i:s')]);

            if ($request->is_posting == true) {
                $assessment_head = StaffToSupHead::find($headid);
                if (!empty($assessment_head)) {
                    $check_if_posted = StaffToSupBody::where('staff_to_sup_head_id', '=', $headid)
                        ->where('posted', '=', 0)
                        ->get();

                    if (count($check_if_posted) == 0) {
                        $assessment_head->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);

                        $hr_personnel = PersonToNotify::where('feature', '=', 6)->first();

                        Notification::create([
                            'EmpID' => $hr_personnel?->empid ? $hr_personnel->empid : 350,
                            'transaction_id' => $headid,
                            'transaction_type' => '9',
                            'remarks' => 'Staff to Supervisor Assessment Posted!',
                            'status' => 0,
                        ]);
                    }
                }
            }

            return response()->json(['message' => 'Assessment scores has been successfully saved'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function showEvaluators(string $headid)
    {
        $data = StaffToSupBody::select(
            'tEmployee.wname',
            'tEmployee.positn as position',
            'tEmployee.division',
            'tStaffToSupEval.posted',
            'tStaffToSupEval.id'
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tStaffToSupEval.empid')
            ->where('staff_to_sup_head_id', '=', $headid)
            ->get();


        return response()->json($data, 200);
    }

    public function printIndividualResult(string $id)
    {
        $head = StaffToSupBody::select('tEmployee.wname as evaluee_name', 'tEmployee.positn', 'tStaffToSupEval.*', 'tStaffToSup.year', 'tStaffToSup.period')
            ->join('tStaffToSup', 'tStaffToSup.id', '=', 'tStaffToSupEval.staff_to_sup_head_id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSup.evaluee')
            ->where('tStaffToSupEval.id', '=', $id)
            ->where('tStaffToSupEval.posted', '=', 1)
            ->first();

        $evaluator = StaffToSupBody::select('tEmployee.wname as name', 'tEmployee.positn')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSupEval.empid')
            ->where('tStaffToSupEval.id', '=', $id)
            ->where('tStaffToSupEval.posted', '=', 1)
            ->first();

        $head->evaluator_name = $evaluator->name;
        $head->evaluator_position = $evaluator->positn;

        if (empty($head)) {
            return response()->json(['message' => 'No Data for this Staff to Supervisor assessment.'], 400);
        }

        $pdf = Pdf::loadView('StaffToSupervisor.print_staff_to_supervisor_indiv', ['head' => $head])->setPaper('letter', 'portrait');
        return $pdf->stream('Staff_to_supervisor_scores_of_.' . $head->evaluator_name . ".pdf"); // ->download
    }

    public function printOverAllResult(string $id)
    {
        $data = StaffToSupHead::select(
            'tEmployee.wname as evaluee_name',
            'tEmployee.positn',
            'tStaffToSup.updated_at',
            'tStaffToSup.year',
            'tStaffToSup.period',
            // g1
            DB::raw("AVG(CAST(G1Q1 as FLOAT)) as G1Q1"),
            DB::raw("AVG(CAST(G1Q2 as FLOAT)) as G1Q2"),
            DB::raw("AVG(CAST(G1Q3 as FLOAT)) as G1Q3"),
            DB::raw("AVG(CAST(G1Q4 as FLOAT)) as G1Q4"),
            DB::raw("AVG(CAST(G1Q5 as FLOAT)) as G1Q5"),
            //g2
            DB::raw("AVG(CAST(G2Q1 as FLOAT)) as G2Q1"),
            DB::raw("AVG(CAST(G2Q2 as FLOAT)) as G2Q2"),
            DB::raw("AVG(CAST(G2Q3 as FLOAT)) as G2Q3"),
            DB::raw("AVG(CAST(G2Q4 as FLOAT)) as G2Q4"),
            //g3
            DB::raw("AVG(CAST(G3Q1 as FLOAT)) as G3Q1"),
            DB::raw("AVG(CAST(G3Q2 as FLOAT)) as G3Q2"),
            DB::raw("AVG(CAST(G3Q3 as FLOAT)) as G3Q3"),
            DB::raw("AVG(CAST(G3Q4 as FLOAT)) as G3Q4"),
            DB::raw("AVG(CAST(G3Q5 as FLOAT)) as G3Q5"),
            DB::raw("AVG(CAST(G3Q6 as FLOAT)) as G3Q6"),
            //g4
            DB::raw("AVG(CAST(G4Q1 as FLOAT)) as G4Q1"),
            DB::raw("AVG(CAST(G4Q2 as FLOAT)) as G4Q2"),
            DB::raw("AVG(CAST(G4Q3 as FLOAT)) as G4Q3"),
            DB::raw("AVG(CAST(G4Q4 as FLOAT)) as G4Q4"),
            //g5
            DB::raw("AVG(CAST(G5Q1 as FLOAT)) as G5Q1"),
            DB::raw("AVG(CAST(G5Q2 as FLOAT)) as G5Q2"),
            DB::raw("AVG(CAST(G5Q3 as FLOAT)) as G5Q3"),
            DB::raw("AVG(CAST(G5Q4 as FLOAT)) as G5Q4"),
            DB::raw("AVG(CAST(G5Q5 as FLOAT)) as G5Q5"),
            DB::raw("AVG(CAST(G5Q6 as FLOAT)) as G5Q6"),
        )
            ->join('tStaffToSupEval', 'tStaffToSupEval.staff_to_sup_head_id', '=', 'tStaffToSup.id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tStaffToSup.evaluee')
            ->where('tStaffToSup.id', '=', $id)
            ->groupBy('tEmployee.wname', 'tStaffToSup.updated_at', 'tEmployee.positn', 'tStaffToSup.year', 'tStaffToSup.period')
            ->first();

        if (empty($data)) {
            return response()->json(['message' => 'No Data for this Staff to Supervisor assessment.'], 400);
        }

        $pdf = Pdf::loadView('StaffToSupervisor.print_staff_to_supervisor_all', ['head' => $data])->setPaper('legal', 'portrait');
        return $pdf->stream('Staff_to_supervisor_overall_results.' . $data->evaluee_name . ".pdf"); // ->download
    }

    public function postAssessment(string $id)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $assessment = StaffToSupHead::find($id);

        try {
            if (!empty($assessment)) {
                $check_if_posted = StaffToSupBody::where('staff_to_sup_head_id', '=', $id)
                    ->where('posted', '=', 0)
                    ->get();

                if (count($check_if_posted) > 0) {
                    return response()->json(['message' => 'Evaluator Assessments are not yet posted.'], 400);
                } else {
                    $assessment->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                    StaffToSupBody::where('staff_to_sup_head_id', '=', $id)
                        ->update(['posted' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                }
            }
            return response()->json(['message' => 'Assessment scores has been successfully posted'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
