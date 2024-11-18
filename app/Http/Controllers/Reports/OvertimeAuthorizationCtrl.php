<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Other\LibraryCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\OTHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class OvertimeAuthorizationCtrl extends Controller
{
    public function printOvertimeAuthorization(string $params)
    {
        $request = json_decode($params);
        $library = new LibraryCtrl();
        $util = new HelpersCtrl();

        $ee_source = EmployeeInformation::select('BrCode')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $request->prepared)
            ->first();

        $BrCode = $ee_source->BrCode ? $ee_source->BrCode : '001';

        $head = $library->getBranch($BrCode);

        $data = OTHist::select(DB::raw('RTRIM(tLBT_OtHist.purpose) as purpose'), 'tLBT_OtHist.starttime', 'tLBT_OtHist.FinalStatus', 'tLBT_OtHist.endtime', DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1)) as Wname"), DB::raw('RTRIM(tEmployee.Department) as Department'))
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_OtHist.EmpId')
            ->where('tEmployee.Division', '=', $head->BrLoc)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereBetween('tLBT_OtHist.OtDate', [$request->start, $request->end])
            ->orderBy('tLBT_OtHist.OtDate')
            ->orderBy('tEmployee.Wname')
            ->get();

        if (count($data) == 0) {
            return response()->json(['message' => 'No Filed Overtime for this date period'], 400);
        }

        $head->date_generated = date('j M Y');
        $head->start = $request->start;
        $head->end = $request->end;

        if ($request->start == $request->end) {
            $head->date_ot = date('j M Y', strtotime($request->start));
        } else {
            $head->date_ot = date('j, M Y', strtotime($request->start)) . ' to ' . date('j, M Y', strtotime($request->end));
        }

        //signatories
        $signatories = (array) [
            'Approved' => $util->getEmployeeDetails($request->approved == '' ? '350' : $request->approved),
            'Prepared' => $util->getEmployeeDetails($request->prepared)
        ];

        $pdf = Pdf::loadView('OvertimeAuthorization.print_ot_authorization', ['head' => $head, 'data' => $data, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream("OTAUTH_" . trim($head->BrCode) . "_" . date('mdY', strtotime($request->start)) . '_' . date('mdY', strtotime($request->end)) . ".pdf"); // ->download
    }


    public function extractOvertime(string $params)
    {
        $request = json_decode($params);
        $library = new LibraryCtrl();
        $util = new HelpersCtrl();

        $ee_source = EmployeeInformation::select('BrCode')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $request->prepared)
            ->first();

        $BrCode = $ee_source->BrCode ? $ee_source->BrCode : '001';

        $head = $library->getBranch($BrCode);

        $data = OTHist::select(DB::raw('RTRIM(tLBT_OtHist.purpose) as purpose'), 'tLBT_OtHist.starttime', 'tLBT_OtHist.endtime', DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1)) as Wname"), DB::raw('RTRIM(tEmployee.Department) as Department'), DB::raw("CASE 
    WHEN forwardto = '0' THEN 'Not Forwarded'
    ELSE (
        SELECT RTRIM(tEmployee.Lname) + ', ' + RTRIM(tEmployee.Fname) + ' ' + LEFT(tEmployee.Mname, 1)
        FROM tEmployee 
        WHERE EmpID = tLBT_OtHist.forwardto
    )
END AS approver"), 'FinalStatus')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_OtHist.EmpId')
            ->where('tEmployee.Division', '=', $head->BrLoc)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereBetween('tLBT_OtHist.OtDate', [$request->start, $request->end])
            ->orderBy('tLBT_OtHist.OtDate')
            ->orderBy('tEmployee.Wname')
            ->get();

        if (count($data) == 0) {
            return response()->json(['message' => 'No Filed Overtime for this date period'], 400);
        }

        return response()->json($data);
    }
}
