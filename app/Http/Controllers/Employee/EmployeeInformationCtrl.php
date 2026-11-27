<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Other\Notification;
use App\Services\Employee\EmployeeInformationService;
use App\Services\Employee\EmployeeInformationReportService;
use App\Services\Common\ExcelImportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class EmployeeInformationCtrl extends Controller
{
    public function __construct(
        private readonly EmployeeInformationService $employeeInformationService,
        private readonly EmployeeInformationReportService $employeeInformationReportService,
        private readonly ExcelImportService $excelImportService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    protected $tEmployee_rules = [
        'Fname' => ['required'],
        'Lname'  => ['required'],
        'DOB' => ['required'],
        'POB' => ['required'],
        'dHired' => ['required'],
        'Department' => ['required'],
        'Division' => ['required'],
        'Positn' => ['required'],
        'job_classification' => ['required'],
    ];

    protected $tEmployee_messages = [
        'EmpID.required' => 'Please indicate Employee ID!',
        'Fname.required' => 'Please indicate first name',
        'Lname.required' => 'Please indicate last name',
        'DOB.required' => 'Please indicate date of birth',
        'POB.required' => 'Please indicate place of birth',
        'dHired.required' => 'Please indicate hire date!',
        'Department.required' => 'Please indicate Department',
        'Division.required' => 'Please indicate Division',
        'Positn.required' => 'Please indicate Position',
        'job_classification.required' => 'Please indicate job class.',
        // 'EmpID.unique' => 'Employee ID already exists, please check and try again.',
        // 'atmAcctNum.unique' => 'ATM account number already exists, please check and try again.',
        // 'SSSNo.unique' => 'SSS number already exists, please check and try again.',
        // 'TIN.unique' => 'TIN number already exists, please check and try again.',
        // 'PAGNo.unique' => 'PAG-IBIG number already exists, please check and try again.',
        // 'pagIBIGMP2acctno.unique' => 'PAG-IBIG MP2 number already exists, please check and try again.',
        // 'PhilHealthID.unique' => 'Philhealth number already exists, please check and try again.',
    ];

    public function index()
    {
        return response()->json($this->employeeInformationService->getEmployeeDirectory(), 200);
    }

    public function dataForNonHR($EmpID)
    {
        return response()->json($this->employeeInformationService->getEmployeeDirectoryEntry($EmpID), 200);
    }

    public function saveImage(Request $request)
    {
        if ($request->hasFile('image')) {

            $file = $request->file('image');
            $extension = $file->getClientOriginalExtension();
            $filename = $request->EmpID . '.' . $extension;
            $full_path = 'http://172.28.1.34:8004/storage/';

            $file->storeAs('public', $filename);

            $ee_info = EmployeeInformation::find($request->EmpID);

            if ($ee_info) {
                $ee_info->update(['img_src' => $full_path . $filename]);
            }

            return response()->json(['message' => 'Image has been uploaded']);
        }

        return response()->json(['message' => 'no file'], 400);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'NEW Employee Information with ID # ' . $request->EmpID,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        $validator = Validator::make(
            $request->all(),
            $this->tEmployee_rules + ['EmpID' => ['required', 'unique:tEmployee'],]
            // + [
            //     'atmAcctNum' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'atmAcctNum'),
            //     ],
            //     'SSSNo' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'SSSNo'),
            //     ],
            //     'TIN' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'TIN'),
            //     ],
            //     'PAGNo' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'PAGNo'),
            //     ],
            //     'pagIBIGMP2acctno' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'pagIBIGMP2acctno'),
            //     ],
            //     'PhilHealthID' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'PhilHealthID'),
            //     ],
            // ]
            ,
            $this->tEmployee_messages
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $duplicateID = $this->employeeInformationService->findDuplicateIdentityRecord(
            $request->all(),
            $request->EmpID
        );

        if (!empty($duplicateID) && $request->override == 0) {
            return response()->json(['message' => trim($duplicateID->Wname) . ' has the same SSS/TIN/PAG-IBIG/PhilHealth/MP2 or ATM Account. Please check and try again.', 'override' => $request->override], 400);
        }

        try {
            $this->employeeInformationService->createEmployee($request->all(), $history_data);
            return response()
                ->json(['message' => "You have successfully saved the employee details!"]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        } catch (Throwable $e) {
            Log::error('Employee information store failed.', [
                'EmpID' => $request->EmpID,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to save employee details. Please check the server logs and try again.',
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $EmpID, string $HrID)
    {
        $primary_data = $this->employeeInformationService->getEmployeeProfile($EmpID, $HrID);

        if (empty($primary_data)) {
            return response()->json(['message' => 'Employee data was not found, please try again.'], 404);
        }

        return response()->json(['primary' => $primary_data], 200);
    }

    public function getLatestEmployeeID()
    {
        return response()->json($this->employeeInformationService->getLatestEmployeeId());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $EmpID)
    {

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'UPDATING Employee Information with ID # ' . $EmpID,
            'UserID' => $request->UserID,
            'employee' => $EmpID,
        ];

        $validator = Validator::make(
            $request->all(),
            $this->tEmployee_rules + ['EmpID' => ['required']]
            //  [
            //     'atmAcctNum' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'atmAcctNum')->ignore($request->EmpID, 'EmpID'),
            //     ],
            //     'SSSNo' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'SSSNo')->ignore($request->EmpID, 'EmpID'),
            //     ],
            //     'TIN' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'TIN')->ignore($request->EmpID, 'EmpID'),
            //     ],
            //     'PAGNo' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'PAGNo')->ignore($request->EmpID, 'EmpID'),
            //     ],
            //     'pagIBIGMP2acctno' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'pagIBIGMP2acctno')->ignore($request->EmpID, 'EmpID'),
            //     ],
            //     'PhilHealthID' => [
            //         'nullable',
            //         Rule::unique('tEmployee', 'PhilHealthID')->ignore($request->EmpID, 'EmpID'),
            //     ],
            // ]
            ,
            $this->tEmployee_messages
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $duplicateID = $this->employeeInformationService->findDuplicateIdentityRecord(
            $request->all(),
            $request->EmpID
        );

        if (!empty($duplicateID) && $request->override == 0) {
            return response()->json(['message' => trim($duplicateID->Wname) . ' has the same SSS/TIN/PAG-IBIG/PhilHealth/MP2 or ATM Account. Please check and try again.', 'override' => $request->override], 400);
        }

        try {
            $employee_primary_data = $this->employeeInformationService->updateEmployee($EmpID, $request->all(), $history_data);

            if (empty($employee_primary_data)) {
                return response()->json(['message' => 'Employee does not exist!'], 400);
            }

            return response()
                ->json(['message' => "You have successfully updated the employee details!"]);
        } catch (QueryException $e) {
            Log::error('Employee information update failed.', [
                'EmpID' => $EmpID,
                'exception' => $e,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getContriStatus($EmpID)
    {
        $data = $this->employeeInformationService->getContributionStatus($EmpID);

        if (empty($data)) {
            return response()->json(['message' => 'Employee data was not found, please try again.']);
        }

        return response()->json($data);
    }

    public function changeContriStatus(Request $request, $EmpID)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Change contribution status of ' . $EmpID . ' to ' . $request->eSSSstat . ' and sect to = ' . $request->sect,
            'UserID' => $request->UserID,
            'employee' => $EmpID,
        ];

        try {
            if (!$this->employeeInformationService->updateContributionStatus($EmpID, $request->all(), $history_data)) {
                return response()->json(['message' => 'Employee data was not found, please try again.']);
            }

            return response()
                ->json(['message' => "You have successfully updated the contribution status!"]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function resetPassword(Request $request)
    {
        if (is_null($request?->EmpID)) {
            return response()->json(['message' => 'Employee ID is invalid, please try again!'], 400);
        }

        $info_sheet = EmployeeInformation::find($request->EmpID);

        if (empty($info_sheet)) {
            return response()->json(['message' => 'Employee ID was not found, please try again!'], 400);
        }

        try {
            $info_sheet->update(['PinCde' => '123456']);

            return response()->json(['message' => 'Reset password successful!']);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function setEmail(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'corp_email' => [
                    'required',
                    'email',
                ],
            ],
            [
                'corp_email.required' => 'Please indicate an email!',
                'corp_email.email' => 'Please enter a valid email!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Set corporate email of ' . $request->EmpID . ' to ' . $request->corp_email,
                'UserID' => $request?->UserID,
                'employee' => $request->EmpID,
            ];

            if (!$this->employeeInformationService->setCorporateEmail($request->EmpID, $request->corp_email, $history_data)) {
                return response()->json(['message' => 'No details found.'], 400);
            }

            return response()->json(['message' => 'Company email has been set!']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function getEmailRequests()
    {
        $data = Notification::select(
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            DB::raw(
                'RTRIM(Positn) as Positn'
            ),
            'notifications.*'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'notifications.transaction_id')
            ->where('transaction_type', '=', 14)
            ->where('status', '=', 0)
            ->orderBy('transaction_id', 'asc')
            ->get();

        return response()->json($data);
    }

    public function updateJobClassification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $data_from_excel = $this->excelImportService->extractRowsFromRequest($request);

            $this->excelImportService->assertRequiredHeaders($data_from_excel, [
                'empid',
                'job_classification',
            ]);

            if ($request->action == 'save') {
                $this->employeeInformationReportService->updateJobClassifications($data_from_excel);
            }

            $final_arr =  $this->employeeInformationReportService->getRowData($data_from_excel);

            return response()->json($final_arr);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function extractEmployeeInformation(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', $request->UserID)
            ->first();

        if (empty($user)) {
            return response()->json([
                'message' => 'You are not authorized, please re-login and try again.'
            ], 400);
        }

        $userLevel = (int) $user->LevelID;

        if (count($request->columns) == 0) {
            return response()->json([
                'message' => 'Please select atleast 1 data to extract.'
            ], 400);
        }

        try {
            $data = $this->employeeInformationReportService->extract($request->all(), $userLevel);

            //type of report if excel or pdf
            if ($request->type == 'excel') {
                return response()->json($data);
            }

            if ($request->type == 'print') {
                $pdf = Pdf::loadView('InfoSheet.ExtractedInfo', ['data' => $data->toArray()])->setPaper('legal', 'landscape');
                return $pdf->stream("EMPLOYEE_INFORMATION_" . date('Ymd_Hi') . ".pdf");
            }

            return response()->json(['message' => 'No Selected Type, No Data will be given, please select a type and try again'], 400);
        } catch (QueryException | Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
