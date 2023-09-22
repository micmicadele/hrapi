<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\SkipLevelBody;
use App\Models\Tasks\SkipLevelHead;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;

class SkipLevelCtrl extends Controller
{
    protected $rules = [
        'evaluator' => ['required', 'string', 'max:55'],
        'evaluee' => ['required', 'string', 'max:55'],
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
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = SkipLevelHead::select('tEmployee.wname as evaluee_name', 'tEmployee.positn', 'tSkipLevelHead.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelHead.evaluee')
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

    /**
     * Display the specified resource.
     */
    public function show(string $headid, string  $empid)
    {
        $head = SkipLevelBody::select('tEmployee.fname as evaluee_name', 'tSkipLevelEvaluation.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelEvaluation.empid')
            ->where('tSkipLevelEvaluation.skip_level_head_id', '=', $headid)
            ->where('tSkipLevelEvaluation.empid', '=', $empid)
            ->where('tSkipLevelEvaluation.posted', '=', 0)
            ->first();


        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "You're not supposed to be here."], 400);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $headid)
    {
        $validator = Validator::make($request->all(), $this->update_rules, $this->update_messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assessment = SkipLevelBody::where('skip_level_head_id', '=', $headid)
            ->where('empid', '=', $request->empid)
            ->first();

        try {

            $assessment->update($request->all() + ['updated_at' => date('Y-m-d H:i:s')]);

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

        $data = SkipLevelBody::select('tEmployee.wname', 'tEmployee.positn as position', 'tEmployee.division', 'tSkipLevelEvaluation.posted', 'tSkipLevelEvaluation.id')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSkipLevelEvaluation.empid')
            ->where('skip_level_head_id', '=', $headid)
            ->get();


        return response()->json($data, 200);
    }

    public function printIndividualResult(string $id)
    {
        $head = SkipLevelBody::select('tEmployee.fname as evaluator_name', 'tSkipLevelEvaluation.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevelEvaluation.empid')
            ->where('tSkipLevelEvaluation.id', '=', $id)
            ->where('tSkipLevelEvaluation.posted', '=', 1)
            ->first();


        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json([], 200);
    }
}
