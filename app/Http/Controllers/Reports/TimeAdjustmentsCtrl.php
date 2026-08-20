<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedTimeAdjustment;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\TimeAdjustmentApproval;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimeAdjustmentsCtrl extends Controller
{
    //
    public function fetchLogs(Request $request)
    {
        $validator = Validator::make($request->all(), ['trdate' => 'required', 'empid' => 'required'], ['trdate.required' => 'Please indicate date.', 'empid' => 'Please indicate employee.']);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        //check if finalized
        $posted = DTRFinal::select('trdate')
            ->whereDate('trdate', '=', $request->trdate)
            ->where('empid', '=', $request->empid)
            ->first();

        if (!empty($posted)) {
            return response()->json(['message' => 'Date selected is already posted, please file for payroll adjustment instead.'], 422);
        }

        $finalized = TempDTRFinal::select('trdate')
            ->whereDate('trdate', '=', $request->trdate)
            ->where('empid', '=', $request->empid)
            ->first();

        if (!empty($finalized)) {
            return response()->json(['message' => 'Date selected is already finalized, please contact HR staff.'], 422);
        }

        try {
            //fetch
            $data = TDTRBranch::select('trdate', 'in1', 'out1', 'in2', 'out2')
                ->whereDate('trdate', '=', $request->trdate)
                ->where('empid', '=', $request->empid)
                ->first();

            if (empty($data)) {
                return response()->json(['message' => 'Date selected has no data, please try a different period.'], 422);
            }

            $timeDetails = (object) [
                'trdate' => date('Y-m-d', strtotime(str_replace([":AM", ':PM'], '', $data->trdate))),
                'in1' => $data?->in1 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->in1))) : '',
                'out1' => $data?->out1 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->out1))) : '',
                'in2' => $data?->in2 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->in2))) : '',
                'out2' => $data?->out2 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->out2))) : '',
                'edit1in' => $data?->in1 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->in1))) : '',
                'edit1out' => $data?->out1 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->out1))) : '',
                'edit2in' => $data?->in2 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->in2))) : '',
                'edit2out' => $data?->out2 ? date('Y-m-d h:i A', strtotime(str_replace([":AM", ':PM'], '', $data->out2))) : '',
            ];

            return response()->json($timeDetails);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function saveTimeAdjustment(Request $request)
    {
        //
        $validator = Validator::make($request->all(), ['empid' => 'required', 'reason' => 'required'], ['empid.required' => 'Please indicate employee.', 'reason.required' => 'Please indicate reason']);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate data found, please double check and try again.'], 422);
        }

        $approver = LBUsers::select('tEmployee.PayFreq', 'tEmployee.Division', 'tLBT_Users.Supervisor', 'tLBT_Users.Manager', 'tLBT_Users.Executive1', 'tLBT_Users.Executive2', 'tLBT_Users.Executive3')
            ->leftJoin('tEmployee', 'tLBT_Users.EmpID', 'tEmployee.EmpID')
            ->where('tLBT_Users.EmpID', $request->empid)
            ->first();

        if (empty($approver)) {
            return response()->json(['message' => 'Approvers are not profiled yet, please contact HR.'], 422);
        }

        $approverDetails = EmployeeInformation::select('Wname')
            ->where('EmpID', '=', $approver->Supervisor)
            ->first();

        $request['notedby'] = $approverDetails ? trim($approverDetails->Wname) : '';

        try {
            $level = 1;

            $timeAdjustment = ApprovedTimeAdjustment::create($request->all());

            //approval
            TimeAdjustmentApproval::create([
                'ApproverID' => $approver->Supervisor,
                'EmpId' => $request->empid,
                'RecordNo' => $timeAdjustment->adjno,
                'cStatus' => 'PENDING',
                'ApprLevel' => $level,
            ]);

            return response()->json(['message' => 'Time adjustment request has been saved.', 'adjustment_id' => $timeAdjustment->adjno]);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    private function checkIfDuplicate($data)
    {
        $status = false;

        $timeAdjustment = ApprovedTimeAdjustment::select('trdate')
            ->whereDate('trdate', '=', $data->trdate)
            ->where('empid', '=', $data->empid)
            ->where('is_deleted', '=', 0)
            ->where('status', '=', 0)
            ->first();

        if (!empty($timeAdjustment)) {
            $status = true;
        }

        return $status;
    }

    public function removeFiledApplication(Request $request)
    {
        $headuid = $request->adjno;

        $timeAdjustment = ApprovedTimeAdjustment::find($headuid);

        if (empty($timeAdjustment)) {
            return response()->json(['message' => 'Removal of Time adjustment has been cancelled, no record found.'], 404);
        }

        if ($timeAdjustment->status != 0) {
            return response()->json(['message' => 'Action has been cancelled, you can only remove pending time adjustments.'], 404);
        }

        if ($timeAdjustment->is_deleted == 1) {
            return response()->json(['message' => 'Action has been cancelled, this application has already been removed.'], 404);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            $timeAdjustment->update(['is_deleted' => 1]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Time Adjustment has been removed.'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
