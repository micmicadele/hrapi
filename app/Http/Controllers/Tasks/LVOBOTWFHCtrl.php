<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LeaveHistory;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\PayMaster;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class LVOBOTWFHCtrl extends Controller
{

    public function getEmployees($userID)
    {
        $user_details = EmployeeInformation::select('Department', 'LevelID', 'Division', 'Department')
            ->where('EmpID', $userID)
            ->first();

        $query = EmployeeInformation::select('EmpID', 'Wname')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000);

        if ($user_details->Department == 'HRMD') {
            $employees = $query->get();
        } elseif ($user_details->LevelID <= 2) {
            if ($user_details->Division != 'Eternal Gardens - Head Office') {
                $Division = explode('-', $user_details->Division);
                $employees = $query
                    ->where('Division', 'like', '%' . trim($Division[1]) . '%')
                    ->get();
            } else {
                $employees = $query
                    ->where('Department', '=', $user_details->Department)
                    ->get();
            }
        } else {
            $employees = $query
                ->where('EmpID', '=', $userID)
                ->where('Department', '=', $user_details->Department)
                ->get();
        }


        return response()->json($employees);
    }

    public function delete(Request $request)
    {

        //check if payroll is posted
        $is_posted = PayMaster::select('empid')
            ->where('pmonth', '=', '')
            ->where('pyear', '=', '')
            ->first();

        if (!empty($is_posted)) {
            return response()->json(['message' => 'Action is cancelled, Payroll is already posted!']);
        }

        //check if with finalized dtr
        $is_finalized = DTRFinal::select('empid')
            ->where('pmonth', '=', '')
            ->where('pyear', '=', '')
            ->first();

        if (!empty($is_finalized)) {
            return response()->json(['message' => 'Action is cancelled, DTR is already finalized!']);
        }


        //check all necessary.
        //add history
        //remove from lvmgt and lvhistory
    }


    public function show(Request $request)
    {
        try {

            $data = $this->getDetails($request);

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function print(string $empid, $date_from, $date_to, $type)
    {
        //
        $params = (object) [
            'empid' => $empid,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'type' => $type,
        ];

        $data = $this->getDetails($params);

        //view
        return $data;
    }


    public function getDetails($data)
    {
        $data =  LeaveHistory::where('empid', $data->empid)
            ->where('LvType', $data->type)
            ->orderBy('dFrom')
            ->get();

        return $data;
    }
}
