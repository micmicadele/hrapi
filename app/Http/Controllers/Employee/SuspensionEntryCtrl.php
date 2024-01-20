<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\SuspensionEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuspensionEntryCtrl extends Controller
{
    //

    public function index()
    {
        $data = SuspensionEntry::select(DB::raw('tEmployee.wname as Full_name'))
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->get();

        return response()->json($data, 200);
    }

    public function getSusAppr($empid)
    {
        $data = SuspensionEntry::select()
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('tLBT_SuspensionHist.EmpId', '=', $empid)
            ->get();

        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
    }

    public function getEmployeesWithViolation()
    {
        $violators = EmployeeViolations::select('tViolation.empid', DB::raw('RTRIM(tEmployee.wname) as name'))
            ->leftJoin('tEmployee', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('penalty', 'like', '%SUSPENSION%')
            ->where('susdates', '=', '')
            ->where('tEmployee.eRem', '=', 'Active')
            ->distinct('tViolation.empid')
            ->orderBy('tViolation.empid', 'desc')
            ->get();

        return response()->json($violators, 200);
    }

    public function getViolationOfEmployee(string $EmpID)
    {
        $violations = EmployeeViolations::select('UniqueId', 'penalty', 'violationtype', 'description', 'vdate')
            ->leftJoin('tEmployee', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('tViolation.empid', '=', $EmpID)
            ->where('susdates', '=', '')
            ->where('penalty', 'like', '%SUSPENSION%')
            ->orderBy('vdate', 'desc')
            ->get();

        return response()->json($violations, 200);
    }

    public function getSuspensionDates(string $headuid)
    {
        $suspensions = EmployeeSuspensions::where('headuid', '=', $headuid)
            ->orderBy('dFrom', 'asc')
            ->get();

        return response()->json($suspensions, 200);
    }
}
