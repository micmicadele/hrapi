<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeDependents;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\PreviousEmployeeRecord;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\Libraries\Position;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\ZXBSAmt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeInformationCtrl extends Controller
{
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
    ];

    protected $tEmployee_messages = [
        'EmpID.required' => 'Please indicate Employee ID!',
        'Fname.required' => 'Please indicate first name',
        'Lname.required' => 'Please indicate last name',
        'DOB.required' => 'Please indicate date of birth',
        'POB.required' => 'Please indicate place of birth',
        'dHired.required' => 'Please indicate hire date!',
        'Department' => 'Please indicate Department',
        'Division' => 'Please indicate Division',
        'Positn' => 'Please indicate Position',
        'EmpID.unique' => 'Employee ID already exists, please check and try again.',
        'atmAcctNum.unique' => 'ATM account number already exists, please check and try again.',
        'SSSNo.unique' => 'SSS number already exists, please check and try again.',
        'TIN.unique' => 'TIN number already exists, please check and try again.',
        'PAGNo.unique' => 'PAG-IBIG number already exists, please check and try again.',
        'pagIBIGMP2acctno.unique' => 'PAG-IBIG MP2 number already exists, please check and try again.',
        'PhilHealthID.unique' => 'Philhealth number already exists, please check and try again.',
    ];

    protected $tEmployee = [
        'Lname',
        'Fname',
        'Mname',
        'SSSNo',
        'TIN',
        'PAGNo',
        'NickN',
        'DOB',
        'POB',
        'HAddr',
        'HTelno',
        'PAddr',
        'PTelno',
        'corp_email',
        'Email',
        'Sex',
        'Height',
        'Weight',
        'Religion',
        'Citizen',
        'ConPer',
        'ConNum',
        'CStatus',
        'Wname',
        'Division',
        'DivID',
        'Department',
        'DeptID',
        'Positn',
        'eStatus',
        'eRem',
        'dHired',
        'job_classification',
        'PinCde',
        'LevelID',
        'TimeID',
        'BSalary',
        'CoType',
        'PayFreq',
        'PayCo',
        'ECOLA1',
        'GPtodate',
        'TExempt',
        'NoDep',
        'PAGCON',
        'Suffix',
        'SL',
        'VL',
        'eSSSstat',
        'PhilHealthID',
        'atmAcctNum',
        'eReason',
        'Mother',
        'Father',
        'dateMe',
        'CompanyType',
        'Spouse',
        'JOB',
        'permanency',
        'separatedate',
        'separatereason',
        'EMailAddress',
        'pagIBIGMP2acctno',
        'PagIBIGMP2',
        'payslippin',
        'leveltype',
        // "hunit",
        // "hlot",
        // "hstreet",
        // "hbuilding",
        // "hsubd",
        // "hregion",
        // "hprovince",
        // "hcity",
        // "hbrgy",
        // "punit",
        // "plot",
        // "pstreet",
        // "pbuilding",
        // "psubd",
        // "pregion",
        // "pprovince",
        // "pcity",
        // "pbrgy",
    ];

    protected $tEducation = [
        'ESchool',
        'EFrom',
        'Eto',
        'ERemarks',
        'HSchool',
        'HFrom',
        'HTo',
        'HRemarks',
        'VSchool',
        'VCourse',
        'VFrom',
        'VTo',
        'VRemarks',
        'CSchool',
        'CCourse',
        'CFrom',
        'CTo',
        'CRemarks',
        'GradSchool1',
        'GradCourse1',
        'GradFrom1',
        'GradTo1',
        'GradRemarks1',
        'GradSchool2',
        'GradCourse2',
        'GradFrom2',
        'GradTo2',
        'GradRemarks2',
        'PRCLicense',
        'Remarks',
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

        //check if an employee with the same atm,sss,tin,pagibig, philhealth, mp2 exists
        $duplicateID = EmployeeInformation::select('EmpID', 'Wname')
            ->where('EmpID', '!=', $request->EmpID)
            ->where(function ($query) use ($request) {
                $fields = [
                    'atmAcctNum'       => $request->atmAcctNum,
                    'SSSNo'            => $request->SSSNo,
                    'TIN'              => $request->TIN,
                    'PAGNo'            => $request->PAGNo,
                    'pagIBIGMP2acctno' => $request->pagIBIGMP2acctno,
                    'PhilHealthID'     => $request->PhilHealthID,
                ];

                foreach ($fields as $column => $value) {
                    if (!empty($value)) {
                        $query->orWhere(function ($sub) use ($column, $value) {
                            $sub->where($column, $value)
                                ->whereNotNull($column);
                        });
                    }
                }
            })
            ->first();

        if (!empty($duplicateID) && $request->override == 0) {
            return response()->json(['message' => trim($duplicateID->Wname) . ' has the same SSS/TIN/PAG-IBIG/PhilHealth/MP2 or ATM Account. Please check and try again.', 'override' => $request->override], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {

            $request['soloParentStatus'] = $request['soloParentStatus'] === true ? 1 : 0;

            $data = EmployeeInformation::updateOrCreate(
                ['EmpID' => $request->EmpID],
                $request->only($this->tEmployee)
            );

            if ($request->job_classification != '' &&  $request->job_classification != null) {
                Position::where(DB::raw('RTRIM(Positn)'), '=', trim($data?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            //add to previous record
            PreviousEmployeeRecord::create(
                ['EmpID' => $request->EmpID] +
                    $request->only($this->tEmployee)
            );

            EmployeeEducation::updateOrCreate(
                ['EmpId' => $request->EmpID],
                $request->only($this->tEducation)
            );

            foreach ($request->Dependents as $value) {
                $data = (array) [
                    'EmpId' => $request->EmpID,
                    'DepName' => $value['DepName'],
                    'DepRelation' => $value['DepRelation'],
                    'DepDOB' => $value['DepDOB'],
                    'remarks' => $value['remarks'],
                ];

                EmployeeDependents::create($data);
            }

            //create zxbsamt
            ZXBSAmt::updateOrCreate(
                ['EmpID' => $request->EmpID],
                [
                    'EmpID' => $request->EmpID,
                    'UserID' => $request->UserID,
                    'UserDate' => date('Y-m-d h:i'),
                ]
            );

            //update last emp num
            DB::connection('sqlsrv')
                ->table('tLastNum')
                ->update(['lastempnum' => $request->EmpID]);

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            Notification::create([
                'EmpID' =>  0000,
                'transaction_id' => $request->EmpID,
                'transaction_type' => '14',
                'remarks' => 'Requests for corporate email!',
                'status' => 0,
            ]);

            DB::connection('sqlsrv')->commit();
            return response()
                ->json(['message' => "You have successfully saved the employee details!"]);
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
     * Display the specified resource.
     */
    public function show(string $EmpID, string $HrID)
    {
        $utilities = new HelpersCtrl();

        $primary_data = EmployeeInformation::select(
            'tEmployee.*',
            'tEducation.*',
            DB::raw("CAST(ZXBSAmt.BSAmt as numeric(10,2)) as BSAmt"),
        )
            ->leftJoin('tEducation', 'tEducation.EmpId', '=', 'tEmployee.EmpID')
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', $EmpID)
            ->first();

        $temporaryBranch = TemporaryBranchAssignment::select('Division')
            ->where('status', 0)
            ->where('EmpID', $EmpID)
            ->orderBy('id', 'desc')
            ->first();

        $hrDetails = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $HrID)
            ->first();

        if (($hrDetails?->LevelID) > $primary_data->LevelID) {
            $primary_data->BSAmt = 0;
        }

        $primary_data->Dependents = EmployeeDependents::select('uid as no', 'DepName', 'DepRelation', 'DepDOB', 'remarks')
            ->where('EmpId', $EmpID)
            ->orderBy('uid', 'asc')
            ->get();

        $service_data = $utilities->getInfoBetweenDate($primary_data->dHired, is_null($primary_data->separatedate) ? date('Y-m-d') : $primary_data->separatedate);
        $birth_data = $utilities->getInfoBetweenDate($primary_data->DOB, date('Y-m-d'));

        $primary_data->YearsInService = $service_data->y > 0 ? ($service_data->y . ' year(s) and ' . $service_data->m . ' month(s)') : $service_data->m . ' month(s)';
        $primary_data->CurrentAge = $birth_data->y . ' year(s) old';
        $primary_data->soloParentStatus = $primary_data->soloParentStatus == 1 ? true : false;

        $primary_data->TempBranch = !is_null($temporaryBranch) ? $temporaryBranch->Division : 'Not Assigned';

        return response()->json(['primary' => $primary_data], 200);
    }

    public function getLatestEmployeeID()
    {
        $last_num = DB::connection('sqlsrv')
            ->table('tLastNum')
            ->max(DB::raw('CAST(lastempnum as int)'));

        return response()->json($last_num + 1);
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
            $this->tEmployee_rules + ['EmpID' => ['required'],]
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

        $duplicateID = EmployeeInformation::select('EmpID', 'Wname')
            ->where('EmpID', '!=', $request->EmpID)
            ->where(function ($query) use ($request) {
                $fields = [
                    'atmAcctNum'       => $request->atmAcctNum,
                    'SSSNo'            => $request->SSSNo,
                    'TIN'              => $request->TIN,
                    'PAGNo'            => $request->PAGNo,
                    'pagIBIGMP2acctno' => $request->pagIBIGMP2acctno,
                    'PhilHealthID'     => $request->PhilHealthID,
                ];

                foreach ($fields as $column => $value) {
                    if (!empty($value)) {
                        $query->orWhere(function ($sub) use ($column, $value) {
                            $sub->where($column, $value)
                                ->whereNotNull($column);
                        });
                    }
                }
            })
            ->first();

        if (!empty($duplicateID) && $request->override == 0) {
            return response()->json(['message' => trim($duplicateID->Wname) . ' has the same SSS/TIN/PAG-IBIG/PhilHealth/MP2 or ATM Account. Please check and try again.', 'override' => $request->override], 400);
        }

        try {

            $employee_primary_data = EmployeeInformation::find($EmpID);

            if (empty($employee_primary_data)) {
                return response()->json(['message' => 'Employee does not exist!'], 400);
            }

            $request['soloParentStatus'] = $request['soloParentStatus'] === true ? 1 : 0;

            PreviousEmployeeRecord::create($employee_primary_data->toArray());

            $employee_primary_data->update($request->only($this->tEmployee));

            if ($request->job_classification != '' &&  $request->job_classification != null) {
                Position::where(DB::raw('RTRIM(Positn)'), '=', trim($employee_primary_data?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            EmployeeEducation::updateOrCreate(
                ['EmpId' => $EmpID],
                $request->only($this->tEducation)
            );

            EmployeeDependents::where('EmpId', '=', $EmpID)
                ->delete();

            foreach ($request->Dependents as $value) {
                $data = (array) [
                    'EmpId' => $EmpID,
                    'DepName' => $value['DepName'],
                    'DepRelation' => $value['DepRelation'],
                    'DepDOB' => $value['DepDOB'],
                    'remarks' => $value['remarks'],
                ];

                EmployeeDependents::create($data);
            }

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

    public function getContriStatus($EmpID)
    {
        $data = EmployeeInformation::select('EmpID', 'sect', 'eSSSstat')
            ->where('EmpID', '=', $EmpID)
            ->first();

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
        ];

        $helper = new HelpersCtrl();

        $helper->saveTransactionHistory($history_data);

        $data = EmployeeInformation::select('EmpID', DB::raw('RTRIM(sect) as sect'), DB::raw('RTRIM(eSSSstat) as eSSSstat'))
            ->where('EmpID', '=', $EmpID)
            ->first();

        if (empty($data)) {
            return response()->json(['message' => 'Employee data was not found, please try again.']);
        }

        try {
            EmployeeInformation::where('EmpID', '=', $EmpID)->update([
                'eSSSstat' => $request->eSSSstat,
                'sect' => $request->sect,
            ]);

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

        $helper = new HelpersCtrl();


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
            $emp_details = EmployeeInformation::find($request->EmpID);

            if (empty($emp_details)) {
                return response()->json(['message' => 'No details found.'], 400);
            }
            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Set corporate email of ' . $request->EmpID . ' to ' . $request->corp_email,
                'UserID' => $request?->UserID,
            ];

            $emp_details->update(['corp_email' => $request->corp_email]);
            $helper->saveTransactionHistory($history_data);

            $this->disableNotif($request->EmpID);
            return response()->json(['message' => 'Company email has been set!']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 14)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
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
            'job_classification',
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
                    'job_classification' => (is_array($data) && isset($data['job_classification'])) ? $data['job_classification'] : (is_object($data) && isset($data->job_classification) ? $data->job_classification : null),
                ];

                $EmpID = (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null);

                if ($EmpID != null) {
                    $Employee = EmployeeInformation::find($EmpID);

                    if (!empty($Employee)) {
                        if ($data_array['job_classification'] != '' &&  $data_array['job_classification'] != null) {
                            Position::where(DB::raw('RTRIM(Positn)'), '=', trim($Employee?->Positn))
                                ->update(['job_classification' => $data_array['job_classification']]);
                        }
                        $Employee->update($data_array);
                    }
                }
            }

            return response()->json(['message' => 'Employee Job Class has been successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    public function extractEmployeeInformation(Request $request)
    {
        //userInfo
        $helper = new HelpersCtrl();

        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', $request->UserID)
            ->first();

        if (empty($user)) {
            return response()->json([
                'message' => 'You are not authorized, please re-login and try again.'
            ], 400);
        }

        $userLevel = $user->LevelID;

        if (count($request->columns) == 0) {
            return response()->json([
                'message' => 'Please select atleast 1 data to extract.'
            ], 400);
        }

        $columns = '';

        $columns .= implode(',', $request->columns);

        // with salary
        if ($request->includeSalary) {
            if ($columns != '') {
                $columns .= ',';
            }

            $columns .= "
        CASE
            WHEN tEmployee.LevelID >= {$userLevel}
            THEN COALESCE(ZXBSAmt.BSAmt,0)
            ELSE 0
        END as Salary
    ";
        }


        //update
        if ($request->includeAge || $request->includeYears) {
            $employees = EmployeeInformation::selectRaw('EmpID, CAST(dHired as date) as dHired, CAST(DOB as date) as dBirth')
                ->orderBy('wname', 'asc')
                ->get();

            foreach ($employees as $employee) {

                if (!$employee?->dHired || !$employee?->dBirth) {
                    continue;
                }

                $today = date('Y-m-d');
                $hireDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $employee->dHired)));
                $dBirth = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $employee->dBirth)));

                $age = $helper->getInfoBetweenDate($dBirth, $today);
                $length = $helper->getInfoBetweenDate($hireDate, $today);

                EmployeeInformation::where('EmpID', '=', $employee->EmpID)
                    ->update(['age' => $age->y, 'taon' => $length->y . ' year(s)' . ' and ' . $length->m . ' month(s)']);
            }
        }

        //with age
        if ($request->includeAge) {

            if ($columns != '') {
                $columns .= ',';
            }

            $columns .= 'tEmployee.age';
        }

        //with taon in service
        if ($request->includeYears) {

            if ($columns != '') {
                $columns .= ',';
            }

            $columns .= 'tEmployee.taon as LengthOfService';
        }

        $query = EmployeeInformation::selectRaw($columns)
            ->leftJoin('ZXBSAmt', 'tEmployee.EmpID', '=', 'ZXBSAmt.EmpID');

        //branch
        if ($request->branch) {
            $query->where('tEmployee.Division', $request->branch);
        }

        //payco
        if ($request->company) {
            $query->where('tEmployee.PayCo', $request->company);
        }

        //payfreq
        if ($request->payfreq) {
            $query->where('tEmployee.PayFreq', $request->payfreq);
        }

        //birthmonth
        if ($request->birthmonth) {
            $query->where(DB::raw('MONTH(tEmployee.DOB)'), (int) $request->birthmonth);
        }

        //gender
        if ($request->gender) {
            $query->where('tEmployee.Sex', $request->gender);
        }

        //levelid
        if ($request->level && count($request->level) > 0) {
            $query->whereIn('tEmployee.LevelID', $request->level);
        }

        // if active
        if ($request->activeOnly) {
            $query->where('tEmployee.eRem', 'Active');
        } else {
            $query->where('tEmployee.eRem', 'Inactive');
        }

        // if with date hired
        if ($request->dateFrom && $request->dateTo) {
            $query->whereBetween(DB::raw('CAST(tEmployee.dHired as date)'), [$request->dateFrom, $request->dateTo]);
        }

        if ($request->dateFrom && !$request->dateTo) {
            $query->where(DB::raw('CAST(tEmployee.dHired as date)'), '>', $request->dateFrom);
        }

        if (!$request->dateFrom && $request->dateTo) {
            $query->where(DB::raw('CAST(tEmployee.dHired as date)'), '<', $request->dateTo);
        }

        // if with sorting
        if ($request->sorting) {
            foreach ($request->sorting as $sort) {
                $query->orderBy($sort);
            }
        }

        $data = $query->get();

        //type of report if excel or pdf
        if ($request->type == 'excel') {
            return response()->json($data);
        }

        if ($request->type == 'print') {

            $pdf = Pdf::loadView('InfoSheet.ExtractedInfo', ['data' => json_decode($data, true)])->setPaper('legal', 'landscape');
            return $pdf->stream("EMPLOYEE_INFORMATION_" . date('Ymd_Hi') . ".pdf");
        }

        return response()->json(['message' => 'No Selected Type, No Data will be given, please select a type and try again'], 400);
    }
}
