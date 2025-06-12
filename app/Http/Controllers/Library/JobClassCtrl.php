<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\JobClass;
use App\Models\Libraries\Position;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class JobClassCtrl extends Controller
{
    protected $rules = [
        'job_classification' => ['required', 'string'],
    ];

    protected $messages = [
        'job_classification.required' => 'Please indicate job classification!',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $data = JobClass::orderBy('job_classification')
            ->get();

        return response()->json($data);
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

        $is_duplicate = $this->checkifDuplicate($request->job_classification, $request?->uid);

        if ($is_duplicate) {
            return response()->json(['message' => 'Job class has already been profiled']);
        }
        //
        try {
            DB::beginTransaction();

            JobClass::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all(),
            );

            EmployeeInformation::where('job_classification', '=', $request->job_classification)
                ->update(['job_classification' => $request->job_classification]);

            Position::where('job_classification', '=', $request->job_classification)
                ->update(['job_classification' => $request->job_classification]);

            DB::commit();
            return response()->json(['message' => 'Success!, data has been saved']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json($e, 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $class = JobClass::find($id);

        if (empty($class)) {
            return response()->json(['message' => 'No data found!'], 400);
        }

        return response()->json($class);
    }

    public function checkifDuplicate($job_class, $id = null)
    {
        $status = false;

        $data = JobClass::select('uid')
            ->where('job_classification', '=', $job_class)
            ->where('uid', '!=', $id)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }
}
