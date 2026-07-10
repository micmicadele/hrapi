<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\Tasks\SkipLevelBody;
use App\Models\Tasks\SkipLevelHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SkipLevelCtrl extends Controller
{
    protected $rules = [
        'evaluator' => ['required'],
        'evaluee' => ['required'],
        'year' => ['required', 'numeric'],
        'period' => ['required', 'string', 'max:55'],

    ];

    protected $messages = [
        'evaluator.required' => 'Please indicate Evaluator!',
        'evaluee.required' => 'Please indicate manager to be evaluated!',
        'year.required' => 'Please indicate year!',
        'period.required' => 'Please indicate period!',

    ];

    protected $update_rules = [
        'skip_level_head_id' => ['required'],
        'empid' => ['required'],
    ];

    protected $update_messages = [
        'skip_level_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];

    protected $posting_rules = [
        'skip_level_head_id' => ['required'],
        'empid' => ['required'],
        'G1Q1' => ['required'],
        'G1Q2' => ['required'],
        'G1Q3' => ['required'],
        'G1Q4' => ['required'],
        'G1Q5' => ['required'],
        'G1Q6' => ['required'],
        'G2Q1' => ['required'],
        'G2Q2' => ['required'],
        'G2Q3' => ['required'],
        'G2Q4' => ['required'],
        'G2Q5' => ['required'],
        'G3Q1' => ['required'],
        'G3Q2' => ['required'],
        'G3Q3' => ['required'],
        'G3Q4' => ['required'],
        'G3Q5' => ['required'],
    ];

    protected $posting_messages = [
        'required' => 'Please complete the assessment',
        'skip_level_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];


    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = SkipLevelHead::select(
            DB::raw("STUFF((SELECT ', ' + RTRIM(tEmployee.Fname) + ' '+ RTRIM(tEmployee.Lname) FROM tSkipLevelEvaluation left join tEmployee on tEmployee.EmpID = tSkipLevelEvaluation.empid  where tSkipLevelEvaluation.skip_level_head_id = tSkipLevelHead.id and tSkipLevelEvaluation.posted = 0 FOR XML PATH('') ), 1, 2, '') AS not_posted"),
            'tEmployee.wname as evaluee_name',
            'tEmployee.positn',
            'tSkipLevelHead.status',
            'tSkipLevelHead.evaluee',
            'tSkipLevelHead.year',
            'tSkipLevelHead.id',
            'tSkipLevelHead.period',
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
            ->groupBy(
                'tEmployee.wname',
                'tEmployee.positn',
                'tSkipLevelHead.id',
                'tSkipLevelHead.status',
                'tSkipLevelHead.evaluee',
                'tSkipLevelHead.year',
                'tSkipLevelHead.period',
                'tSkipLevelHead.created_at',
            )
            ->where('tSkipLevelHead.year', '=', $year)
            ->orderBy('tSkipLevelHead.created_at', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function showForEvaluation($evaluator)
    {
        $data = SkipLevelHead::select('tEmployee.wname as evaluee_name', 'tSkipLevelHead.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
            ->where('tSkipLevelHead.evaluator', '=', $evaluator)
            ->where('tSkipLevelHead.posted', '!=', 1)
            ->get();

        return response()->json($data, 200);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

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
            $head = SkipLevelHead::create($request->all() + ['created_at' => date('Y-m-d H:i:s')]);

            foreach ($request->evaluators as $value) {
                $req = [
                    'skip_level_head_id' => $head->id,
                    'empid' => $value['EmpID'],
                    'created_by' => $request->created_by,
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                SkipLevelBody::create($req);
            }


            return response()->json(['message' => 'Skip Level Assessment has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkForDuplicate(object $data)
    {
        $is_existing = SkipLevelHead::where('evaluee', '=', $data->evaluee)
            ->where('evaluator', '=', $data->evaluator)
            ->where('year', '=', $data->year)
            ->where('period', '=', $data->period)
            ->get();


        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    public function show(string $headid, string $empid)
    {
        $head = SkipLevelBody::select('tEmployee.fname as evaluee_name', 'tSkipLevelEvaluation.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelEvaluation.empid')
            ->where('tSkipLevelEvaluation.skip_level_head_id', '=', $headid)
            ->where('tSkipLevelEvaluation.empid', '=', $empid)
            ->where('tSkipLevelEvaluation.posted', '=', 0)
            ->first();

        $manager = SkipLevelHead::select('tEmployee.wname as name', 'year', 'period')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSkipLevelHead.evaluee')
            ->where('tSkipLevelHead.id', '=', $headid)
            ->first();

        $head->manager_name = ucwords(strtolower($manager->name));
        $head->period = $manager->period;
        $head->year = $manager->year;

        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "You're not supposed to be here."], 400);
    }


    public function update(Request $request, string $headid)
    {
        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->posting_messages);
        } else {
            $validator = Validator::make($request->all(), $this->update_rules, $this->update_messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assessment = SkipLevelBody::where('skip_level_head_id', '=', $headid)
            ->where('empid', '=', $request->empid)
            ->first();

        $posted = $request->is_posting == true ? 1 : 0;

        try {
            $assessment->update($request->all() + ['posted' => $posted] + ['updated_at' => date('Y-m-d H:i:s')]);

            if ($request->is_posting == true) {
                $assessment_head = SkipLevelHead::find($headid);
                if (!empty($assessment_head)) {
                    $check_if_posted = SkipLevelBody::where('skip_level_head_id', '=', $headid)
                        ->where('posted', '=', 0)
                        ->get();

                    if (count($check_if_posted) == 0) {
                        $assessment_head->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);

                        $hr_personnel = PersonToNotify::where('feature', '=', 1)->first();

                        Notification::create([
                            'EmpID' => $hr_personnel->empid ? $hr_personnel->empid : 350,
                            'transaction_id' => $headid,
                            'transaction_type' => '1',
                            'remarks' => 'Skip Level Assessment Posted!',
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

        $data = SkipLevelBody::select(
            'tEmployee.wname',
            'tEmployee.positn as position',
            'tEmployee.division',
            'tSkipLevelEvaluation.posted',
            'tSkipLevelEvaluation.id'
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSkipLevelEvaluation.empid')
            ->where('skip_level_head_id', '=', $headid)
            ->get();


        return response()->json($data, 200);
    }

    public function printIndividualResult(string $id)
    {
        $head = SkipLevelBody::select('tEmployee.wname as evaluee_name', 'tEmployee.positn', 'tSkipLevelEvaluation.*', 'tSkipLevelHead.period', 'tSkipLevelHead.year')
            ->join('tSkipLevelHead', 'tSkipLevelHead.id', '=', 'tSkipLevelEvaluation.skip_level_head_id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
            ->where('tSkipLevelEvaluation.id', '=', $id)
            ->where('tSkipLevelEvaluation.posted', '=', 1)
            ->first();

        $evaluator = SkipLevelBody::select('tEmployee.wname as name', 'tEmployee.positn')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelEvaluation.empid')
            ->where('tSkipLevelEvaluation.id', '=', $id)
            ->where('tSkipLevelEvaluation.posted', '=', 1)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'No data found, skip level is either posted or not existing.'], 400);
        }

        $head->evaluator_name = $evaluator->name;
        $head->evaluator_position = $evaluator->positn;

        $pdf = Pdf::loadView('SkipLevel.print_skip_level_indiv', ['head' => $head, 'evaluator' => $evaluator])->setPaper('legal', 'portrait');
        return $pdf->stream('skip_level_results_' . trim($head->evaluee_name) . ".pdf"); // ->download
    }

    public function printOverAllResult(string $id)
    {
        $data = SkipLevelHead::select(
            'tEmployee.wname as evaluee_name',
            'tEmployee.positn',
            'tSkipLevelHead.updated_at',
            'tSkipLevelHead.period',
            'tSkipLevelHead.year',
            DB::raw("COUNT(tSkipLevelEvaluation.id) as TOTAL_COUNT"),
            // g1
            DB::raw("SUM(CASE WHEN G1Q1 = 'A' THEN 1 ELSE 0 END) as G1Q1_count_A"),
            DB::raw("SUM(CASE WHEN G1Q1 = 'B' THEN 1 ELSE 0 END) as G1Q1_count_B"),
            DB::raw("SUM(CASE WHEN G1Q1 = 'C' THEN 1 ELSE 0 END) as G1Q1_count_C"),
            DB::raw("SUM(CASE WHEN G1Q2 = 'A' THEN 1 ELSE 0 END) as G1Q2_count_A"),
            DB::raw("SUM(CASE WHEN G1Q2 = 'B' THEN 1 ELSE 0 END) as G1Q2_count_B"),
            DB::raw("SUM(CASE WHEN G1Q2 = 'C' THEN 1 ELSE 0 END) as G1Q2_count_C"),
            DB::raw("SUM(CASE WHEN G1Q3 = 'A' THEN 1 ELSE 0 END) as G1Q3_count_A"),
            DB::raw("SUM(CASE WHEN G1Q3 = 'B' THEN 1 ELSE 0 END) as G1Q3_count_B"),
            DB::raw("SUM(CASE WHEN G1Q3 = 'C' THEN 1 ELSE 0 END) as G1Q3_count_C"),
            DB::raw("SUM(CASE WHEN G1Q4 = 'A' THEN 1 ELSE 0 END) as G1Q4_count_A"),
            DB::raw("SUM(CASE WHEN G1Q4 = 'B' THEN 1 ELSE 0 END) as G1Q4_count_B"),
            DB::raw("SUM(CASE WHEN G1Q4 = 'C' THEN 1 ELSE 0 END) as G1Q4_count_C"),
            DB::raw("SUM(CASE WHEN G1Q5 = 'A' THEN 1 ELSE 0 END) as G1Q5_count_A"),
            DB::raw("SUM(CASE WHEN G1Q5 = 'B' THEN 1 ELSE 0 END) as G1Q5_count_B"),
            DB::raw("SUM(CASE WHEN G1Q5 = 'C' THEN 1 ELSE 0 END) as G1Q5_count_C"),
            DB::raw("SUM(CASE WHEN G1Q6 = 'A' THEN 1 ELSE 0 END) as G1Q6_count_A"),
            DB::raw("SUM(CASE WHEN G1Q6 = 'B' THEN 1 ELSE 0 END) as G1Q6_count_B"),
            DB::raw("SUM(CASE WHEN G1Q6 = 'C' THEN 1 ELSE 0 END) as G1Q6_count_C"),
            // g2
            DB::raw("SUM(CASE WHEN G2Q1 = 'A' THEN 1 ELSE 0 END) as G2Q1_count_A"),
            DB::raw("SUM(CASE WHEN G2Q1 = 'B' THEN 1 ELSE 0 END) as G2Q1_count_B"),
            DB::raw("SUM(CASE WHEN G2Q1 = 'C' THEN 1 ELSE 0 END) as G2Q1_count_C"),
            DB::raw("SUM(CASE WHEN G2Q2 = 'A' THEN 1 ELSE 0 END) as G2Q2_count_A"),
            DB::raw("SUM(CASE WHEN G2Q2 = 'B' THEN 1 ELSE 0 END) as G2Q2_count_B"),
            DB::raw("SUM(CASE WHEN G2Q2 = 'C' THEN 1 ELSE 0 END) as G2Q2_count_C"),
            DB::raw("SUM(CASE WHEN G2Q3 = 'A' THEN 1 ELSE 0 END) as G2Q3_count_A"),
            DB::raw("SUM(CASE WHEN G2Q3 = 'B' THEN 1 ELSE 0 END) as G2Q3_count_B"),
            DB::raw("SUM(CASE WHEN G2Q3 = 'C' THEN 1 ELSE 0 END) as G2Q3_count_C"),
            DB::raw("SUM(CASE WHEN G2Q4 = 'A' THEN 1 ELSE 0 END) as G2Q4_count_A"),
            DB::raw("SUM(CASE WHEN G2Q4 = 'B' THEN 1 ELSE 0 END) as G2Q4_count_B"),
            DB::raw("SUM(CASE WHEN G2Q4 = 'C' THEN 1 ELSE 0 END) as G2Q4_count_C"),
            DB::raw("SUM(CASE WHEN G2Q5 = 'A' THEN 1 ELSE 0 END) as G2Q5_count_A"),
            DB::raw("SUM(CASE WHEN G2Q5 = 'B' THEN 1 ELSE 0 END) as G2Q5_count_B"),
            DB::raw("SUM(CASE WHEN G2Q5 = 'C' THEN 1 ELSE 0 END) as G2Q5_count_C"),
            // g3
            DB::raw("SUM(CASE WHEN G3Q1 = 'A' THEN 1 ELSE 0 END) as G3Q1_count_A"),
            DB::raw("SUM(CASE WHEN G3Q1 = 'B' THEN 1 ELSE 0 END) as G3Q1_count_B"),
            DB::raw("SUM(CASE WHEN G3Q1 = 'C' THEN 1 ELSE 0 END) as G3Q1_count_C"),
            DB::raw("SUM(CASE WHEN G3Q2 = 'A' THEN 1 ELSE 0 END) as G3Q2_count_A"),
            DB::raw("SUM(CASE WHEN G3Q2 = 'B' THEN 1 ELSE 0 END) as G3Q2_count_B"),
            DB::raw("SUM(CASE WHEN G3Q2 = 'C' THEN 1 ELSE 0 END) as G3Q2_count_C"),
            DB::raw("SUM(CASE WHEN G3Q3 = 'A' THEN 1 ELSE 0 END) as G3Q3_count_A"),
            DB::raw("SUM(CASE WHEN G3Q3 = 'B' THEN 1 ELSE 0 END) as G3Q3_count_B"),
            DB::raw("SUM(CASE WHEN G3Q3 = 'C' THEN 1 ELSE 0 END) as G3Q3_count_C"),
            DB::raw("SUM(CASE WHEN G3Q4 = 'A' THEN 1 ELSE 0 END) as G3Q4_count_A"),
            DB::raw("SUM(CASE WHEN G3Q4 = 'B' THEN 1 ELSE 0 END) as G3Q4_count_B"),
            DB::raw("SUM(CASE WHEN G3Q4 = 'C' THEN 1 ELSE 0 END) as G3Q4_count_C"),
            DB::raw("SUM(CASE WHEN G3Q5 = 'A' THEN 1 ELSE 0 END) as G3Q5_count_A"),
            DB::raw("SUM(CASE WHEN G3Q5 = 'B' THEN 1 ELSE 0 END) as G3Q5_count_B"),
            DB::raw("SUM(CASE WHEN G3Q5 = 'C' THEN 1 ELSE 0 END) as G3Q5_count_C"),
            // g1
            DB::raw("SUM(CASE
                WHEN G1Q1 = 'A' THEN 3
                WHEN G1Q1 = 'B' THEN 2
                WHEN G1Q1 = 'C' THEN 1
                ELSE 0
            END) as G1Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q2 = 'A' THEN 3
                WHEN G1Q2 = 'B' THEN 2
                WHEN G1Q2 = 'C' THEN 1
                ELSE 0
            END) as G1Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q3 = 'A' THEN 3
                WHEN G1Q3 = 'B' THEN 2
                WHEN G1Q3 = 'C' THEN 1
                ELSE 0
            END) as G1Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q4 = 'A' THEN 3
                WHEN G1Q4 = 'B' THEN 2
                WHEN G1Q4 = 'C' THEN 1
                ELSE 0
            END) as G1Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q5 = 'A' THEN 3
                WHEN G1Q5 = 'B' THEN 2
                WHEN G1Q5 = 'C' THEN 1
                ELSE 0
            END) as G1Q5_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q6 = 'A' THEN 3
                WHEN G1Q6 = 'B' THEN 2
                WHEN G1Q6 = 'C' THEN 1
                ELSE 0
            END) as G1Q6_sum"),
            // g2
            DB::raw("SUM(CASE
                WHEN G2Q1 = 'A' THEN 3
                WHEN G2Q1 = 'B' THEN 2
                WHEN G2Q1 = 'C' THEN 1
                ELSE 0
            END) as G2Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q2 = 'A' THEN 3
                WHEN G2Q2 = 'B' THEN 2
                WHEN G2Q2 = 'C' THEN 1
                ELSE 0
            END) as G2Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q3 = 'A' THEN 3
                WHEN G2Q3 = 'B' THEN 2
                WHEN G2Q3 = 'C' THEN 1
                ELSE 0
            END) as G2Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q4 = 'A' THEN 3
                WHEN G2Q4 = 'B' THEN 2
                WHEN G2Q4 = 'C' THEN 1
                ELSE 0
            END) as G2Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q5 = 'A' THEN 3
                WHEN G2Q5 = 'B' THEN 2
                WHEN G2Q5 = 'C' THEN 1
                ELSE 0
            END) as G2Q5_sum"),
            // g3
            DB::raw("SUM(CASE
                WHEN G3Q1 = 'A' THEN 3
                WHEN G3Q1 = 'B' THEN 2
                WHEN G3Q1 = 'C' THEN 1
                ELSE 0
            END) as G3Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q2 = 'A' THEN 3
                WHEN G3Q2 = 'B' THEN 2
                WHEN G3Q2 = 'C' THEN 1
                ELSE 0
            END) as G3Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q3 = 'A' THEN 3
                WHEN G3Q3 = 'B' THEN 2
                WHEN G3Q3 = 'C' THEN 1
                ELSE 0
            END) as G3Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q4 = 'A' THEN 3
                WHEN G3Q4 = 'B' THEN 2
                WHEN G3Q4 = 'C' THEN 1
                ELSE 0
            END) as G3Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q5 = 'A' THEN 3
                WHEN G3Q5 = 'B' THEN 2
                WHEN G3Q5 = 'C' THEN 1
                ELSE 0
            END) as G3Q5_sum")
        )
            ->join('tSkipLevelEvaluation', 'tSkipLevelEvaluation.skip_level_head_id', '=', 'tSkipLevelHead.id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
            ->where('tSkipLevelHead.id', '=', $id)
            ->where('tSkipLevelEvaluation.posted', '=', 1)
            ->where(function ($query) {
                $query->whereNotNull('G1Q1')
                    ->whereNotNull('G1Q2')
                    ->whereNotNull('G1Q3')
                    ->whereNotNull('G1Q4')
                    ->whereNotNull('G1Q5')
                    ->whereNotNull('G1Q6')
                    ->whereNotNull('G2Q1')
                    ->whereNotNull('G2Q2')
                    ->whereNotNull('G2Q3')
                    ->whereNotNull('G2Q4')
                    ->whereNotNull('G2Q5')
                    ->whereNotNull('G3Q1')
                    ->whereNotNull('G3Q2')
                    ->whereNotNull('G3Q3')
                    ->whereNotNull('G3Q4')
                    ->whereNotNull('G3Q5');
            })
            ->groupBy('tEmployee.wname', 'tSkipLevelHead.updated_at', 'tEmployee.positn', 'tSkipLevelHead.period', 'tSkipLevelHead.year')
            ->first();

        if (empty($data)) {
            return response()->json(['message' => 'No data found, skip level is either posted or not existing.'], 400);
        }

        $comments = SkipLevelBody::select(
            'G1Q1Comment',
            'G1Q2Comment',
            'G1Q3Comment',
            'G1Q4Comment',
            'G1Q5Comment',
            'G1Q6Comment',
            'G2Q1Comment',
            'G2Q2Comment',
            'G2Q3Comment',
            'G2Q4Comment',
            'G2Q5Comment',
            'G3Q1Comment',
            'G3Q2Comment',
            'G3Q3Comment',
            'G3Q4Comment',
            'G3Q5Comment'
        )
            ->where('tSkipLevelEvaluation.skip_level_head_id', '=', $id)
            ->get();


        $pdf = Pdf::loadView('SkipLevel.print_skip_level_all', ['head' => $data, 'comments' => $comments])->setPaper('legal', 'portrait');
        return $pdf->stream('skip_level_overall_results_' . trim($data->evaluee_name) . ".pdf"); // ->download
    }

    public function postAssessment(string $id)
    {

        $assessment = SkipLevelHead::find($id);

        try {
            if (!empty($assessment)) {
                $check_if_posted = SkipLevelBody::where('skip_level_head_id', '=', $id)
                    ->where('posted', '=', 0)
                    ->get();

                if (count($check_if_posted) > 0) {
                    return response()->json(['message' => 'Evaluator Assessments are not yet posted.'], 400);
                } else {
                    $assessment->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                    SkipLevelBody::where('skip_level_head_id', '=', $id)
                        ->update(['posted' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                }
            }
            return response()->json(['message' => 'Assessment scores has been successfully posted'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function extractExcelFile($year)
    {
        $data = SkipLevelHead::select(
            'skip_level_head_id',
            DB::raw('RTRIM(tEmployee.Wname) as Name'),
            DB::raw('RTRIM(tEmployee.positn) as Position'),
            DB::raw('RTRIM(tEmployee.Department) as Department'),
            DB::raw("COUNT(tSkipLevelEvaluation.id) as TOTAL_COUNT"),
            // g1
            DB::raw("SUM(CASE
                WHEN G1Q1 = 'A' THEN 3
                WHEN G1Q1 = 'B' THEN 2
                WHEN G1Q1 = 'C' THEN 1
                ELSE 0
            END) as G1Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q2 = 'A' THEN 3
                WHEN G1Q2 = 'B' THEN 2
                WHEN G1Q2 = 'C' THEN 1
                ELSE 0
            END) as G1Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q3 = 'A' THEN 3
                WHEN G1Q3 = 'B' THEN 2
                WHEN G1Q3 = 'C' THEN 1
                ELSE 0
            END) as G1Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q4 = 'A' THEN 3
                WHEN G1Q4 = 'B' THEN 2
                WHEN G1Q4 = 'C' THEN 1
                ELSE 0
            END) as G1Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q5 = 'A' THEN 3
                WHEN G1Q5 = 'B' THEN 2
                WHEN G1Q5 = 'C' THEN 1
                ELSE 0
            END) as G1Q5_sum"),
            DB::raw("SUM(CASE
                WHEN G1Q6 = 'A' THEN 3
                WHEN G1Q6 = 'B' THEN 2
                WHEN G1Q6 = 'C' THEN 1
                ELSE 0
            END) as G1Q6_sum"),
            // g2
            DB::raw("SUM(CASE
                WHEN G2Q1 = 'A' THEN 3
                WHEN G2Q1 = 'B' THEN 2
                WHEN G2Q1 = 'C' THEN 1
                ELSE 0
            END) as G2Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q2 = 'A' THEN 3
                WHEN G2Q2 = 'B' THEN 2
                WHEN G2Q2 = 'C' THEN 1
                ELSE 0
            END) as G2Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q3 = 'A' THEN 3
                WHEN G2Q3 = 'B' THEN 2
                WHEN G2Q3 = 'C' THEN 1
                ELSE 0
            END) as G2Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q4 = 'A' THEN 3
                WHEN G2Q4 = 'B' THEN 2
                WHEN G2Q4 = 'C' THEN 1
                ELSE 0
            END) as G2Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G2Q5 = 'A' THEN 3
                WHEN G2Q5 = 'B' THEN 2
                WHEN G2Q5 = 'C' THEN 1
                ELSE 0
            END) as G2Q5_sum"),
            // g3
            DB::raw("SUM(CASE
                WHEN G3Q1 = 'A' THEN 3
                WHEN G3Q1 = 'B' THEN 2
                WHEN G3Q1 = 'C' THEN 1
                ELSE 0
            END) as G3Q1_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q2 = 'A' THEN 3
                WHEN G3Q2 = 'B' THEN 2
                WHEN G3Q2 = 'C' THEN 1
                ELSE 0
            END) as G3Q2_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q3 = 'A' THEN 3
                WHEN G3Q3 = 'B' THEN 2
                WHEN G3Q3 = 'C' THEN 1
                ELSE 0
            END) as G3Q3_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q4 = 'A' THEN 3
                WHEN G3Q4 = 'B' THEN 2
                WHEN G3Q4 = 'C' THEN 1
                ELSE 0
            END) as G3Q4_sum"),
            DB::raw("SUM(CASE
                WHEN G3Q5 = 'A' THEN 3
                WHEN G3Q5 = 'B' THEN 2
                WHEN G3Q5 = 'C' THEN 1
                ELSE 0
            END) as G3Q5_sum")
        )
            ->join('tSkipLevelEvaluation', 'tSkipLevelEvaluation.skip_level_head_id', '=', 'tSkipLevelHead.id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
            ->where('tSkipLevelHead.year', '=', $year)
            ->where('tSkipLevelEvaluation.posted', '=', 1)
            ->where(function ($query) {
                $query->whereNotNull('G1Q1')
                    ->whereNotNull('G1Q2')
                    ->whereNotNull('G1Q3')
                    ->whereNotNull('G1Q4')
                    ->whereNotNull('G1Q5')
                    ->whereNotNull('G1Q6')
                    ->whereNotNull('G2Q1')
                    ->whereNotNull('G2Q2')
                    ->whereNotNull('G2Q3')
                    ->whereNotNull('G2Q4')
                    ->whereNotNull('G2Q5')
                    ->whereNotNull('G3Q1')
                    ->whereNotNull('G3Q2')
                    ->whereNotNull('G3Q3')
                    ->whereNotNull('G3Q4')
                    ->whereNotNull('G3Q5');
            })
            ->groupBy('tEmployee.Wname', 'tSkipLevelHead.updated_at', 'skip_level_head_id', 'tEmployee.positn', 'tSkipLevelHead.period', 'tSkipLevelHead.year', 'tEmployee.Department')
            ->orderBy('tEmployee.Wname')
            ->get();

        $final_arr = [];
        foreach ($data as $evaluee) {
            $head_id = $evaluee->skip_level_head_id;
            $first = true;

            $manager_score =
                ($evaluee->G1Q1_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G1Q2_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G1Q3_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G1Q4_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G1Q5_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G1Q6_sum / $evaluee->TOTAL_COUNT) /
                6;
            $leader_score =
                ($evaluee->G2Q1_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G2Q2_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G2Q3_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G2Q4_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G2Q5_sum / $evaluee->TOTAL_COUNT) /
                5;
            $person_score =
                ($evaluee->G3Q1_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G3Q2_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G3Q3_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G3Q4_sum / $evaluee->TOTAL_COUNT +
                    $evaluee->G3Q5_sum / $evaluee->TOTAL_COUNT) /
                5;

            $total = number_format(($person_score + $leader_score + $manager_score) / 3, 2);

            $head_result = $this->getAdjectivedRating($total);

            $array = [
                'Name' => trim($evaluee->Name),
                'Position' => trim($evaluee->Position),
                'Department' => trim($evaluee->Department),
                'Raters' => '',
                'Ratings' => '',
                'Total Ratings' => $head_result->rating,
                'Adjectived Ratings' => $head_result->adjectived,
            ];

            $raters = SkipLevelBody::selectRaw(
                "RTRIM(tEmployee.Wname) as Rater,
                CASE
                WHEN G1Q1 = 'A' THEN 3
                WHEN G1Q1 = 'B' THEN 2
                WHEN G1Q1 = 'C' THEN 1
                ELSE 0 END AS G1Q1,
                CASE
                WHEN G1Q2 = 'A' THEN 3
                WHEN G1Q2 = 'B' THEN 2
                WHEN G1Q2 = 'C' THEN 1
                ELSE 0 END AS G1Q2,
                CASE
                WHEN G1Q3 = 'A' THEN 3
                WHEN G1Q3 = 'B' THEN 2
                WHEN G1Q3 = 'C' THEN 1
                ELSE 0 END AS G1Q3,
                CASE
                WHEN G1Q4 = 'A' THEN 3
                WHEN G1Q4 = 'B' THEN 2
                WHEN G1Q4= 'C' THEN 1
                ELSE 0 END AS G1Q4,
                CASE
                WHEN G1Q5 = 'A' THEN 3
                WHEN G1Q5 = 'B' THEN 2
                WHEN G1Q5 = 'C' THEN 1
                ELSE 0 END AS G1Q5,
                CASE
                WHEN G1Q6 = 'A' THEN 3
                WHEN G1Q6 = 'B' THEN 2
                WHEN G1Q6 = 'C' THEN 1
                ELSE 0 END AS G1Q6,
                CASE
                WHEN G2Q1 = 'A' THEN 3
                WHEN G2Q1 = 'B' THEN 2
                WHEN G2Q1 = 'C' THEN 1
                ELSE 0 END AS G2Q1,
                CASE
                WHEN G2Q2 = 'A' THEN 3
                WHEN G2Q2 = 'B' THEN 2
                WHEN G2Q2 = 'C' THEN 1
                ELSE 0 END AS G2Q2,
                CASE
                WHEN G2Q3 = 'A' THEN 3
                WHEN G2Q3 = 'B' THEN 2
                WHEN G2Q3 = 'C' THEN 1
                ELSE 0 END AS G2Q3,
                CASE
                WHEN G2Q4 = 'A' THEN 3
                WHEN G2Q4 = 'B' THEN 2
                WHEN G2Q4 = 'C' THEN 1
                ELSE 0 END AS G2Q4,
                CASE
                WHEN G2Q5 = 'A' THEN 3
                WHEN G2Q5 = 'B' THEN 2
                WHEN G2Q5 = 'C' THEN 1
                ELSE 0 END AS G2Q5,
                CASE
                WHEN G3Q1 = 'A' THEN 3
                WHEN G3Q1 = 'B' THEN 2
                WHEN G3Q1 = 'C' THEN 1
                ELSE 0 END AS G3Q1,
                CASE
                WHEN G3Q2 = 'A' THEN 3
                WHEN G3Q2 = 'B' THEN 2
                WHEN G3Q2 = 'C' THEN 1
                ELSE 0 END AS G3Q2,
                CASE
                WHEN G3Q3 = 'A' THEN 3
                WHEN G3Q3 = 'B' THEN 2
                WHEN G3Q3 = 'C' THEN 1
                ELSE 0 END AS G3Q3,
                CASE
                WHEN G3Q4 = 'A' THEN 3
                WHEN G3Q4 = 'B' THEN 2
                WHEN G3Q4 = 'C' THEN 1
                ELSE 0 END AS G3Q4,
                CASE
                WHEN G3Q5 = 'A' THEN 3
                WHEN G3Q5 = 'B' THEN 2
                WHEN G3Q5 = 'C' THEN 1
                ELSE 0 END AS G3Q5"
            )
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSkipLevelEvaluation.empid')
                ->where('tSkipLevelEvaluation.skip_level_head_id', '=', $head_id)
                ->orderBy('tEmployee.Wname', 'asc')
                ->get();

            foreach ($raters as $rater) {
                $rater_manager_score =
                    ((float) $rater->G1Q1  +
                        (float) $rater->G1Q2  +
                        (float) $rater->G1Q3  +
                        (float) $rater->G1Q4  +
                        (float) $rater->G1Q5  +
                        (float) $rater->G1Q6) /
                    6;
                $rater_leader_score =
                    ((float) $rater->G2Q1  +
                        (float) $rater->G2Q2  +
                        (float) $rater->G2Q3  +
                        (float) $rater->G2Q4  +
                        (float) $rater->G2Q5) /
                    5;
                $rater_person_score =
                    ((float) $rater->G3Q1  +
                        (float) $rater->G3Q2  +
                        (float) $rater->G3Q3  +
                        (float) $rater->G3Q4  +
                        (float) $rater->G3Q5) /
                    5;

                $rater_total = number_format(($rater_manager_score + $rater_leader_score + $rater_person_score) / 3, 2);
                $rater_result = $this->getAdjectivedRating($rater_total);

                if ($first) {
                    $array['Raters'] = trim($rater->Rater);
                    $array['Ratings'] = $rater_result->rating;

                    $final_arr[] = $array;
                    $first = false;
                    continue;
                }

                $rater_arr = [
                    'Name' => '',
                    'Position' => '',
                    'Department' => '',
                    'Raters' => trim($rater->Rater),
                    'Ratings' => $rater_result->rating,
                    'Total Ratings' => '',
                    'Adjectived Ratings' => '',
                ];

                $final_arr[] = $rater_arr;
            }
        }

        return response()->json($final_arr);
    }

    public function getAdjectivedRating($total)
    {

        $rating = 0;
        $adjective_rating = 'No Rating';

        switch (1 == 1) {
            case $total >= 3:
                $adjective_rating = 'Excellent';
                $rating = 100;
                break;
            case $total >= 2.9 && $total <= 2.99:
                $adjective_rating = 'Excellent';
                $rating = 88.75;
                break;
            case $total >= 2.8 && $total <= 2.89:
                $adjective_rating = 'Excellent';
                $rating = 97.5;
                break;
            case $total >= 2.7 && $total <= 2.79:
                $adjective_rating = 'Excellent';
                $rating = 96.25;
                break;
            case $total >= 2.6 && $total <= 2.69:
                $adjective_rating = 'Excellent';
                $rating = 95;
                break;
            case $total >= 2.5 && $total <= 2.59:
                $adjective_rating = 'Very Satisfactory';
                $rating = 93.75;
                break;
            case $total >= 2.4 && $total <= 2.49:
                $adjective_rating = 'Very Satisfactory';
                $rating = 92.5;
                break;
            case $total >= 2.3 && $total <= 2.39:
                $adjective_rating = 'Very Satisfactory';
                $rating = 91.25;
                break;
            case $total >= 2.2 && $total <= 2.29:
                $adjective_rating = 'Very Satisfactory';
                $rating = 90.0;
                break;
            case $total >= 2.01 && $total <= 2.19:
                $adjective_rating = 'Very Satisfactory';
                $rating = 88.75;
                break;
            case $total == 2.0:
                $adjective_rating = 'Satisfactory';
                $rating = 87.5;
                break;
            case $total >= 1.9 && $total <= 1.99:
                $adjective_rating = 'Satisfactory';
                $rating = 86.25;
                break;
            case $total >= 1.8 && $total <= 1.89:
                $adjective_rating = 'Satisfactory';
                $rating = 85;
                break;
            case $total >= 1.7 && $total <= 1.79:
                $adjective_rating = 'Satisfactory';
                $rating = 83.75;
                break;
            case $total >= 1.6 && $total <= 1.69:
                $adjective_rating = 'Satisfactory';
                $rating = 82.5;
                break;
            case $total >= 1.5 && $total <= 1.59:
                $adjective_rating = 'Satisfactory';
                $rating = 81.26;
                break;
            case $total >= 1.4 && $total <= 1.49:
                $adjective_rating = 'Below Average';
                $rating = 80;
                break;
            case $total >= 1.3 && $total <= 1.39:
                $adjective_rating = 'Below Average';
                $rating = 78.75;
                break;
            case $total >= 1.2 && $total <= 1.29:
                $adjective_rating = 'Below Average';
                $rating = 77.5;
                break;
            case $total >= 1.01 && $total <= 1.19:
                $adjective_rating = 'Below Average';
                $rating = 76.25;
                break;
            case $total <= 1:
                $adjective_rating = 'Below Average';
                $rating = 75;
                break;
        }

        return (object) ['adjectived' => $adjective_rating, 'rating' => $rating];
    }
}
