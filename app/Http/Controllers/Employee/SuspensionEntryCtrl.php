<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\SuspensionEntry;
use App\Models\Libraries\LBUsers;
use App\Models\Other\Notification;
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
        $data = SuspensionEntry::select(DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->get();

        return response()->json($data, 200);
    }

    public function getSusAppr($empid)
    {
        $data = SuspensionEntry::select(DB::raw('tEmployee.wname as Full_name'), 'tEmployee.EmpID', 'FinalStatus as status')
            ->leftJoin('tEmployee', 'tLBT_SuspensionHist.EmpId', '=', 'tEmployee.EmpID')
            ->where('tLBT_SuspensionHist.EmpId', '=', $empid)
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
            ->where('penalty', 'like', '%SUSPENSION%')
            ->where('susdates', '=', '')
            ->where('tEmployee.eRem', '=', 'Active')
            ->distinct('tViolation.empid')
            ->orderBy('tViolation.empid', 'desc')
            ->get();

        return response()->json($violators, 200);
    }

    public function getViolationOfEmployee(string $EmpID)
    {
        $violations = EmployeeViolations::select('UniqueId', 'penalty', 'violationtype', 'description', 'vdate')
            ->leftJoin('tEmployee', 'tViolation.empid', '=', 'tEmployee.EmpID')
            ->where('tViolation.empid', '=', $EmpID)
            ->where('susdates', '=', '')
            ->where('penalty', 'like', '%SUSPENSION%')
            ->orderBy('vdate', 'desc')
            ->get();

        return response()->json($violations, 200);
    }

    public function getSuspensionDates(string $headuid)
    {
        $suspensions = EmployeeSuspensions::where('headuid', '=', $headuid)
            ->orderBy('dFrom', 'asc')
            ->get();

        return response()->json($suspensions, 200);
    }

    public function checkIfAlreadySet(string $id)
    {
        $forApproval = SuspensionEntry::where('RecordNo', '=', $id)
            ->where('susdates', '!=', '')
            ->first();

        $violationData = EmployeeViolations::where('UniqueId', '=', $id)
            ->where('susdates', '!=', '')
            ->first();

        if ($forApproval->FinalStatus == 1 || $violationData->susdates != '') {
            return response()->json(['Suspension Dates were already set and approved.']);
        } elseif (
            $forApproval->FinalStatus == 0
        ) {
            return response()->json(['Suspension Dates is pending for Approval.']);
        }
    }
}
