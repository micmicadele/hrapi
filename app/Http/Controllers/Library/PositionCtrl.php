<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Position;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PositionCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'Positn' => ['required', 'string'],
    ];

    protected $messages = [
        'Positn.required' => 'Please indicate position!',
    ];

    public function index()
    {
        $data = Position::orderBy('PosID', 'desc')->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->Positn, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            $position = Position::create($request->all());

            if ($position && ($request?->job_classification != '' || $request?->job_classification != null)) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            DB::commit();
            return response()->json(['message' => 'You have successfully added a new position!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = Position::find($id);

            return response()->json($data);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->Positn, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            $position = Position::find($id);

            $position->update($request->all());

            if ($request?->job_classification != '' || $request?->job_classification != null) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the position!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate(string $position, string $id)
    {
        $is_existing = Position::where('Positn', '=', $position)
            ->where('PosID', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
