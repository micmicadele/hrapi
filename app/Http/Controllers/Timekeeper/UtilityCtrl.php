<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedTimeAdjustment;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\Position;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollExtraction\TKRemarks;
use App\Models\Reports\EditCRDApproval;
use App\Models\Libraries\TimeSchedLibrary;
use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use App\Models\Libraries\JobClass;
use App\Models\Libraries\TimeAdjustmentApproval;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UtilityCtrl extends Controller
{
    protected $single_rules = [
        'trdate' => ['required', 'date'],
        'TimeID' => ['required'],
    ];

    protected $range_rules = [
        'date_from' => ['required', 'date'],
        'date_to' => ['required', 'date'],
        'TimeID' => ['required'],
    ];

    protected $messages = [
        'date_from.required' => 'Please complete date range!',
        'trdate.required' => 'Please indicate date',
        'date_to.required' => 'Please complete date range!',
        'TimeID.required' => 'Please indicate Time ID!',
    ];

    public function sortLogs($EmpID, $date_periods)
    {
        try {
            $logs = TDTRBranch::select('tdtrbranch.empid', 'in1', 'out1', 'in2', 'out2', 'trdate', 'tdtrbranch.uniqueid')
                ->where('tdtrbranch.empid', '=', $EmpID)
                ->whereBetween('trdate', [date('Y-m-d', strtotime($date_periods->start_period)), date('Y-m-d', strtotime($date_periods->end_period))])
                ->orderBy('trdate', 'asc')
                ->get();

            foreach ($logs as $value) {
                $logs_to_sort = (array)
                [
                    $value['in1'],
                    $value['out1'],
                    $value['in2'],
                    $value['out2'],
                ];

                $new_array = [
                    'in1' => null,
                    'out1' => null,
                    'in2' => null,
                    'out2' => null,
                ];

                $filtered_logs = array_filter($logs_to_sort);
                //
                sort($filtered_logs);

                //sorted logs
                foreach ($filtered_logs as $key => $corrected_logs) {

                    switch ($key) {
                        case 0:
                            $new_array['in1'] = $corrected_logs;
                            break;
                        case  1:
                            $new_array['out1'] = $corrected_logs;
                            break;
                        case  2:
                            $new_array['in2'] = $corrected_logs;
                            break;
                        case  3:
                            $new_array['out2'] = $corrected_logs;
                            break;
                    }
                }

                TDTRBranch::where('uniqueid', '=', $value['uniqueid'])
                    ->where('empid', '=', $value['empid'])
                    ->where('trdate', '=', $value['trdate'])
                    ->update($new_array);
            }
            return true;
        } catch (QueryException $e) {
            return false;
        }
    }

    public function updateLogs(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Attendance Evaluator',
            'action_type' => 'Edit Time Logs Request of employee # ' . $request->EmpID . ' from ' . $request->old_log . ' to ' . $request->new_log,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
            'transaction_date' => $request->trdate,
        ];

        try {
            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $log = TDTRBranch::where('empid', '=', $request->EmpID)
                ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
                ->first();

            if (empty($log)) {
                return response()->json(['message' => 'No records found in dtr, please try again'], 400);
            }


            $is_duplicate = $this->checkIfDuplicate((object) ['empid' => $request->EmpID, 'trdate' => $log->trdate]);

            if ($is_duplicate) {
                return response()->json(['message' => 'Updating of log was cancelled, please check pending time adjustments and and try again.'], 422);
            }

            $timeAdjustment = ApprovedTimeAdjustment::create([
                'empid' => $request->EmpID,
                'in1' => $log->in1,
                'out1' => $log->out1,
                'in2' => $log->in2,
                'out2' => $log->out2,
                'edit1in' => $request->column == 'in1' ? $request->new_log : $log->in1,
                'edit1out' => $request->column == 'out1' ? $request->new_log : $log->out1,
                'edit2in' => $request->column == 'in2' ? $request->new_log : $log->in2,
                'edit2out' => $request->column == 'out2' ? $request->new_log : $log->out2,
                'trdate' => $log->trdate,
                'reason' => 'Auto Encoded Time Adjustment (Logs Edited in Timekeeper by ' . $request->UserID . ') ' . date('Y-m-d h:i A'),
                'notedby' => '',
                'status' => 2,
                'requestdate' => date('Y-m-d H:i:s')
            ]);

            //approval
            TimeAdjustmentApproval::create([
                'ApproverID' => 350,
                'EmpId' => $request->EmpID,
                'RecordNo' => $timeAdjustment->adjno,
                'cStatus' => 'PENDING',
                'ApprLevel' => 2,
            ]);
            // comment auto change of log //

            DB::commit();
            return response()
                ->json(['message' => "You have successfully sent the logs for approval"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function updateMassLogs(Request $request)
    {
        try {
            $helper = new HelpersCtrl();

            foreach ($request->logs as $value) {

                $history_data = (object) [
                    'program_name' => 'Attendance Evaluator',
                    'action_type' => 'Edit Time Logs Request of employee # ' . $value['empid'] . ' on ' . $value['trdate'],
                    'UserID' => $request->UserID,
                    'employee' => $value['empid'],
                    'transaction_date' => $value['trdate'],
                ];

                $helper->saveTransactionHistory($history_data);

                $log = TDTRBranch::where('empid', '=', $value['empid'])
                    ->whereDate('trdate', '=', date('Y-m-d', strtotime($value['trdate'])))
                    ->first();

                if (empty($log)) {
                    continue;
                }

                $is_duplicate = $this->checkIfDuplicate((object) ['empid' => $value['empid'], 'trdate' => $log->trdate]);

                if ($is_duplicate) {
                    continue;
                }


                $timeAdjustment = ApprovedTimeAdjustment::create([
                    'empid' => $value['empid'],
                    'in1' => $log->in1,
                    'out1' => $log->out1,
                    'in2' => $log->in2,
                    'out2' => $log->out2,
                    'edit1in' => is_null($value['in1']) ? null : date('Y-m-d H:i', strtotime($value['in1'])),
                    'edit1out' => is_null($value['out1']) ? null : date('Y-m-d H:i', strtotime($value['out1'])),
                    'edit2in' => is_null($value['in2']) ? null : date('Y-m-d H:i', strtotime($value['in2'])),
                    'edit2out' => is_null($value['out2']) ? null : date('Y-m-d H:i', strtotime($value['out2'])),
                    'trdate' => $log->trdate,
                    'reason' => 'Auto Encoded Time Adjustment (Logs Edited in Timekeeper by ' . $request->UserID . ') ' . date('Y-m-d h:i A'),
                    'notedby' => '',
                    'status' => 2,
                    'requestdate' => date('Y-m-d H:i:s')
                ]);

                //approval
                TimeAdjustmentApproval::create([
                    'ApproverID' => 350,
                    'EmpId' => $value['empid'],
                    'RecordNo' => $timeAdjustment->adjno,
                    'cStatus' => 'PENDING',
                    'ApprLevel' => 2,
                ]);
            }

            DB::commit();
            return response()
                ->json(['message' => "You have successfully sent the logs for approval"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    private function checkIfDuplicate($data)
    {
        $status = false;

        $timeAdjustment = ApprovedTimeAdjustment::select('trdate')
            ->whereDate('trdate', '=', $data->trdate)
            ->where('empid', '=', $data->empid)
            ->where('is_deleted', '=', 0)
            ->where('status', '!=', 3)
            ->first();

        if (!empty($timeAdjustment)) {
            $status = true;
        }

        return $status;
    }

    public function updateRemarks(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Attendance Evaluator',
            'action_type' => 'ADD Remarks of employee # ' . $request->EmpID,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
            'transaction_date' => $request->trdate,

        ];

        try {
            $data_fetch = new DataFetchCtrl();
            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $is_existing = $data_fetch->getTKRemarks($request->EmpID, $request->trdate);

            if (!empty($is_existing)) {
                TKRemarks::where('empid', '=', $request->EmpID)
                    ->where('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
                    ->update([
                        'remarks' => trim($request->Remarks),
                        'dateModified' => date('Y-m-d H:i:s')
                    ]);
            } else {
                TKRemarks::create([
                    'empid' => $request->EmpID,
                    'trdate' => date('Y-m-d', strtotime($request->trdate)),
                    'remarks' => trim($request->Remarks),
                    'dateModified' => date('Y-m-d H:i:s')
                ]);
            }


            TDTRBranch::where('empid', '=', $request->EmpID)
                ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
                ->update(['Remarks' => trim($request->Remarks)]);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the Remarks"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function fetchOBForDate(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $ob = ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
            ->where('EmpID', '=', $employee_id)
            ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date->format('Y-m-d')])
            ->whereYear('dArvDate', '>', 2000)
            ->whereYear('ArvDateEdit', '>', 2000)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->first();

        return $ob;
    }

    public function fetchWFHForDate(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $WFH = ApprovedWFH::select('tWFH.*')
            ->join('tLBT_WfhHist', 'tWFH.Projcode', '=', 'tLBT_WfhHist.Projcode')
            ->whereDate('tWFH.trdate', '=', $date->format('Y-m-d'))
            ->where('tLBT_WfhHist.EmpId', '=', $employee_id)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        return $WFH;
    }

    public function fetchOvertimeForDate(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $overtime = ApprovedOvertime::select('tFrom', 'tTo')
            ->where('EmpID', '=', $employee_id)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy('tFrom', 'DESC')
            ->get();

        return $overtime;
    }

    public function fetchLeaveForDate(string $employee_id, string $tr_date, string $type)
    {
        $date = new DateTime($tr_date);

        $leave = ApprovedLeave::select('dFrom', 'dTo', 'NumDays')
            ->where('EmpID', '=', $employee_id)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->where('LvType', 'LIKE', '%' . $type . '%')
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->first();

        return $leave;
    }

    public function fetchCRDEditforApproval(string $employee_id)
    {
        $crd = EditCRDApproval::select('table_crd_edit_approval.*', 'tEmployee.Wname', 'tEmployee.PayFreq', 'tEmployee.Division')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_crd_edit_approval.EmpID')
            ->where('table_crd_edit_approval.forwardto', '=', $employee_id)
            ->where('table_crd_edit_approval.status', '=', 0)
            ->orderBy('table_crd_edit_approval.id', 'desc')
            ->get();

        foreach ($crd as &$filed) {
            //get timeid meaning
            $oldTimeID = TimeSchedLibrary::select('*')
                ->where('timeid', '=', $filed->OldTimeID)
                ->first();

            $newTimeID = TimeSchedLibrary::select('*')
                ->where('timeid', '=', $filed->NewTimeID)
                ->first();

            //create new column
            $filed->OldTimeID_Desc = !empty($oldTimeID) ? ($oldTimeID->descript . ' - ' . $filed->OldTimeID) : '';
            $filed->NewTimeID_Desc = !empty($newTimeID) ? ($newTimeID->descript . ' - ' . $filed->NewTimeID) : '';

            $timeid1Details = (object) [
                'mon' => 'Scheduled Rest Day',
                'tue' => 'Scheduled Rest Day',
                'wed' => 'Scheduled Rest Day',
                'thu' => 'Scheduled Rest Day',
                'fri' => 'Scheduled Rest Day',
                'sat' => 'Scheduled Rest Day',
                'sun' => 'Scheduled Rest Day',
            ];

            $timeid2Details = (object) [
                'mon' => 'Scheduled Rest Day',
                'tue' => 'Scheduled Rest Day',
                'wed' => 'Scheduled Rest Day',
                'thu' => 'Scheduled Rest Day',
                'fri' => 'Scheduled Rest Day',
                'sat' => 'Scheduled Rest Day',
                'sun' => 'Scheduled Rest Day',
            ];

            $days = (array) [
                'mon',
                'tue',
                'wed',
                'thu',
                'fri',
                'sat',
                'sun',
            ];

            if (!empty($oldTimeID)) {

                foreach ($days as $day) {

                    $day = $day == 'mon' ? '' : $day;

                    $data = (array) [
                        (is_null($oldTimeID->{'timein' . $day . '1'}) || empty($oldTimeID->{'timein' . $day . '1'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $oldTimeID->{'timein' . $day . '1'}))),
                        (is_null($oldTimeID->{'timeout' . $day . '1'}) || empty($oldTimeID->{'timeout' . $day . '1'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $oldTimeID->{'timeout' . $day . '1'}))),
                        (is_null($oldTimeID->{'timein' . $day . '2'}) || empty($oldTimeID->{'timein' . $day . '2'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $oldTimeID->{'timein' . $day . '2'}))),
                        (is_null($oldTimeID->{'timeout' . $day . '2'}) || empty($oldTimeID->{'timeout' . $day . '2'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $oldTimeID->{'timeout' . $day . '2'}))),
                    ];

                    array_filter($data);

                    $timeid1Details->{strtolower($day == '' ? 'mon' : $day)} = count($data) > 0 ? join(' - ', array_filter($data)) : 'Scheduled Rest Day';
                }
            }

            if (!empty($newTimeID)) {

                foreach ($days as $day) {

                    $day = $day == 'mon' ? '' : $day;

                    $data = (array) [
                        (is_null($newTimeID->{'timein' . $day . '1'}) || empty($newTimeID->{'timein' . $day . '1'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $newTimeID->{'timein' . $day . '1'}))),
                        (is_null($newTimeID->{'timeout' . $day . '1'}) || empty($newTimeID->{'timeout' . $day . '1'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $newTimeID->{'timeout' . $day . '1'}))),
                        (is_null($newTimeID->{'timein' . $day . '2'}) || empty($newTimeID->{'timein' . $day . '2'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $newTimeID->{'timein' . $day . '2'}))),
                        (is_null($newTimeID->{'timeout' . $day . '2'}) || empty($newTimeID->{'timeout' . $day . '2'})) ? null : date('h:i a', strtotime(str_replace([':AM', ':PM'], '', $newTimeID->{'timeout' . $day . '2'}))),
                    ];

                    array_filter($data);

                    $timeid2Details->{strtolower($day == '' ? 'mon' : $day)} = count($data) > 0 ? join(' - ', array_filter($data)) : 'Scheduled Rest Day';
                }
            }

            $filed->OldTimeID_Details = $timeid1Details;
            $filed->NewTimeID_Details = $timeid2Details;
        }

        return response()->json($crd);
    }

    public function approveCRDEdit(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                $sched_leave = EditCRDApproval::find($id);

                $status = 0;

                if ($value['action'] == 'Approved') {
                    $status = 1;
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;
                }

                $sched_leave->update(['status' => $status]);

                if ($status == 1) {
                    //update the crd
                    ApprovedCRD::where('EmpID', '=', $sched_leave->EmpID)
                        ->where('RecordNo', '=', $sched_leave->RecordNo)
                        ->update([
                            'TimeId1' => $sched_leave->NewTimeID,
                            'Remarks' => 'Changed Time ID from ' . $sched_leave->OldTimeID . ' to ' . $sched_leave->NewTimeID . ' via CRD Edit Approval by' . $sched_leave->EncodedBy
                        ]);
                }
            }

            return response()->json(['message' => 'CRD Applications for editing has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function setTimeIDforDate(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Attendance Evaluator',
            'action_type' => 'UPDATING TIME ID of employee # ' . $request->EmpID . ' on ' . $request->trdate . ' to ID ' . $request->TimeID,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
            'transaction_date' => $request->trdate,
        ];

        //check if finalized
        $is_posted = DTRFinal::select('trdate')
            ->where('empid', '=', $request->EmpID)
            ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
            ->first();

        if (!empty($is_posted)) {
            return response()->json(['message' => 'Cannot update Time ID. The selected date is already posted.'], 400);
        }

        $is_finalized = TempDTRFinal::select('trdate')
            ->where('empid', '=', $request->EmpID)
            ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
            ->first();

        if (!empty($is_finalized)) {
            return response()->json(['message' => 'Cannot update Time ID. The selected date is already finalized.'], 400);
        }

        $validator = Validator::make($request->all(), $this->single_rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $helper = new HelpersCtrl();

            //if with filed crd and is approved head straight, else create a for approval first
            $crd = ApprovedCRD::where('EmpID', '=', $request->EmpID)
                ->whereDate('Date1', '=', date('Y-m-d', strtotime($request->trdate)))
                ->where('FinalStatus', '=', 1)
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->first();

            if (!empty($crd)) {
                //check if approved file
                $requestEdit = EditCRDApproval::where('EmpID', '=', $request->EmpID)
                    ->where('RecordNo', '=', $crd->RecordNo)
                    ->where('status', '!=', 2)
                    ->orderBy('id', 'desc')
                    ->first();

                if (!empty($requestEdit)) {
                    if ($requestEdit->status == 0) {
                        return response()->json(['message' => 'Cannot update Time ID. There is an existing request for change of record date pending for approval.'], 400);
                    }

                    if ($requestEdit->NewTimeID == $request->TimeID) {
                        return response()->json(['message' => 'Cannot update Time ID. The requested Time ID is the same as the approved Time ID.'], 400);
                    }
                }

                //if not catched above then go straight to editing
                EditCRDApproval::create([
                    'EmpID' => $request->EmpID,
                    'RecordNo' => $crd->RecordNo,
                    'OldTimeID' => $crd->TimeId1,
                    'NewTimeID' => $request->TimeID,
                    'status' => 0,
                    'forwardto' => 350,
                    'EncodedBy' => $request->UserID,
                ]);

                $history_data->action_type = 'REQUEST FOR CHANGE OF RECORD DATE of employee # ' . $request->EmpID . ' on ' . $request->trdate . ' from ID ' . $crd->TimeId1 . ' to ID ' . $request->TimeID;

                $helper->saveTransactionHistory($history_data);

                return response()
                    ->json(['message' => "You have successfully sent a request for editing the Time ID!, please wait for approval"]);
            }

            TDTRBranch::where('empid', '=', $request->EmpID)
                ->whereDate('trdate', '=', date('Y-m-d', strtotime($request->trdate)))
                ->update(['timeid' => strval($request->TimeID)]);

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the Time ID!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function setTimeIDforDateRange(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Attendance Evaluator',
            'action_type' => 'UPDATING TIME ID of employee # ' . $request->EmpID . ' on ' . $request->date_from . ' - ' . $request->date_to . ' to ID ' . $request->TimeID,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        //check if finalized
        $is_posted = DTRFinal::select('trdate')
            ->where('empid', '=', $request->EmpID)
            ->whereBetween('trdate', [$request->date_from, $request->date_to])
            ->first();

        if (!empty($is_posted)) {
            return response()->json(['message' => 'Cannot update Time ID. The selected date is already posted.'], 400);
        }

        $is_finalized = TempDTRFinal::select('trdate')
            ->where('empid', '=', $request->EmpID)
            ->whereBetween('trdate', [$request->date_from, $request->date_to])
            ->first();

        if (!empty($is_finalized)) {
            return response()->json(['message' => 'Cannot update Time ID. The selected date is already finalized.'], 400);
        }

        $validator = Validator::make($request->all(), $this->range_rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            TDTRBranch::where('empid', '=', $request->EmpID)
                ->whereBetween('trdate', [$request->date_from, $request->date_to])
                ->update(['timeid' => strval($request->TimeID)]);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the Time ID!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function printSummaryOfAttendance(string $month, string $year, string $division, string $pay_freq)
    {
        set_time_limit(0);
        $final_array = array();

        $helper = new HelpersCtrl();
        $monthName = date('F', strtotime($year . '-' . $month . '-01'));
        $past_month = date('F', strtotime($year . '-' . ($month - 1) . '-01'));

        $date_periods = $helper->dateRangeHandler($year, $month - 1);
        // set date period
        $period = $date_periods->start_period . ' - ' . $date_periods->end_period;

        $actual_date_period =  $helper->dateRangeHandler($year, $month);
        $end_period = $actual_date_period->end_period;

        //get last month
        $total_attendance_last_month = AttendanceSummary::select('tSummOfAttendance.EmpID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tSummOfAttendance.pmonth', '=', $past_month)
            ->where('tSummOfAttendance.pyear', '=', $year)
            ->where('tSummOfAttendance.division', '=', trim($division))
            ->where('tSummOfAttendance.pay_freq', '=', $pay_freq)
            ->count();

        //get month now
        $attendance = AttendanceSummary::select('tSummOfAttendance.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tSummOfAttendance.pmonth', '=', $monthName)
            ->where('tSummOfAttendance.pyear', '=', $year)
            ->where('tSummOfAttendance.division', '=', trim($division))
            ->where('tSummOfAttendance.pay_freq', '=', $pay_freq)
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) use ($end_period) {
                $query->where('tEmployee.PayrollCutoff', '=', null)
                    ->orWhere('tEmployee.PayrollCutoff', '<=', date('Y-m-15', strtotime($end_period)));
            })
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tSummOfAttendance.wname', 'asc')
            ->get();

        foreach ($attendance as $value) {
            $monthly_days_work_to_pay = 0;
            $employee_id = $value['empid'];

            $ot = OTDetails::where('pmonth', '=', $monthName)
                ->where('pyear', '=', $year)
                ->where('empid', '=', $employee_id)
                ->get();

            if (trim($value->pay_freq) == 'Monthly') {
                $monthly_days_work_to_pay = (floatval($value['days_work']) +
                    floatval($value['official_business']) + floatval($value['magna_carta_leave']) + floatval($value['work_from_home']) +
                    floatval($value['vacation_leave']) + floatval($value['sick_leave']) +
                    floatval($value['bereavement_leave']) +
                    floatval($value['emergency_leave']));
            } else if (trim($value['pay_freq']) == 'Semi-Monthly') {
                $monthly_days_work_to_pay = (floatval($value['days_work']) +
                    floatval($value['official_business']) + floatval($value['magna_carta_leave']) + floatval($value['work_from_home']) +
                    floatval($value['vacation_leave']) + floatval($value['sick_leave']) +
                    floatval($value['bereavement_leave']) + floatval($value['rendered_SH']) +
                    floatval($value['rendered_LH']) +
                    floatval($value['unrendered_LH']) +
                    floatval($value['emergency_leave']));
            }

            $merged = (array) ['attendance' => $value, 'ot' => $ot, 'monthly_days_work_to_pay' => $monthly_days_work_to_pay];

            array_push($final_array, $merged);
        }

        $head = [
            'period' => $period,
            'pay_freq' => $pay_freq,
            'division' => trim($division),
            'total_ee' => count($final_array),
            'total_attendance_last_month' => $total_attendance_last_month,
        ];

        $pdf = Pdf::loadView('TimeKeeper.print_attendance', ['head' => $head, 'data' => $final_array])->setPaper('legal', 'landscape');
        return $pdf->stream('Summary_Of_Attendance_.' . $pay_freq . '_for_' . $division . ".pdf");
    }

    public function printTimekeeper(string $employee_id, string $month, string $year)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $ee = new DataFetchCtrl();

        $month_name = DateTime::createFromFormat('!m', intval($month))->format('F');

        $date_periods = $helper->dateRangeHandler($year, $month);

        $time_id = DTRFinal::select('DtrFinal.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'DtrFinal.timeid')
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->distinct('DtrFinal.timeid')
            ->orderBy('DtrFinal.timeid', 'asc')
            ->get();

        $head = $ee->getEmployeeInformation($employee_id)->getData();

        $head->month = $month_name;
        $head->period = $date_periods->start_period . ' - ' . $date_periods->end_period;
        $head->time_schedules = $time_id;

        $dtr = DTRFinal::where('EmpID', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        if (count($dtr) == 0) {
            $dtr = TDTRBranch::where('EmpID', '=', $employee_id)
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->orderBy('trdate', 'asc')
                ->get();
        }

        $pdf = Pdf::loadView('TimeKeeper.print_final_report', ['head' => $head, 'body' => $dtr])->setPaper('a4', 'landscape');
        return $pdf->stream('daily_time_record_.' . $employee_id . '_for_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf"); // ->download
    }

    public function printFinalReport(string $employee_id, string $start_period, string $end_period)
    {
        set_time_limit(0);
        $ee = new DataFetchCtrl();
        $start_date = new DateTime($start_period);
        $end_date = new DateTime($end_period);

        $head = $ee->getEmployeeInformation($employee_id)->getData();

        $time_id = DTRFinal::select('DtrFinal.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'DtrFinal.timeid')
            ->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$start_date->format('Y-m-d'), $end_date->format('Y-m-d')])
            ->distinct('DtrFinal.timeid')
            ->orderBy('DtrFinal.timeid', 'asc')
            ->get();

        $head = is_object($head) ? (array) $head : [];
        $head['start_period'] = $start_period;
        $head['end_period'] = $end_period;

        $body = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$start_date->format('Y-m-d'), $end_date->format('Y-m-d')])
            ->orderBy('trdate', 'asc')
            ->get();

        $body['time_schedules'] = $time_id;

        // return ['head' => $head, 'body' => $body];

        $pdf = Pdf::loadView('TimeKeeper.print_final_report', ['head' => $head, 'body' => $body])->setPaper('a4', 'landscape');
        return $pdf->stream('finalized_data-.' . $employee_id . '_for_' . $head['start_period'] . ".pdf"); // ->download
    }

    public function arrangeLogs($employee_id, $date_periods)
    {
        $utility = new DataFetchCtrl();

        $beginning_date = new DateTime($date_periods->start_period);
        $ending_date = new DateTime($date_periods->end_period);

        $days = new DatePeriod(
            $beginning_date,
            new DateInterval('P1D'),
            $ending_date->modify('+1 day'),
        );

        foreach ($days as $value) {

            $current_date = $value->format('Y-m-d');

            $day = TDTRBranch::select('tDtrBranch.empid', 'tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'lbTimeSched.NextDayLogOut', 'tDtrBranch.uniqueid')
                ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tDtrBranch.timeid')
                ->where('tDtrBranch.empid', '=', $employee_id)
                ->whereDate('tDtrBranch.trdate', $current_date)
                ->orderBy('tDtrBranch.trdate', 'asc')
                ->first();

            if (empty($day)) {
                continue;
            }

            $main_day = (array) [
                'in1' => $day?->in1,
                'out1' => $day?->out1,
                'in2' => $day?->in2,
                'out2' => $day?->out2,
            ];

            $renderedLog1 = (is_null($day?->in1) || empty($day?->in1)) ? null : new DateTime($day?->in1);
            $renderedLog2 = (is_null($day?->out1) || empty($day?->out1)) ? null : new DateTime($day?->out1);
            $renderedLog3 = (is_null($day?->in2) || empty($day?->in2)) ? null : new DateTime($day?->in2);
            $renderedLog4 = (is_null($day?->out2) || empty($day?->out2)) ? null : new DateTime($day?->out2);

            // Collect logs
            $logs = [
                $renderedLog1,
                $renderedLog2,
                $renderedLog3,
                $renderedLog4
            ];

            $min_and_max_logs = $utility->getMinAndMaxLogs($logs);

            // Check if min and max are DateTime objects, skip if not
            if (!($min_and_max_logs['min'] instanceof \DateTime) || !($min_and_max_logs['max'] instanceof \DateTime)) {
                continue;
            }

            // Get the difference as a DateInterval
            $interval = $min_and_max_logs['min']->diff($min_and_max_logs['max']);

            // Convert the interval to hours
            $hours = $interval->h + ($interval->days * 24);

            $has_filed_leave_or_ob = $this->getFiledApplications($employee_id, $current_date);

            // Check if duty spans 8 hours
            if ($hours < 6 && $day->NextDayLogOut == 1 && !$has_filed_leave_or_ob) {
                // Check if other logs are null
                if ($min_and_max_logs['min'] == $min_and_max_logs['max'] ||  (((($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i) < 30))) {
                    // Fetch the next day's in1 log if available
                    $next_day = date('Y-m-d', strtotime('+1 day ', strtotime($day['trdate'])));

                    $next_day_query = TDTRBranch::select('tDtrBranch.empid', 'tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'tDtrBranch.uniqueid')
                        ->where('tDtrBranch.empid', '=', $employee_id)
                        ->where('tDtrBranch.trdate', '=', $next_day);

                    $check_next_day_log = $next_day_query->first();

                    if (!empty($check_next_day_log)) {

                        $second_day = (array) [
                            $check_next_day_log->in1,
                            $check_next_day_log->out1,
                            $check_next_day_log->in2,
                            $check_next_day_log->out2,
                        ];

                        $updated = false;

                        // Insert into the first null value if it exists
                        foreach ($main_day as $key => $value) {
                            if (is_null($value)) {
                                $main_day[$key] = $check_next_day_log->in1;
                                $updated = true;
                                break; // Stop after filling the first null value
                            }
                        }

                        // If no null value was found, replace the last value
                        if (!$updated) {
                            end($main_day); // Move internal pointer to the last element
                            $last_key = key($main_day); // Get the key of the last element
                            $main_day[$last_key] = $check_next_day_log->in1;
                        }

                        $new_array = [
                            'in1' => null,
                            'out1' => null,
                            'in2' => null,
                            'out2' => null,
                        ];

                        unset($second_day[0]);

                        $filtered_logs = array_filter($second_day);
                        //
                        sort($filtered_logs);

                        //sorted logs
                        foreach ($filtered_logs as $key => $corrected_logs) {
                            switch ($key) {
                                case 0:
                                    $new_array['in1'] = $corrected_logs;
                                    break;
                                case  1:
                                    $new_array['out1'] = $corrected_logs;
                                    break;
                                case  2:
                                    $new_array['in2'] = $corrected_logs;
                                    break;
                                case  3:
                                    $new_array['out2'] = $corrected_logs;
                                    break;
                            }
                        }

                        $main_update = TDTRBranch::find($day?->uniqueid);

                        // update main
                        if (!empty($main_update)) {
                            $main_update->update($main_day);
                        }

                        $second_update = TDTRBranch::find($check_next_day_log->uniqueid);
                        //update second day
                        if (!empty($second_update)) {
                            $second_update->update($new_array);
                        }
                    }
                }
            }
        }
        return true;
    }

    public function getFiledApplications($EmpID, $date)
    {
        $status = false;

        $leave = LVMgt::select()
            ->where('EmpID', '=', $EmpID)
            ->whereRaw('? between CAST(dFrom as DATE) and CAST(dTo as DATE)', [$date])
            ->where('is_deleted', '=', '0')
            ->orderBy('dFrom', 'asc')
            ->first();

        $ob = ApprovedOB::select('EmpID')
            ->where('EmpID', '=', $EmpID)
            ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date])
            ->where('is_deleted', '=', '0')
            ->orderBy('dDepDate', 'asc')
            ->first();

        if (!empty($leave) || !empty($ob)) {
            $status = true;
        }

        return $status;
    }

    public function uploadExcelTest(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'name',
            'position',
            'job_class',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'job_classification' => (is_array($data) && isset($data['job_classification'])) ? $data['job_classification'] : (is_object($data) && isset($data->job_classification) ? $data->job_classification : null),
                ];

                $Position = (is_array($data) && isset($data['position'])) ? $data['position'] : (is_object($data) && isset($data->position) ? $data->position : null);
                $EmployeeName = (is_array($data) && isset($data['name'])) ? $data['name'] : (is_object($data) && isset($data->name) ? $data->name : null);

                if ($Position != null) {
                    if ($data_array['job_classification'] != '' &&  $data_array['job_classification'] != null) {
                        Position::where(DB::raw('RTRIM(Positn)'), '=', trim($Position))
                            ->update(['job_classification' => $data_array['job_classification']]);

                        EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($Position))
                            ->whereRaw("CONCAT(RTRIM(Lname), ', ', RTRIM(Mname), ' ', LEFT(Lname,1), '.') = ?", [$EmployeeName])
                            ->update(['job_classification' => $data_array['job_classification']]);

                        $jobs = JobClass::where(DB::raw('RTRIM(job_classification)'), '=', $data_array['job_classification'])
                            ->first();

                        if (empty($jobs)) {
                            JobClass::create(['job_classification' => $data_array['job_classification']]);
                        }
                    }
                }
            }

            return response()->json(['message' => 'Employee Job Class has been successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
