<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\SupportingDocuments;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\LateArrivalConsiderationApproval;
use App\Models\Libraries\LateArrivalConsiderationHist;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LogsEncoders;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\OTHist;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Libraries\UTHist;
use App\Models\Libraries\WFHApplications;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Reports\CRDApproval;
use App\Models\Reports\LeaveApproval;
use App\Models\Reports\OBApproval;
use App\Models\Reports\OTApproval;
use App\Models\Reports\UTApproval;
use App\Models\Reports\WFHApproval;
use App\Models\Tasks\ELExempt;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LVOBOTWFHCtrl extends Controller
{

    public function getEmployees($UserID)
    {
        $user_details = EmployeeInformation::select('Department', 'LevelID', 'Division', 'Department')
            ->where('EmpID', $UserID)
            ->where('eRem', 'Active')
            ->first();

        if (empty($user_details)) {
            return response()->json(['message' => 'You are un-authorized, employee list has been hidden.']);
        }

        $query = EmployeeInformation::select('EmpID', DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),)
            ->where('EmpID', '<', 4000);

        if (trim($user_details->Department) == 'HRMD' || (int) $UserID == 4003) {
            $employees = $query
                ->orderBy('Wname', 'asc')
                ->get();
        } elseif ($user_details->LevelID <= 3 && (int) $UserID < 4000) {
            if ($user_details->Division != 'Eternal Gardens - Head Office') {
                if (strpos($user_details->Division, '-') !== false) {

                    $Division = explode('-', $user_details->Division);
                    $employees = $query
                        ->where('LevelID', '>=', $user_details->LevelID)
                        ->where('eRem', '=', 'Active')
                        ->where('Division', 'like', '%' . trim($Division[1]) . '%')
                        ->get();
                }
            } else {
                $employees = $query
                    ->where('LevelID', '>=', $user_details->LevelID)
                    ->where('eRem', '=', 'Active')
                    ->where('Department', '=', $user_details->Department)
                    ->get();
            }
        } else {
            $employees = $query
                ->where('eRem', '=', 'Active')
                ->where('EmpID', '=', $UserID)
                ->where('Department', '=', $user_details->Department)
                ->get();
        }

        $managers = LogsEncoders::select('manager_id')
            ->where('lib_log_encoders.encoder', '=', $UserID)
            ->where('status', '!=', 3)
            ->orderBy('encoder', 'asc')
            ->first();

        if (!empty($managers)) {
            //append array of managers to employee list
            $managers = explode(',', $managers->manager_id);

            foreach ($managers as $manager) {
                if (!empty($manager)) {
                    $manager_details = app(EmployeeLookupService::class)->getEmployeeDetails($manager);
                    if (!empty($manager_details)) {
                        $employees->push((object) [
                            'EmpID' => $manager_details->EmpID,
                            'Wname' => $manager_details->Wname,
                        ]);
                    }
                }
            }
        }

        return response()->json($employees);
    }

    public function delete(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub LVOBOTWFH Monitoring',
            'action_type' => 'Removal of Record ' . $request->RecordNo . ' - ' . $request->type,
            'UserID' => $request?->UserID,
            'employee' => null,
        ];

        $date = new DateTime(date('Y-m-d', strtotime(str_replace([':AM', ':PM'], ['', ''], $request->first_date))));
        $date->modify('+1 month');

        $month = $date->format('F'); // Get the full month name
        $year = $date->format('Y');  // Get the year

        //check if payroll is posted
        $is_posted = PayMaster::select('empid')
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->where('spay', '1')
            ->first();

        if (!empty($is_posted)) {
            return response()->json(['message' => 'Action is cancelled, Payroll is already posted!'], 400);
        }

        //check if with finalized dtr
        $is_finalized = DTRFinal::select('empid')
            ->where('empid', $request->EmpId)
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->first();

        $is_temp_finalized = TempDTRFinal::select('empid')
            ->where('empid', $request->EmpId)
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->first();

        if (!empty($is_finalized) || !empty($is_temp_finalized)) {
            return response()->json(['message' => 'Action is cancelled, DTR is already finalized!'], 400);
        }

        if ($request->is_hr != 1) {
            $is_already_extracted = TDTRBranch::select('empid')
                ->where('empid', $request->EmpId)
                ->where('pmonth', '=', $month)
                ->where('pyear', '=', $year)
                ->where('modified', '=', 1)
                ->first();

            if (!empty($is_already_extracted)) {
                return response()->json(['message' => 'Action is cancelled, DTR is already extracted, contact HR if you want to cancel this application!'], 400);
            }
        }

        $tables = (array) [
            'LV' => (object) ['hist' => LeaveHist::class, 'approved' => LVMgt::class],
            'OBT' => (object) ['hist' => OBApplications::class, 'approved' => ApprovedOB::class],
            'OT' => (object) ['hist' => OTHist::class, 'approved' => ApprovedOvertime::class],
            'UT' => (object) ['hist' => UTHist::class, 'approved' => UTHist::class],
            'CRD' => (object) ['hist' => ApprovedCRD::class, 'approved' => ApprovedCRD::class],
            'OBL' => (object) ['hist' => ApprovedOBL::class, 'approved' => ApprovedOBL::class],
            'WFH' => (object) ['hist' => WFHApplications::class, 'approved' => ApprovedWFH::class],
            'LTCONSIDERATION' => (object) ['hist' => LateArrivalConsiderationHist::class, 'approved' => LateArrivalConsiderationHist::class],
        ];

        $approvedModel = $tables[$request->type]->approved;
        $histModel = $tables[$request->type]->hist;

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $hist_data = $histModel::find($request->RecordNo);

            if (!empty($hist_data)) {

                $history_data->employee = $hist_data->EmpId;

                $lv_types = (array)
                [
                    'VL' => 'VACATION LEAVE',
                    'EL' => 'EMERGENCY LEAVE',
                    'SL' => 'SICK LEAVE',
                    'ML' => 'MATERNITY LEAVE',
                    'PL' => 'PATERNITY LEAVE',
                    'BL' => 'BEREAVEMENT LEAVE',
                    'MCL' => 'MAGNA CARTA LEAVE',
                ];

                $query = (array) [
                    'LV' => [
                        'query' => "EmpID = ? AND LvType = ? AND CAST(dFrom as date) = ? AND CAST(dTo as date) = ? AND NumDays = ? AND Description = ?",
                        'params' => [$hist_data?->EmpId, isset($lv_types[trim($hist_data?->LeaveType)]) ? $lv_types[trim($hist_data?->LeaveType)] : '', date('Y-m-d', strtotime($hist_data?->StartDate)), date('Y-m-d', strtotime($hist_data?->EndDate)), $hist_data?->NoOfDays, trim($hist_data?->Reason),],
                    ],
                    'OBT' => [
                        'query' => "EmpID = ? AND DestLoc = ? AND OrigLoc = ? AND CAST(dFrom as date) = ? AND Description = ?",
                        'params' => [$hist_data?->EmpId, trim($hist_data?->Destination), trim($hist_data?->Origin), date('Y-m-d', strtotime($hist_data?->DepDate)), trim($hist_data?->Purpose)],
                    ],
                    'OT' => [
                        'query' => "EmpID = ? AND CAST(tFrom as date) = ? AND CAST(tTo as date) = ? AND OvPurpose = ?",
                        'params' => [$hist_data?->EmpId, date('Y-m-d', strtotime($hist_data?->StartTime)), date('Y-m-d', strtotime($hist_data?->EndTime)), trim($hist_data?->Purpose)]
                    ],
                    'WFH' => [
                        'query' => "LEFT(Projcode, ?) = ? AND CAST(trdate as date) = ?",
                        'params' => [strlen(trim($hist_data?->EmpId)), trim($hist_data?->EmpId), $hist_data?->wfhDate]
                    ],
                    'LTCONSIDERATION' => [
                        'query' => "EmpID = ? AND CAST(trdate as date) = ?",
                        'params' => [$hist_data?->EmpId, $hist_data?->trdate]
                    ]
                ];

                $forwardingAppr = (array) [
                    'LV' => LeaveApproval::class,
                    'OBT' => OBApproval::class,
                    'OBL' => OBApproval::class,
                    'OT' => OTApproval::class,
                    'UT' => UTApproval::class,
                    'CRD' => CRDApproval::class,
                    'WFH' => WFHApproval::class,
                    'LTCONSIDERATION' => LateArrivalConsiderationApproval::class
                ];

                $forwardingTable = $forwardingAppr[$request->type];

                if (in_array($request->type, (array) ['LV', 'OBT', 'OT', 'WFH', 'LTCONSIDERATION'])) {
                    $approvedModel::whereRaw($query[$request->type]['query'], $query[$request->type]['params'])->update(['is_deleted' => 1]);
                }

                if (in_array($request->type, (array) ['LV', 'OBT', 'OBL', 'OT', 'WFH', 'UT', 'CRD', 'LTCONSIDERATION'])) {

                    $forwardQuery = $forwardingTable::where('RecordNo', '=', $request->RecordNo);

                    if ($request->type == 'OBL') {
                        $forwardQuery->where('ForLunch', '=', 1);
                    }

                    $forwardQuery->delete();
                }

                $hist_data->update(['is_deleted' => 1]);
            }

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Filed application has been removed.'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function show(Request $request)
    {
        try {
            $data = $this->getFiledApplication($request);

            if ($request?->Employee) {
                $signatories = $this->getSignatories($request?->Employee);
            } else {
                $signatories = [];
            }

            return response()->json(['filed_applications' => $data, 'signatories' => $signatories]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getFiledApplication($data)
    {
        $typeOfExtract = 'single';

        if (empty($data?->Employee)) {
            $typeOfExtract = 'multi';

            // Fetch all employee IDs
            $employeeIds = EmployeeInformation::pluck('EmpID')->toArray();

            $get_ee_details = EmployeeInformation::select('EmpID', 'Wname', 'Division')
                ->where('EmpID', '<', 4000)
                ->get()
                ->keyBy('EmpID'); // important for later lookup

        } else {

            $employeeIds = [$data->Employee];

            $get_ee_details = EmployeeInformation::select('EmpID', 'Wname', 'Division')
                ->whereIn('EmpID', $employeeIds)
                ->get()
                ->keyBy('EmpID');

            if ($get_ee_details->isEmpty()) {
                return response()->json([
                    'message' => 'Employee does not exist, please try again.'
                ], 400);
            }
        }

        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'OBT' => "tLBT_ObHist",
            'OT' => "tLBT_OtHist",
            'UT' => "tLBT_UtHist",
            'CRD' => "tLBT_CdrHist",
            'OBL' => "tLBT_ObLunch",
            'WFH' => "tLBT_WfhHist",
            'LTCONSIDERATION' => "tLBT_LateArrivalConsideration",
        ];

        $col_names = (array) [
            'LV' => $tables[$data?->Type] . ".EmpId, CAST(StartDate as DATE) as first_date, CAST(EndDate as DATE) as second_date, CONCAT(RTRIM(LeaveType), ' ', NoOfDays, ' | ', Reason) as particulars",
            'OBT' => $tables[$data?->Type] . ".EmpId, CAST(DepDate as DATETIME) as first_date, CASE WHEN CAST(Edited as INT) = 0 THEN '' ELSE CAST(ArvDate as DATETIME) END AS second_date, CONCAT('OB ', EstNoDays, ' | ', Purpose) as particulars",
            'OT' => $tables[$data?->Type] . ".EmpId, CAST(StartTime as DATETIME) as first_date, CAST(EndTime as DATETIME) as second_date, Purpose as particulars",
            'UT' => $tables[$data?->Type] . ".EmpId, CAST(UtDate as DATE) as first_date, CAST(UtTime as DATETIME) as second_date, Reason as particulars",
            'CRD' => $tables[$data?->Type] . ".EmpId, CAST(Date1 as DATE) as first_date, CAST(Date2 as DATE) as second_date, Reason as particulars",
            'OBL' => $tables[$data?->Type] . ".EmpId, CAST(OBDate as DATE) as first_date, CAST(OBDate as DATE) as second_date, Purpose as particulars",
            'WFH' => $tables[$data?->Type] . ".EmpId, CAST(StartTime as DATE) as first_date, CAST(EndTime as DATE) as second_date, Reason as particulars",
            'LTCONSIDERATION' => $tables[$data?->Type] . ".EmpId, CAST(trdate as DATE) as first_date, CAST(trdate as DATE) as second_date, reason as particulars",
        ];

        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
            'LTCONSIDERATION' => "trdate",
        ];

        $secondary_where_param = (array) [
            'LV' => "EndDate",
            'OBT' => "ArvDate",
            'OT' => "EndTime",
            'WFH' => "EndTime",
        ];

        $query = DB::connection('sqlsrv')
            ->table($tables[$data?->Type])
            ->leftJoin('tEmployee', 'tEmployee.EmpID', $tables[$data?->Type] . '.EmpId')
            ->selectRaw(
                "
        CASE
            WHEN '{$typeOfExtract}' = 'single'
            THEN CAST(RecordNo AS VARCHAR(20))
            ELSE RTRIM(tEmployee.Wname)
        END as Others,
        RecordNo,
        DateFiled as date_filed,
        {$col_names[$data?->Type]},
        CONCAT(Approved1, ' | ', CAST(appr1date as DATE)) as first_approver,
        CONCAT(Approved2, ' | ', CAST(appr2date as DATE)) as second_approver,
        CONCAT(Approved3, ' | ', CAST(appr3date as DATE)) as third_approver,
        CONCAT(Approved4, ' | ', CAST(appr4date as DATE)) as fourth_approver,
        CONCAT(Approved5, ' | ', CAST(appr5date as DATE)) as fifth_approver,
        FinalStatus as status,
        COALESCE(is_deleted,0) as is_deleted,
        CASE
            WHEN FinalStatus = 1
            THEN '-'
            WHEN forwardto != 0 AND FinalStatus = 0
            THEN (
            SELECT TOP (1)
                CONCAT(RTRIM(Lname), ', ', RTRIM(Fname))
            FROM tEmployee
            WHERE EmpID = " . $tables[$data?->Type] . ".forwardto
            )
            ELSE 'No Pending Approver'
            END AS curr_approver
            "
            );
        $query->where(function ($q) use ($where_param, $secondary_where_param, $data) {

            $q->whereBetween(
                DB::raw('CAST(' . $where_param[$data?->Type] . ' AS DATE)'),
                [
                    date('Y-m-d', strtotime($data?->start_date)),
                    date('Y-m-d', strtotime($data?->end_date))
                ]
            );

            if (isset($secondary_where_param[$data?->Type])) {
                $q->orWhereBetween(
                    DB::raw('CAST(' . $secondary_where_param[$data?->Type] . ' AS DATE)'),
                    [
                        date('Y-m-d', strtotime($data?->start_date)),
                        date('Y-m-d', strtotime($data?->end_date))
                    ]
                );
            }
        });

        // if (!empty($employeeIds)) {
        $query->whereIn($tables[$data?->Type] . '.EmpId', $employeeIds);
        // }

        $query->orderBy('DateFiled', 'asc');

        $final_data = $query->get();

        foreach ($final_data as &$value) {

            if ($data?->Type == 'LV' || $data?->Type == 'CRD' || $data?->Type == 'WFH' || $data?->Type == 'LTCONSIDERATION') {
                $value->first_date = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $value->first_date)));
                $value->second_date = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $value->second_date)));
            }

            if ($data?->Type == 'UT') {
                $value->first_date = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $value->first_date)));
            }


            if ($data?->Type == 'LV') {

                if (str_contains(trim($value->particulars), 'EL')) {

                    $division = $get_ee_details[$value->EmpId]->Division ?? null;

                    if (!$division) continue;

                    $first_date = new DateTime(
                        str_replace([':AM', ':PM'], ['', ''], $value->first_date)
                    );

                    $is_exempted = ELExempt::where('status', 0)
                        ->whereRaw('? between CAST(fromDate AS DATE) and CAST(toDate AS DATE)', [
                            $first_date->format('Y-m-d')
                        ])
                        ->where(function ($query) use ($division) {
                            $query->where('divisions', $division)
                                ->orWhere('divisions', 'All');
                        })
                        ->first();

                    if ($is_exempted) {
                        $value->particulars = str_replace(
                            'EL',
                            '(EL) - Exempted (Paid)',
                            $value->particulars
                        );
                    }
                }
            }
        }

        return $final_data;
    }

    public function print(string $params)
    {
        $parameters = json_decode($params);

        $data = $this->getFiledApplication($parameters);

        //view
        $pdf = Pdf::loadView('Reports.LVOBOTWFH.print-lvobotwfh', ['data' => $data, 'header' => $parameters])->setPaper('letter', 'landscape');
        return $pdf->stream('Record_LIST_' . $parameters->Employee . '_' . $parameters->Type . '_' . $parameters->start_date . '-' . $parameters->end_date . '.pdf');
    }

    public function getSignatories($EmpID)
    {
        $signatories = array();
        $approvers = app(EmployeeLookupService::class)->getEmployeeApproverDetails($EmpID);

        if (!empty($approvers)) {

            $sign_arr = (array) [
                $approvers->Supervisor > 0 ? app(EmployeeLookupService::class)->getEmployeeDetails($approvers->Supervisor) : '',
                $approvers->Manager > 0 ? app(EmployeeLookupService::class)->getEmployeeDetails($approvers->Manager) : '',
                $approvers->Executive1 > 0 ? app(EmployeeLookupService::class)->getEmployeeDetails($approvers->Executive1) : '',
                $approvers->Executive2 > 0 ? app(EmployeeLookupService::class)->getEmployeeDetails($approvers->Executive2) : '',
                $approvers->Executive3 > 0 ? app(EmployeeLookupService::class)->getEmployeeDetails($approvers->Executive3) : '',
            ];

            $approver_level = 1;

            foreach ($sign_arr as $value) {

                $data_to_insert = (object) [
                    'Order' => $approver_level,
                    'EmpID' => '',
                    'Name' => '',
                    'Position' => '',
                ];

                if ($value != '') {
                    $data_to_insert->EmpID = $value->EmpID;
                    $data_to_insert->Name = $value->Wname;
                    $data_to_insert->Position = trim($value->Positn);
                }

                array_push($signatories, $data_to_insert);

                $approver_level += 1;
            }
        }

        return $signatories;
    }

    protected $rules = [
        'ArvDate' => ['required', 'date_format:Y/m/d H:i'],
        'accomplishment' => ['required'],
        'RecordNo' => ['required'],
        'ActNoDays' => ['required', 'numeric'],
    ];

    protected $messages = [
        'RecordNo.required' => 'No Record Number indicated, please try again',
        'ArvDate.required' => 'Please indicate your arrivial date!',
        'ArvDate.date_format' => 'Please provide a proper arrival date.',
        'ActNoDays.required' => 'Number of days must be indicated!',
        'ActNoDays.numeric' => 'Number of days value must be a number!',
        'accomplishment.required' => 'Please indicate your accomplishment!',
    ];

    public function setOBArrivalDate(Request $request)
    {
        set_time_limit(0);

        //set arrival date to hist and fldwrk
        $today = date('Y-m-d h:i:s');

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $hist_data = OBApplications::find($request->RecordNo);

        if (empty($hist_data)) {
            return response()->json(['message' => 'No Filed application found, please try again!'], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub LVOBOTWFH Monitoring',
            'action_type' => 'Editing Arrival of OB',
            'UserID' => $request?->UserID,
            'employee' => $hist_data->EmpId,
        ];

        if ($hist_data->FinalStatus != 1) {
            return response()->json(['message' => 'Business Trip application is not approved yet!'], 400);
        }

        if ((float) $request->ActNoDays <= 0.0) {
            return response()->json(['message' => 'Actual Days must be greater than 0!'], 400);
        }

        try {
            $history_data->employee = $hist_data->EmpId;

            //update hist
            $hist_data->update([
                'Edited' => 1,
                'ArvDate' => date('Y-m-d h:ia', strtotime($request->ArvDate)),
                'ActNoDays' => $request->ActNoDays,
                'ArvDateEdit' => $today,
                'accomplishment' => $request->accomplishment,
            ]);

            $contact_person = str_replace("/", "|", trim($hist_data->ContactName));

            //then fetch and update record too
            ApprovedOB::where('EmpID', '=', $hist_data->EmpId)
                ->whereDate('FileDate', '=', date('Y-m-d', strtotime($hist_data->DateFiled)))
                ->where('DestLoc', '=', trim($hist_data->Destination))
                ->where('bDepTime', '=', $hist_data->DepDate)
                ->where('OrigLoc', '=', trim($hist_data->Origin))
                ->update([
                    'EstNumDays' => $hist_data->EstNoDays,
                    'HROStatus' => 'Approved',
                    'ActNumDaysDuty' => $request->ActNoDays,
                    'ActNumDaysAll' => $request->ActNoDays,
                    'dArvDate' => $request->ArvDate,
                    'dArvTime' => $request->ArvDate,
                    'ConPer' => $contact_person,
                    'done' => 1,
                    'ArvDateEdit' => $today,
                ]);

            app(TransactionHistoryService::class)->record($history_data);

            return response()->json(['message' => 'Arrival Date has been set.']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function fetchFiledApplication(Request $request)
    {
        $tables = (array) [
            'LV' => (object) ['hist' => LeaveHist::class],
            'OBT' => (object) ['hist' => OBApplications::class],
            'OT' => (object) ['hist' => OTHist::class],
            'UT' => (object) ['hist' => UTHist::class],
            'CRD' => (object) ['hist' => ApprovedCRD::class],
            'OBL' => (object) ['hist' => ApprovedOBL::class],
            'WFH' => (object) ['hist' => WFHApplications::class],
            'LTCONSIDERATION' => (object) ['hist' => LateArrivalConsiderationHist::class],
        ];

        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
            'LTCONSIDERATION' => "trdate",
        ];

        $histModel = $tables[$request->type]->hist;

        $data = $histModel->find($request->RecordNo);

        if (empty($data)) {
            return response()->json(['message' => 'No filed application was found, please try again.'], 400);
        }

        return response()->json($data);
    }

    protected $filingRules = [
        'LV' => [
            'EmpId' => ['required'],
            'OrigSched' => ['required'],
            'StartDate' => ['required'],
            'EndDate' => ['required'],
            'LeaveType' => ['required'],
            'NoOfDays' => ['required'],
            'Reason' => ['required'],
        ],
        'OBT' => [
            'EmpId' => ['required'],
            'Origin' => ['required'],
            'Destination' => ['required'],
            'DepDate' => ['required'],
            'EstNoDays' => ['required'],
            'Purpose' => ['required'],
            'ContactName' => ['required'],
            'Approvedby' => ['required'],
            'Notedby' => ['required'],
        ],
        'OT' => [
            'EmpId' => ['required'],
            'OtDate' => ['required'],
            'StartTime' => ['required'],
            'EndTime' => ['required'],
            'Purpose' => ['required'],
        ],
        'UT' => [
            'EmpId' => ['required'],
            'UtDate' => ['required'],
            'UtTime' => ['required'],
            'Reason' => ['required'],
        ],
        'CRD' => [
            'EmpId' => ['required'],
            'Date1' => ['required'],
            'Date2' => ['required'],
            'Reason' => ['required'],
        ],
        'OBL' => [
            'EmpId' => ['required'],
            'OBDate' => ['required'],
            'Purpose' => ['required'],
        ],
        'WFH' => [
            'EmpId' => ['required'],
            'wfhDate' => ['required'],
            'StartTime' => ['required'],
            'EndTime' => ['required'],
            'Reason' => ['required'],
            'Projcode' => ['required'],
        ],
        'LTCONSIDERATION' => [
            'EmpId' => ['required'],
            'trdate' => ['required'],
            'reason' => ['required'],
        ],
    ];

    protected $filingMessages = [
        'LV' => [
            'EmpId.required' => 'Employee ID is required.',
            'OrigSched.required' => 'Original schedule is required.',
            'StartDate.required' => 'Start date is required.',
            'EndDate.required' => 'End date is required.',
            'LeaveType.required' => 'Leave type is required.',
            'NoOfDays.required' => 'Number of days is required.',
            'Reason.required' => 'Reason for leave is required.',
        ],
        'OBT' => [
            'EmpId.required' => 'Employee ID is required.',
            'Origin.required' => 'Origin location is required.',
            'Destination.required' => 'Destination location is required.',
            'DepDate.required' => 'Departure date is required.',
            'EstNoDays.required' => 'Estimated number of days is required.',
            'Purpose.required' => 'Purpose of the trip is required.',
            'ContactName.required' => 'Contact person name is required.',
            'Approvedby.required' => 'Approval by is required.',
            'Notedby.required' => 'Noted by is required.',
        ],
        'OT' => [
            'EmpId.required' => 'Employee ID is required.',
            'OtDate.required' => 'Overtime date is required.',
            'StartTime.required' => 'Start time is required.',
            'EndTime.required' => 'End time is required.',
            'Purpose.required' => 'Purpose of overtime is required.',
        ],
        'UT' => [
            'EmpId.required' => 'Employee ID is required.',
            'UtDate.required' => 'Undertime date is required.',
            'UtTime.required' => 'Undertime time is required.',
            'Reason.required' => 'Reason for undertime is required.',
        ],
        'CRD' => [
            'EmpId.required' => 'Employee ID is required.',
            'Date1.required' => 'First date is required.',
            'Date2.required' => 'Second date is required.',
            'Reason.required' => 'Reason for CRD is required.',
        ],
        'OBL' => [
            'EmpId.required' => 'Employee ID is required.',
            'OBDate.required' => 'OB date is required.',
            'Purpose.required' => 'Purpose of OB is required.',
        ],
        'WFH' => [
            'EmpId.required' => 'Employee ID is required.',
            'wfhDate.required' => 'WFH date is required.',
            'StartTime.required' => 'Start time is required.',
            'EndTime.required' => 'End time is required.',
            'Reason.required' => 'Reason for WFH is required.',
            'Projcode.required' => 'Project code is required.',
        ],
        'LTCONSIDERATION' => [
            'EmpId.required' => 'Employee ID is required.',
            'trdate.required' => 'Transaction date is required.',
            'reason.required' => 'Reason for late arrival consideration is required.',
        ],
    ];

    public function checkIfForDA(Request $request)
    {
        $today = date('Y-m-d');
        $filed_date = new DateTime($today);
        $employee = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($request->EmpId);

        if (empty($employee)) {
            return response()->json(['message' => 'Employee not found, please try again.'], 400);
        }

        //late filing only
        $types = (array) [
            'OBT' => (array) ['first_date' => 'DepDate', 'second_date' => 'ArvDate'],
            'OT' => (array) ['first_date' => 'StartTime', 'second_date' => 'EndTime'],
            'UT' => (array) ['first_date' => 'UtDate', 'second_date' => 'UtDate'],
            'CRD' => (array) ['first_date' => 'Date2', 'second_date' => 'Date2'],
            'OBL' => (array) ['first_date' => 'OBDate', 'second_date' => 'OBDate'],
            'WFH' => (array) ['first_date' => 'StartTime', 'second_date' => 'EndTime'],
            'LV' => (array) ['first_date' => 'StartDate', 'second_date' => 'EndDate']
        ];

        if (!isset($types[$request->type])) {
            return response()->json([], 200);
        }

        if (in_array($request->type, ['OBT', 'OT', 'UT', 'CRD', 'OBL', 'WFH', 'LV'])) {
            $start_col = $types[$request->type]['first_date'];
            $end_col = $types[$request->type]['second_date'];

            $start_time = new DateTime($request->$start_col);
            $start_time->setTime(0, 0, 0);

            if ($request->type != 'OBT' && $request->type != 'OBL' && $request->type != 'UT' && $request->type != 'CRD') {
                $end_time = new DateTime($request->$end_col);

                if ($start_time > $end_time) {
                    return response()->json(['message' => 'Start time must be earlier than end time.'], 400);
                }
            }

            if ($request->type != 'LV') {
                $diff = $start_time->diff($filed_date);

                if ($diff->d >= 1 && ($start_time < $filed_date)) {
                    return response()->json(['message' => 'This application is subject to disciplinary action: late filing.'], 400);
                }

                $real_start_time = new DateTime($request->$start_col);
                $real_end_time = new DateTime($request->$end_col);

                if ($request->type == 'OT') {

                    $ot_difference = $real_start_time->diff($real_end_time);

                    $condition_param = $employee->LevelID <= 3 ? 180 : 60;

                    if ((($ot_difference->h * 60) + $ot_difference->m) < $condition_param) {
                        return response()->json(['message' => 'This Application will not be credited, overtime must be at least ' . (intval($condition_param / 60)) . ' hour(s).'], 400);
                    }
                }
            }
        }

        //check if leave is for da
        if ($request->type == 'LV') {

            $leave_type = $request->LeaveType;
            $SL_BALANCE = $employee->SL;
            $VL_BALANCE = $employee->VL;

            //check if el and sl is filed upon return to office
            if ($leave_type == 'EL' || $leave_type == 'SL') {
                $leave_end_date = date('Y-m-d', strtotime($request->EndDate));

                // Look for the first day the employee returned to work after the leave
                $rto_date_record = TDTRBranch::select('trdate')
                    ->where('empid', $request->EmpId)
                    ->where('trdate', '>', $leave_end_date)
                    ->whereNotNull('in1') // Employee was present (returned)
                    ->orderBy('trdate', 'asc')
                    ->first();

                if ($rto_date_record) {
                    $rto_date = new DateTime($rto_date_record->trdate); // First return-to-office date

                    // Late if they returned to work and filed the leave after that
                    if ($filed_date > $rto_date) {
                        return response()->json([
                            'message' => 'This application is subject to disciplinary action: late filing.'
                        ], 400);
                    }
                }
            }

            //check if vl is >= 3 days before avail date
            if ($leave_type == 'VL') {
                $start_date = new DateTime($request->StartDate);

                $diff = $start_date->diff($filed_date);

                if ($diff->d < 3) {
                    return response()->json(['message' => 'This application is subject to disciplinary action: late filing.'], 400);
                }
            }

            if ($leave_type == 'EL') {
                $total_el_filed = DTRFinal::select('empid')
                    ->where('empid', $request->EmpId)
                    ->where('trdate', '<', date('Y-m-d', strtotime($request->StartDate)))
                    ->where('pyear', date('Y', strtotime($request->StartDate)))
                    ->where('el', '>', 0)
                    ->count();

                if (($total_el_filed + $request->NoOfDays) > 5) {
                    return response()->json(['message' => 'This application is subject to AWOP, having exceeded the allowable 5 ELs per year.'], 400);
                }
            }

            //check if will exceed balance
            if ($leave_type == 'SL' && ($SL_BALANCE < $request->NoOfDays)) {
                return response()->json(['message' => 'This application is subject to AWOP, Sick Leave balance is not enough to cover this application.'], 400);
            }

            if (($leave_type == 'VL'  || $leave_type == 'EL') && ($VL_BALANCE < $request->NoOfDays)) {
                return response()->json(['message' => 'This application is subject to AWOP, Vacation Leave balance is not enough to cover this application.'], 400);
            }
        }

        return response()->json([], 200);
    }

    public function checkIfDataIsValid(Request $request)
    {
        $attendanceContext = app(TimekeepingAttendanceContextService::class);
        $employee = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($request->EmpId);

        //check if dtr is not yet finalized
        $columns_to_utilize = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
            'LTCONSIDERATION' => 'trdate',
        ];

        $pay_month = date('Y-m-01', strtotime('+1 month', strtotime($columns_to_utilize[$request->type])));
        $pay_year = date('Y', strtotime($pay_month));

        $is_processed = PayMaster::select('spay')
            ->where('pmonth', date('F', strtotime($pay_month)))
            ->where('pyear', $pay_year)
            ->first();

        if (!empty($is_processed)) {
            return response()->json(['message' => 'Payroll for pay month of ' . date('F', strtotime($pay_month)) . ' is already posted, you cannot file application for this month.'], 400);
        }

        $is_finalized = DTRFinal::select('empid')
            ->where('pmonth', date('F', strtotime($pay_month)))
            ->where('pyear', $pay_year)
            ->first();

        $is_temp_finalized = TempDTRFinal::select('empid')
            ->where('pmonth', date('F', strtotime($pay_month)))
            ->where('pyear', $pay_year)
            ->first();

        if (!empty($is_finalized) || !empty($is_temp_finalized)) {
            return response()->json(['message' => 'DTR for pay month of ' . date('F', strtotime($pay_month)) . ' is already finalized, you cannot file application for this month.'], 400);
        }

        $validator = Validator::make($request->all(), $this->filingRules[$request->type], $this->filingMessages[$request->type]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate application found, please check application dates and try again.'], 400);
        }

        if ($request->type === 'LV') {
            $is_invalid = $this->checkDocuments($request);

            if ($is_invalid) {
                return response()->json(['message' => 'Application requires documents, please upload and try again.'], 400);
            }
        }

        if ($request->type === 'CRD') {
            //check if date 1 is officialy rd $employee->TimeID
            // $check_rendered_log = TDTRBranch::select('timeid')
            //     ->where('empid', '=', $employee->EmpID)
            //     ->where('trdate', '=', date('Y-m-d', strtotime($request->Date1)))
            //     ->first();

            // $work_suspension = app(AttendanceCalendarService::class)->getWorkSuspension($request->Date1, $employee->Division);

            // $getRequiredLogs = $attendanceContext->getRequiredLogs($request->Date1, $employee, !empty($check_rendered_log) ? $check_rendered_log : (object) ['timeid' => 0], $work_suspension);

            // if ($getRequiredLogs['is_required']) {

            //     //check if holiday
            //     $is_holiday = Holiday::whereDate('CalDate', date('Y-m-d', strtotime($request->Date1)))
            //         ->get();

            //     $hol = 0;

            //     foreach ($is_holiday as $data) {
            //         if (trim($data->Branch) == trim($employee->Division) || $data->Branch == null) {
            //             $hol += 1;
            //         }
            //     }

            //     if ($hol == 0) {
            //         return response()->json(['message' => 'Selected scheduled rest day is not valid, this date is registered as regular working day, please check and try again'], 400);
            //     }
            // }

            //check if leave
            $has_leave = LeaveHist::where('EmpId', '=', $request->EmpId)
                ->where(DB::raw('CAST(StartDate as date)'), '>=', date('Y-m-d', strtotime($request->Date2)))
                ->where(DB::raw('CAST(EndDate as date)'), '<=', date('Y-m-d', strtotime($request->Date2)))
                ->where(DB::raw('CAST(COALESCE(is_deleted,0) as int)'), '!=', 1)
                ->first();

            if (!empty($has_leave)) {
                return response()->json(['message' => 'Leave application found on selected new rest day, please check application dates and try again.'], 400);
            }
        }

        //check if sl ml bl mcl has attachment
        return response()->json(['message' => 'Confirm action and save?'], 200);
    }

    public function saveFiledApplication(Request $request)
    {
        $employee = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($request->EmpId);

        DB::connection('sqlsrv')->beginTransaction();

        try {
            $tables = (array) [
                'hist' => (array) [
                    'LV' => LeaveHist::class,
                    'OBT' => OBApplications::class,
                    'OT' => OTHist::class,
                    'UT' => UTHist::class,
                    'CRD' => ApprovedCRD::class,
                    'OBL' => ApprovedOBL::class,
                    'WFH' => WFHApplications::class,
                    'LTCONSIDERATION' => LateArrivalConsiderationHist::class,
                ],
                'approval' => (array)    [
                    'LV' => LeaveApproval::class,
                    'OBT' => OBApproval::class,
                    'OT' => OTApproval::class,
                    'OBL' => OBApproval::class,
                    'UT' => UTApproval::class,
                    'CRD' => CRDApproval::class,
                    'WFH' => WFHApproval::class,
                    'LTCONSIDERATION' => LateArrivalConsiderationApproval::class,
                ],
            ];

            $dateFiled = date('Y-m-d H:i:s');

            if ($request->type == 'OBT') {
                if ((float) $request?->EstNoDays <= 0) {
                    return response()->json(['message' => 'No of days must be greater than 0.'], 422);
                }
            }

            //get approver
            $approver = app(EmployeeLookupService::class)->getEmployeeApproverDetails($request->EmpId);
            $approverId = app(EmployeeLookupService::class)->getInitialApproverId($request->EmpId);

            if ($request->type == 'LTCONSIDERATION') {
                $approverId = 350;
            }

            $histModel = $tables['hist'][$request->type];
            $approvalModel = $tables['approval'][$request->type];
            $EmpID = $request->EmpId;

            if ($request->type == 'OBL') {
                $recordNumber = $histModel::select('RecordNo')
                    ->orderBy('RecordNo', 'desc')
                    ->first();

                if (!empty($histModel)) {
                    $request['RecordNo'] = $recordNumber->RecordNo + 1;
                    $request['EmpID'] = $request->EmpId;
                }
            }

            if ($request->type == 'CRD') {
                $this->evaluateCRD($employee, $request);
            }

            if ($request->type == 'WFH') {
                $request['Projname'] = $request->Projname ? $request->Projname : ' ';
            }

            $application = $histModel::create($request->all() + [
                'DateFiled' => $dateFiled,
                'forwardto' => $approverId ?? 350
            ]);

            //if OBT or OBL add ForLunch Column
            $apprData = (array) [
                'RecordNo' => $request->type != 'OBL' ?  $application->RecordNo : $request['RecordNo'],
                'EmpId' => $EmpID,
                'DateForwarded' => date('Y-m-d'),
                'cStatus' => 'PENDING', // Default status
                'ApprLevel' => 1, // First level approver
                'ApproverID' => $approverId ?? 350
            ];

            if (in_array($request->type, ['OBT', 'OBL'])) {
                $apprData['ForLunch'] = $request->type == 'OBL' ? 1 : 0; // Set ForLunch if applicable
            }

            $approvalModel::create($apprData);

            //if leave then set

            if ($request->type === 'LV') {
                $types = [
                    'PL',
                    'ML',
                    'BL',
                    'SL',
                    'MCL',
                ];

                if (in_array($request->LeaveType, $types)) {
                    $check_if_with_document = $this->checkDocFunction($request);

                    if (!empty($check_if_with_document)) {
                        SupportingDocuments::select('DocNo')
                            ->where('LvType', $request->LeaveType)
                            ->where('EmpId', $request->EmpId)
                            ->whereBetween(DB::raw('CAST(FilingPeriod as date)'), [date('Y-m-d', strtotime($request->StartDate)), date('Y-m-d', strtotime($request->EndDate))])
                            ->update(['RecordNo' => $application->RecordNo, 'DateEncoded' => date('Y-m-d H:i:s')]);
                    }
                }
            }

            $history_data = (object) [
                'program_name' => 'PeopleHub LVOBOTWFH Monitoring',
                'action_type' => 'Filed application for ' . $request->type . ' record # ' . $application->RecordNo,
                'UserID' => $request?->UserID,
                'employee' => $EmpID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Filed application has been saved successfully.', 'RecordNo' => $application->RecordNo], 200);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    private function evaluateCRD($employee, &$request)
    {
        $original_sched = $employee->TimeID;

        //add timeid
        $schedule = TDTRBranch::select('timeid')
            ->where('empid', '=', $employee->EmpID)
            ->where('trdate', '=', date('Y-m-d', strtotime($request->Date1)))
            ->first();

        if (!empty($schedule)) {
            $original_sched = $schedule->timeid;
        }

        $request['TimeId1'] = $original_sched;

        $baseSchedule = TimeSchedLibrary::find($original_sched);

        if (empty($baseSchedule)) {
            $request['TimeId2'] = $original_sched;
            return;
        }

        $dayMapping = [
            'Mon' => ['suffix' => '', 'label' => 'Monday'],
            'Tue' => ['suffix' => 'tue', 'label' => 'Tuesday'],
            'Wed' => ['suffix' => 'wed', 'label' => 'Wednesday'],
            'Thu' => ['suffix' => 'thu', 'label' => 'Thursday'],
            'Fri' => ['suffix' => 'fri', 'label' => 'Friday'],
            'Sat' => ['suffix' => 'sat', 'label' => 'Saturday'],
            'Sun' => ['suffix' => 'sun', 'label' => 'Sunday'],
        ];

        $originalRestDay = (new DateTime($request->Date1))->format('D');
        $newRestDay = (new DateTime($request->Date2))->format('D');

        if (!isset($dayMapping[$originalRestDay]) || !isset($dayMapping[$newRestDay])) {
            $request['TimeId2'] = $original_sched;
            return;
        }

        $newSchedule = [
            'NextDayLogOut' => $baseSchedule->NextDayLogOut == '1' ? 1 : 0,
        ];

        $uniqueTimes = [];
        $restDayLabels = [];
        $workingDayTemplate = null;

        foreach ($dayMapping as $dayMeta) {
            $daySuffix = $dayMeta['suffix'];
            $timeColumns = [
                'timein' . $daySuffix . '1',
                'timeout' . $daySuffix . '1',
                'timein' . $daySuffix . '2',
                'timeout' . $daySuffix . '2',
            ];

            $hasWorkingTime = false;

            foreach ($timeColumns as $column) {
                if (!blank($baseSchedule->{$column})) {
                    $hasWorkingTime = true;
                    break;
                }
            }

            if ($hasWorkingTime) {
                $workingDayTemplate = [];

                foreach ($timeColumns as $column) {
                    $workingDayTemplate[$column] = $baseSchedule->{$column};
                }

                break;
            }
        }

        foreach ($dayMapping as $dayCode => $dayMeta) {
            $daySuffix = $dayMeta['suffix'];
            $timeColumns = [
                'timein' . $daySuffix . '1',
                'timeout' . $daySuffix . '1',
                'timein' . $daySuffix . '2',
                'timeout' . $daySuffix . '2',
            ];

            if ($dayCode === $newRestDay) {
                $restDayLabels[] = $dayMeta['label'];

                foreach ($timeColumns as $column) {
                    $newSchedule[$column] = null;
                }

                continue;
            }

            foreach ($timeColumns as $column) {
                $newSchedule[$column] = $baseSchedule->{$column};
            }

            if ($dayCode === $originalRestDay && $dayCode !== $newRestDay && !empty($workingDayTemplate)) {
                foreach ($timeColumns as $index => $column) {
                    $templateColumn = array_keys($workingDayTemplate)[$index];
                    $newSchedule[$column] = $workingDayTemplate[$templateColumn];
                }
            }

            $isRestDay = collect($timeColumns)
                ->every(fn($column) => blank($newSchedule[$column]));

            if ($isRestDay) {
                $restDayLabels[] = $dayMeta['label'];
                continue;
            }

            $segment = [];

            if (!blank($newSchedule[$timeColumns[0]]) && !blank($newSchedule[$timeColumns[1]])) {
                $segment[] = date('g:i A', strtotime($newSchedule[$timeColumns[0]])) .
                    ' - ' .
                    date('g:i A', strtotime($newSchedule[$timeColumns[1]]));
            }

            if (!blank($newSchedule[$timeColumns[2]]) && !blank($newSchedule[$timeColumns[3]])) {
                $segment[] = date('g:i A', strtotime($newSchedule[$timeColumns[2]])) .
                    ' - ' .
                    date('g:i A', strtotime($newSchedule[$timeColumns[3]]));
            }

            $segment = implode(' / ', $segment);

            if ($segment !== '' && !in_array($segment, $uniqueTimes)) {
                $uniqueTimes[] = $segment;
            }
        }

        $description = implode(', ', $uniqueTimes);

        if (!empty($restDayLabels)) {
            $description .= ($description !== '' ? ' RD: ' : 'RD: ') . implode(', ', $restDayLabels);
        }

        if ($baseSchedule->NextDayLogOut == '1') {
            $description .= ' (Next Day Out)';
        }

        // Check if the schedule already exists
        $isAlreadyProfiled = TimeSchedLibrary::where(function ($query) use ($newSchedule) {
            foreach ($newSchedule as $column => $value) {
                if (is_null($value)) {
                    // Handle NULL values for all columns
                    $query->whereNull($column);
                } elseif (str_contains($column, 'timein') || str_contains($column, 'timeout')) {
                    // Ensure the column value is not null and is a valid time format
                    if ($value !== null) {
                        // Use TRY_CAST to prevent errors in case of invalid time format
                        $query->whereRaw("TRY_CAST($column AS time) = TRY_CAST(? AS time)", [$value]);
                    }
                } else {
                    // Handle non-time columns
                    $query->where($column, $value);
                }
            }
        })
            ->where('time_status', '=', 0)
            ->first();

        $resolvedTimeId = $isAlreadyProfiled?->timeid;

        //Insert the schedule if it does not exist
        if (empty($isAlreadyProfiled)) {
            $timeid = TimeSchedLibrary::max('timeid');
            $timeid_new = (int) $timeid + 1;

            $isAlreadyProfiled = TimeSchedLibrary::create(array_merge($newSchedule, [
                "timeid" => $timeid_new,
                "descript" => $description,
                "ndl_out" => "0",
                "ndl_in" => "0",
                "nd_out" => "0",
                "remarks" => null,
                "isFlexi" => "0",
                "time_status" => "0",
            ]));

            $resolvedTimeId = $timeid_new;
        }

        $request['TimeId2'] = $resolvedTimeId ?? $original_sched;
    }

    private function checkIfDuplicate($data)
    {
        $status = false;

        $columns = (array) [
            'UT' => 'UtDate',
            'CRD' => 'Date1',
            'OBL' => 'OBDate',
            'LTCONSIDERATION' => 'trdate',
        ];

        $tables = (array) [
            'LV' => LeaveHist::class,
            'OBT' => OBApplications::class,
            'OT' => OTHist::class,
            'UT' => UTHist::class,
            'CRD' => ApprovedCRD::class,
            'OBL' => ApprovedOBL::class,
            'WFH' => WFHApplications::class,
            'LTCONSIDERATION' => LateArrivalConsiderationHist::class,
        ];

        if (!isset($tables[$data->type])) {
            return $status;
        }

        $histModel = $tables[$data->type];

        $query = $histModel::select('RecordNo')
            ->where('EmpId', '=', $data->EmpId)
            ->where('RecordNo', '!=', $data?->RecordNo);

        if ($data->type == 'LV') {
            $query->where('LeaveType', $data->LeaveType)
                ->whereBetween(DB::raw('CAST(StartDate as date)'), [date('Y-m-d', strtotime($data->StartDate)), date('Y-m-d', strtotime($data->EndDate))])
                ->whereBetween(DB::raw('CAST(EndDate as date)'), [date('Y-m-d', strtotime($data->StartDate)), date('Y-m-d', strtotime($data->EndDate))]);
        } else if ($data->type == 'OT') {
            $query->whereBetween(DB::raw('CAST(StartTime as datetime)'), [date('Y-m-d H:i:s', strtotime($data->StartTime)), date('Y-m-d H:i:s', strtotime($data->EndTime))])
                ->whereBetween(DB::raw('CAST(EndTime as datetime)'), [date('Y-m-d H:i:s', strtotime($data->StartTime)), date('Y-m-d H:i:s', strtotime($data->EndTime))])
                ->where('FinalStatus', '<=', 1);
        } else if ($data->type == 'WFH') {
            $query->whereBetween(DB::raw('CAST(StartTime as date)'), [date('Y-m-d', strtotime($data->StartTime)), date('Y-m-d', strtotime($data->EndTime))])
                ->whereBetween(DB::raw('CAST(EndTime as date)'), [date('Y-m-d', strtotime($data->StartTime)), date('Y-m-d', strtotime($data->EndTime))]);
        } else if ($data->type == 'OBT') {
            $query->where(DB::raw('CAST(DepDate as datetime)'), '=', date('Y-m-d H:i:s', strtotime($data->DepDate)));
        } else if (isset($columns[$data->type]) && $data->type != 'CRD') {
            $query->whereDate($columns[$data->type], '=', date('Y-m-d', strtotime($data->{$columns[$data->type]})));
        }

        $data = $query->where(DB::raw('CAST(COALESCE(is_deleted,0) as int)'), '!=', 1)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }

    public function printOBForm(string $recordNo, string | int $UserID)
    {
        $ob_data = OBApplications::find($recordNo);

        if (empty($ob_data)) {
            return response()->json(['message' => 'No existing record found, please try again.'], 400);
        }

        // October 6 2025 - 10 AM pina tanggal ni labli
        // if ($ob_data->ArvDate != null || $ob_data->ArvDate != '') {
        //     return response()->json(['message' => 'You can no longer print this form, Arrival date has already been set.'], 400);
        // }

        $employee_details = EmployeeInformation::selectRaw("RTRIM(tEmployee.Wname) as Wname, RTRIM(tEmployee.Positn) as Position, RTRIM(tEmployee.Department) as Department, lbBranch.Company, lbBranch.BrLoc, lbBranch.BrAddress")
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->where('EmpID', $ob_data->EmpId)
            ->first();

        if (empty($employee_details)) {
            return response()->json(['message' => 'Employee detials were not found, please try again'], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub LVOBOTWFH Monitoring',
            'action_type' => 'Print OB Form with record #' . $recordNo,
            'UserID' => $UserID,
            'employee' => $ob_data->EmpId,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        if ($UserID != $ob_data->EmpId) {
            $UserID = $ob_data->EmpId;
        }

        try {
            $signatories = (array) [
                'prepared_by' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
                'noted_by' => app(EmployeeLookupService::class)->getEmployeeDetails($ob_data->Notedby ?? 0),
                'approved_by' => app(EmployeeLookupService::class)->getEmployeeDetails($ob_data->Approvedby ?? 0),
            ];

            $pdf = Pdf::loadView('Reports.LVOBOTWFH.print-obt', ['employee_details' => $employee_details, 'details' => $ob_data, 'signatories' => $signatories])->setPaper('letter', 'portrait');
            return $pdf->stream('OfficialBusinessTrip_' . $recordNo . '_EmpID_' . $ob_data->EmpId . '.pdf');
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong, ' . $e->getMessage()], 400);
        }
    }

    public function getFilingDetails($RecordNo, $Type)
    {
        $tables = (array) [
            'LV' => LeaveHist::class,
            'OBT' => OBApplications::class,
            'OT' => OTHist::class,
            'UT' => UTHist::class,
            'CRD' => ApprovedCRD::class,
            'OBL' => ApprovedOBL::class,
            'WFH' => WFHApplications::class,
            'LTCONSIDERATION' => LateArrivalConsiderationHist::class,
        ];

        if (!isset($tables[$Type])) {
            return response()->json(['message' => 'Invalid type provided.'], 400);
        }

        $histModel = $tables[$Type];

        $data = $histModel::find($RecordNo);

        if (empty($data)) {
            return response()->json(['message' => 'No existing record found, please try again.'], 400);
        }

        return response()->json($data);
    }

    public function updateRecords(Request $request)
    {
        return '';
    }

    public function forwardFiling(Request $request)
    {
        $tables = (array) [
            'hist' => (array) [
                'LV' => LeaveHist::class,
                'OBT' => OBApplications::class,
                'OT' => OTHist::class,
                'UT' => UTHist::class,
                'CRD' => ApprovedCRD::class,
                'OBL' => ApprovedOBL::class,
                'WFH' => WFHApplications::class,
                'LTCONSIDERATION' => LateArrivalConsiderationHist::class,
            ],
            'approval' => (array) [
                'LV' => LeaveApproval::class,
                'OBT' => OBApproval::class,
                'OT' => OTApproval::class,
                'OBL' => OBApproval::class,
                'UT' => UTApproval::class,
                'CRD' => CRDApproval::class,
                'WFH' => WFHApproval::class,
                'LTCONSIDERATION' => LateArrivalConsiderationApproval::class,
            ],
        ];

        $request->validate([
            'Data' => 'required',
        ]);

        try {
            foreach ($request->Data as $value) {

                $next_approver = app(EmployeeLookupService::class)->getNextApproverMap($value['EmpId']);

                $id = $value['RecordNo'];

                $histModel = $tables['hist'][$request->type];
                $approvalModel = $tables['approval'][$request->type];

                $hist = $histModel::find($id);

                if (empty($hist)) {
                    return response()->json(['message' => 'No existing record found, please try again.'], 400);
                }

                if ($hist->forwardto == 0) {
                    //check 4app lv
                    $apprData = $approvalModel::select('ApproverID')
                        ->where('RecordNo', '=', $id)
                        ->where('EmpId', '=', $value['EmpId'])
                        ->first();

                    if (empty($apprData)) {
                        return response()->json(['message' => 'This Application has already been approved, please check and try again.'], 400);
                    }

                    $hist->forwardto = ($next_approver[$hist->forwardto] ?? 350);
                }

                if (!isset($next_approver[$hist->forwardto]) && $hist->FinalStatus == 0) {
                    $hist->forwardto = array_key_last($next_approver);
                }

                $approver = $hist->forwardto;

                //check if current approver is already final approver on next_approver
                if (!isset($next_approver[$approver])) {
                    return response()->json(['message' => 'Current approver is already the final approver, cannot forward anymore.', 'approver' => $next_approver], 400);
                }

                $forwardTo = $next_approver[$approver] ?? 350;

                //get which level of approver is this in the next approver array
                $approver_level = array_search($approver, array_keys($next_approver)) + 1;

                $hist->update(['forwardto' => $forwardTo, ('Approved' . $approver_level) => $request->UserID, ('appr' . $approver_level . 'date') => date('Y-m-d'), 'LastApprover' => "Forwarded on " . date('F d Y h:iA') . " by " . $request->UserID]);

                $approvalModel::where('RecordNo', '=', $id)
                    ->where('EmpId', '=', $value['EmpId'])
                    ->update(['DateForwarded' => date('Y-m-d'), 'ApproverID' => $forwardTo, 'ApprLevel' => $approver_level + 1]);
            }

            return response()->json(['message' => 'Selected HR Filing request has been forwarded.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function checkDocuments(object $data)
    {
        //Paternity 7 days
        //Maternity 105 days
        //Magna Carta 90 days
        $types = [
            'PL',
            'ML',
            'BL',
            'SL',
            'MCL',
        ];

        if (!in_array($data->LeaveType, $types)) {
            return false;
        }

        if ($data->LeaveType === 'SL' && $data->NoOfDays <= 2) {
            return false;
        }

        $check_if_with_document = $this->checkDocFunction($data);

        if (!empty($check_if_with_document)) {
            return false;
        }

        return true;
    }

    private function checkDocFunction(object $data)
    {
        return SupportingDocuments::select('DocNo')
            ->where('LvType', $data->LeaveType)
            ->where('EmpId', $data->EmpId)
            ->whereBetween(DB::raw('CAST(FilingPeriod as date)'), [date('Y-m-d', strtotime($data->StartDate)), date('Y-m-d', strtotime($data->EndDate))])
            ->first();
    }
}
