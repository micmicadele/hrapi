<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Tasks\TrainingAndEvalBody;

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
    }
}
