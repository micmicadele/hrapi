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
        $data = tEmployee::select(
            'tEmployee.EmpID',
            'tEmployee.wname',
            'tEmployee.division',
            'tEmployee.department',
            'tEmployee.PayFreq',
            'hr_tbl_leavehist.vlused as Used_VL',
            'hr_tbl_leavehist.slused as Used_SL',
            'hr_tbl_leavehist.vlearned as Earned_VL',
            'hr_tbl_leavehist.slearned as Earned_SL',
            'hr_tbl_leavehist.vlbalance as Remaining_VL',
            'hr_tbl_leavehist.slbalance as Remaining_SL',
        )
            ->leftJoin('hr_tbl_leavehist', 'hr_tbl_leavehist.empid', '=', 'tEmployee.EmpID')
            ->where('hr_tbl_leavehist.nyear', '=', date('Y'))
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        if ($data) {
            return response()->json($data);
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
    public function show($EmpID)
    {
        try {
            $data = tEmployee::select(
                'tEmployee.EmpID',
                'tEmployee.wname',
                'tEmployee.division',
                'tEmployee.department',
                'tEmployee.PayFreq',
                'hr_tbl_leavehist.vlused as Used_VL',
                'hr_tbl_leavehist.slused as Used_SL',
                'hr_tbl_leavehist.vlearned as Earned_VL',
                'hr_tbl_leavehist.slearned as Earned_SL',
                'tEmployee.vl as Remaining_VL',
                'tEmployee.sl as Remaining_SL',
            )
                ->leftJoin('hr_tbl_leavehist', 'hr_tbl_leavehist.empid', '=', 'tEmployee.EmpID')
                ->where('tEmployee.empid', '=', $EmpID)
                ->where('hr_tbl_leavehist.nyear', '=', date('Y'))
                ->get();

            return $data;
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function getLeaveCreditsOnDateRange(Request $request)
    {
        $date_periods = $this->dateRangeHandler($request->pay_year, 1);

        $ee_data = tEmployee::whereBetween('dHired', [$date_periods->start_period, $date_periods->end_period])
            ->get();

        foreach ($ee_data as $value) {
            $date_hired = $value['dHired'];
        }
    }

    public function getDays()
    {
    }

    public function getMonths()
    {
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;

        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pay_month . '-' . '01';
        $end_period =  date('Y-m-t', strtotime($pay_year . '-12-31'));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
