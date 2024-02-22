<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\tEmployeeStatus;
use Illuminate\Http\Request;

class EmployeeStatusCtrl extends Controller
{

    public function index()
    {
        $final = array();

        $data = EmployeeInformation::select('EmpID', 'wname', 'division', 'payfreq', 'payco', 'eRem')
            ->where('empid', '<=', 3000)
            ->orderBy('EmpID', 'asc')
            ->get();

        foreach ($data as $value) {
            $data = (array) [
                'EmpID' => trim($value['EmpID']),
                'wname' => trim($value['wname']),
                'division' => trim($value['division']),
                'payfreq' => trim($value['payfreq']),
                'payco' => trim($value['payco']),
                'eRem' => trim($value['eRem']),
            ];

            array_push($final, $data);
        }

        return response()->json($final);
    }

    public function show(string $empid)
    {
        $final_data = array();

        $data = tEmployeeStatus::where('empid', '=', $empid)
            ->orderBy('uid', 'desc')
            ->get();

        if (count($data) >= 1) {
            foreach ($data as $value) {

                $status = (array) [
                    'remarks' => trim($value['remarks']),
                    'payrollcutoff' => $value['payrollcutoff'],
                    'include' => $value['include'],
                    'exclude' => $value['exclude'],
                    'reason' => trim($value['reason']),
                    'in_payroll' => $value['in_payroll'],
                ];

                array_push($final_data, $status);
            }
        }

        return response()->json($final_data);
    }
}
