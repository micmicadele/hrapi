<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Reports\WAIRBody;
use App\Models\Reports\WAIRHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WAIRCtrl extends Controller
{
    //
    protected $rules = [
        '' => 'required',
    ];

    protected $messages = [];

    public function index($year)
    {
        $data = WAIRHead::whereYear('date_of_incident', $year)
            ->where('status', '!=', 3)
            ->orderBy('date_of_incident', 'desc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkifDuplicate((object) $request->all());

        if ($is_duplicate) {
            return response()->json(['message' => 'Incident Report has already been filed, please double check and try again!'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            $head = WAIRHead::updateOrCreate(
                ['uid' => $request->uid],
                $request->all(),
            );

            //add employees involved
            WAIRBody::where('head_id', $head->id)
                ->delete();

            foreach ($request->involvedEmployees as $employees) {
                WAIRBody::create($employees, ['head_id' => $head->id]);
            }

            DB::connection('sqlsrv')->commit();

            return response()->json(['message' => 'Work incident report has been filed.']);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    private function checkifDuplicate($data) {}

    public function show($id)
    {
        try {
            $data = WAIRHead::find($id);

            if (!$data) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            if ($data->status == 3) {
                return response()->json(['message' => 'Record has been deleted'], 400);
            }

            $data->body = WAIRBody::where('head_id', $id)
                ->orderBy('name', 'asc')
                ->get();

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function delete($id)
    {
        try {
            DB::beginTransaction('sqlsrv');
            $data = WAIRHead::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            if ($data->status === 3) {
                return response()->json(['message' => 'Record has already been deleted'], 400);
            }

            $data->update(['status' => 3]);

            WAIRBody::where('head_id', $id)
                ->update(['status' => 3]);

            DB::commit('sqlsrv');
            return response()->json(['message' => 'WAIR has been deleted successfully']);
        } catch (QueryException $e) {
            DB::rollBack('sqlsrv');
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function printWAIR($id)
    {
        $data = [];
        // $data = WAIRHead::find($id);

        // if (empty($data)) {
        //     return response()->json(['message' => 'Record not found'], 404);
        // }

        // if ($data->status === 3) {
        //     return response()->json(['message' => 'Record has already been deleted'], 400);
        // }

        // $data->body = WAIRBody::where('head_id', $id)
        //     ->orderBy('name', 'asc')
        //     ->get();

        $pdf = Pdf::loadView('WAIR.wair-form', ['data' => $data])->setPaper('legal', 'portrait');
        return $pdf->stream("WAIR_FORM_A_" . date('mdY') . ".pdf"); // ->download
    }

    public function printWAIREmployees($id)
    {
        $data = [];
        // $data = WAIRHead::find($id);

        // if (empty($data)) {
        //     return response()->json(['message' => 'Record not found'], 404);
        // }

        // if ($data->status === 3) {
        //     return response()->json(['message' => 'Record has already been deleted'], 400);
        // }

        // $data->body = WAIRBody::where('head_id', $id)
        //     ->orderBy('name', 'asc')
        //     ->get();

        $pdf = Pdf::loadView('WAIR.wair-employees', ['data' => $data])->setPaper('legal', 'landscape');
        return $pdf->stream("WAIR_FORM_EMPLOYEES_" . date('mdY') . ".pdf"); // ->download
    }
}
