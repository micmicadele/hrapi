<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Reports\HealthDeclaration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HealthDeclarationCtrl extends Controller
{
    //
    public function fetchData(Request $request)
    {
        $query = HealthDeclaration::selectRaw(
            "tEmployee.Wname, tEmployee.EmpID, tbl_ecq_hd_form.Temperature, tbl_ecq_hd_form.Travel, tbl_ecq_hd_form.Exposed, tbl_ecq_hd_form.Cough, tbl_ecq_hd_form.Colds, tbl_ecq_hd_form.SoreThroat, tbl_ecq_hd_form.ShortnessofBreath, tbl_ecq_hd_form.Diarrhea, tbl_ecq_hd_form.LossofSmell, tbl_ecq_hd_form.LossofTaste, tbl_ecq_hd_form.Chills"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_ecq_hd_form.Empid')
            ->whereBetween(DB::raw('CAST(tbl_ecq_hd_form.TrDate as date)'), [$request->dateFrom, $request->dateTo]);

        if ($request->division) {
            $query->where('tEmployee.Division', '=', $request->division);
        }

        if ($request->type == 'alarming') {
            $query->where(DB::raw('COALESCE(tbl_ecq_hd_form.Travel, 0) + COALESCE(tbl_ecq_hd_form.Exposed, 0)'), '>', 0)
                ->where(DB::raw(
                    'COALESCE(tbl_ecq_hd_form.Cough, 0) +
           COALESCE(tbl_ecq_hd_form.Colds, 0) +
           COALESCE(tbl_ecq_hd_form.SoreThroat, 0) +
           COALESCE(tbl_ecq_hd_form.ShortnessofBreath, 0) +
           COALESCE(tbl_ecq_hd_form.Diarrhea, 0) +
           COALESCE(tbl_ecq_hd_form.LossofSmell, 0) +
           COALESCE(tbl_ecq_hd_form.LossofTaste, 0) +
           COALESCE(tbl_ecq_hd_form.Chills, 0)'
                ), '>', 0);
        } else if ($request->type == 'nodec') {
            //override
            $submittedEmpIds = $query->pluck(column: 'EmpID')->toArray();

            $query = tEmployee::select('tEmployee.Wname', 'tEmployee.Positn');

            if ($request->division) {
                $query->where('tEmployee.Division', $request->division);
            }

            $query->whereNotIn('tEmployee.EmpID', $submittedEmpIds);
        }

        $data = $query->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($data);
    }
}
