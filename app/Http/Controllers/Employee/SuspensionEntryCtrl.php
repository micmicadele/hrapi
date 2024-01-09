<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\SuspensionEntry;
use Illuminate\Http\Request;

class SuspensionEntryCtrl extends Controller
{
    //

    public function index()
    {
        $data = SuspensionEntry::select()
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

    public function getViolation($empid)
    {
    }
}
