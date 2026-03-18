<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmploymentRecords;
use App\Models\Employee\RecognitionsAndAwards;
use App\Models\Tasks\TrainingBond;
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
    public function index($EmpID)
    {
        $data = EmploymentRecords::selectRaw(
            "
                tEmployment.uid,
                tEmployment.EmpId,
                CAST(tEmployment.dFrom as date) as dFrom,
                RTRIM(tEmployment.CoName) as CoName,
                RTRIM(tEmployment.division) as division,
                RTRIM(tEmployment.Department) as Department,
                RTRIM(tEmployment.Positn) as Positn,
                RTRIM(tEmployment.Remarks) as Remarks,
                CASE
                WHEN tEmployee.LevelID >= 3 THEN tEmployment.Salary
                ELSE 0 END as Salary_to_Show"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployment.EmpId')
            ->where('tEmployment.EmpId', '=', $EmpID)
            ->where('tEmployment.edited', '=', '0')
            ->orderBy('tEmployment.uid', 'desc')
            ->get();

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

        try {

            EmploymentRecords::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'lastupdated' => $request->UserID,
                    'lastupdatedon' => date('Y-m-d H:i:s'),
                ]
            );

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();

            return response()
                ->json(['message' => "You have successfully saved the employee record!"]);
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
    public function destroy(string $id, $UserID)
    {
        //
        $record = EmploymentRecords::find($id);

        if (!empty($record)) {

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

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            return response()->json(['message' => 'Deleted the record successfully!']);
        }

        return response()->json(['message' => 'Record was not found, failed to remove record!'], 400);
    }

    public function print($EmpID)
    {
        set_time_limit(0);

        ini_set('memory_limit', '2G');

        $data = EmployeeInformation::selectRaw(
            '
            tEmployee.EmpID,
            RTRIM(tEmployee.Wname) as FullName,
            RTRIM(lbBranch.Company) as CoName,
            RTRIM(lbBranch.Add1) as Address,
            RTRIM(tEmployee.Division) as Division,
            RTRIM(tEmployee.Department) as Department,
            RTRIM(tEmployee.Positn) as Position,
            tEmployee.HAddr,
            tEmployee.PAddr,
            tEmployee.HTelno as TelNum,
            tEmployee.Email as EmailAddress,
            tEmployee.DOB,
            tEmployee.POB,
            tEmployee.Sex,
            tEmployee.CStatus,
            tEmployee.eStatus,
            tEmployee.LevelID,
            tEmployee.dHired,
            DATEDIFF(YEAR,tEmployee.DOB,getdate()) as Age,
            tEmployee.SSSNo,
            tEmployee.TIN,
            tEmployee.PAGNo,
            tEmployee.PhilHealthID,
            tEmployee.permanency,
            tEmployee.separatedate,
            tEmployee.img_src
            '
        )
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->first();

        if (empty($data)) {
            return response()->json(['message' => 'No Employee data was found!'], 400);
        }

        //educational and awards
        $education = EmployeeEducation::find($EmpID);

        $this->checkHighestEducAtt($data, $education);

        $records = EmploymentRecords::where('EmpId', '=', $EmpID)
            ->where('edited', '=', '0')
            ->orderBy('dFrom', 'desc')
            ->get();

        $seminars_attended = TrainingBond::select('SemDateFrom', 'SemDateTo', 'SemTitle', 'Speaker')
            ->where('EmpID', '=', $EmpID)
            ->orderBy('SemDateFrom', 'desc')
            ->get();

        $recognition = RecognitionsAndAwards::where('EmpID', '=', $EmpID)
            ->orderBy('Date', 'desc')
            ->get();

        $pdf = Pdf::loadView('InfoSheet.Personnel_Record', ['head' => $data, 'records' => (array) ['promotion' => $records, 'seminars' => $seminars_attended, 'recognition' => $recognition]])->setPaper('legal', 'portrait');
        return $pdf->stream('Personnel_Record_Emp#_' . $EmpID . '.pdf');
    }

    public function checkHighestEducAtt(&$data, $schools)
    {
        $educationLevels = [
            ['school' => 'GradSchool2', 'course' => 'GradCourse2', 'yearGrad' => 'GradTo2'],
            ['school' => 'GradSchool1', 'course' => 'GradCourse1', 'yearGrad' => 'GradTo1'],
            ['school' => 'CSchool', 'course' => 'CCourse', 'yearGrad' => 'CTo'],
            ['school' => 'VSchool', 'course' => 'VCourse', 'yearGrad' => 'VTo'],
            ['school' => 'HSchool', 'course' => '-', 'yearGrad' => 'HTo'],
            ['school' => 'ESchool', 'course' => '-', 'yearGrad' => 'ETo']
        ];

        foreach ($educationLevels as $level) {
            $col_name = $level['school'];
            if (!is_null($schools->$col_name) && trim($schools->$col_name) != '') {
                $data->School = $schools->$col_name ?  trim($schools->$col_name) : '-';
                $data->Course = $level['course'] ? $schools->{$level['course']} : '-';
                $data->YearGrad = $schools->{$level['yearGrad']};
                return;
            }
        }
    }

    public function uploadRecords(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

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
                    EmploymentRecords::create($data_array + [
                        'lastupdated' => $request->UserID,
                        'lastupdatedon' => date('Y-m-d H:i:s'),
                        'edited' => '0',
                    ]);
                }
            }

            return response()->json(['message' => 'Employment Records has been successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
