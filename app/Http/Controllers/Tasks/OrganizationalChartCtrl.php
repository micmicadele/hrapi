<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Tasks\OrgChart\OrgChartCol;
use App\Models\Tasks\OrgChart\OrgChartHead;
use App\Models\Tasks\OrgChart\OrgChartRow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationalChartCtrl extends Controller
{
    //
    public function index()
    {
        $data = OrgChartHead::orderBy('Division')
            ->get();

        return response()->json($data);
    }

    public function getJobDescription($employee_id)
    {
        $head = EvaluatorHead::select('HeadID')
            ->where('EmpID', '=', $employee_id)
            ->orderBy('HeadID', 'desc')
            ->first();

        if (!empty($head)) {
            $jd = EvaluatorBody::select('attribute', 'uid')
                ->where('headuid', '=', $head->HeadID)
                ->where('empid', '=', $employee_id)
                ->orderBy('uid', 'asc')
                ->get();

            return response()->json($jd);
        }

        return response()->json(['messsage' => 'No data.'], 400);
    }

    public function getOrganizationData($head_uid)
    {
        $head = OrgChartHead::where('head_uid', '=', $head_uid)
            ->first();

        if (!empty($head)) {
            $rows = OrgChartRow::where('head_uid', '=', $head_uid)
                ->orderBy('row', 'asc')
                ->get();

            $cols = OrgChartCol::select('row', 'col', 'table_org_chart_cols.employee_id as empid', 'position', DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ', RTRIM(Lname)) as name"))
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
                ->where('head_uid', '=', $head_uid)
                ->orderBy('row', 'asc')
                ->get();

            return response()->json(['rows' => $rows, 'cols' => $cols, 'head' => $head]);
        }

        return response()->json(['messsage' => 'No data.'], 400);
    }
}
