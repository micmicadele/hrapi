<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\SupportingDocuments;
use App\Models\Libraries\DocumentTypes;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DocumentUploadCtrl extends Controller
{
    public function getDocumentTypes()
    {
        $data = DocumentTypes::orderBy('DocNo')
            ->get();

        return response()->json($data);
    }

    public function getUploadedDocuments(string $empid, $is_hr)
    {
        $query = SupportingDocuments::selectRaw("RTRIM(tEmployee.Wname) as Name, tLBT_LvDocs.*, tLBT_Docs.DocName, RTRIM(tEmployee.Division) as Division")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_LvDocs.EmpId')
            ->leftJoin('tLBT_Docs', 'tLBT_Docs.DocNo', '=', 'tLBT_LvDocs.DocNo');

        if (!$is_hr) {
            $query->where('tLBT_LvDocs.EmpId', '=', $empid);
        }

        $data = $query->orderBy('FiledOn', 'desc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'EmpId' => 'required',
                'LvType' => 'required',
                'FilingPeriod' => 'required',
                'data' => 'required',
            ],
            [
                'EmpId.required' => 'Please select an employee.',
                'LvType.required' => 'Please indicate leave type.',
                'FilingPeriod.required' => 'Please indicate Filing Period.',
                'data.required' => 'Please add at least (1) document.'
            ]
        );

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 422);
        }

        $details = json_decode($request->data, true);

        // Validate that every detail has an attachment
        foreach ($details as $detail) {

            $index = $detail['index'];
            $docNo = $detail['DocNo'];

            $file = $request->file("attachments." . $index);

            if (!$file) {
                return response()->json([
                    'message' => "Please upload an attachment for Ref#{$docNo}"
                ], 422);
            }
        }

        $emp = EmployeeInformation::find($request->EmpId);

        if (!$emp) {

            return response()->json([
                'message' => 'Employee not found, please double check and try again!'
            ], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {

            foreach ($details as $detail) {

                $index = $detail['index'];
                $docNo = $detail['DocNo'];

                $file = $request->file("attachments." . $index);

                $fileName = '';

                if ($file) {

                    $name = $request->LvType
                        . '-' . $request->EmpId
                        . '-' . $docNo
                        . '-' . Str::uuid();

                    $fileName = $this->savePhoto($file, $name);
                }

                SupportingDocuments::create((array) [
                    'EmpId' => $request->EmpId,
                    'LvType' => $request->LvType,
                    'DocNo' => $docNo,
                    'Receivedby' => trim($emp->Wname),
                    'Receivedpos' => trim($emp->Positn),
                    'Posted' => 0,
                    'FiledOn' =>  date('Y-m-d H:i:s'),
                    'ValidUntil' => date('Y-m-d', strtotime('+2 months')),
                    'Remarks' => $request->Remarks,
                    'documentAttached' => $fileName,
                    'FilingPeriod' => $request->FilingPeriod,
                ]);
            }

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'message' => 'Successfully uploaded the documents.'
            ], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function savePhoto($file, string $name): string
    {
        $filename = $name . '.' . $file->getClientOriginalExtension();

        $file->storeAs('public/documents', $filename);

        return $filename;
    }
}
