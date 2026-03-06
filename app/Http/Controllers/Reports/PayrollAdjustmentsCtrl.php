<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\AdjustmentRequest;
use Illuminate\Http\Request;

class PayrollAdjustmentsCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        $query = AdjustmentRequest::selectRaw("temployee.division, temployee.fname, temployee.lname, temployee.suffix , tAdjRequest.* , lbadjustment.Description")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAdjRequest.empid')
            ->leftJoin('lbAdjustment', 'tAdjRequest.adjustment', '=', 'lbAdjustment.adjid');
    }
}
