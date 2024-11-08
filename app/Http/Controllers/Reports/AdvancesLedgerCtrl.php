<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\Advances;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\SMAdvancesHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancesLedgerCtrl extends Controller
{
    //
    public function getAdvances(string $EmpID)
    {
        $employee_id = $EmpID;

        $adv = Advances::select(
            "tAdvances.*",
            DB::raw("
        COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber),0) +
        COALESCE((SELECT SUM(advdue) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber),0) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(*) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) +
        (SELECT COUNT(*) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) AS no_of_times_deducted
    ")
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

    public function printAdvances($advances_id, $employee_id, $user_id)
    {
        $emp_data = EmployeeInformation::select(
            'tEmployee.PayFreq',
            'tEmployee.wname',
            'tEmployee.EmpID',
            'tAdvances.advamount',
            'tAdvances.advdate',
            'tAdvances.advdue',
            'tAdvances.done',
            'tAdvances.refno',
            'tAdvances.AdvNumber',
            'tAdvances.advdesc',
            'lbBranch.BrAddress',
            'lbBranch.BusName'
        )
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tAdvances', 'tAdvances.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.empid', '=', $employee_id)
            ->where('tAdvances.AdvNumber', '=', $advances_id)
            ->first();

        if (empty($emp_data)) {
            return response()->json(['message' => 'Invalid Advances ID, no advances data found.']);
        }

        $semi_data = SMAdvancesHist::select(
            'tSMAdvanceHist.AdvId as AdvNumber',
            'tSMAdvanceHist.descript',
            'tSMAdvanceHist.advpay as amount_due',
            'tSMAdvanceHist.advbal',
            'tSMAdvanceHist.Remarks',
            'tSMAdvanceHist.RefDate',
            'tSMAdvanceHist.endperiod as Date',
            'tSMAdvanceHist.from_payroll',
        )
            ->where('empid', '=', $employee_id)
            ->where('AdvId', '=', $advances_id)
            ->orderBy('endperiod', 'asc')
            ->get()
            ->toArray();

        $monthly_data = AdvancesHist::select(
            'tAdvancesHist.AdvId as AdvNumber',
            'tAdvancesHist.descript',
            'tAdvancesHist.advdue as amount_due',
            'tAdvancesHist.advbal',
            'tAdvancesHist.Remarks',
            'tAdvancesHist.RefDate',
            DB::raw("CONCAT(RTRIM(pmonth), ' 15,', pyear) as Date"),
            'tAdvancesHist.from_payroll',
        )
            ->where('empid', '=', $employee_id)
            ->where('AdvId', '=', $advances_id)
            ->orderBy('tAdvancesHist.AdvNumber', 'asc')
            ->get()
            ->toArray();


        //add interest
        $interest = (float) $emp_data->IntBal - (float) $emp_data->LoanAmt;

        $emp_data->Interest = $interest < 0 ? 0 : $interest;

        $all_advances = array_merge($semi_data, $monthly_data);

        $pdf = Pdf::loadView('Reports.AdvancesLedger.print-advances-ledger', ['head' => $emp_data, 'body' => $all_advances])->setPaper('legal', 'portrait');
        return $pdf->stream('advances_' . $advances_id . '_empid_' . $employee_id . ".pdf"); // ->download

    }

}
