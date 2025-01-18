<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Other\Menu;
use App\Models\Other\PersonToNotify;
use App\Models\PayrollExtraction\tEmployee;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuCreatorCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function UACShow(string $empid)
    {
        $array = array();

        $menu = Menu::select('menu_id')->where('emp_id', '=', $empid)->first();

        if (!empty($menu)) {
            $codes = explode(",", $menu->menu_id);

            foreach ($codes as $key => $value) {
                array_push($array, ['code' => $value]);
            }

            return response()->json($array);
        }

        return response()->json([]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'codes' => 'required',
            'Employee' => 'required',
            "Branches" => 'required',
            "PayFreq" => 'required',
        ]);

        if ($request->Branches == '') {
            $division = EmployeeInformation::select('BrLoc')
                ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
                ->where('EmpID', '=', $request->Employee)
                ->first();

            if (!empty($division)) {
                $request['Branches'] = $division->BrCode;
            }
        }

        Menu::updateOrCreate(
            ['emp_id' => $request->Employee],
            [
                'menu_id' => $request->codes,
                'division' => $request->Branches,
                'payfreq' => $request->PayFreq,
                'access_level' => $request?->user_access,
                'modified_by' => $request->UserID,
                'modified_at' => date('Y-m-d H:i:s'),
            ]
        );

        return response()->json(['message' => 'You have successfully updated this user`s access.'], 200);
    }

    public function show(string $empid)
    {
        $array = array();

        $is_hrmd = 0;

        $menu = Menu::select('menu_id')->where('emp_id', '=', $empid)->first();

        $ee_data = tEmployee::where('eRem', '=', 'Active')
            ->where('EmpID', '=', $empid)
            ->first();

        if (!empty($ee_data)) {
            if (trim($ee_data->Department) == 'HRMD') {
                $is_hrmd = 1;
            }

            if (trim($ee_data->Department) == 'Central HRD') {
                $is_hrmd = 2;
            }

            if (!empty($menu)) {
                $codes = explode(",", $menu->menu_id);

                foreach ($codes as $key => $value) {
                    array_push($array, ['code' => $value]);
                }

                return response()->json(['message' => 'Log in Success', 'uac' => $array, 'empid' => $empid, 'isHR' => $is_hrmd, 'name' => trim($ee_data->Wname)]);
            } else {
                $uac_empty = [];

                if ($empid == "4003") {
                    $is_hrmd = 1;
                    array_push($uac_empty, ['code' => '500600', 'code' => '800200']);
                }

                return response()->json(['message' => 'Log in Success', 'uac' => $uac_empty, 'empid' => $empid, 'isHR' => $is_hrmd, 'name' => trim($ee_data->Wname)]);
            }
        }

        return response()->json(['message' =>
        'We\'re sorry, User has no access.'], 400);
    }

    public function show2(string $empid)
    {
        $array = array();

        $is_hrmd = 0;

        $menu = Menu::select('hr_user_access_menu.menu_id', 'hr_user_access_menu.emp_id', 'hr_user_access_menu.access_level', DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),)
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'hr_user_access_menu.emp_id')
            ->where('emp_id', '=', $empid)->first();

        if (!empty($menu)) {
            $codes = explode(",", $menu->menu_id);

            foreach ($codes as $key => $value) {
                array_push($array, ['code' => $value]);
            }

            return response()->json(['message' => 'Log in Success', 'uac' => $array, 'empid' => $menu->emp_id, 'access_level' => $menu->access_level, 'name' => trim($menu->Wname)]);
        }


        return response()->json(['message' =>
        'We\'re sorry, User has no access.'], 400);
    }

    public function personsToNotify()
    {
        $data = PersonToNotify::all()->toArray();

        return response()->json($data);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'empid' => 'required',
        ]);

        $ee_to_notify = PersonToNotify::find($id);
        try {
            $ee_to_notify->update(['empid' => $request->empid]);

            return response()->json(['message' => 'Success']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
