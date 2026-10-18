<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Mail\MailApprover;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\LateArrivalConsiderationApproval;
use App\Models\Libraries\LateArrivalConsiderationHist;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\OTHist;
use App\Models\Libraries\UTHist;
use App\Models\Libraries\WFHApplications;
use App\Models\Other\Mailer\ApproverDetails;
use App\Models\Reports\CRDApproval;
use App\Models\Reports\LeaveApproval;
use App\Models\Reports\OBApproval;
use App\Models\Reports\OTApproval;
use App\Models\Reports\UTApproval;
use App\Models\Reports\WFHApproval;
use App\Models\Tasks\EmployeeApprovalHistory;
use App\Models\Tasks\EmployeeEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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

    private function mailApprover(object $data)
    {
        $email = new ApproverDetails();

        $email->to = $data->to;

        $email->approver = $data->approver;
        $email->employee = $data->employee;
        $email->status = $data->status;

        $mailable = new MailApprover($email);

        if (!is_null($data?->to) && substr(trim($data?->to), 0, 3) != 'xxx') {
            Mail::to($email->to)->send($mailable);
        }
    }

    public function showApprovers(string $EmpID, string $UserID)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Extract Approvers of Employee #' . $EmpID,
            'UserID' => $UserID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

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

    public function updateEEApprovers(Request $request, string $EmpID)
    {
        //start function
        $current_date = date("Y-m-d H:i:s");

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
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

            //check the order if anything is null then the first one will be the next approver
            $approvers = (array) [
                $request->Supervisor,
                $request->Manager,
                $request->Executive1,
                $request->Executive2,
                $request->Executive3,
            ];

            $levels = [
                $request->Supervisor,
                $request->Manager,
                $request->Executive1,
                $request->Executive2,
                $request->Executive3,
            ];

            // get first non-null level
            $level = null;

            foreach ($levels as $index => $value) {
                if (!is_null($value) && $value != 0) {
                    $level = $index + 1; // levels are 1-based
                    break;
                }
            }

            // fallback if all are null
            $level = $level ?? count($levels) + 1;

            $approver = $approvers[$level - 1] ?? 0;

            //if success then change reset all approvers in all filings of the employee
            $tables = (array) [
                'hist' => (array) [
                    'LV' => LeaveHist::class,
                    'OBT' => OBApplications::class,
                    'OT' => OTHist::class,
                    'UT' => UTHist::class,
                    'CRD' => ApprovedCRD::class,
                    'OBL' => ApprovedOBL::class,
                    'WFH' => WFHApplications::class,
                    'LTCONSIDERATION' => LateArrivalConsiderationHist::class,
                ],
                'approval' => (array) [
                    'LV' => LeaveApproval::class,
                    'OBT' => OBApproval::class,
                    'OT' => OTApproval::class,
                    'UT' => UTApproval::class,
                    'CRD' => CRDApproval::class,
                    'WFH' => WFHApproval::class,
                    'LTCONSIDERATION' => LateArrivalConsiderationApproval::class,
                ],
            ];

            $resetApproval = (array) [
                'Approved1' => 0,
                'Approved2' => 0,
                'Approved3' => 0,
                'Approved4' => 0,
                'Approved5' => 0,
                'appr1date' => null,
                'appr2date' => null,
                'appr3date' => null,
                'appr4date' => null,
                'appr5date' => null,
                'Remarks'   => '',
                'forwardto' => $approver,
            ];

            foreach ($tables['hist'] as $model) {
                $query = $model::where('EmpId', $request->EmpId)->where('FinalStatus', 0)
                    ->where('is_deleted', 0);

                $is_existing_record = (clone $query)->first();
                if (!empty($is_existing_record)) {
                    $query->update($resetApproval);
                }
            }

            $approvalUpdate = (array) [
                'ApprLevel'     => $level,
                'ApproverID'    => $approver,
                'cStatus'       => 'PENDING',
                'DateForwarded' => date('Y-m-d')
            ];

            foreach ($tables['approval'] as $model) {
                $query = $model::where('EmpId', $request->EmpId);

                $is_existing_record = (clone $query)->first();
                if (!empty($is_existing_record)) {
                    $query->update($approvalUpdate);
                }
            }

            // $this->mailApprover((object) [
            //     'to' => 'locknloadeddenmark@gmail.com',
            //     'approver' => 'Geoffrey',
            //     'employee' => 'Denmark',
            //     'status' => 'assigned',
            // ]);

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Set Approvers for Employee # ' . $request->EmpId,
                'UserID' => $request->UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Approvers has been successfully set.']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
