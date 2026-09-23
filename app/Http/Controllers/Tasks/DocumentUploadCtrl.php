<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Documents;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DocumentUploadCtrl extends Controller
{

    public function getUploadedDocuments(string $empid)
    {
        $data = Documents::selectRaw("")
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
                'EmpId' => 'required'
            ],
            [
                'EmpId.required' => 'Please select an employee.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        try {
            //


        } catch (QueryException | Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
