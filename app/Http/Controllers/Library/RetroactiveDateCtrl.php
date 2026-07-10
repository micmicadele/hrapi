<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\RetroactiveDate;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RetroactiveDateCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $rules = [
        'date_from' => ['required', 'date'],
        'date_to' => ['required', 'date'],
        'until' => ['required', 'date'],
    ];

    protected $messages = [
        'date_from.required' => 'Please indicate !',
        'date_to.required' => 'Please indicate !',
        'until.required' => 'Please indicate !',
    ];

    public function index()
    {
        //tag inactive all
        $data = RetroactiveDate::orderBy('created_at', 'desc')->get();

        return response()->json($data);
    }

    public function getAll()
    {
        RetroactiveDate::whereDate('until', '<', date('Y-m-d'))
            ->where('status', 0)
            ->update(['status' => 1]);

        $data = RetroactiveDate::whereDate('until', '>=', date('Y-m-d'))
            ->where('status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $now = new DateTime();
        $validation = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $dfrom = new DateTime($request->date_from);
        $dto = new DateTime($request->date_to);
        $until = new DateTime($request->until);

        if ($dfrom->setTime(0, 0, 0) >  $dto->setTime(0, 0, 0)) {
            return response()->json(['message' => 'The start date must be earlier than the end date.'], 422);
        }

        if ($now->setTime(0, 0, 0) > $until->setTime(0, 0, 0)) {
            return response()->json(['message' => 'End date of request is invalid, it must be earlier than the current date.'], 422);
        }

        $is_duplicate = $this->checkifDuplicate($request->all(), $request->id);

        if ($is_duplicate) {
            return response()->json(['message' => 'This exemption period already exists.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {
            RetroactiveDate::updateOrCreate(['id' => $request?->id], $request->all());

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Data has been saved!'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicate($request, $id = null)
    {
        $status = false;

        $data = RetroactiveDate::whereDate('date_from', $request['date_from'])
            ->whereDate('date_to', $request['date_to'])
            ->whereDate('until', $request['until'])
            ->where('status', 0)
            ->where('id', '!=', $id)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = RetroactiveDate::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!'], 404);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'This entry has already been cancelled!'], 400);
        }

        return response()->json($data);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function cancel(Request $request)
    {
        $id = $request->id;

        $data = RetroactiveDate::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!'], 404);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'This entry has already been cancelled!'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $data->update(['status' => 2]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'This entry has been cancelled!'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
