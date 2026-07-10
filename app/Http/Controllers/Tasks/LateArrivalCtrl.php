<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LateArrivalCtrl extends Controller
{
    //
    public function showDashboard()
    {
        try {
            $data = $this->getFiledApplication();

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    private function getFiledApplication()
    {
        $query = DB::connection('sqlsrv')
            ->table('tLBT_LateArrivalConsideration')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tLBT_LateArrivalConsideration.EmpId')
            ->selectRaw("
            RTRIM(tEmployee.Wname) as Others,
            RecordNo,
            DateFiled as date_filed,
            tLBT_LateArrivalConsideration.EmpId,
            CAST(trdate as DATE) as first_date,
            CAST(trdate as DATE) as second_date,
            reason as particulars,
            CONCAT(Approved1, ' | ', CAST(appr1date as DATE)) as first_approver,
            CONCAT(Approved2, ' | ', CAST(appr2date as DATE)) as second_approver,
            CONCAT(Approved3, ' | ', CAST(appr3date as DATE)) as third_approver,
            CONCAT(Approved4, ' | ', CAST(appr4date as DATE)) as fourth_approver,
            CONCAT(Approved5, ' | ', CAST(appr5date as DATE)) as fifth_approver,
            FinalStatus as status,
            COALESCE(is_deleted,0) as is_deleted
        ")
            ->orderBy('DateFiled', 'asc');

        $final_data = $query->get();

        return $final_data;
    }
}
