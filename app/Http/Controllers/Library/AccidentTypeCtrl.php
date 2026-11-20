<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\AccidentType;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AccidentTypeCtrl extends Controller
{
    protected $rules = [
        'code' => ['required', 'string'],
        'accident_type' => ['required', 'string'],
    ];

    protected $messages = [
        'code.required' => 'Please indicate code!',
        'accident_type.required' => 'Please indicate accident type!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $payco = AccidentType::orderBy('code')
            ->get();

        return response()->json($payco);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->code, $request->accident_type, (int) ($request->type ?? 0));

        if ($is_existing) {
            return response()->json(['message' => 'Accident type has already been profiled.'], 400);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            AccidentType::create(
                $request->all(),
            );

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'You have successfully added a new accident type!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = AccidentType::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Accident type not found!'], 404);
            }

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->code, $request->accident_type, (int) ($request->type ?? 0), $id);

        if ($is_existing) {
            return response()->json(['message' => 'Accident type has already been profiled.'], 400);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $accident_type = AccidentType::find($id);

            if (empty($accident_type)) {
                return response()->json(['message' => 'Accident type not found!'], 404);
            }

            $accident_type->update($request->all());

            DB::connection('sqlsrv')->commit();
            return response()
                ->json(['message' => "You have successfully updated the Accident type!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy(string $id)
    {
        try {
            DB::connection('sqlsrv')->beginTransaction();
            $data = AccidentType::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Accident type not found!'], 404);
            }

            $data->delete();
            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Accident type has been removed!']);
        } catch (QueryException $ex) {
            DB::connection('sqlsrv')->rollback();
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function checkIfDuplicate(string $code, string $accident, int $type, $id = 0)
    {
        $is_duplicate = false;

        $accident_type = AccidentType::select('code')
            ->where('code', '=', $code)
            ->where('accident_type', '=', $accident)
            ->where('type', '=', $type,)
            ->where('uid', '!=', $id)
            ->first();

        if (!empty($accident_type)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }
}
