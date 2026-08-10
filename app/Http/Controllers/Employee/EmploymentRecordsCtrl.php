<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\ExcelImportService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmploymentRecords;
use App\Models\Employee\ProRate;
use App\Models\Employee\SalaryHistory;
use App\Models\PayrollExtraction\ZXBSAmt;
use App\Services\Employee\EmployeeDocumentPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmploymentRecordsCtrl extends Controller
{
    protected $rules = [
        'EmpId' => ['required',],
        'dFrom' => ['required'],
        'CoName'  => ['required'],
        'division' => ['required'],
        'Department' => ['required'],
        'Positn' => ['required'],
        'Salary' => ['required'],
        'Remarks' => ['required'],
    ];

    protected $messages = [
        'EmpId.required' => 'Please indicate employee!',
        'dFrom.required' => 'Please indicate date!',
        'CoName.required' => 'Please indicate company name!',
        'division.required' => 'Please indicate division!',
        'Department.required' => 'Please indicate department!',
        'Positn.required' => 'Please indicate position!',
        'Salary.required' => 'Please indicate salary!',
        'Remarks.required' => 'Please indicate remarks!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($EmpID, $UserID)
    {
        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $UserID)
            ->first();

        $data = EmploymentRecords::selectRaw(
            "
                tEmployment.uid,
                tEmployment.EmpId,
                tEmployee.LevelID,
                CAST(tEmployment.dFrom as date) as dFrom,
                RTRIM(tEmployment.CoName) as CoName,
                COALESCE(RTRIM(tEmployment.division), 'Not Indicated') as division,
                RTRIM(tEmployment.Department) as Department,
                RTRIM(tEmployment.Positn) as Positn,
                RTRIM(tEmployment.Remarks) as Remarks,
                tEmployment.Salary as Salary_to_Show
            "
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployment.EmpId')
            ->where('tEmployment.EmpId', '=', $EmpID)
            ->where('tEmployment.edited', '=', '0')
            ->orderBy('tEmployment.uid', 'desc')
            ->get();

        foreach ($data as $val) {

            $levelIDtoUse = (int) $user?->LevelID == 4 ? 3 : (int) $user?->LevelID;

            if ($levelIDtoUse > (int) $val->LevelID) {
                $val->Salary_to_Show = 0;
            }
        }

        return response()->json($data);
    }

    public function show($EmpID)
    {
        $data = EmployeeInformation::select(
            'lbBranch.Company as CoName',
            'tEmployee.Division as division',
            'tEmployee.Department',
            'tEmployee.Positn',
        )
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->first();

        if (!empty($data)) {
            return response()->json($data);
        }

        return response()->json(['message' => "NO DATA FOUND"], 400);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //save
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Employment Record Entry for ID # ' . $request->EmpId,
            'UserID' => $request->UserID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            EmploymentRecords::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'lastupdated' => $request->UserID,
                    'lastupdatedon' => date('Y-m-d H:i:s'),
                ]
            );

            if ((float) $request->Salary > 0) {
                $current = ZXBSAmt::select('BSAmt')
                    ->where('EmpID', $request->EmpId)
                    ->first();

                ZXBSAmt::updateOrCreate(
                    ['EmpID' => $request->EmpId],
                    [
                        'EmpID' => $request->EmpId,
                        'BSAmt' => $request->Salary,
                        'UserID' => $request->UserID,
                        'UserDate' => date('Y-m-d H:i:s')
                    ]
                );

                if (!empty($current)) {
                    SalaryHistory::create(
                        [
                            'EmpID' => $current->EmpID,
                            'BSAmt' => $current->BSAmt,
                            'ECOLA' => $current->ECOLA,
                            'AllowT' => $current->AllowT,
                            'TShield' => $current->TShield,
                            'GPTD' => $current->GPTD,
                            'GROSS' => $current->GROSS,
                            'WTTD' => $current->WTTD,
                            'DWTD' => $current->DWTD,
                            'UserID' => $request->UserID,
                            'UserDate' => date('Y-m-d H:i:s')
                        ]
                    );
                }
            }

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()
                ->json(['message' => "You have successfully saved the employee record!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, $UserID)
    {
        $record = EmploymentRecords::find($id);

        if (empty($record)) {
            return response()->json(['message' => 'Record was not found, failed to remove record!'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            if (!is_null($record?->prorateid)) {
                $check = ProRate::find($record?->prorateid);

                if (!empty($check)) {
                    return response()->json(['message' => 'Removal of employment record was cancelled, detected pro rated data.'], 422);
                }
            }

            $record->update([
                'edited' => 'DELETED',
                'lastupdated' => $UserID,
                'lastupdatedon' => date('Y-m-d H:i:s')
            ]);

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Employment Record Removal for ID # ' . $record?->EmpId . ' and UID # ' . $id,
                'UserID' => $UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Deleted the record successfully!']);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function print($EmpID, $UserID)
    {
        return $this->streamEmploymentRecordPdf($EmpID, $UserID);
    }

    public function printPost(Request $request)
    {
        return $this->streamEmploymentRecordPdf(
            $request->EmpID ?? $request->empid ?? $request->employee_id,
            $request->UserID
        );
    }

    private function streamEmploymentRecordPdf($employeeId, $UserID)
    {
        if (blank($employeeId)) {
            return response()->json(['message' => 'Employee ID is required.'], 400);
        }

        set_time_limit(0);

        ini_set('memory_limit', '2G');

        $printData = app(EmployeeDocumentPrintService::class)->getEmploymentRecordPrintData($employeeId, $UserID);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('InfoSheet.Personnel_Record', [
            'head' => $printData['head'],
            'user' => $printData['user'],
            'records' => $printData['records'],
        ])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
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
            'from',
            'company',
            'division',
            'department',
            'position',
            'salary',
            'remarks',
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
                    'EmpId' => (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null),
                    'dFrom' => (is_array($data) && isset($data['from'])) ? $data['from'] : (is_object($data) && isset($data->from) ? $data->from : null),
                    'CoName' => (is_array($data) && isset($data['company'])) ? $data['company'] : (is_object($data) && isset($data->company) ? $data->company : null),
                    'division' => (is_array($data) && isset($data['division'])) ? $data['division'] : (is_object($data) && isset($data->division) ? $data->division : null),
                    'Department' => (is_array($data) && isset($data['department'])) ? $data['department'] : (is_object($data) && isset($data->department) ? $data->department : null),
                    'Positn' => (is_array($data) && isset($data['position'])) ? $data['position'] : (is_object($data) && isset($data->position) ? $data->position : null),
                    'Salary' => (is_array($data) && isset($data['salary'])) ? $data['salary'] : (is_object($data) && isset($data->salary) ? $data->salary : null),
                    'Remarks' => (is_array($data) && isset($data['remarks'])) ? $data['remarks'] : (is_object($data) && isset($data->remarks) ? $data->remarks : null),
                ];

                $EmpID = $data_array['EmpId'];

                if ($EmpID != null) {
                    if ($request->action == 'save') {
                        EmploymentRecords::create($data_array + [
                            'lastupdated' => $request->UserID,
                            'lastupdatedon' => date('Y-m-d H:i:s'),
                            'edited' => '0',
                        ]);

                        if ((float) $data_array['Salary'] > 0) {
                            $current = ZXBSAmt::select('BSAmt')
                                ->where('EmpID', $data_array['EmpId'])
                                ->first();

                            ZXBSAmt::updateOrCreate(
                                ['EmpID' =>  $data_array['EmpId']],
                                [
                                    'BSAmt' => $data_array['Salary'],
                                    'UserID' => $request->UserID,
                                    'UserDate' => date('Y-m-d H:i:s')
                                ]
                            );

                            if (!empty($current)) {
                                SalaryHistory::create(
                                    [
                                        'EmpID' => $current->EmpID,
                                        'BSAmt' => $current->BSAmt,
                                        'ECOLA' => $current->ECOLA,
                                        'AllowT' => $current->AllowT,
                                        'TShield' => $current->TShield,
                                        'GPTD' => $current->GPTD,
                                        'GROSS' => $current->GROSS,
                                        'WTTD' => $current->WTTD,
                                        'DWTD' => $current->DWTD,
                                        'UserID' => $request->UserID,
                                        'UserDate' => date('Y-m-d H:i:s')
                                    ]
                                );
                            }
                        }
                    }

                    $final_arr[] = $data_array;
                }
            }

            return response()->json($final_arr);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
