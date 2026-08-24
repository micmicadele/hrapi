<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\ExcelImportService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\SalaryHistory;
use App\Models\PayrollExtraction\ZXBSAmt;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeSalaryEntryCtrl extends Controller
{
    protected $rules = [
        'BSAmt' => ['required', 'numeric'],
        'ECOLA' => ['required', 'numeric'],
        'AllowT' => ['required', 'numeric'],
        'TShield' => ['required', 'numeric'],
        'ktf_investment' => ['required', 'numeric'],
        'atmgroup' => ['required'],
    ];

    protected $messages = [
        'BSAmt.numeric' => 'Basic Salary value must be a number!',
        'ECOLA.numeric' => 'ECOLA value must be a number!',
        'AllowT.numeric' => 'Allowance value must be a number!',
        'TShield.numeric' => 'Tax Shield value must be a number!',
        'ktf_investment.numeric' => 'KTF Investor value must be a number!',
    ];

    protected $bsamt = [
        'TShield',
        'AllowT',
        'ECOLA',
        'BSAmt',
        'UserID',
    ];

    protected $ktf = [
        'ktf_investment',
        'PayrollCutoff',
        'atmgroup',
    ];

    public function index()
    {
        $final = array();

        $data = EmployeeInformation::select('EmpID', 'wname', 'division', 'payfreq', 'payco', 'eRem', 'payrollinclusion', 'LevelID')
            ->where('empid', '<=', 3000)
            ->where('eRem', '=', 'Active')
            ->orderBy('EmpID', 'asc')
            ->get();

        foreach ($data as $value) {
            $data = (array) [
                'EmpID' => trim($value['EmpID']),
                'wname' => trim($value['wname']),
                'division' => trim($value['division']),
                'payfreq' => trim($value['payfreq']),
                'payco' => trim($value['payco']),
                'status' => (int) $value['payrollinclusion'],
                'LevelID' => $value['LevelID'],
                'eRem' => trim($value['eRem']),
            ];

            array_push($final, $data);
        }

        return response()->json($final);
    }
    /**
     * Display the specified resource.
     */
    public function show(string $EmpID)
    {
        $employee_data = EmployeeInformation::select(
            'tEmployee.EmpID',
            'Wname',
            'Positn',
            'Division',
            'Department',
            'atmgroup',
            'ktf_investment',
            'zxBSAmt.BSAmt',
            'zxBSAmt.ECOLA',
            'zxBSAmt.AllowT',
            'zxBSAmt.TShield',
            'PayrollCutoff',
        )
            ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->first();

        if (!empty($employee_data)) {

            $data = (object) [
                'EmpID' => trim($employee_data->EmpID),
                'Wname' => trim($employee_data->Wname),
                'Positn' => trim($employee_data->Positn),
                'Division' => trim($employee_data->Division),
                'Department' => trim($employee_data->Department),
                'atmgroup' => $employee_data->atmgroup,
                'ktf_investment' => $employee_data->ktf_investment,
                'BSAmt' => $employee_data->BSAmt,
                'ECOLA' => $employee_data->ECOLA,
                'AllowT' => $employee_data->AllowT,
                'TShield' => $employee_data->TShield,
                'PayrollCutoff' => $employee_data->PayrollCutoff
            ];

            return response()->json(['data' => $data]);
        }
    }

    public function viewInfo(string $EmpID)
    {
        $level = (array) [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank and File',
            4.1 => 'Consultant',
        ];

        $employee_data = EmployeeInformation::select(
            'tEmployee.EmpID',
            'Wname',
            'LevelID',
            'Positn',
            'dHired',
            'Division',
            'Department',
            'PayrollCutoff',
            'atmgroup',
            'ktf_investment',
            'zxBSAmt.BSAmt',
            'zxBSAmt.ECOLA',
            'zxBSAmt.AllowT',
            'zxBSAmt.TShield'
        )
            ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->first();

        if (!empty($employee_data)) {

            $data = (object) [
                'EmpID' => trim($employee_data->EmpID),
                'Name' => trim($employee_data->Wname),
                'Position' => trim($employee_data->Positn),
                'dHired' => date('Y-m-d', strtotime($employee_data->dHired)),
                'Division' => trim($employee_data->Division),
                'Department' => trim($employee_data->Department),
                'AtmGroup' => $employee_data->atmgroup == 1 ? 'EGMPC' : 'BVMPC',
                'KTF_Investment' => $employee_data->ktf_investment,
                'BasicSalary' => $employee_data->BSAmt,
                'ECOLA' => $employee_data->ECOLA,
                'Allowance' => $employee_data->AllowT,
                'TShield' => $employee_data->TShield,
                'PayrollCutoff' => is_null($employee_data->PayrollCutoff) ? 'Not Indicated' : date('Y-m-d', strtotime($employee_data->PayrollCutoff)),
                'Level' => $level[$employee_data->LevelID],
            ];

            return response()->json($data);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $EmpID)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub Salary Entry',
            'action_type' => 'Edited Salary of ' . $EmpID,
            'UserID' => $request?->UserID,
            'employee' => $EmpID,
            'transaction_date' => date('Y-m-d'),
        ];

        app(TransactionHistoryService::class)->record($history_data);

        try {
            $ktf_investors = EmployeeInformation::find($EmpID);
            $bs_amt = ZXBSAmt::find($EmpID);

            //save history of updating
            SalaryHistory::create([
                'EmpID' => $bs_amt->EmpID,
                'BSAmt' => $bs_amt->BSAmt,
                'ECOLA' => $bs_amt->ECOLA,
                'AllowT' => $bs_amt->AllowT,
                'TShield' => $bs_amt->TShield,
                'GPTD' => $bs_amt->GPTD,
                'GROSS' => $bs_amt->GROSS,
                'WTTD' => $bs_amt->WTTD,
            ]);

            $ktf_investors->update($request->only($this->ktf));
            $bs_amt->update($request->only($this->bsamt));

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the payroll details of " . trim($this->formatString($ktf_investors->Lname)) . ', ' . trim($this->formatString($ktf_investors->Fname)) . '!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function formatString(string $string)
    {
        $lower_case = strtolower($string);

        $val = ucwords($lower_case);

        return $val;
    }

    public function uploadRecords(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'empid',
            'salary',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'EmpID' => (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null),
                    'BSAmt' => (is_array($data) && isset($data['salary'])) ? $data['salary'] : (is_object($data) && isset($data->salary) ? $data->salary : null),
                ];

                $EmpID = $data_array['EmpID'];

                if ($EmpID == null) {
                    continue;
                }

                $bs_amt = ZXBSAmt::find($EmpID);

                $isOverride = false;

                $isOverride = $request->has('isOverride') ? $request->input('isOverride') : true;

                if (!empty($bs_amt) || !$isOverride) {
                    //save history of updating
                    SalaryHistory::create([
                        'EmpID' => $bs_amt->EmpID,
                        'BSAmt' => $bs_amt->BSAmt,
                        'ECOLA' => $bs_amt->ECOLA,
                        'AllowT' => $bs_amt->AllowT,
                        'TShield' => $bs_amt->TShield,
                        'GPTD' => $bs_amt->GPTD,
                        'GROSS' => $bs_amt->GROSS,
                        'WTTD' => $bs_amt->WTTD,
                    ]);

                    $bs_amt->update(['BSAmt' => round(str_replace(',', '', trim($data_array['BSAmt'])), 2)]);
                }
            }

            return response()->json(['message' => 'Salaries has been successfully updated!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
