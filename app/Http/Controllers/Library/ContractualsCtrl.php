<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Contractuals;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ContractualsCtrl extends Controller
{
    protected $rules = [
        'fullname' => ['required', 'string'],
        'type' => ['required'],
    ];

    protected $messages = [
        'fullname.required' => 'Please indicate full name!',
        'type.required' => 'Please indicate type!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contractuals = Contractuals::orderBy('empid', 'desc')
            ->where('is_active', 1)
            ->get();

        return response()->json($contractuals);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if (is_null($request?->empid)) {
            $request['added_on'] = date('Y-m-d');
        } {
            $request['updated_on'] = date('Y-m-d');
        }

        $range = ($request?->type == 'fav' ? [6000, 7000] : [8000, 9000]);

        $employee_id = is_null($request?->empid) ? $this->determineEmployeeID($request->type, $range) : $request?->empid;

        $is_existing = $this->checkIfDuplicate($request->fullname, $request->type, $employee_id);

        if ($is_existing) {
            return response()->json(['message' => 'Employee has already been profiled.'], 400);
        }

        try {
            //set empid
            $request['empid'] = $employee_id;

            Contractuals::updateOrCreate(
                ['empid' => $employee_id],
                $request->all(),
            );

            DB::commit();
            return response()->json(['message' => 'Saving successful!']);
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
            $data = Contractuals::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Employee not found.'], 400);
            }

            if ($data->is_active == 0) {
                return response()->json(['message' => 'Employee is inactive.'], 400);
            }

            return response()->json($data);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function checkIfDuplicate(string $fullname, $type, $empid = 0)
    {
        $is_duplicate = false;

        $contractuals = Contractuals::select('empid')
            ->where('fullname', $fullname)
            ->where('type', $type)
            ->where('empid', '!=', $empid)
            ->where('is_active', 1)
            ->first();

        if (!empty($contractuals)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    public function determineEmployeeID(string $type, array $id_range)
    {
        $Employee_ID = Contractuals::where('type', $type)
            ->whereBetween('empid', $id_range)
            ->max(DB::raw('CAST(empid as int)'));

        return floatval($Employee_ID) + 1;
    }

    public function tagAsInactive($id)
    {
        try {
            $contractuals = Contractuals::find($id);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Employee not found.'], 400);
            }

            $contractuals->update([
                'is_active' => 0,
            ]);

            return response()->json(['message' => 'Employee has been tagged as inactive.']);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
