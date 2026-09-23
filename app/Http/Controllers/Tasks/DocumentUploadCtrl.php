<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Documents;
use App\Models\Libraries\DocumentTypes;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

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
        $query = Documents::selectRaw("RTRIM(tEmployee.Wname) as Name, tLBT_LvDocs.*, tLBT_Docs.DocName, RTRIM(tEmployee.Division) as Division")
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
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $details = json_decode($request->data, true);
        return dd([
            'files' => $request->allFiles(),
            // 'attachments' => $request->file('attachments.0'),
            'data' => $request->input('data'),
        ]);
        foreach ($details as $detail) {

            $index = $detail['index'];
            $docNo = $detail['DocNo'];

            Log::info('Processing attachment', [
                'index' => $index,
                'docNo' => $docNo,
            ]);

            $file = $request->file("attachments.$index");

            Log::info('File result', [
                'exists' => $file !== null,
                'name' => $file?->getClientOriginalName(),
            ]);

            if (!$file) {
                return response()->json([
                    'message' => "Please upload an attachment for Ref#{$docNo}"
                ], 422);
            }

            // Don't store it yet
        }

        return $details;

        DB::connection('sqlsrv')->beginTransaction();
        try {
            //
            $emp = EmployeeInformation::find($request->EmpId);

            if (empty($emp)) {
                return response()->json(['message' => 'Employee not found, please double check and try again!'], 422);
            }

            foreach ($details as $detail) {

                $index = $detail['index'];
                $docNo = $detail['DocNo'];

                // $file = $request->file("attachments[$index]");

                // if ($file) {
                //     $fileNameFormat = $request->LvType . '-' . $request->EmpId . '-' . $docNo . '-' . time();

                //     // $fileName = $this->savePhoto($request, "attachments.$index", $fileNameFormat);
                // }

                Documents::create(
                    [
                        'EmpId' => $request->EmpId,
                        'LvType' => $request->LvType,
                        'DocNo' => $docNo,
                        'Receivedby' => trim($emp->Wname),
                        'Receivedpos' => trim($emp->Positn),
                        'Posted' => 0,
                        'FiledOn' => '',
                        'RecordNo' => '',
                        'DateEncoded' => date('Y-m-d H:i:s'),
                        'ValidUntil' => date('Y-m-d', strtotime('+ 2 months')),
                        'Remarks' => '',
                        'documentAttached' => $fileName ?? '',
                        'FilingPeriod' => $request->FilingPeriod,
                    ]
                );
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Successfully uploaded the documents.'], 200);
        } catch (QueryException | Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function savePhoto($request, string $field, string $fileName): string
    {
        $file = $request->file($field);
        $filename = $fileName . '.' . $file->getClientOriginalExtension();

        $file->storeAs('public/documents', $filename);

        return $filename;
    }
}
