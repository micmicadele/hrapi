<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\Tasks\TimeLogsNitGen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeLogsExtractorCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function extract($brcode, $dateFrom, $dateTo)
    {

        $trasactTime = $trasactTime = TimeLogsNitGen::select('TransactionTime')
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('TransactionTime', 'desc')
            ->first();

        $records = TimeLogsNitGen::select(
            'UserIDIndex',
            'TransactionTime',
            'UserID',
            'TerminalID',
            'AuthType'
        )
            ->where('UserID', '>', 0)
            ->whereRaw('CAST(TransactionTime AS date) >= ?', [$dateFrom])
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('UserID')
            ->orderBy('TransactionTime')
            ->get();
        return [$brcode, $dateFrom, $dateTo, $trasactTime, $records];
    }
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $employees = TDTRBranch::select('tDtrBranch.*', 'tEmployee.TimeID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tDtrBranch.empid')
            ->where('eRem', '=', 'Active')
            ->where('tDtrBranch.empid', '<', 4000)
            ->where('tEmployee.Division', '=', $request->Division)
            ->whereBetween('tDtrBranch.trdate', [$request->from, $request->to])
            ->orderBy('trdate', 'asc')
            ->get();

        $affected = array();

        foreach ($employees as $ee) {
            $nitgen = TimeLogsNitGen::select('TransactionTime', 'UserID')
                ->whereDate('TransactionTime', '=', $ee->trdate)
                ->where(DB::raw('CAST(UserID as int)'), '=', $ee->empid)
                ->orderBy('TransactionTime', 'asc')
                ->get();

            foreach ($nitgen as $key => $logs) {

                if ($key <= 3) {
                    $cols = (array) [
                        0 => 'in1',
                        1 => 'out1',
                        2 => 'in2',
                        3 => 'out2',
                    ];

                    $tr_data = TDTRBranch::find($ee->uniqueid);

                    if (is_null($ee[$cols[$key]]) && !empty($tr_data)) {
                        $tr_data->update([$cols[$key] => $logs->TransactionTime]);
                        array_push($affected, ['date' => $tr_data->trdate, 'empid' => $tr_data->empid, 'key' => $key, 'log_col' => $cols[$key], 'log_new' => $logs->TransactionTime]);
                    }
                }
            }
        }

        return response()->json($affected);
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
        //
    }
}
