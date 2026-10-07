<?php

namespace App\Http\Controllers\Reports;

use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Libraries\LoanSubType;
use App\Models\Libraries\LoanType;
use App\Models\PayrollExtraction\SMLoanHist;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use App\Services\Reports\FinancialLedgerPrintService;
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
        'LoanBal' => ['required']
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate employee!',
        'LTypeID.required' => 'Please indicate loan type!',
        'LSubID.required' => 'Please indicate loan sub type!',
        'LoanDue.required' => 'Please indicate loan due!',
        'LoanAmt.required' => 'Please indicate loan amount!',
        'Terms.required' => 'Please indicate loan terms!',
        'LoanBal.required' => 'Please indicate loan balance!',
    ];
    //
    public function getLoans(string $EmpID)
    {
        $employee_id = $EmpID;

        $loans = tLoan::select(
            "tLoan.*",
            DB::raw("
        COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(EmpID) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) +
        (SELECT COUNT(EmpID) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) AS no_of_times_deducted
    "),
            DB::raw("COALESCE(tLoan.IntBal,0) - (
    COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
    COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0)) AS Correct_Balance
")
        )
            ->where('EmpID', '=', $employee_id)
            ->orderBy('LDate', 'desc')
            ->get();

        return response()->json($loans);
    }

    public function printLoan($loan_id, $employee_id, $user_id)
    {
        return $this->streamLoanPdf($loan_id, $employee_id);
    }

    public function printLoanPost(Request $request)
    {
        return $this->streamLoanPdf(
            $request->loan_id ?? $request->LoanID ?? $request->id,
            $request->employee_id ?? $request->EmpID ?? $request->empid,
        );
    }

    private function streamLoanPdf($loanId, $employeeId)
    {
        if (blank($loanId) || blank($employeeId)) {
            return response()->json(['message' => 'Loan ID and employee ID are required.'], 400);
        }

        $printData = app(FinancialLedgerPrintService::class)->getLoanLedgerPrintData($loanId, $employeeId);

        if (empty($printData)) {
            return response()->json(['message' => 'Invalid Loan ID, no loan data found.'], 400);
        }

        $pdf = Pdf::loadView('Reports.LoanLedger.print-loan-ledger', [
            'head' => $printData['head'],
            'body' => $printData['body'],
        ])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkDuplicate($request, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Loan has already been profiled, please double check and try again!'], 400);
        }

        try {
            $loan = tLoan::create(
                $request->all() +
                    [
                        'IntBal' => $request->LoanBal,
                        'Descript' => $this->fetchLoanDescription($request->LTypeID, $request->LSubID),
                        'lastupdateby' => $request->UserID,
                        'Done' => 0,
                        'lastupdatedon' => date('Y-m-d H:i'),
                        'dateencode' => date('Y-m-d H:i'),
                    ]
            );

            //add loan hist

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'NEW Loan with ID # ' . $loan->LoanID,
                'UserID' => $request->UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();
            return response()->json(['message' => 'New Loan with ID# ' . $loan->LoanID . ' has been created!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function show($loan_id, $employee_id)
    {
        $loan_data = tLoan::where('LoanID', $loan_id)
            ->where('EmpID', $employee_id)
            ->first();

        if (empty($loan_data)) {
            return response()->json(['message' => 'Loan does not exist!'], 400);
        }

        return response()->json($loan_data);
    }

    public function update(Request $request, $loan_id)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $with_deductions = $this->checkIfWithDeductions($loan_id);

        if ($with_deductions) {
            return response()->json(['message' => "This loan can't be edited, deductions are already posted."], 400);
        }

        $is_existing = $this->checkDuplicate($request, $loan_id);

        if ($is_existing) {
            return response()->json(['message' => 'Loan has already been profiled, please double check and try again!'], 400);
        }

        try {
            $loan = tLoan::find($loan_id);

            $loan->update(
                $request->all() +
                    [
                        'IntBal' => $request->LoanBal,
                        'Descript' => $this->fetchLoanDescription($request->LTypeID, $request->LSubID),
                        'lastupdateby' => $request->UserID,
                        'lastupdatedon' => date('Y-m-d H:i'),
                    ]
            );

            //add loan hist

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Updated Loan with ID # ' . $loan_id,
                'UserID' => $request->UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);
            DB::commit();
            return response()->json(['message' => 'Updated Loan with ID# ' . $loan_id . ' has been created!']);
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
            return response()->json(['message' => 'Loan has been successfully removed!']);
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

    public function getLoanTypes()
    {
        set_time_limit(0);

        $loan_type = LoanType::orderBy('LTypeID')
            ->get();

        return response()->json($loan_type);
    }

    public function getLoanSubTypes($type)
    {
        $sub_type = LoanSubType::select('SubID', 'SubType')
            ->where('LoanID', $type)
            ->orderBy('Ordinal')
            ->get();

        return response()->json($sub_type);
    }

    public function fetchLoanDescription($loan_id, $sub_id)
    {
        $loan_type = LoanType::select('LoanType')
            ->where('LTypeID', $loan_id)
            ->first();

        $sub_type = LoanSubType::select('SubType')
            ->where('LoanID', $loan_id)
            ->where('SubID', $sub_id)
            ->orderBy('Ordinal')
            ->first();

        $loan_type_main = strtoupper(trim($loan_type->LoanType));
        $sub_type_main = strtoupper(trim($sub_type->SubType));

        return implode(' - ', [$loan_type_main, $sub_type_main]);
    }

    public function fixLoanDiscrepancies()
    {
        $loans_affected = array();

        $all_loans = tLoan::select(
            'LoanID',
            DB::raw('COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) as deducted'),
            'LoanBal',
            'Done',
            'LoanDue',
            'LoanAmt'
        )
            ->whereRaw(
                'COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) < tLoan.LoanAmt'
            )
            ->where(function ($query) {
                $query->whereRaw('(COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
                COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0)) - tLoan.LoanAmt < tLoan.LoanBal AND tLoan.Done = 1')
                    ->orWhere('tLoan.Done', '=', '1');
            })
            ->orderBy('LoanID', 'desc')
            ->get();

        foreach ($all_loans as $value) {

            $correct_balance = (float) $value['LoanAmt'] - (float) $value['deducted'];

            $loan = tLoan::find($value['LoanID']);

            $loan->update([
                'LoanBal' => $correct_balance,
                'Done' => 0,
            ]);

            array_push($loans_affected, $value['LoanID']);
        }

        return $all_loans;
    }
}
