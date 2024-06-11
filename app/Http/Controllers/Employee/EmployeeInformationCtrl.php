<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeDependents;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\PayrollExtraction\ZXBSAmt;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeInformationCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'EmpID' => ['required', 'unique:tEmployee'],
        'atmAcctNum' => ['unique:tEmployee'],
    ];

    protected $update_rules = [
        'atmAcctNum' => ['unique:tEmployee'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate Employee ID!',
        'EmpID.unique' => 'Employee ID already exists, please check and try again.',
        'atmAcctNum.unique' => 'ATM account number already exists, please check and try again.'
    ];

    public function index()
    {
        $all_employees = EmployeeInformation::select('EmpID', DB::raw('RTRIM(tEmployee.wname) as name'), DB::raw('RTRIM(tEmployee.Positn) as position'), DB::raw('RTRIM(tEmployee.Division) as division'), 'dHired', DB::raw('RTRIM(tEmployee.eRem) as status'))
            ->where('EmpID', '<', 4000)
            ->orderBy('EmpID', 'desc')
            ->get();

        return response()->json($all_employees, 200);
    }

    public function dataForNonHR($EmpID)
    {
        $all_employees = EmployeeInformation::select('EmpID', DB::raw('RTRIM(tEmployee.wname) as name'), DB::raw('RTRIM(tEmployee.Positn) as position'), DB::raw('RTRIM(tEmployee.Division) as division'), 'dHired', DB::raw('RTRIM(tEmployee.eRem) as status'))
            ->where('EmpID', '=', $EmpID)
            ->orderBy('EmpID', 'desc')
            ->get();

        return response()->json($all_employees, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $EmpID)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $utilities = new HelpersCtrl();

        $primary_data = EmployeeInformation::leftJoin('tEducation', 'tEducation.EmpId', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', $EmpID)
            ->first();

        $temporaryBranch = TemporaryBranchAssignment::select('Division')
            ->where('status', 0)
            ->where('EmpID', $EmpID)
            ->orderBy('id', 'desc')
            ->first();

        $primary_data->Dependents = EmployeeDependents::select('uid as no', 'DepName', 'DepRelation', 'DepDOB', 'remarks')
            ->where('EmpId', $EmpID)
            ->orderBy('uid', 'asc')
            ->get();

        $service_data = $utilities->getInfoBetweenDate($primary_data->dHired, is_null($primary_data->separatedate) ? date('Y-m-d') : $primary_data->separatedate);

        $primary_data->YearsInService = $service_data->y > 0 ? ($service_data->y . ' year(s) and ' . $service_data->m . ' month(s)') : $service_data->m . ' month(s)';

        $primary_data->TempBranch = !is_null($temporaryBranch) ? $temporaryBranch->Division : 'Not Assigned';

        $salary = ZXBSAmt::find($EmpID);

        $primary_data->BSAmt = '₱ ' . number_format($salary->BSAmt, 2);

        return response()->json(['primary' => $primary_data], 200);
    }

    public function getLatestEmployeeID()
    {
        $last_num = DB::connection('sqlsrv')
            ->table('tLastNum')
            ->max(DB::raw('CAST(lastempnum as int)'));

        return response()->json($last_num + 1);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $EmpID)
    {

        $history_data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'UPDATING Employee Information with ID # ' . $EmpID,
            'UserID' => $EmpID,
        ];

        $validator = Validator::make($request->all(), $this->update_rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $employee_primary_data = EmployeeInformation::find($EmpID);

            $employee_primary_data->update($request->all());

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the employee details!"]);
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
