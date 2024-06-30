<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\SMLoanHist;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LoanLedgerCtrl extends Controller
{
    protected $rules = [
        'EmpID' => ['required'],
        'LTypeID' => ['required'],
        'LSubID' => ['required'],
        'LoanDue' => ['required'],
        'LDate' => ['required'],
        'LoanAmt' => ['required'],
        'Terms' => ['required'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate employee!',
        'LTypeID.required' => 'Please indicate loan type!',
        'LSubID.required' => 'Please indicate loan sub type!',
        'LoanDue.required' => 'Please indicate loan due!',
        'LoanAmt.required' => 'Please indicate loan amount!',
        'Terms.required' => 'Please indicate loan terms!',
    ];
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
            DB::raw("
        (SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) +
        (SELECT SUM(LoanDue) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(*) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) +
        (SELECT COUNT(*) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) AS no_of_times_deducted
    ")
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

    public function printLoan($loan_id, $employee_id, $user_id)
    {
        $emp_data = EmployeeInformation::select('tEmployee.PayFreq', 'tEmployee.wname', 'tEmployee.EmpID', 'tLoan.LoanAmt', 'tLoan.LDate', 'tLoan.LoanDue', 'tLoan.RefNo', 'tLoan.LoanID', 'tLoan.Descript', 'tLoan.Terms', 'tLoan.IntBal', 'tLoan.Done', 'lbBranch.BrAddress', 'lbBranch.BusName')
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tLoan', 'tLoan.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $employee_id)
            ->where('tLoan.LoanID', '=', $loan_id)
            ->first();

        if (empty($emp_data)) {
            return response()->json(['message' => 'Invalid Loan ID, no loan data found.']);
        }

        $semi_data = SMLoanHist::select(
            'tSMLoanHist.LTypeId',
            'tSMLoanHist.LoanID',
            'tSMLoanHist.LoanPay as LoanAmt',
            'tSMLoanHist.LTypeID',
            'tSMLoanHist.principal as Principal',
            'tSMLoanHist.RefDate',
            'tSMLoanHist.Remarks',
            'tSMLoanHist.LoanBal',
            'tSMLoanHist.endperiod as Date',
        )
            ->where('EmpID', '=', $employee_id)
            ->where('LoanID', '=', $loan_id)
            ->orderBy('endperiod', 'asc')
            ->get()
            ->toArray();

        $monthly_data = tLoanHist::select(
            'tLoanHist.LTypeId',
            'tLoanHist.LoanID',
            'tLoanHist.LoanAmt',
            'tLoanHist.LTypeID',
            'tLoanHist.Principal',
            'tLoanHist.RefDate',
            'tLoanHist.Remarks',
            'tLoanHist.LoanBal',
            DB::raw("CONCAT(RTRIM(PMonth), ' 15,', PYear) as Date")
        )
            ->where('EmpID', '=', $employee_id)
            ->where('LoanID', '=', $loan_id)
            ->orderBy('LHistID', 'asc')
            ->get()
            ->toArray();

        //add interest
        $interest = (float) $emp_data->IntBal - (float) $emp_data->LoanAmt;

        $emp_data->Interest = $interest < 0 ? 0 : $interest;

        $all_loans = array_merge($semi_data, $monthly_data);

        $pdf = Pdf::loadView('Reports.LoanLedger.print-loan-ledger', ['head' => $emp_data, 'body' => $all_loans])->setPaper('legal', 'portrait');
        return $pdf->stream('loan_' . $loan_id . '_empid_' . $employee_id . ".pdf"); // ->download
    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkDuplicate($request, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Loan has already been profiled, please double check and try again!'], 400);
        }

        try {
            $loan = tLoan::create($request->all());

            //add loan hist
            $helper = new HelpersCtrl();

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'NEW Loan with ID # ' . $loan->LoanID,
                'UserID' => $request->UserID,
            ];

            $helper->saveTransactionHistory($history_data);

            DB::commit();
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Request $request, $loan_id)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkDuplicate($request, $loan_id);

        if ($is_existing) {
            return response()->json(['message' => 'Loan has already been profiled, please double check and try again!'], 400);
        }

        try {
            $loan = tLoan::find($loan_id);

            $loan->update($request->all());

            //add loan hist
            $helper = new HelpersCtrl();

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'Updated Loan with ID # ' . $loan->LoanID,
                'UserID' => $request->UserID,
            ];

            $helper->saveTransactionHistory($history_data);

            DB::commit();
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function delete($loan_id)
    {
        $with_deductions = $this->checkIfWithDeductions($loan_id);

        if ($with_deductions) {
            return response()->json(['message' => "This loan can't be removed, deductions are already posted."], 400);
        }

        try {

            $loan = tLoan::find($loan_id);

            $loan->delete();

            DB::commit();
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfWithDeductions($loan_id)
    {
        $semi_ledger = SMLoanHist::where('LoanID', '=', $loan_id)->get();

        $monthlies_ledger = tLoanHist::where('LoanID', '=', $loan_id)->get();

        if (count($semi_ledger) > 0 || count($monthlies_ledger) > 0) {
            return true;
        }

        return false;
    }

    public function checkDuplicate(object $data, $loan_id)
    {
        //check
        $data = tLoan::select('EmpID')
            ->where('LTypeID', $data->LTypeID)
            ->where('LSubID', $data->LSubID)
            ->where('LoanDue', $data->LoanDue)
            ->where('LoanAmt', $data->LoanAmt)
            ->where('LPeriod', $data->LPeriod)
            ->where('Descript', $data->Descript)
            ->where('LoanID', '!=', $loan_id)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }
}
