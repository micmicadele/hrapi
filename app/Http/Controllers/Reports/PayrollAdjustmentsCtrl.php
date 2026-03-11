<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\AdjustmentRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PayrollAdjustmentsCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        set_time_limit(0);
        $query = AdjustmentRequest::selectRaw("tEmployee.Division, tEmployee.Fname, tEmployee.Lname, tEmployee.Suffix , tAdjRequest.* , lbAdjustment.Description")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAdjRequest.empid')
            ->leftJoin('lbAdjustment', 'tAdjRequest.adjustment', '=', 'lbAdjustment.adjid');

        $query->where('tEmployee.Division', ($request->is_ho ? '=' : '!='), 'Eternal Gardens - Head Office')
            ->where('tAdjRequest.status', '!=', 9);

        if ($request->payfreq) {
            $query->where('tAdjRequest.PayFreq', '=', $request->payfreq);
        }

        if ($request->month) {
            $query->where('tAdjRequest.month', '=', $request->month);
        }

        if ($request->type == 'approved') {
            $query->where('tAdjRequest.status', '=', 6);
        }

        $signatories = (object) [
            'preparedBy' => $this->fetchSignatories($request->preparedBy),
            'checkedBy' => $this->fetchSignatories($request->checkedBy),
            'notedBy' => $this->fetchSignatories($request->notedBy),
            'approvedBy' => $this->fetchSignatories($request->approvedBy),
        ];

        $data = $query->where('tAdjRequest.year', '=', $request->year)
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        $pdf = Pdf::loadView('Reports.PayrollAdjustments.print_payroll_adjustments' . ($request->type == 'approved' ? '_approved' : ''), [
            'head' => $request,
            'data' => $data,
            'signatories' => $signatories,
        ])->setPaper('legal', 'landscape');

        return $pdf->stream(($request->is_ho == 1 ? 'HO' : 'BRANCH')  . "_PAYROLL_ADJUSTMENT_REPORT_" . $request->month . "_" . $request->year . "_" . $request->payfreq . "_" . $request->type . ".pdf");
    }

    private function fetchSignatories($empid)
    {
        $data = EmployeeInformation::selectRaw("RTRIM(Wname) as EmpName, RTRIM(Positn) as Position")
            ->where('EmpID', $empid)
            ->first();

        return empty($data) ? (object) ['EmpName' => '', 'Position' => ''] : $data;
    }
}
