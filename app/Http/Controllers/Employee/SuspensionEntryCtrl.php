<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\SuspensionEntry;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LBUsers;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Other\PersonToNotify;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SuspensionEntryCtrl extends Controller
{
    protected $rules = [
        'EmpID' => ['required'],
    ];

    protected $messages = [
        'EmpID.required' => 'No Employee Selected!',

    ];

    public function index()
    {
        $data = SuspensionEntry::select('tLBT_SuspensionHist.UniqueId', DB::raw('RTRIM(tViolation.violationtype) as violationtype'), 'tViolation.penalty', 'tLBT_SuspensionHist.RecordNo', DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'tLBT_SuspensionHist.FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->leftJoin('tViolation', 'tViolation.UniqueId', '=', 'tLBT_SuspensionHist.RecordNo')
            ->orderBy('tLBT_SuspensionHist.UniqueId', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function fetchUnrenderedSuspensions($empid)
    {
        return Notification::select('tSuspension.*', DB::raw("RTRIM(tEmployee.Wname) as Wname"), 'tViolation.violationtype', 'tViolation.penalty')
            ->leftJoin('tSuspension', 'tSuspension.uid', 'notifications.transaction_id')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tSuspension.empid')
            ->leftJoin('tViolation', 'tViolation.UniqueId', 'tSuspension.headuid')
            ->where('notifications.transaction_type', 24)
            ->where('notifications.empid', $empid)
            ->where('notifications.status', 0)
            ->get();
    }

    public function hrStaffNotif($empid)
    {
        $data = Notification::select('notifications.id', DB::raw('tEmployee.wname as name'), 'tEmployee.EmpID', 'tLBT_SuspensionHist.*')
            ->leftJoin('tLBT_SuspensionHist', 'tLBT_SuspensionHist.UniqueId', 'notifications.transaction_id')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('notifications.transaction_type', '=', 16)
            ->where('notifications.status', '=', 0)
            ->where('notifications.EmpID', '=', $empid)
            ->orderBy('notifications.id', 'desc')
            ->get();

        foreach ($data as &$dt) {

            $dt['susDates'] = explode(',', $dt->susDates);
            $dt['totalDaysFiled'] = count($dt->susDates);
        }

        return response()->json($data);
    }

    public function markHrStaffNotifAsRead(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                Notification::where('transaction_type', '=', 16)
                    ->where('transaction_id', '=', $id)
                    ->update(['status' => 1]);
            }

            return response()->json(['message' => 'Notifications has been marked as read']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getSusAppr($empid)
    {
        $data = SuspensionEntry::select('UniqueId', 'RecordNo', DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('tLBT_SuspensionHist.EmpId', '=', $empid)
            ->orderBy('UniqueId', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function forApproval($EmpID)
    {
        $data = SuspensionEntry::select('tLBT_SuspensionHist.*', 'tEmployee.Wname as name')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('tLBT_SuspensionHist.forwardto', '=', $EmpID)
            ->where('tLBT_SuspensionHist.FinalStatus', '=', 0)
            ->orderBy('tLBT_SuspensionHist.DateFiled', 'asc')
            ->get();

        foreach ($data as &$dt) {

            $dt['susDates'] = explode(',', $dt->susDates);
            $dt['totalDaysFiled'] = count($dt->susDates);
        }

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub SUSPENSION ENTRY',
            'action_type' => 'Encode Suspension for VID # ' . $request->ViolationID['violation_id'] . ' -  EE #' . $request->EmpID,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $approverId = app(EmployeeLookupService::class)->getInitialApproverId($request->EmpID);

        $violation = EmployeeViolations::find($request->ViolationID['violation_id']);

        $new_suspension_dates = [];

        foreach ($request->SuspensionDates as $sus) {
            if ($sus['is_new'] == 1) {
                $new_suspension_dates[] = date('Y-m-d', strtotime($sus['date']));
            }
        }

        $current_sus_dates = implode(',', $new_suspension_dates);
        $all_suspension_dates = implode(',', $request->susDates);

        if ($current_sus_dates == '') {
            return response()->json(['message' => 'No new suspension dates to file.'], 400);
        }

        $data = (array) [
            'DateFiled' => date('Y-m-d'),
            'susDates' => $current_sus_dates,
            'Reason' => $request->ViolationID['violation_type'],
            'RecordNo' => $request->ViolationID['violation_id'],
            'FinalStatus' => 0,
            'forwardto' => $approverId,
            'EmpId' => $request->EmpID,
        ];

        $is_set = $this->checkIfAlreadySet($data['RecordNo'], $new_suspension_dates);

        if (!empty($is_set)) {
            return $is_set;
        }

        try {
            if ($request->is_hr == false) {
                $isCreated = SuspensionEntry::create($data + ['filedby' => $request->UserID]);

                if ($isCreated) {
                    Notification::create([
                        'EmpID' => $approverId,
                        'transaction_id' => $isCreated->UniqueId,
                        'transaction_type' => '9',
                        'remarks' => 'Suspension Entry for Approval!',
                        'status' => 0,
                    ]);

                    $person_to_notify = PersonToNotify::select('empid')
                        ->where('feature', '=', 16)
                        ->first();

                    if (!empty($person_to_notify)) {
                        Notification::create([
                            'EmpID' => $person_to_notify?->empid,
                            'transaction_id' => $isCreated->UniqueId,
                            'transaction_type' => '16',
                            'remarks' => 'Suspension Entry for Approval!',
                            'status' => 0,
                        ]);
                    }
                }

                return response()->json(['message' => 'Suspension dates has been saved and is set for approval.'], 200);
            } else {

                //auto approved
                $data['FinalStatus'] = 1;
                $data['forwardto'] = null;

                SuspensionEntry::create($data + ['filedby' => $request->UserID]);

                foreach ($request->SuspensionDates as $value) {
                    $sus = (array) [
                        'empid' => $request->EmpID,
                        'dFrom' => date('Y-m-d', strtotime($value['date'])),
                        'dTo' => date('Y-m-d', strtotime($value['date'])),
                        'remarks' => 'Encoded by HR with ID ' . $request->hr_emp_id . ' on ' . date('Y-m-d H:i A'),
                        'done' => 0,
                        'headuid' => $request->ViolationID['violation_id'],
                    ];

                    $is_existing = EmployeeSuspensions::select('empid')
                        ->where('dFrom', '=', $sus['dFrom'])
                        ->where('dTo', '=', $sus['dTo'])
                        ->where('headuid', '=', $request->ViolationID['violation_id'])
                        ->where('empid', '=', $sus['empid'])
                        ->first();

                    if ((int)$value['is_new'] == 1 && empty($is_existing)) {
                        $isCreated = EmployeeSuspensions::create($sus);
                    }
                }

                $violation->update(['susdates' => $all_suspension_dates]);

                return response()->json(['message' => 'Suspension dates has been saved.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getEmployeesWithViolation()
    {
        $violators = EmployeeViolations::select(
            "tEmployee.EmpID",
            'tEmployee.Wname',
            DB::raw("RTRIM(tEmployee.Wname) as name"),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tViolation.empid')
            // ->whereRaw("CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) > ?", [0])
            ->whereRaw("(tViolation.penalty like '%WDS%' or tViolation.penalty like '%CDS%' or tViolation.penalty like '%Suspension%' or tViolation.penalty like '%Sus%')", [])
            ->where('tViolation.cancel', '=', '0')
            ->where('tViolation.done', '=', 0)
            // ->where('tEmployee.eRem', '=', 'Active')
            ->whereRaw("(CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) - CAST( (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as INT)) > ?", [0])
            ->distinct('tEmployee.EmpID')
            ->distinct('tEmployee.Wname')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($violators, 200);
    }

    public function getViolationOfEmployee(string $EmpID)
    {
        $final_array = array();

        $violations = EmployeeViolations::selectRaw("
            tViolation.UniqueId as violation_id,
            RTRIM(tViolation.violationtype) as violation_type,
            CAST(tViolation.vdate as date) as violation_date,
            CONCAT(RTRIM(tViolation.violationtype), ' - ', RTRIM(tViolation.penalty)) as penalty,
            CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) as total_suspensions,
            (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as rendered_suspensions
       ")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tViolation.empid')
            ->whereRaw("CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) > ?", [0])
            ->whereRaw("(tViolation.penalty like '%WDS%' or tViolation.penalty like '%CDS%' or tViolation.penalty like '%Suspension%' or tViolation.penalty like '%Sus%')", [])
            ->where('tViolation.cancel', '=', '0')
            ->where('tViolation.done', '=', 0)
            ->whereDate('tViolation.memoserved', '<', date('Y-m-d'))
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->whereRaw("(CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) - CAST( (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as INT)) > ?", [0])
            ->orderBy('tViolation.UniqueId', 'asc')
            ->get();

        foreach ($violations as $viol) {
            $filed_suspensions = EmployeeSuspensions::select(DB::raw('CAST(dFrom as date) as date'), 'uid as id', 'done', DB::raw('0 as is_new'), 'headuid')
                ->where('headuid', '=', $viol->violation_id)
                ->where('empid', '=', $EmpID)
                ->orderBy('dFrom', 'asc')
                ->get();

            $penalty = (int) $viol->total_suspensions;
            $rendered = (int) $viol->rendered_suspensions;

            if (((int) $penalty > (int) $rendered) || count($filed_suspensions) == 0) {
                $viol->SuspensionDates = $filed_suspensions;

                array_push($final_array, $viol);
            }
        }

        usort($final_array, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        return response()->json($final_array, 200);
    }

    public function getSuspensionDates(string $headuid)
    {
        $suspensions = EmployeeSuspensions::where('headuid', '=', $headuid)
            ->orderBy('dFrom', 'asc')
            ->get();

        return response()->json($suspensions, 200);
    }

    public function getSuspensionDetails(string $headuid)
    {
        $data = SuspensionEntry::select(
            DB::raw('(SELECT RTRIM(lbBranch.Company) from tEmployee left join lbBranch on tEmployee.Division = lbBranch.BrLoc where tEmployee.EmpID = tLBT_SuspensionHist.EmpId) as Company'),
            DB::raw('(SELECT RTRIM(Wname) from tEmployee where tEmployee.EmpID = tLBT_SuspensionHist.forwardto) as Approver'),
            'tLBT_SuspensionHist.*',
            'tSuspension.remarks as encoded_remarks',
            'tEmployee.Wname as Employee',
        )
            ->leftJoin('tSuspension', 'tSuspension.headuid', '=', 'tLBT_SuspensionHist.RecordNo')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_SuspensionHist.EmpId')
            ->where('UniqueId', '=', $headuid)
            ->first();

        if (!empty($data?->filedby)) {
            $data->filedby = EmployeeInformation::select(DB::raw("CONCAT(Lname, ', ', Fname) as fullname"))
                ->where('EmpID', $data?->filedby)
                ->first()
                ?->fullname;
        } else {
            $data->filedby = "n/a";
        }

        return response()->json($data);
    }

    public function getForApproval(string $empid)
    {
        $data = SuspensionEntry::select(DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_SuspensionHist.EmpId) as Employee'), 'tLBT_SuspensionHist.*')
            ->where('FinalStatus', '=', 0)
            ->where('forwardto', '=', $empid)
            ->get();

        return response()->json($data);
    }

    public function approveSuspensionEntry(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $next_approver = app(EmployeeLookupService::class)->getNextApproverMap($value['EmpID']);

                $id = $value['id'];

                $sus_details = SuspensionEntry::find($id);

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved' && !empty($sus_details)) {
                    $status = 1;

                    $suspensionDates = explode(',', $sus_details->susDates);

                    foreach ($suspensionDates as $value) {
                        $sus = (array) [
                            'empid' => $sus_details->EmpId,
                            'dFrom' => date('Y-m-d', strtotime($value)),
                            'dTo' => date('Y-m-d', strtotime($value)),
                            'remarks' => 'Approved | ' . date('Y-m-d H:i:s'),
                            'done' => 0,
                            'headuid' => $sus_details->RecordNo,
                        ];

                        $is_existing = EmployeeSuspensions::select('empid')
                            ->where('dFrom', '=', $sus['dFrom'])
                            ->where('dTo', '=', $sus['dTo'])
                            ->where('headuid', '=', $sus_details->RecordNo)
                            ->first();

                        if (empty($is_existing)) {
                            EmployeeSuspensions::create($sus);
                        }
                    }

                    $violation = EmployeeViolations::find($sus_details->RecordNo);
                    $violation->update(['susdates' => trim($violation->susdates) . (trim($violation->susdates) == '' ? '' : ',') . $sus_details->susDates]);
                    //update notif
                    $this->disableNotif($id, 9);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id, 9);
                } elseif (!is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    //update notif
                    Notification::where('transaction_type', '=', 9)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $sus_details->update(['FinalStatus' => $status, 'forwardto' => $approver]);
            }

            return response()->json(['message' => 'Suspension Requests has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disableNotif($id, $type)
    {
        Notification::where('transaction_type', '=', $type)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function checkIfAlreadySet(string $id, $SUS_DATES)
    {
        $suspensions = EmployeeSuspensions::where('headuid', '=', $id)
            ->whereIn(DB::raw('cast(dFrom as date)'), $SUS_DATES)
            ->count();

        if ($suspensions > 0) {
            return response()->json(['message' => 'Suspension Dates were already set.'], 400);
        }
    }

    private function removalForApproval($params)
    {
        DB::connection('sqlsrv')->beginTransaction();
        try {

            //check if existing
            $sus = EmployeeSuspensions::where('headuid', $params['uid']);

            return [$params, $sus];
            Notification::create([
                'EmpID' => 350,
                'transaction_id' => $params['uid'],
                'transaction_type' => '23',
                'remarks' => 'Removal of Filed Suspension!',
                'status' => 0,
            ]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Employee`s DTR was already posted. Removal of suspension was sent for approval.'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function showForApproval($empid)
    {
        return Notification::select('tSuspension.*', DB::raw("RTRIM(tEmployee.Wname) as Wname"), 'tViolation.violationtype', 'tViolation.penalty', 'notifications.created_at')
            ->leftJoin('tSuspension', 'tSuspension.uid', 'notifications.transaction_id')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tSuspension.empid')
            ->leftJoin('tViolation', 'tViolation.UniqueId', 'tSuspension.headuid')
            ->where('notifications.transaction_type', 23)
            ->where('notifications.empid', $empid)
            ->where('notifications.status', 0)
            ->get();
    }

    public function approveRemovalOfSuspension(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];
                $sus_details = EmployeeSuspensions::find($id);

                if ($value['action'] == 'Approved' && !empty($sus_details)) {
                    $violationID = $sus_details->headuid;
                    $EmpID = $sus_details->empid;

                    $sus_details->delete();

                    $sus = EmployeeSuspensions::where('headuid', $violationID)
                        ->where('empid', $EmpID)
                        ->orderBy('dFrom', 'desc')
                        ->pluck('dFrom')
                        ->map(function ($date) {
                            return Carbon::parse(str_replace([':AM', ':PM'], '', $date))->format('Y-m-d');
                        })
                        ->toArray();

                    EmployeeViolations::where('UniqueId', $sus_details->headuid)
                        ->where('empid', $sus_details->empid)
                        ->update([
                            'susDates' => implode(',', $sus)
                        ]);

                    //update notif
                    $this->disableNotif($id, 23);
                } elseif ($value['action'] == 'Disapproved') {
                    //update notif
                    $this->disableNotif($id, 23);
                }
            }

            return response()->json(['message' => 'Request(s) for removal of filed suspension has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function removeSusDate(Request $request)
    {
        $susDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->date)));

        if ($request->date == '') {
            return response()->json(['message' => 'Action was cancelled, invalid data.'], 400);
        }

        if (strlen(trim($request->id)) == 3) {
            return response()->json(['message' => 'Suspension date was removed!'], 200);
        }

        $payroll_query = DTRFinal::select('empid')
            ->where('empid', '=', $request->empid)
            ->whereDate('trdate', $susDate);

        $dtr_query = TempDTRFinal::select('empid')
            ->where('empid', '=', $request->empid)
            ->whereDate('trdate', $susDate);

        if (!empty((clone $payroll_query)->first())) {

            $sus_was_rendered = (clone $payroll_query)
                ->where('sus', '>', 0)
                ->first();

            if (!empty($sus_was_rendered)) {
                return $this->removalForApproval($request);
                //send to ms evan for approval
            }
        }

        if (!empty((clone $dtr_query)->first())) {

            $sus_was_rendered = (clone $dtr_query)
                ->where('sus', '>', 0)
                ->first();

            if (!empty($sus_was_rendered)) {
                return $this->removalForApproval($request);
                //send to ms evan for approval
            }
        }

        try {
            $history_data = (object) [
                'program_name' => 'PeopleHub Suspension Entry',
                'action_type' => 'Removal of filed suspension for violation id # ' . $request->headuid . ' dated ' . date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $request->date))),
                'UserID' => $request->UserID,
                'employee' => $request->empid,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            $query = EmployeeSuspensions::where('empid', '=', $request->empid)
                ->where('uid', '=', $request->id)
                ->where('done', '=', '0');

            $data = (clone $query)->first();

            if (empty($data)) {
                return response()->json(['message' => 'Failed to validate filed suspension, removal was cancelled.'], 422);
            }

            EmployeeViolations::where('UniqueId', '=',  $data->headuid)
                ->where('empid', '=', $request->empid)
                ->update(['susDates' => join(',', $request->susDates)]);

            (clone $query)->delete();


            return response()->json(['message' => 'Suspension date was removed!'], 200);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function tagSuspension($id)
    {
        try {
            $sus_details = EmployeeSuspensions::find($id);

            if (empty($sus_details)) {
                return response()->json(['message' => "Reference can't be found, action was cancelled"], 400);
            }

            $dtr_is_posted = DTRFinal::select('empid')
                ->where('empid', '=', $sus_details->empid)
                ->whereDate('trdate', date('Y-m-d', strtotime($sus_details->dFrom)))
                ->where('sus', '=', 1)
                ->first();

            if (empty($dtr_is_posted)) {
                return response()->json(['message' => 'Can`t proceed, date was not tagged with suspension in finalized DTR.'], 400);
            }

            if ($sus_details->done == 1) {
                return response()->json(['message' => "This suspension date has already been tagged as done."], 400);
            }

            $sus_details->update(['done' => 1]);

            return response()->json(['message' => 'Suspension was tagged as done']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function extractUnrenderedDates(Request $request)
    {
        $user_details = EmployeeInformation::select('LevelID', 'Division', 'Department')
            ->where('EmpID', '=', $request->EmpID)
            ->first();

        $under = LBUsers::select('EmpID')
            ->where('Supervisor', '=', $request->EmpID)
            ->get();

        $query = EmployeeViolations::selectRaw("
            tViolation.UniqueId as violation_id,
            tEmployee.EmpID,
            RTRIM(tEmployee.Wname) as Wname,
            RTRIM(tEmployee.Division) as division,
            RTRIM(tEmployee.Positn) as position,
            RTRIM(tEmployee.PayFreq) as pay_frequency,
            RTRIM(tEmployee.Department) as department,
            RTRIM(tViolation.violationtype) as violation_type,
            CAST(tViolation.vdate as date) as violation_date,
            RTRIM(tViolation.penalty) as penalty,
            CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) as total_suspensions,
            (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as rendered_suspensions,
            (CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) - CAST( (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as INT)) as remaining_suspensions_unrendered
        ")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tViolation.empid')
            ->whereRaw("CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) > ?", [0])
            ->whereRaw("(tViolation.penalty like '%WDS%' or tViolation.penalty like '%CDS%' or tViolation.penalty like '%Suspension%' or tViolation.penalty like '%Sus%')", [])
            ->where('tViolation.cancel', '=', '0')
            ->where('tViolation.done', '=', 0)
            ->where('tEmployee.eRem', '=', 'Active')
            ->whereRaw("(CAST(SUBSTRING(penalty, 1, PATINDEX('%[^0-9]%', tViolation.penalty + ' ') - 1) AS INT) - CAST( (select count(tSuspension.uid) from tSuspension where tSuspension.headuid = tViolation.UniqueId and tSuspension.done = 1) as INT)) > ?", [0]);

        if ($request->is_hr == 0) {
            if ((int) $user_details->LevelID <= 2) {
                if ($user_details->Division == 'Eternal Gardens - Head Office') {
                    $query->where('tEmployee.Division', '=', 'Eternal Gardens - Head Office')
                        ->where('tEmployee.Department', '=', $user_details->Department);
                } else {
                    $query->where('tEmployee.Division', '=', $user_details->Division);
                }
            } else if ((int) $user_details->LevelID == 3) {
                $query->where('tEmployee.Division', '=', $user_details->Division)
                    // ->where('tEmployee.Department', '=', $user_details->Department)
                    ->whereIn('tEmployee.EmpID', $under);
            } else {
                $query->where('tEmployee.EmpID', '=', $request->EmpID);
            }
        } else {
            $query->where('tEmployee.Division', '=', trim($request->Branch));
        }

        $data = $query->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($data);
    }

    public function extractRenderedDates($UniqueId)
    {
        $sus_details = EmployeeSuspensions::selectRaw('dFrom as date')
            ->where('headuid', '=', $UniqueId)
            ->where('done', '=', 1)
            ->orderBy('dFrom', 'asc')
            ->get();

        return response()->json($sus_details);
    }

    public function createHistEntry()
    {
        $suspension = EmployeeSuspensions::select('empid', 'headuid', 'dFrom', 'remarks')
            ->where('remarks', 'LIKE', '%Encoded by HR%')
            ->orderBy('dFrom', 'asc')
            ->get();

        foreach ($suspension as $sus_details) {

            $remarks = explode('on', trim($sus_details->remarks));
            $violation = EmployeeViolations::find($sus_details->headuid);

            if (!empty($violation)) {
                $data = (array) [
                    'DateFiled' => date('Y-m-d', strtotime($remarks[1])),
                    'susDates' => $sus_details->dFrom,
                    'Reason' => $violation?->violationtype,
                    'RecordNo' => $sus_details->headuid,
                    'FinalStatus' => 1,
                    'forwardto' =>  null,
                    'EmpId' => $sus_details->empid,
                ];

                SuspensionEntry::create($data);
            }
        }
    }
}
