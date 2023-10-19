<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmploymentHistory;
use App\Models\Employee\ExitInterview;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExitInterviewCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = ExitInterview::select('tEmployee_exit.*', DB::raw('RTRIM(tEmployee.wname) as name'), 'division', 'department', 'positn as position', 'dHired')
        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
        ->orderBy('uid', 'desc')
        ->get();

        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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
        $data = ExitInterview::find($id);
        try {
            if ($data) {
                $data->delete();

                return response()->json(['message' => 'Exit Interview has been successfully removed.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function print(string $headid)
    {
        $head = ExitInterview::select('tEmployee.Wname', 'tEmployee.EmpID as Employee_ID', 'tEmployee.Department', 'tEmployee.Positn', 'tEmployee.Division', 'tEmployee.dHired', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'tEmployee_exit.*')
        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
        ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee_exit.Empid')
        ->where('tEmployee_exit.uid', '=', $headid)
        ->first();

        $EmploymentHist = EmploymentHistory::where('EmpId', '=', $head->Employee_ID)->orderBy('uid', 'asc')->first();

        $head->EmploymentHistory = $EmploymentHist;

        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "Exit Interview does not exist."], 400);
    }
}
