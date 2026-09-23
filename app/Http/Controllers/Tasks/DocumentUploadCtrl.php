<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Documents;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DocumentUploadCtrl extends Controller
{

    public function getUploadedDocuments(string $empid)
    {
        $data = Documents::selectRaw("RTRIM(tEmployee.Wname) as Name, tLBT_LvDocs.*, tLBT_Docs.DocName, RTRIM(tEmployee.Division) as Division")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_LvDocs.EmpId')
            ->leftJoin('tLBT_Docs', 'tLBT_Docs.DocNo', '=', 'tLBT_LvDocs.DocNo')
            ->where('tLBT_LvDocs.EmpId', '=', $empid)
            ->orderBy('FiledOn', 'desc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'data.*.EmpId' => 'required',
                'data.*.LvType' => 'required',
                'data.*.documentAttached' => 'required',
                'data.*.DocNo' => 'required',
            ],
            [
                'data.*.EmpId.required' => 'Please select an employee.',
                'data.*.documentAttached.required' => 'Attachment is required.',
                'data.*.LvType.required' => 'Please indicate leave type.',
                'data.*.DocNo.required' => 'Please indicate document type.'
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            //

            foreach ($request->data as $req) {
                Documents::updateOrCreate(
                    ['uid' => $req?->uid],
                    (array) $req
                );

                $this->savePhoto($req, 'documentAttached_' . $req->DocNo, $req->LvType);
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Successfully uploaded the documents.'], 200);
        } catch (QueryException | Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function savePhoto(Request $request, string $field, string $leaveType): string
    {
        $file = $request->file($field);
        $filename = $leaveType . '_' . $request->EmpId . '_' . time() . '.' . $file->getClientOriginalExtension();

        $file->storeAs('public/documents', $filename);

        return $filename;
    }
}
