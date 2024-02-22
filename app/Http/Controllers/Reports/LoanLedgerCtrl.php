<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\SMLoanHist;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanLedgerCtrl extends Controller
{
    //
    public function getLoans(string $EmpID)
    {
        $employee_id = $EmpID;

        $pay_freq = EmployeeInformation::select('PayFreq')
        ->where('EmpID', '=', $employee_id)
        ->first();

        $table = trim($pay_freq->PayFreq) == 'Monthly' ? 'tLoanHist' : 'tSMLoanHist';
        $column = trim($pay_freq->PayFreq) == 'Monthly' ? 'LoanAmt' : 'LoanDue';

        $loans = tLoan::select(
            "tLoan.*",
            DB::raw("(SELECT SUM($column) FROM $table WHERE $table.LoanID = tLoan.LoanID) AS Deducted"),
            DB::raw("(SELECT COUNT(*) FROM $table WHERE $table.LoanID = tLoan.LoanID) AS no_of_times_deducted")
        )
            ->where('EmpID', '=', $employee_id)
            ->orderBy('LDate', 'desc')
            ->get();

        if (count($loans) > 0) {
            return response()->json($loans, 200);
        } else {
            return response()->json([], 200);
        }
    }

    public function printLoan(Request $request)
    {
        $employee_id = $request->employee_id;
        $loan_id = $request->loan_id;

        $emp_data = EmployeeInformation::select('tEmployee.PayFreq', 'tEmployee.wname', 'tEmployee.EmpID', 'tLoan.LoanAmt', 'tLoan.LDate', 'tLoan.LoanDue', 'tLoan.RefNo', 'tLoan.AdvNumber', 'tLoan.Descript', 'tLoan.Terms', 'tLoan.IntBal', 'tLoan.Done', 'lbBranch.BrAddress', 'lbBranch.BusName')
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tLoan', 'tLoan.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $employee_id)
            ->where('tLoan.LoanID', '=', $loan_id)
            ->first();

        if ($emp_data->PayFreq == 'Monthly') {
            $loan_details = tLoanHist::where('EmpID', '=', $employee_id)
                ->where('LoanID', '=', $loan_id)
                ->orderBy('LHistID', 'asc')
                ->get();
        } else {
            $loan_details = SMLoanHist::where('EmpID', '=', $employee_id)
                ->where('LoanID', '=', $loan_id)
                ->orderBy('endperiod', 'asc')
                ->get();
        }

        if (!empty($loan_details)) {
            return response()->json(['data' =>  array_merge($loan_details, ['Employee Data' => $emp_data])], 200);
        } else {
            return response()->json(['data' => ['Employee Data' => $emp_data], 'message' =>  "No Loan Remittance Yet!"], 400);
        }
    }
}
