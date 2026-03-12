<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Reports\HealthDeclaration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HealthDeclarationCtrl extends Controller
{
    //
    public function fetchData(Request $request)
    {
        $query = HealthDeclaration::selectRaw(
            "tbl_ecq_hd_form.uid, tEmployee.Wname, tEmployee.EmpID, tbl_ecq_hd_form.Temperature, tbl_ecq_hd_form.Travel, tbl_ecq_hd_form.Exposed, tbl_ecq_hd_form.Cough, tbl_ecq_hd_form.Colds, tbl_ecq_hd_form.SoreThroat, tbl_ecq_hd_form.ShortnessofBreath, tbl_ecq_hd_form.Diarrhea, tbl_ecq_hd_form.LossofSmell, tbl_ecq_hd_form.LossofTaste, tbl_ecq_hd_form.Chills"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_ecq_hd_form.Empid')
            ->where(DB::raw('CAST(tbl_ecq_hd_form.TrDate as date)'), $request->dateFrom);

        if ($request->Branches) {
            $query->where('tEmployee.Division', '=', $request->Branches);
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

            if ($request->Branches) {
                $query->where('tEmployee.Division', $request->Branches);
            }

            $query->whereNotIn('tEmployee.EmpID', $submittedEmpIds);
        }

        $data = $query->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($data);
    }

    public function printHealthDeclaration(Request $request)
    {

        $validate = Validator::make($request->all(), ['uid' => 'required'], ['uid.required' => "Invalid reference, please try again."]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        try {

            $data = HealthDeclaration::selectRaw("CONCAT(Fname,' ',LEFT(Mname, 1),'. ',Lname,' ',Suffix) AS wname, uid, TrDate, tbl_ecq_hd_form.Empid, Temperature, CurrAddStreet, CurrAddBrgy, CurrAddCity, Travel, Exposed, Cough, Colds, SoreThroat, ShortnessofBreath, Diarrhea, LossofSmell, LossofTaste, Chills")
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_ecq_hd_form.Empid')
                ->where('tbl_ecq_hd_form.uid', '=', $request->uid)
                ->first();

            if (empty($data)) {
                return response()->json(['message' => 'No data found, please try again!'], 400);
            }

            $pdf = Pdf::loadView('Reports.HealthDeclaration.print-health-declaration', ['data' => $data])->setPaper('legal', 'portrait');
            return $pdf->stream('health-declaration-' . $request->uid . '-' . date('YmdHi', strtotime(str_replace([':AM', ':PM'], '', $data->TrDate))) . ".pdf"); // ->download

        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
