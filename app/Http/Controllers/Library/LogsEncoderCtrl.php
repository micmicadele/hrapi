<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\EmployeeLookupService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LogsEncoders;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LogsEncoderCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'encoder' => ['required', 'string'],
        'manager_id' => ['required', 'string'],

    ];

    protected $messages = [
        'encoder.required' => 'Please indicate encoder!',
        'manager_id.required' => 'Please indicate manager`s!',
    ];

    public function index()
    {

        $data = LogsEncoders::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'manager_id', 'lib_log_encoders.id')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'lib_log_encoders.encoder')
            ->where('lib_log_encoders.status', '!=', 3)
            ->orderBy('encoder', 'asc')
            ->get();

        foreach ($data as &$val) {

            $manager = explode(',', $val->manager_id);
            $managers = [];

            foreach ($manager as $id) {

                if ($id) {
                    array_push($managers, app(EmployeeLookupService::class)->getEmployeeDetails($id));
                }
            }

            $val->managers = $managers;
        }

        return response()->json($data);
    }

    public function fetchManager($encoder_id, $is_hr)
    {
        $encoder_details = LogsEncoders::select('manager_id')
            ->where('encoder', '=', $encoder_id)
            ->first();

        if (empty($encoder_details)) {
            return response()->json(['message' => 'You are not authorized to encode logs for managers!'], 400);
        }

        $managers = EmployeeInformation::selectRaw('EmpID, RTRIM(Wname) as Wname')
            ->where('eRem', '=', 'Active')
            ->where('LevelID', '<=', 2);

        if ($is_hr) {
            $data = $managers->whereIn('EmpID', explode(',', $encoder_details->manager_id))
                ->orderBy('Wname', 'asc')
                ->get();
        } else {
            $data = $managers->orderBy('Wname', 'asc')->get();
        }

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Encoder has already been profiled.'], 400);
        }

        try {
            LogsEncoders::create($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully added a new position!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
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
            $data = LogsEncoders::find($id);

            if (!empty($data)) {

                if ($data?->status == 3) {
                    return response()->json(['message' => 'No data found!'], 400);
                }

                $data->managers = explode(',', $data?->manager_id);

                return response()->json($data);
            }

            return response()->json(['message' => 'No data found!'], 400);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function delete(string $id)
    {
        try {
            $data = LogsEncoders::find($id);

            if (!empty($data)) {
                $data->update(['status' => 3]);

                return response()->json(['message' => 'Data has been removed!'], 200);
            }

            return response()->json(['message' => 'No data found!'], 422);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Encoder has already been profiled.'], 400);
        }

        try {
            $encoder = LogsEncoders::find($id);

            $encoder->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the encoder details!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate($data, string $id)
    {
        $is_existing = LogsEncoders::where('encoder', '=', $data?->encoder)
            ->where('id', '!=', $id)
            ->where('status', '!=', 3)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
