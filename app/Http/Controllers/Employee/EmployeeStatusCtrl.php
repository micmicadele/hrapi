<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\ExitInterview;
use App\Models\PayrollExtraction\tEmployeeStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeStatusCtrl extends Controller
{
    private HelpersCtrl $helper;

    public function __construct()
    {
        $this->helper = new HelpersCtrl();
    }

    protected $rules = [
        'empid' => ['required',],
        'reason' => ['required'],
        'remarks'  => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'Please indicate employee!',
        'reason.required' => 'Please indicate reason!',
        'remarks.required' => 'Please indicate remarks!',
    ];

    public function checkIfValid($uid) {}

    public function checkIfDuplicate($data)
    {
        $is_existing = false;

        $data = tEmployeeStatus::select('uid')
            ->where('empid', '=', $data->empid)
            ->where('reason', '=', $data->reason)
            ->where('is_deleted', '=', 0)
            ->first();

        if (!empty($data)) {
            $is_existing = true;
        }

        return $is_existing;
    }

    public function index($month, $year)
    {
        $data = tEmployeeStatus::selectRaw(
            "tEmployee_status.uid,
            RTRIM(tEmployee.EmpID) as EmpID,
            RTRIM(tEmployee.Wname) as wName,
            RTRIM(tEmployee.Division) as Division,
            RTRIM(tEmployee.Department) as Department,
            RTRIM(tEmployee.Positn) as Position,
            CAST(tEmployee.dHired) as dateHired,
            RTRIM(tEmployee_status.remarks) as Remarks,
            RTRIM(tEmployee_status.reason) as Reason"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_status.empid')
            ->where('tEmployee.EmpID', '<=', 4000)
            ->where('tEmployee_status.is_deleted', '=', 0)
            ->where('tEmployee_status')
            ->orderBy('tEmployee.EmpID', 'asc')
            ->get();

        return response()->json($data);
    }

    public function show(string $uid)
    {
        $data = tEmployeeStatus::find($uid);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!, please try again'], 400);
        }

        return response()->json($data);
    }

    public function save(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'Employment Status Entry for ID # ' . $request->empid,
            'UserID' => $request->UserID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            DB::beginTransaction('sqlsrv');

            tEmployeeStatus::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'updatedate' => date('Y-m-d H:i:s'),
                    'updateby' => $request->UserID,
                ]
            );

            $this->helper->saveTransactionHistory($history_data);

            DB::commit();

            return response()
                ->json(['message' => "You have successfully saved the employee status!"]);
        } catch (QueryException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteRow($uid)
    {
        $data = tEmployeeStatus::find($uid);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!, please try again'], 400);
        }

        try {
            DB::beginTransaction('sqlsrv');

            $data->update(['is_deleted', '=', 1]);

            $exit_interview = ExitInterview::where('Empid', '=', $data->empid)
                ->where()
                ->where()
                ->update(['is_deleted', '=', 1]);

            DB::commit();
            return response()->json($data);
        } catch (QueryException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
