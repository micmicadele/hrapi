<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Tasks\TrainingAndEvalBody;
use App\Services\Employee\EmployeeDocumentPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class CertificatesCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($year, $empid)
    {
        $check_if_hr = EmployeeInformation::select('Department')
            ->where('eRem', '=', "Active")
            ->where('EmpID', '=', $empid)
            ->first();

        $query = TrainingAndEvalBody::select('table_training_and_eval_head.*', 'table_training_and_eval_body.status', 'table_training_and_eval_body.empid')
            ->leftJoin('table_training_and_eval_head', 'table_training_and_eval_head.event_id', '=', 'table_training_and_eval_body.event_id')
            ->whereYear('table_training_and_eval_head.event_date_time', $year);

        if (trim($check_if_hr->Department) != 'HRMD') {

            $query->where('table_training_and_eval_body.empid', $empid);
        }

        $trainings = $query->orderBy('event_date_time', 'asc')
            ->get();

        return response()->json($trainings);
    }

    public function print(string $event_id, $empid)
    {
        return $this->streamCertificatePdf($event_id, $empid);
    }

    public function printPost(Request $request)
    {
        return $this->streamCertificatePdf(
            $request->event_id ?? $request->id,
            $request->empid ?? $request->EmpID,
        );
    }

    private function streamCertificatePdf($eventId, $employeeId)
    {
        if (blank($eventId) || blank($employeeId)) {
            return response()->json(['message' => 'Event ID and employee ID are required.'], 400);
        }

        $printData = app(EmployeeDocumentPrintService::class)->getTrainingCertificatePrintData($eventId, $employeeId);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('Training.print-certificate', ['head' => $printData['head']])->setPaper('letter', 'landscape');
        return $pdf->stream($printData['filename']);
    }
}
