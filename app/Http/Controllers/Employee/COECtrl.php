<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\CertificateOfEmployment;
use App\Models\Employee\EmployeeInformation;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\ZXBSAmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class COECtrl extends Controller
{
    protected $rules = [
        'empId' => ['required'],
        'reason' => ['required', 'string', 'max:105'],
        'type' => ['required'],

    ];

    protected $messages = [
        'empId.required' => 'Please indicate employee!',
        'reason.required' => 'Please indicate reason!',
        'type.required' => 'Please indicate Type!',

    ];
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        $data = CertificateOfEmployment::select('tCoe.*', 'tEmployee.Wname')
            ->join('tEmployee', 'tCoe.empId', '=', 'tEmployee.EmpID')
            ->orderBy('tCoe.id', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $invalid_words = (array) [
            'Employment',
            'employment',
            'Work',
            'work',
        ];

        foreach ($invalid_words as $value) {
            if (str_contains($request->reason, $value)) {
                return response()->json(['message' => "Your reason is invalid, please try again!"], 400);
                break;
            }
        }

        if (str_contains($request->reason, 'Employment') || str_contains($request->reason, 'Work')) {
            return response()->json(['message' => "Your reason is invalid, please try again!"], 400);
        }

        $isCreated = CertificateOfEmployment::create($request->all());

        if ($isCreated) {
            if ($request->is_hr == false) {
                $hr_personnel = PersonToNotify::where('feature', '=', 3)->first();

                Notification::create([
                    'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                    'transaction_id' => $isCreated->id,
                    'transaction_type' => '4',
                    'remarks' => 'New COE Request!',
                    'status' => 0,
                ]);

                $staffInfo = tEmployee::select('LevelID')
                    ->where('EmpID', '=', $request->empId)
                    ->first();

                if (!empty($staffInfo) && $staffInfo?->LevelID <= 2) {
                    Notification::create([
                        'EmpID' => 350,
                        'transaction_id' => $isCreated->id,
                        'transaction_type' => '4',
                        'remarks' => 'New COE Request!',
                        'status' => 0,
                    ]);
                }
            }

            $response = [
                'message' => 'Certificate of Employment has been successfully saved',
            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to save. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $response = CertificateOfEmployment::find($id);

        if (!empty($response)) {
            return response()->json(['data' => $response], 200);
        }
        return response()->json(['message' => "NO DATA FOUND"], 400);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required'
        ]);

        $coe = CertificateOfEmployment::find($id);

        $isUpdated = $coe->update($request->all());

        if ($isUpdated) {
            Notification::where('transaction_type', '=', '4')
                ->where('transaction_id', '=', $id)
                ->update(['status' => 1]);

            $response = [
                'message' => 'Certificate of Employment has been successfully updated',

            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to update. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    public function getCoeByRequestor($id)
    {
        $data = CertificateOfEmployment::select('tCoe.*', 'tEmployee.Wname')
            ->leftJoin('tEmployee', 'tCoe.empId', '=', 'tEmployee.EmpID')
            ->where('tCoe.empId', '=', $id)
            ->orderBy('tCoe.id', 'desc')
            ->get();
        return response()->json($data, 200);
    }

    public function updateApproval(Request $request)
    {

        $request->validate([
            'id' => 'required',
            'status' => 'required',
            'approvedBy' => 'required'
        ]);

        $coe = CertificateOfEmployment::find($request->id);

        $isUpdated = $coe->update([
            'status' => $request->status,
            'approvedBy' => $request->approvedBy
        ]);

        if ($isUpdated) {
            $response = [
                'message' => 'Certificate of Employment has been successfully updated',

            ];

            return response()->json($response, 200);
        } else {
            $response = [
                'message' => 'Unable to update. Something went wrong',

            ];

            return response()->json($response, 400);
        }
    }

    public function printCoe($id, $empid)
    {
        $helper = new HelpersCtrl();

        $coe = CertificateOfEmployment::find($id);

        if (empty($coe)) {
            return response()->json(['message' => 'Certificate of Employment not found'], 404);
        }

        $employee = tEmployee::selectRaw('tEmployee.sex,tEmployee.LevelID, tEmployee.separatedate,tEmployee.positn,tEmployee.fname,tEmployee.lname,tEmployee.mname,tEmployee.suffix,tEmployee.dhired,tEmployee.payFreq,tEmployee.CStatus,tEmployee.division as busname')
            ->where('tEmployee.EmpID', $coe->empId)
            ->first();

        if (empty($employee)) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        $staffInfo = tEmployee::select('LevelID')
            ->where('Empid', '=', $empid)
            ->first();

        $salary = ZXBSAmt::where('EmpID', $coe->empId)->first();

        $prefixName = 'Ms.';

        if (trim($employee->CStatus) === 'Married' && trim($employee->sex) === 'Female') {
            $prefixName = 'Mrs.';
        } elseif (trim($employee->sex) === 'Male') {
            $prefixName = 'Mr.';
        }

        $hrmd = $helper->getEmployeeDetails(350);

        $canSee = false;

        if ($staffInfo->LevelID == 1) {
            $canSee = $employee->LevelID >= 1 && $employee->LevelID <= 4;
        } elseif ($staffInfo->LevelID == 2) {
            $canSee = $employee->LevelID >= 2 && $employee->LevelID <= 4;
        } elseif ($staffInfo->LevelID == 3 || $staffInfo->LevelID == 4) {
            $canSee = $employee->LevelID >= 3 && $employee->LevelID <= 4;
        }

        $employee->salary = $canSee ? ($salary->BSAmt ? $salary->BSAmt : 0) : 0;
        $employee->prefixName = $prefixName;

        $employee->hrmd_pos = $hrmd->Positn ? $hrmd->Positn : '';
        $employee->hrmd = $hrmd->FullName ? $hrmd->FullName : '';

        $currentDate = Carbon::now();

        $pdf = Pdf::loadView('COE.print_coe', [
            'coe' => $coe,
            'employee' => $employee,
            'currentDate' => $currentDate,
        ])->setPaper('letter', 'portrait');

        return $pdf->stream("CERTIFICATE_OF_EMPLOYMENT_ID_" . $coe->empId . "_" . $id . ".pdf");
    }
}
