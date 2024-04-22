<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\Advances;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\SMAdvancesHist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancesLedgerCtrl extends Controller
{   
    //
    public function getAdvances(string $EmpID)
    {
        $employee_id = $EmpID;

        $pay_freq = EmployeeInformation::select('PayFreq')
        ->where('EmpID', '=', $employee_id)
        ->first();

        $table = trim($pay_freq->PayFreq) == 'Monthly' ? 'tAdvancesHist' : 'tSMAdvanceHist';

        $adv = Advances::select(
            "tAdvances.*",
            DB::raw("(SELECT SUM(advdue) FROM $table WHERE $table.AdvId = tAdvances.AdvNumber) AS Deducted"),
            DB::raw("(SELECT COUNT(*) FROM $table WHERE $table.AdvId = tAdvances.AdvNumber) AS no_of_times_deducted")
        )
            ->where('tAdvances.empid', '=', $employee_id)
            ->orderBy('tAdvances.advdate', 'desc')
            ->get();


        if (count($adv) > 0) {
            return response()->json($adv, 200);
        } else {
            return response()->json([], 200);
        }
    }

    public function printAdvances(Request $request)
    {
        $employee_id = $request->employee_id;
        $advances_id = $request->advance_id;

        $emp_data = EmployeeInformation::select('tEmployee.PayFreq', 'tEmployee.wname', 'tEmployee.EmpID', 'tAdvances.advamount', 'tAdvances.advdate', 'tAdvances.advdue', 'tAdvances.done', 'tAdvances.refno', 'tAdvances.AdvNumber', 'tAdvances.advdesc', 'lbBranch.BrAddress', 'lbBranch.BusName')
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tAdvances', 'tAdvances.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.empid', '=', $employee_id)
            ->where('tAdvances.AdvNumber', '=', $advances_id)
            ->first();

        if ($emp_data->PayFreq == 'Monthly') {
            $advances_details = AdvancesHist::where('empid', '=', $employee_id)
                ->where('AdvId', '=', $advances_id)
                ->orderBy('AdvNumber', 'asc')
                ->get();
        } else {
            $advances_details = SMAdvancesHist::where('empid', '=', $employee_id)
                ->where('AdvId', '=', $advances_id)
                ->orderBy('endperiod', 'asc')
                ->get();
        }

        if (!empty($advances_details)) {
            return response()->json(['data' =>  array_merge($advances_details, ['Employee Data' => $emp_data])], 200);
        } else {
            return response()->json(['data' => ['Employee Data' => $emp_data], 'message' =>  "No Advances Remittance Yet!"], 400);
        }
    }
}
