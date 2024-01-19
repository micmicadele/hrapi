<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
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
        $primary_data = EmployeeInformation::find($EmpID);
        $ee_education = EmployeeEducation::find($EmpID);
        $salary = ZXBSAmt::find($EmpID);

        return response()->json(['primary' => $primary_data, 'education' => $ee_education, 'salary' => $salary], 200);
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
