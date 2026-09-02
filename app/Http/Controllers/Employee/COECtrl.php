<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\CertificateOfEmployment;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\PayrollExtraction\tEmployee;
use App\Services\Employee\EmployeeDocumentPrintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class COECtrl extends Controller
{
    protected $rules = [
        'empId' => ['required'],
        'reason' => ['required', 'string', 'max:105'],
        'type' => ['required'],

    ];

    protected $messages = [
        'empId.required' => 'Please indicate employee!',
        'reason.required' => 'Please indicate reason!',
        'type.required' => 'Please indicate Type!',

    ];

    public function index()
    {
        //
        $data = CertificateOfEmployment::select('tCoe.*', 'tEmployee.Wname')
            ->join('tEmployee', 'tCoe.empId', '=', 'tEmployee.EmpID')
            ->orderBy('tCoe.id', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $invalid_words = (array) [
            'Employment',
            'employment',
            'Work',
            'work',
        ];

        foreach ($invalid_words as $value) {
            if (str_contains($request->reason, $value)) {
                return response()->json(['message' => "Your reason is invalid, please try again!"], 400);
            }
        }

        $isCreated = CertificateOfEmployment::create($request->all());

        if ($isCreated) {
            if ($request->is_hr == false) {
                $hr_personnel = PersonToNotify::where('feature', '=', 3)->first();

                Notification::create([
                    'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                    'transaction_id' => $isCreated->id,
                    'transaction_type' => '4',
                    'remarks' => 'New COE Request!',
                    'status' => 0,
                ]);

                $staffInfo = tEmployee::select('LevelID')
                    ->where('EmpID', '=', $request->empId)
                    ->first();

                if (!empty($staffInfo) && (int) $staffInfo?->LevelID <= 2) {
                    Notification::create([
                        'EmpID' => 350,
                        'transaction_id' => $isCreated->id,
                        'transaction_type' => '4',
                        'remarks' => 'New COE Request!',
                        'status' => 0,
                    ]);
                }
            }

            $response = [
                'message' => 'Certificate of Employment has been successfully saved',
            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to save. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    public function show($id)
    {
        $response = CertificateOfEmployment::find($id);

        if (!empty($response)) {
            return response()->json(['data' => $response], 200);
        }
        return response()->json(['message' => "NO DATA FOUND"], 400);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required'
        ]);

        $coe = CertificateOfEmployment::find($id);

        $isUpdated = $coe->update($request->all());

        if ($isUpdated) {
            Notification::where('transaction_type', '=', '4')
                ->where('transaction_id', '=', $id)
                ->update(['status' => 1]);

            $response = [
                'message' => 'Certificate of Employment has been successfully updated',

            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to update. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    public function getCoeByRequestor($id)
    {
        $data = CertificateOfEmployment::select('tCoe.*', 'tEmployee.Wname')
            ->leftJoin('tEmployee', 'tCoe.empId', '=', 'tEmployee.EmpID')
            ->where('tCoe.empId', '=', $id)
            ->orderBy('tCoe.id', 'desc')
            ->get();
        return response()->json($data, 200);
    }

    public function updateApproval(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'status' => 'required',
            'approvedBy' => 'required'
        ]);

        $coe = CertificateOfEmployment::find($request->id);

        $isUpdated = $coe->update([
            'status' => $request->status,
            'approvedBy' => $request->approvedBy
        ]);

        if ($isUpdated) {
            $response = [
                'message' => 'Certificate of Employment has been successfully updated',

            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to update. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    public function printCoe($id, $empid)
    {
        return $this->streamCoePdf($id, $empid);
    }

    public function printCoePost(Request $request)
    {
        return $this->streamCoePdf(
            $request->id ?? $request->coe_id,
            $request->empid ?? $request->EmpID ?? $request->user_id,
        );
    }

    private function streamCoePdf($id, $viewerId)
    {
        if (blank($id) || blank($viewerId)) {
            return response()->json(['message' => 'COE ID and requesting employee ID are required.'], 400);
        }

        $printData = app(EmployeeDocumentPrintService::class)->getCoePrintData($id, $viewerId);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('COE.print_coe', [
            'coe' => $printData['coe'],
            'employee' => $printData['employee'],
            'currentDate' => $printData['currentDate'],
        ])->setPaper('letter', 'portrait');

        return $pdf->stream($printData['filename']);
    }



    public function getForApproval(string $empid)
    {
        $data = Notification::select('tCoe.*', 'tEmployee.Wname')
            ->leftJoin('tCOE', 'notifications.transaction_id', '=', 'tCOE.id')
            ->leftJoin('tEmployee', 'tCoe.empId', '=', 'tEmployee.EmpID')
            ->where('notifications.transaction_type', '=', 4)
            ->where('notifications.status', '=', 0)
            ->where('notifications.empid', '=', $empid)
            ->get();

        return response()->json($data);
    }

    public function approveCOE(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                $coe_details = CertificateOfEmployment::find($id);

                $status = 0;
                $approver = $value['approver'];

                if ($value['action'] == 'Approved' && !empty($coe_details)) {
                    $status = 3;
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;
                }

                $coe_details->update(['status' => $status, 'approvedBy' => $approver]);

                Notification::where('transaction_type', '=', '4')
                    ->where('transaction_id', '=', $id)
                    ->update(['status' => 1]);
            }

            return response()->json(['message' => 'COE Requests has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
