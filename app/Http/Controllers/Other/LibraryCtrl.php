<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Support\Facades\DB;

class LibraryCtrl extends Controller
{
    public function getBranches()
    {
        $branches = BranchLibrary::select('brloc', 'brcode')
            ->whereIn('Company', ['EGMPC', 'CREMATORY', 'MORTUARY', 'VENTURES', 'KIA'])
            ->whereNotIn('brcode', ['000', '006', '901', '007', '906', '903', '904', '008', '012', '905', '902', '907', '705'])
            ->orderBy('brloc')
            ->get();

        if ($branches) {
            return response()->json($branches);
        }
    }

    public function getActiveEmployees()
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function getCutoffs()
    {
        $cutoff = AttendanceSummary::select(DB::raw('RTRIM(pmonth) as month'), DB::raw('RTRIM(pyear) as year'), DB::raw("MONTH(pmonth + '1,1') as month_order"))
            ->where('pyear', '=', date('Y'))
            ->distinct('month', 'year')
            ->orderBy('month_order', 'asc')
            ->orderBy('year', 'asc')
            ->get();

        if ($cutoff) {
            return response()->json($cutoff);
        }
    }
}
