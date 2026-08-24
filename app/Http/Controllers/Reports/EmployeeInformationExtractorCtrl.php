<?php

namespace App\Http\Controllers\Reports;

use App\Services\Common\TransactionHistoryService;
use App\Services\Common\DateDifferenceService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class EmployeeInformationExtractorCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $final_array = array();

        $level = (array) [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank and File',
            4.1 => 'Consultant',
        ];

        $employee_primary_data = EmployeeInformation::select('LevelID', 'Division', 'PayCo', 'wname', 'Positn', 'dHired', 'separatedate', 'TIN', 'HAddr')
            ->where('EmpID', '<=', 3000)
            ->orderBy('wname')
            ->get();

        foreach ($employee_primary_data as $value) {

            $yearsInService = 'Not Defined';
            if (!empty($value['dHired'])) {
                $years = app(DateDifferenceService::class)->between(
                    $value['dHired'],
                    isset($value['separatedate']) ? date('Y-m-d', strtotime($value['separatedate'])) : date('Y-m-d')
                );
                $yearsInService = $years->y . ' year(s) and ' . $years->m . ' month(s).';
            }

            $data = (array) [
                'Division' => trim($value['Division']),
                'Paying_Company' => trim($value['PayCo']),
                'Full_Name' => trim($value['wname']),
                'Position' => trim($value['Positn']),
                'Date_Hired' => !empty($value['dHired']) ? date('Y-m-d', strtotime($value['dHired'])) : 'Not Defined',
                'Separate_Date' => isset($value['separatedate']) ? date('Y-m-d', strtotime($value['separatedate'])) : 'Active',
                'Years_In_Service' => $yearsInService,
                'Level' => $value['LevelID'] ? $level[$value['LevelID']] : 'Not Defined',
                'TIN' => trim($value['TIN']) ? '# - ' . $value['TIN'] : 'Not Defined',
                'HAddr' => trim($value['HAddr']) ? $value['HAddr'] : 'Not Defined',
            ];

            array_push($final_array, $data);
        }


        return response()
            ->json($final_array);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Extract Information for ' . ($request->Branches == '' ? 'All Branches' : $request->Branches),
            'UserID' => $request->EmpID,
        ];

        $level = (array) [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank and File',
            4.1 => 'Consultant',
        ];

        $final_array = array();

        try {

            //get level id of current user

            $user = EmployeeInformation::select('LevelID')
                ->where('EmpID', '=', $request->userID)
                ->first();

            if (empty($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized Access!'
                ]);
            }

            app(TransactionHistoryService::class)->record($history_data);

            $query = EmployeeInformation::select('tEmployee.LevelID', 'tEmployee.Division', 'tEmployee.PayCo', 'tEmployee.wname', 'tEmployee.Positn', 'tEmployee.dHired', 'tEmployee.separatedate', 'tEmployee.TIN', 'tEmployee.HAddr', 'ZXBSAmt.BSAmt', 'tEmployee.LevelID')
                ->leftJoin('ZXBSAmt', 'tEmployee.EmpID', '=', 'ZXBSAmt.EmpID')
                ->where('tEmployee.EmpID', '<=', 4000)
                ->where('tEmployee.eRem', '=', $request->active);

            if ($request->Branches != '') {
                $query->where('tEmployee.Branch', '=', $request->Branches);
            }

            $employee_primary_data = $query->orderBy('tEmployee.wname')
                ->get();

            foreach ($employee_primary_data as $value) {

                $yearsInService = 'Not Defined';
                if (!empty($value['dHired'])) {
                    $years = app(DateDifferenceService::class)->between(
                        $value['dHired'],
                        isset($value['separatedate']) ? date('Y-m-d', strtotime($value['separatedate'])) : date('Y-m-d')
                    );
                    $yearsInService = $years->y . ' year(s) and ' . $years->m . ' month(s).';
                }

                if ((int) $user->LevelID > $value['LevelID']) {
                    $value['BSAmt'] = 0.00;
                }

                $data = (array) [
                    'Division' => trim($value['Division']),
                    'Paying_Company' => trim($value['PayCo']),
                    'Full_Name' => trim($value['wname']),
                    'Position' => trim($value['Positn']),
                    'Date_Hired' => !empty($value['dHired']) ? date('Y-m-d', strtotime($value['dHired'])) : 'Not Defined',
                    'Separate_Date' => isset($value['separatedate']) ? date('Y-m-d', strtotime($value['separatedate'])) : 'Active',
                    'Years_In_Service' => $yearsInService,
                    'Level' => $value['LevelID'] ? $level[$value['LevelID']] : 'Not Defined',
                    'TIN' => trim($value['TIN']) ? '#' . $value['TIN'] : 'Not Defined',
                    'HAddr' => trim($value['HAddr']) ? $value['HAddr'] : 'Not Defined',
                    'Salary' => $request->params == 'With Salary' ? number_format($value['BSAmt'], 2, '.', ',') : 0.00,
                ];


                array_push($final_array, $data);
            }


            return response()
                ->json(['message' => "Records found!", 'data' => $final_array]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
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
