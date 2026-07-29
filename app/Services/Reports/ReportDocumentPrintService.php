<?php

namespace App\Services\Reports;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\OTHist;
use App\Models\Reports\WAIRBody;
use App\Models\Reports\WAIRHead;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\LibraryReferenceService;
use Illuminate\Support\Facades\DB;

class ReportDocumentPrintService
{
    public function getWAIRPrintData(string|int $id): array
    {
        $data = WAIRHead::find($id);

        if (empty($data)) {
            return $this->error('Record not found', 404);
        }

        if ($data->status === 3) {
            return $this->error('Record has already been deleted', 400);
        }

        $data->body = WAIRBody::where('head_id', $id)
            ->orderBy('name', 'asc')
            ->get();

        return [
            'data' => $data,
        ];
    }

    public function getOvertimeAuthorizationData(array|object $payload): array
    {
        $request = is_array($payload) ? (object) $payload : $payload;

        if (blank($request->prepared ?? null) || blank($request->start ?? null) || blank($request->end ?? null)) {
            return $this->error('Prepared by employee ID, start date, and end date are required.', 400);
        }

        $sourceEmployee = EmployeeInformation::select('BrCode')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $request->prepared)
            ->first();

        $branchCode = $sourceEmployee?->BrCode ?: '001';
        $head = app(LibraryReferenceService::class)->getBranch($branchCode);
        $data = $this->getOvertimeDetails($head->BrLoc, $request->start, $request->end);

        if (count($data) === 0) {
            return $this->error('No Filed Overtime for this date period', 400);
        }

        $head->date_generated = date('j M Y');
        $head->start = $request->start;
        $head->end = $request->end;
        $head->date_ot = $request->start == $request->end
            ? date('j M Y', strtotime($request->start))
            : date('j, M Y', strtotime($request->start)) . ' to ' . date('j, M Y', strtotime($request->end));

        return [
            'head' => $head,
            'data' => $data,
            'signatories' => [
                'Approved' => app(EmployeeLookupService::class)->getEmployeeDetails(blank($request->approved ?? null) ? '350' : $request->approved),
                'Prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($request->prepared),
            ],
            'filename' => 'OTAUTH_' . trim($head->BrCode) . '_' . date('mdY', strtotime($request->start)) . '_' . date('mdY', strtotime($request->end)) . '.pdf',
        ];
    }

    private function getOvertimeDetails(string $branchLocation, string $startDate, string $endDate)
    {
        return OTHist::select(
            DB::raw('RTRIM(tLBT_OtHist.purpose) as purpose'),
            'tLBT_OtHist.starttime',
            'tLBT_OtHist.endtime',
            DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1)) as Wname"),
            DB::raw('RTRIM(tEmployee.Department) as Department'),
            DB::raw("CASE 
    WHEN forwardto = '0' THEN 'Not Forwarded'
    ELSE (
        SELECT RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) + ' ' + LEFT(tEmployee.Mname, 1)
        FROM tEmployee 
        WHERE EmpID = tLBT_OtHist.forwardto
    )
END AS approver"),
            'FinalStatus'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_OtHist.EmpId')
            ->where('tEmployee.Division', '=', $branchLocation)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereBetween('tLBT_OtHist.OtDate', [$startDate, $endDate])
            ->orderBy('tLBT_OtHist.OtDate')
            ->orderBy('tEmployee.Wname')
            ->get();
    }

    private function error(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
