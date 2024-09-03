<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Tasks\TrainingAndEvalBody;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class CertificatesCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($year, $empid)
    {
        $trainings = TrainingAndEvalBody::select('table_training_and_eval_head.*', 'table_training_and_eval_body.status')
            ->leftJoin('table_training_and_eval_head', 'table_training_and_eval_head.event_id', '=', 'table_training_and_eval_body.event_id')
            ->where('table_training_and_eval_body.empid', $empid)
            ->whereYear('table_training_and_eval_head.event_date_time', $year)
            ->orderBy('event_date_time', 'asc')
            ->get();

        return response()->json($trainings);
    }

    public function print(string $event_id, $empid)
    {
        //
        $event_info = TrainingAndEvalBody::select('table_training_and_eval_head.*', 'table_training_and_eval_body.status', DB::raw("CONCAT(RTRIM(tEmployee.Fname),' ',LEFT(tEmployee.Mname,1), '. ' ,RTRIM(tEmployee.Lname)) as Wname"))
            ->leftJoin('table_training_and_eval_head', 'table_training_and_eval_head.event_id', '=', 'table_training_and_eval_body.event_id')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_training_and_eval_body.empid')
            ->where('table_training_and_eval_body.empid', $empid)
            ->where('table_training_and_eval_head.event_id', $event_id)
            ->orderBy('event_date_time', 'desc')
            ->first();

        $pdf = Pdf::loadView('Training.print-certificate', ['head' => $event_info])->setPaper('letter', 'landscape');
        return $pdf->stream('Certificate_for_training#_'.$event_id.'_EmpID#_'.$empid.'.pdf');
    }
}
