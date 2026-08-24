<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\Advances;
use App\Services\Reports\FinancialLedgerPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancesLedgerCtrl extends Controller
{
    //
    public function getAdvances(string $EmpID, $userID)
    {
        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $userID)
            ->first();

        $level = ($user?->LevelID ?? 4) <= 2 ? [1, 2, 3, 4, 4.1] : [3, 4, 4.1];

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
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAdvances.empid')
            ->where('tAdvances.empid', '=', $EmpID)
            ->whereIn('tEmployee.LevelID', $level)
            ->orderBy('tAdvances.advdate', 'desc')
            ->get();

        return response()->json($adv, 200);
    }

    public function printAdvances($advances_id, $employee_id, $user_id)
    {
        return $this->streamAdvancesPdf($advances_id, $employee_id);
    }

    public function printAdvancesPost(Request $request)
    {
        return $this->streamAdvancesPdf(
            $request->advances_id ?? $request->advance_id ?? $request->AdvNumber,
            $request->employee_id ?? $request->EmpID ?? $request->empid,
        );
    }

    private function streamAdvancesPdf($advancesId, $employeeId)
    {
        if (blank($advancesId) || blank($employeeId)) {
            return response()->json(['message' => 'Advances ID and employee ID are required.'], 400);
        }

        $printData = app(FinancialLedgerPrintService::class)->getAdvancesLedgerPrintData($advancesId, $employeeId);

        if (empty($printData)) {
            return response()->json(['message' => 'Invalid Advances ID, no advances data found.'], 400);
        }

        $pdf = Pdf::loadView('Reports.AdvancesLedger.print-advances-ledger', [
            'head' => $printData['head'],
            'body' => $printData['body'],
        ])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
    }
}
