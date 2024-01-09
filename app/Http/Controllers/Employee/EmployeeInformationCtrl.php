<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeInformationCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
       'EmpID' => ['required', 'unique:tEmployee'],
       'atmAcctNum' => ['unique:tEmployee'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate Employee ID!',
        'EmpID.unique' => 'Employee ID already exists, please check and try again.',
        'atmAcctNum.unique' => 'ATM account number already exists, please check and try again.'
    ];


    public function index()
    {
        $all_employees = EmployeeInformation::select('EmpID', DB::raw('RTRIM(tEmployee.wname) as name'), DB::raw('RTRIM(tEmployee.Positn) as position'), DB::raw('RTRIM(tEmployee.Division) as division'), 'dHired', 'eRem')
            ->where('EmpID', '<', 4000)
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
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
