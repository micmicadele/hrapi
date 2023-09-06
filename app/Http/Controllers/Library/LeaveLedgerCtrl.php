<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveLedgerCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $data = tEmployee::select(
                'tEmployee.EmpID',
                'tEmployee.wname',
                'tEmployee.division',
                'tEmployee.department',
                DB::raw('hr_tbl_leavehist.vlused as Used_VL'),
                DB::raw('hr_tbl_leavehist.slused as Used_SL'),
                'hr_tbl_leavehist.vlearned as Earned_VL',
                'hr_tbl_leavehist.slearned as Earned_SL',
                'hr_tbl_leavehist.vlbalance as Remaining_VL',
                'hr_tbl_leavehist.slbalance as Remaining_SL',
            )
                ->join('hr_tbl_leavehist', 'hr_tbl_leavehist.empid', '=', 'tEmployee.EmpID')
                ->where('hr_tbl_leavehist.nyear', '=', date('Y'))
                ->orderBy('tEmployee.wname', 'asc')
                ->get();

            return $data;
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $data = tEmployee::select(
                'tEmployee.EmpID',
                'tEmployee.wname',
                'tEmployee.division',
                'tEmployee.department',
                DB::raw('hr_tbl_leavehist.vlearned - temployee.vl as Used_VL'),
                DB::raw('hr_tbl_leavehist.slearned - temployee.sl as Used_SL'),
                'hr_tbl_leavehist.vlearned as Earned_VL',
                'hr_tbl_leavehist.slearned as Earned_SL',
                'tEmployee.vl as Remaining_VL',
                'tEmployee.sl as Remaining_SL',
            )
                ->join('hr_tbl_leavehist', 'hr_tbl_leavehist.empid', '=', 'tEmployee.EmpID')
                ->where('hr_tbl_leavehist.empid', '=', $id)
                ->where('hr_tbl_leavehist.nyear', '=', date('Y'))
                ->get();

            return $data;
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
