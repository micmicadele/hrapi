<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\WorkSuspension;
use App\Models\PayrollExtraction\DTRFinal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkSuspensionCtrl extends Controller
{
    protected $rules = [
        '' => ['required'],
    ];

    protected $messages = [
        '.required' => 'Please indicate !',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = WorkSuspension::whereYear('', $year)
            ->orderBy('', 'desc')
            ->get();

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

        $is_existing = $this->checkIfDuplicate($request, $request?->id);

        if ($is_existing) {
            return response()->json(['message' => 'Work suspension has already been created.'], 400);
        }

        try {
            WorkSuspension::updateOrCreate($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully added a work suspension!']);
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
            $data = WorkSuspension::find($id);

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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $data = WorkSuspension::find($id);

            if ($data) {

                $payroll = DTRFinal::select('empid')
                    ->whereRaw('? between trdate', [$data->date])
                    ->first();

                if ($payroll) {
                    return response()->json(['message' => 'Payroll already posted, action was cancelled.'], 400);
                }

                $data->delete();

                return response()->json(['message' => 'Work suspension was deleted.']);
            }

            return response()->json(['message' => 'Unable to proceed, action was cancelled. please try again.'], 400);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function checkIfDuplicate(object $data, string $id)
    {
        $is_existing = WorkSuspension::where('', '=', '')
            ->where('id', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
