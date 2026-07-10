<?php

namespace App\Http\Controllers\Other\LoDAPI;

use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeDataTransferCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $employees = tEmployee::select(DB::raw('RTRIM(Fname) as employee_name'), (DB::raw('RTRIM(PinCde) as employee_pin')), 'EmpID as employee_id')
            ->where('eRem', '=', 'Active')
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function branch()
    {

        $branch = BranchLibrary::select(DB::raw("RTRIM(BrLoc) as branch_name"), DB::raw("RTRIM(BrCode) as branch_code"))
            ->where('BrLoc', 'like', '%' . 'Eternal Gardens' . '%')
            ->orderBy('BrCode')
            ->get();


        if ($branch) {
            return response()->json($branch);
        }
    }
}
