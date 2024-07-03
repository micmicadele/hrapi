<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\AdjustmentLibrary;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\Adjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollAdjustmentCtrl extends Controller
{
    //
    public function getAdjustmentTypes()
    {
        $types = AdjustmentLibrary::orderBy('Adjid')
            ->get();

        return response()->json($types);
    }

    public function getOvertimeTypes()
    {
        $types = OVType::orderBy('OvID')
            ->get();

        return response()->json($types);
    }

    public function getAdjustments($EmpID)
    {
        $adjustments = Adjustment::where('empid', $EmpID)
            ->orderBy('adjdate', 'desc')
            ->get();

        return response()->json($adjustments);
    }

    public function getEmployeeDetails($EmpID)
    {
        $data = EmployeeInformation::select(
            'ZXBSAmt.EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ' ,RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            DB::raw("RTRIM(Positn) as Position"),
            DB::raw("RTRIM(Division) as Division"),
            'ZXBSAmt.BSAmt',
            DB::raw(
                '
                (ZXBSAmt.BSAmt * 12) / 365 as daily_rate'
            ),
            DB::raw(
                '
                (((ZXBSAmt.BSAmt * 12) / 365) / 8 ) / 60 as minute_rate'
            )
        )
            ->where('tEmployee.EmpID', $EmpID)
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->first();

        return $data;
    }
}
