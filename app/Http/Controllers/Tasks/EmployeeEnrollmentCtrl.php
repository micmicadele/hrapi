<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Tasks\EmployeeApprovalHistory;
use App\Models\Tasks\EmployeeEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeEnrollmentCtrl extends Controller
{
    //
    protected $rules = [
        'EmpId' => 'required'
    ];

    protected $messages = [
        'EmpId.required' => 'Please indicate employee!',
    ];

    public function showApprovers($EmpID, $UserID)
    {
        $history_data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'Extract Approvers of Employee #' . $EmpID,
            'UserID' => $UserID,
        ];

        $helper = new HelpersCtrl();

        $helper->saveTransactionHistory($history_data);

        $data = EmployeeInformation::select(
            DB::raw("RTRIM(tEmployee.Wname) as name"),
            DB::raw("RTRIM(tEmployee.Positn) as position"),
            'tLBT_Users.*',
        )
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpID', '=', 'tEmployee.empid')
            ->where('tEmployee.empid', '=', $EmpID)
            ->first();

        return response()->json($data);
    }

    public function updateEEApprovers(Request $request, $EmpID)
    {
        //start function
        date_default_timezone_set("Asia/Hong_Kong");

        $current_date = date("Y-m-d H:i:s");

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            //update approver
            $update = EmployeeEnrollment::updateOrCreate(
                ['EmpId' => $request->EmpId],
                $request->all(),
            );

            if ($update) {
                EmployeeApprovalHistory::create(
                    [
                        "RecordNo" => $request->EmpId,
                        "particulars" => 'UPDATE DATA: Supervisor: ' . $request?->Supervisor . ' Manager: ' . $request?->Manager . ' Executive1: ' . $request?->Executive1 . ' Executive2: ' . $request?->Executive2 . ' Executive3: ' . $request->Executive3,
                        "EmpId" => $EmpID,
                        "DateForwarded" => $current_date,
                    ]
                );
            }

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'Set Approvers for Employee # ' . $EmpID,
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()->json(['message' => 'Approvers has been successfully set.']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
