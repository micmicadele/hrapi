<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\SkipLevelBody;
use App\Models\Tasks\SkipLevelHead;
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
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = SkipLevelHead::select('tEmployee.wname as evaluee_name', 'tSkipLevel.*')
        ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevel.evaluee')
        ->get();

        return response()->json($data, 200);
    }

    public function showForEvaluation($evaluator)
    {
        $data = SkipLevelHead::select('tEmployee.wname as evaluee_name', 'tSkipLevel.*')
        ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevel.evaluee')
        ->where('tSkipLevel.evaluator', '=', $evaluator)
        ->where('tSkipLevel.posted', '!=', 1)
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

        try {
            SkipLevelHead::create($request->all());

            return response()->json(['message' => 'Skip Level Assessment has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $head = SkipLevelHead::select('tEmployee.wname as evaluee_name', 'tSkipLevel.*')
        ->join('tEmployee', 'tEmployee.empid', '=', 'tSkipLevel.evaluee')
        ->where('id', '=', $id)
        ->first();

        if (!empty($head)) {
            $body = SkipLevelBody::where('skip_level_head_id', '=', $id)->get();

            if (!empty($body)) {
                return response()->json(['head' => $head, 'body' => $body], 200);
            } else {
                return response()->json(['message' => 'Not yet Evaluated']);
            }
        }

        return response()->json(['message' => 'No Data']);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
