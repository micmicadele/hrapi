<?php

namespace App\Services\Reports;

use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\SMLoanHist;
use App\Models\PayrollExtraction\tLoanHist;
use Illuminate\Support\Facades\DB;

class FinancialLedgerPrintService
{
    public function getAdvancesLedgerPrintData(string|int $advancesId, string|int $employeeId): ?array
    {
        $header = EmployeeInformation::select(
            'tEmployee.PayFreq',
            'tEmployee.wname',
            'tEmployee.EmpID',
            'tAdvances.advamount',
            'tAdvances.advdate',
            'tAdvances.advdue',
            'tAdvances.advBal',
            'tAdvances.done',
            'tAdvances.refno',
            'tAdvances.AdvNumber',
            'tAdvances.advdesc',
            'lbBranch.BrAddress',
            'lbBranch.BusName'
        )
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tAdvances', 'tAdvances.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.empid', '=', $employeeId)
            ->where('tAdvances.AdvNumber', '=', $advancesId)
            ->first();

        if (empty($header)) {
            return null;
        }

        $header->Interest = $this->calculateInterest($header, 'advBal', 'advamount');

        return [
            'head' => $header,
            'body' => array_merge(
                $this->getSemiMonthlyAdvancesHistory($employeeId, $advancesId),
                $this->getMonthlyAdvancesHistory($employeeId, $advancesId),
            ),
            'filename' => 'advances_' . $advancesId . '_empid_' . $employeeId . '.pdf',
        ];
    }

    public function getLoanLedgerPrintData(string|int $loanId, string|int $employeeId): ?array
    {
        $header = EmployeeInformation::select(
            'tEmployee.PayFreq',
            'tEmployee.wname',
            'tEmployee.EmpID',
            'tLoan.LoanAmt',
            'tLoan.LDate',
            'tLoan.LoanDue',
            'tLoan.RefNo',
            'tLoan.LoanID',
            'tLoan.Descript',
            'tLoan.Terms',
            'tLoan.IntBal',
            'tLoan.Done',
            'lbBranch.BrAddress',
            'lbBranch.BusName'
        )
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tLoan', 'tLoan.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $employeeId)
            ->where('tLoan.LoanID', '=', $loanId)
            ->first();

        if (empty($header)) {
            return null;
        }

        $header->Interest = $this->calculateInterest($header, 'IntBal', 'LoanAmt');

        return [
            'head' => $header,
            'body' => array_merge(
                $this->getSemiMonthlyLoanHistory($employeeId, $loanId),
                $this->getMonthlyLoanHistory($employeeId, $loanId),
            ),
            'filename' => 'loan_' . $loanId . '_empid_' . $employeeId . '.pdf',
        ];
    }

    private function getSemiMonthlyAdvancesHistory(string|int $employeeId, string|int $advancesId): array
    {
        return SMAdvancesHist::select(
            'tSMAdvanceHist.AdvId as AdvNumber',
            'tSMAdvanceHist.descript',
            'tSMAdvanceHist.advpay as amount_due',
            'tSMAdvanceHist.advbal',
            'tSMAdvanceHist.Remarks',
            'tSMAdvanceHist.RefDate',
            'tSMAdvanceHist.endperiod as Date',
            'tSMAdvanceHist.from_payroll',
        )
            ->where('empid', '=', $employeeId)
            ->where('AdvId', '=', $advancesId)
            ->orderBy('endperiod', 'asc')
            ->get()
            ->toArray();
    }

    private function getMonthlyAdvancesHistory(string|int $employeeId, string|int $advancesId): array
    {
        return AdvancesHist::select(
            'tAdvancesHist.AdvId as AdvNumber',
            'tAdvancesHist.descript',
            'tAdvancesHist.advdue as amount_due',
            'tAdvancesHist.advbal',
            'tAdvancesHist.Remarks',
            'tAdvancesHist.RefDate',
            DB::raw("CONCAT(RTRIM(pmonth), ' 15,', pyear) as Date"),
            'tAdvancesHist.from_payroll',
        )
            ->where('empid', '=', $employeeId)
            ->where('AdvId', '=', $advancesId)
            ->orderBy('tAdvancesHist.AdvNumber', 'asc')
            ->get()
            ->toArray();
    }

    private function getSemiMonthlyLoanHistory(string|int $employeeId, string|int $loanId): array
    {
        return SMLoanHist::select(
            'tSMLoanHist.LoanID',
            'tSMLoanHist.LoanPay as LoanAmt',
            'tSMLoanHist.LTypeID',
            'tSMLoanHist.principal as Principal',
            'tSMLoanHist.RefDate',
            'tSMLoanHist.Remarks',
            'tSMLoanHist.LoanBal',
            'tSMLoanHist.endperiod as Date',
            'tSMLoanHist.from_payroll',
        )
            ->where('EmpID', '=', $employeeId)
            ->where('LoanID', '=', $loanId)
            ->orderBy('tSMLoanHist.endperiod', 'asc')
            ->get()
            ->toArray();
    }

    private function getMonthlyLoanHistory(string|int $employeeId, string|int $loanId): array
    {
        return tLoanHist::select(
            'tLoanHist.LoanID',
            'tLoanHist.LoanAmt',
            'tLoanHist.LTypeID',
            'tLoanHist.Principal',
            'tLoanHist.RefDate',
            'tLoanHist.Remarks',
            'tLoanHist.LoanBal',
            DB::raw("CONCAT(RTRIM(PMonth), ' 15,', PYear) as Date"),
            'tLoanHist.from_payroll',
        )
            ->where('EmpID', '=', $employeeId)
            ->where('LoanID', '=', $loanId)
            ->orderBy('tLoanHist.LHistID', 'asc')
            ->get()
            ->toArray();
    }

    private function calculateInterest(object $header, string $balanceKey, string $principalKey): float
    {
        $interest = (float) data_get($header, $balanceKey, 0) - (float) data_get($header, $principalKey, 0);

        return $interest < 0 ? 0 : $interest;
    }
}
