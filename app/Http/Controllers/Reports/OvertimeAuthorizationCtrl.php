<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportDocumentPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OvertimeAuthorizationCtrl extends Controller
{
    public function printOvertimeAuthorization(string $params)
    {
        return $this->streamOvertimeAuthorizationPdf(json_decode($params));
    }

    public function printOvertimeAuthorizationPost(Request $request)
    {
        return $this->streamOvertimeAuthorizationPdf((object) $request->all());
    }

    public function extractOvertime(string $params)
    {
        return $this->extractOvertimePayload(json_decode($params));
    }

    public function extractOvertimePost(Request $request)
    {
        return $this->extractOvertimePayload((object) $request->all());
    }

    private function streamOvertimeAuthorizationPdf(?object $payload)
    {
        $printData = app(ReportDocumentPrintService::class)->getOvertimeAuthorizationData($payload ?? []);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('OvertimeAuthorization.print_ot_authorization', [
            'head' => $printData['head'],
            'data' => $printData['data'],
            'signatories' => $printData['signatories'],
        ])->setPaper('letter', 'portrait');

        return $pdf->stream($printData['filename']);
    }

    private function extractOvertimePayload(?object $payload)
    {
        $printData = app(ReportDocumentPrintService::class)->getOvertimeAuthorizationData($payload ?? []);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        return response()->json($printData['data']);
    }
}
