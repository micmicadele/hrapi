<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\Tasks\ParentalLeaveSharing;
use App\Services\Common\TransactionHistoryService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ParentalLeaveSharingCtrl extends Controller
{
    //
    protected $rules = [
        'employee_id' => ['required'],
        'employee_partner_id' => ['required'],
        'leave_days_shared' => ['required'],
        'year' => ['required'],
        'remarks' => ['required'],
    ];

    protected $messages = [
        'employee_id.required' => 'Please indicate Employee.',
        'employee_partner_id.required' => 'Please indicate Partner.',
        'leave_days_shared.required' => 'Please indicate leave days shared.',
        'year.required' => 'Please indicate year.',
        'remarks.required' => 'Please indicate remarks.',
    ];

    public function fetchParentalLeaveSharing()
    {
        $data = ParentalLeaveSharing::selectRaw(
            "
                UniqueID,
                (SELECT RTRIM(Wname) from tEmployee where EmpID = employee_id) as employee_name,
                (SELECT RTRIM(Wname) from tEmployee where EmpID = employee_partner_id) as employee_partner_name,
                leave_days_shared,
                year,
                status,
                remarks
            "
        )
            ->where('status', '!=', 3)
            ->get();

        return response()->json($data);
    }

    public function saveData(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $ee_details  = EmployeeInformation::select('PayFreq', 'Division', 'Sex')
            ->where('EmpID', $request->employee_id)
            ->where('eRem', 'Active')
            ->first();

        if (empty($ee_details)) {
            return response()->json(['message' => 'You are not authorized, please double check and try again.'], 422);
        }

        if ($ee_details->Sex != 'Female') {
            return response()->json(['message' => 'You can only share maternal leave, please double check and try again.'], 422);
        }

        if ((float) $request->leave_days_shared <= 0 || (float) $request->leave_days_shared > 7) {
            return response()->json(['message' => 'Please share a valid amount of leave, please double check and try again.'], 422);
        }

        $checkIfDup = $this->checkIfDuplicate($request);

        if ($checkIfDup) {
            return response()->json(['message' => 'Matching records were found, Please double check and try again.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {

            $approverId = $this->getApprover($ee_details);

            $leaveSharing = ParentalLeaveSharing::updateOrCreate(['UniqueId' => $request->UniqueID], $request->all() + ['forward_to' => $approverId]);

            Notification::create([
                'EmpID' => $approverId,
                'transaction_id' => $leaveSharing->UniqueID,
                'transaction_type' => '25',
                'remarks' => 'Parental Leave Sharing Requests for Approval!',
                'status' => 0,
            ]);

            $action = $request->UniqueID ? ('Updating Parental Leave Sharing ID # ' . $request->UniqueID) : 'New Parental Leave Sharing';

            $history_data = (object) [
                'program_name' => 'PeopleHub Parental Leave Sharing',
                'action_type' => $action,
                'UserID' => $request->UserID,
                'employee' => $request->employee_id,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Leave Sharing Request has been saved'], 200);
        } catch (Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => 'Something went wrong.' .  $e->getMessage()], 500);
        }
    }

    public function show(Request $request)
    {
        $data = ParentalLeaveSharing::where('UniqueID', $request->UniqueID)->first();

        if (empty($data)) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        if ($data->status == 1) {
            return response()->json(['message' => 'Record has already been Approved.'], 422);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'Record has already been Disapproved.'], 422);
        }

        if ($data->status == 3) {
            return response()->json(['message' => 'Record has already been Cancelled.'], 422);
        }

        return response()->json($data);
    }

    public function cancelFiledParentalLeaveSharing(Request $request)
    {
        $data = ParentalLeaveSharing::where('UniqueID', $request->UniqueID)->first();

        if (empty($data)) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'Record has already been disapproved, could not cancel.'], 422);
        }

        if ($data->status == 3) {
            return response()->json(['message' => 'Record has already been cancelled.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {
            $isAlreadyUsed = $this->checkIfUsed($data);

            if ($isAlreadyUsed) {
                return response()->json(['message' => 'Can`t cancel parental leave sharing record. The partner has already used the shared leave.'], 422);
            }

            $this->disableNotif($data->UniqueID);

            $history_data = (object) [
                'program_name' => 'PeopleHub Parental Leave Sharing',
                'action_type' => 'Cancel Parental Leave Sharing ID #' . $request->UniqueID,
                'UserID' => $request->UserID,
                'employee' => $data->employee_id,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            $data->update(['status' => 3]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Parental leave sharing record cancelled successfully.']);
        } catch (Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => 'Something went wrong.' .  $e->getMessage()], 500);
        }
    }

    public function getForApproval(string | int $empid) {}

    private function disableNotif(string | int $UniqueID)
    {
        Notification::where('transaction_type', 25)
            ->where('transaction_id', $UniqueID)
            ->update(['status' => 1]);
    }

    private function getApprover(object $ee_details)
    {

        if ($ee_details->PayFreq == 'Semi-Monthly') {
            return '1436';
        }

        if ($ee_details->Division == 'Eternal Gardens - Head Office') {
            return '1746';
        }

        return '1447';
    }

    private function checkIfDuplicate(object $data)
    {
        $status = false;

        $data = ParentalLeaveSharing::where('employee_id', $data->employee_id)
            ->where('employee_partner_id', $data->employee_partner_id)
            ->where('year', $data->year)
            ->whereIn('status', [0, 1, 2])
            ->where('UniqueID', '!=', $data?->UniqueID)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }

    private function checkIfUsed(object $data)
    {
        $status = false;
        //check if parental leave if already used.
        $parentalLeaveUsed = DTRFinal::selectRaw("SUM(pl) as total_pl")
            ->where('EmpID', $data->employee_partner_id)
            ->whereYear('trdate', $data->year)
            ->where('pl', '>', 0)
            ->first();

        $totalParental = 7 + $data->leave_days_shared;

        if (($parentalLeaveUsed->total_pl >= $totalParental) || $parentalLeaveUsed->total_pl > 7) {
            $status = true;;
        }

        return $status;
    }
}
