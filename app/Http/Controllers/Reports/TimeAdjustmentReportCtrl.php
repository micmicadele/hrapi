<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedTimeAdjustment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimeAdjustmentReportCtrl extends Controller
{

    public function extractData(Request $request)
    {
        // $validate = Validator::make($request->all(), $this->rules(), $this->message());

        // if ($validate->fails()) {
        //     return response()->json(['message' => $validate->errors()->first()], 400);
        // }

        // if (strtotime(str_replace([':AM', ':PM'], '', $request->dateFrom)) < strtotime(str_replace([':AM', ':PM'], '', $request->dateTo))) {
        //     return response()->data(['message' => 'Invalid date range, please select different dates.'], 400);
        // }

        try {
            //
            $query = ApprovedTimeAdjustment::select('tEmployee.Division', 'tEmployee.Wname', 'tDtrAdj.*')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tDtrAdj.empid');
            // ->whereBetween(DB::raw("CAST(tDtrAdj.trdate as date)"), [date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateFrom))), date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->dateTo)))]);

            if ($request->Employee) {
                $query->where('tEmployee.EmpID', '=', $request->Employee);
            }

            $data = $query->orderBy('tDtrAdj.adjno', 'asc')
                ->get();

            return response()->json($data);
            //
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function printTimeAdjustment(Request $request)
    {
        set_time_limit(0);

        if (!$request->adjno) {
            return response()->json(['message' => 'No adjustment id indicated, please try again.'], 400);
        }

        $data = ApprovedTimeAdjustment::find($request->adjno);

        if (empty($data)) {
            return response()->json(['message' => 'No data found, please try again.']);
        }

        $head = EmployeeInformation::select('tEmployee.Wname', 'tEmployee.Department', 'tEmployee.Positn', 'lbBranch.BrAddress', 'lbBranch.BrLoc', 'lbBranch.Company')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', 'tEmployee.Division')
            ->where('EmpID', '=', $data->empid)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'Employee information has not been found, please try again!'], 400);
        }

        $freqCount = ApprovedTimeAdjustment::where('adjno', '<=', $request->adjno)
            ->where('empid', '=', $data->empid)
            ->where(DB::raw('YEAR(trdate)'), '=', date('Y', strtotime(str_replace([':AM', ':PM'], '', $data->trdate))))
            ->get();

        $pdf = Pdf::loadView('Reports.TimeAdjustment.print-time-adjustment', ['head' => $head, 'data' => $data, 'freq' => count($freqCount)])->setPaper('legal', 'portrait');
        return $pdf->stream('adjustment_report_' . $request->adjno . '_empid_' . $head->empid . ".pdf"); // ->
    }
}
