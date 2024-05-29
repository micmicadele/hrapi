<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\SuspensionEntry;
use App\Models\Libraries\LBUsers;
use App\Models\Other\Notification;
use Exception;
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
        $data = SuspensionEntry::select('RecordNo', DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->orderBy('UniqueId', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function getSusAppr($empid)
    {
        $data = SuspensionEntry::select('RecordNo', DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('tLBT_SuspensionHist.EmpId', '=', $empid)
            ->orderBy('UniqueId', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        //get approvers
        $approvers = LBUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $request->EmpID)
            ->first();

        $first_approver = 0;

        if ($approvers->Supervisor !== 0) {
            $first_approver = $approvers->Supervisor;
        } elseif ($approvers->Manager !== 0) {
            $first_approver = $approvers->Manager;
        } elseif ($approvers->Executive1 !== 0) {
            $first_approver = $approvers->Executive1;
        } elseif ($approvers->Executive2 !== 0) {
            $first_approver = $approvers->Executive2;
        } elseif ($approvers->Executive3 !== 0) {
            $first_approver = $approvers->Executive3;
        }

        $data = (array) [
            'DateFiled' => date('Y-m-d h:i:s'),
            'susDates' => join(',', $request->susDates),
            'Reason' => $request->ViolationID['description'],
            'RecordNo' => $request->ViolationID['UniqueId'],
            'FinalStatus' => 0,
            'forwardto' => $first_approver,
            'EmpId' => $request->EmpID,
        ];

        $is_set = $this->checkIfAlreadySet($data['RecordNo']);

        if (!empty($is_set)) {
            return $is_set;
        }

        try {
            if ($request->is_hr == false) {
                $isCreated = SuspensionEntry::create($data);

                if ($isCreated) {
                    Notification::create([
                        'EmpID' =>  $first_approver,
                        'transaction_id' => $isCreated->id,
                        'transaction_type' => '8',
                        'remarks' => 'Suspension Entry for Approval!',
                        'status' => 0,
                    ]);
                }

                return response()->json(['message' => 'Suspension dates has been saved and is set for approval.'], 200);
            } else {

                foreach ($request->SuspensionDates as $value) {
                    $sus = (array) [
                        'empid' => $request->EmpID,
                        'dFrom' => date('Y-m-d', strtotime($value['date'])),
                        'dTo' => date('Y-m-d', strtotime($value['date'])),
                        'remarks' => 'Encoded by HR with ID ' . $request->hr_emp_id,
                        'done' => 0,
                        'headuid' => $request->ViolationID['UniqueId'],
                    ];

                    $isCreated = EmployeeSuspensions::create($sus);
                }

                $violation = EmployeeViolations::find($request->ViolationID['UniqueId']);

                $violation->update(['susdates' => $data['susDates']]);

                return response()->json(['message' => 'Suspension dates has been saved.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getEmployeesWithViolation()
    {
        $violators = EmployeeViolations::select('tViolation.empid', DB::raw('RTRIM(tEmployee.wname) as name'))
            ->leftJoin('tEmployee', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('penalty', 'like', '%CALENDAR DAY SUSPENSION%')
            ->where('susdates', '=', '')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tViolation.cancel', '!=', 1)
            ->distinct('tViolation.empid')
            ->orderBy('name', 'asc')
            ->get();

        return response()->json($violators, 200);
    }

    public function getViolationOfEmployee(string $EmpID)
    {
        $final_array = array();

        $violations = EmployeeViolations::select('UniqueId', 'penalty', 'violationtype', 'description', 'vdate')
            ->leftJoin('tEmployee', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('tViolation.empid', '=', $EmpID)
            ->where('penalty', 'like', '%CALENDAR DAY SUSPENSION%')
            ->whereDate('memoserved', '<', date('Y-m-d'))
            ->where('cancel', '!=', 1)
            ->orderBy('vdate', 'desc')
            ->get();

        foreach ($violations as $viol) {
            $filed_suspensions = EmployeeSuspensions::select(DB::raw('CAST(dFrom as date) as date'), 'uid as id', 'done')
                ->where('headuid', '=', $viol->UniqueId)
                ->orderBy('dFrom', 'asc')
                ->get();

            $penalty = explode(' ', $viol->penalty);

            if (((int) $penalty[0] < count($filed_suspensions)) || count($filed_suspensions) == 0) {
                $viol->SuspensionDates = $filed_suspensions;

                array_push($final_array, $viol);
            }
        }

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
            DB::raw('(SELECT RTRIM(Wname) from tEmployee where tEmployee.EmpID = tLBT_SuspensionHist.EmpId) as Employee'),
            DB::raw('(SELECT RTRIM(Wname) from tEmployee where tEmployee.EmpID = tLBT_SuspensionHist.forwardto) as Approver'),
            'tLBT_SuspensionHist.*'
        )
            ->where('RecordNo', '=', $headuid)
            ->first();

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
        $next_approver = (array) [
            '350' => '176',
            '176' => '413',
            '413' => '5',
        ];

        try {
            foreach ($request->Data as $value) {
                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                $sus = SuspensionEntry::find($id);

                $status = 0;
                $approver = $value['approver'];


                if ($value['approver'] == 5 && $value['action'] == 'Approved') {
                    $status = 1;
                    $ee_details = SuspensionEntry::find($sus->empId);

                    $ee_details->update(['BSalary' => 0]);

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Cancelled') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    //update notif
                    Notification::where('transaction_type', '=', 7)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }


                $sus->update(['approved' => $approver] + ['status' => $status]);
            }


            return response()->json(['message' => 'Calamity fund dismemberment request has been ' . $request->action]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkIfAlreadySet(string $id)
    {
        $forApproval = SuspensionEntry::where('RecordNo', '=', $id)
            ->where('susdates', '!=', '')
            ->first();

        $violationData = EmployeeViolations::where('UniqueId', '=', $id)
            ->where('susdates', '!=', '')
            ->first();

        if (!empty($forApproval) && ($forApproval?->FinalStatus == 1 || $violationData?->susdates != '')) {
            return response()->json(['message' => 'Suspension Dates were already set' . $forApproval?->FinalStatus == 1 ? 'and approved.' : '.'], 400);
        } elseif (!empty($forApproval) && ($forApproval?->FinalStatus == 0)) {
            return response()->json(['message' => 'Suspension Dates is pending for Approval.'], 400);
        }
    }
}
