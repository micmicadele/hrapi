<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LogsEncoders;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\OTHist;
use App\Models\Libraries\UTHist;
use App\Models\Libraries\WFHApplications;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Tasks\EmployeeEnrollment;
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
        $util = new HelpersCtrl();

        $user_details = EmployeeInformation::select('Department', 'LevelID', 'Division', 'Department')
            ->where('EmpID', $UserID)
            ->where('eRem', 'Active')
            ->first();

        if (empty($user_details)) {
            return response()->json(['message' => 'You are un-authorized, employee list has been hidden.']);
        }

        $query = EmployeeInformation::select('EmpID', DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),)
            ->where('EmpID', '<', 4000);

        if (trim($user_details->Department) == 'HRMD') {
            $employees = $query
                ->orderBy('Wname', 'asc')
                ->get();
        } elseif ($user_details->LevelID <= 2) {
            if ($user_details->Division != 'Eternal Gardens - Head Office') {
                $Division = explode('-', $user_details->Division);
                $employees = $query
                    ->where('eRem', '=', 'Active')
                    ->where('Division', 'like', '%' . trim($Division[1]) . '%')
                    ->get();
            } else {
                $employees = $query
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
            ->orderBy('encoder', 'asc')
            ->first();

        if (!empty($managers)) {
            //append array of managers to employee list
            $managers = explode(',', $managers->manager_id);

            foreach ($managers as $manager) {
                if (!empty($manager)) {
                    $manager_details = $util->getEmployeeDetails($manager);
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
        $helper = new HelpersCtrl();

        $history_data = (object) [
            'program_name' => 'HRv2 LVOBOTWFH Monitoring',
            'action_type' => 'Removal of Record ' . $request->RecordNo . ' - ' . $request->type,
            'UserID' => $request?->UserID,
            'employee' => null,
        ];

        $date = new DateTime($request->first_date);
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
        ];

        $approvedModel = $tables[$request->type]->approved;
        $histModel = $tables[$request->type]->hist;

        try {
            DB::beginTransaction();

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
                ];

                $forwardingAppr = (array) [
                    'LV' => 'tLBT_4ApprLv',
                    'OBT' => 'tLBT_4ApprOb',
                    'OT' => 'tLBT_4ApprOt',
                    'UT' => 'tLBT_4ApprUt',
                    'CRD' => 'tLBT_4ApprCdr',
                    'WFH' => 'tLBT_4ApprWfh',
                ];

                if (in_array($request->type, (array) ['LV', 'OBT', 'OT', 'WFH'])) {
                    $approvedModel::whereRaw($query[$request->type]['query'], $query[$request->type]['params'])->update(['is_deleted' => 1]);
                }

                if (in_array($request->type, (array) ['LV', 'OBT', 'OT', 'WFH', 'UT', 'CRD'])) {
                    DB::connection('sqlsrv')->table($forwardingAppr[$request->type])->where('RecordNo', '=', $request->RecordNo)->delete();
                }

                $hist_data->update(['is_deleted' => 1]);
            }

            $helper->saveTransactionHistory($history_data);

            DB::commit();

            return response()->json(['message' => 'Filed application has been removed.'], 200);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function show(Request $request)
    {
        try {
            $data = $this->getFiledApplication($request);
            $signatories = $this->getSignatories($request?->Employee);

            return response()->json(['filed_applications' => $data, 'signatories' => $signatories]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getFiledApplication($data)
    {
        $tables = (array) [
            'LV' => "tLBT_LvHist",
            'OBT' => "tLBT_ObHist",
            'OT' => "tLBT_OtHist",
            'UT' => "tLBT_UtHist",
            'CRD' => "tLBT_CdrHist",
            'OBL' => "tLBT_ObLunch",
            'WFH' => "tLBT_WfhHist",
        ];

        $col_names = (array) [
            'LV' => "EmpId, CAST(StartDate as DATE) as first_date, CAST(EndDate as DATE) as second_date, CONCAT(RTRIM(LeaveType), ' ', NoOfDays, ' | ', Reason) as particulars",
            'OBT' => "EmpId, CAST(DepDate as DATETIME) as first_date, CASE WHEN CAST(Edited as INT) = 0 THEN '' ELSE CAST(ArvDate as DATETIME) END AS second_date, CONCAT('OB ', EstNoDays, ' | ', Purpose) as particulars",
            'OT' => "EmpId, CAST(StartTime as DATETIME) as first_date, CAST(EndTime as DATETIME) as second_date, Purpose as particulars",
            'UT' => "EmpId, CAST(UtDate as DATE) as first_date, CAST(UtTime as DATETIME) as second_date, Reason as particulars",
            'CRD' => "EmpId, CAST(Date1 as DATE) as first_date, CAST(Date2 as DATE) as second_date, Reason as particulars",
            'OBL' => "EmpId, CAST(OBDate as DATE) as first_date, CAST(OBDate as DATE) as second_date, Purpose as particulars",
            'WFH' => "EmpId, CAST(StartTime as DATE) as first_date, CAST(EndTime as DATE) as second_date, Reason as particulars",
        ];

        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
        ];

        $data = DB::connection('sqlsrv')
            ->table($tables[$data?->Type])
            ->selectRaw("RecordNo, DateFiled as date_filed," . $col_names[$data?->Type] . ",CONCAT(Approved1, ' | ', CAST(appr1date as DATE)) as first_approver, CONCAT(Approved2, ' | ', CAST(appr2date as DATE)) as second_approver, CONCAT(Approved3, ' | ', CAST(appr3date as DATE)) as third_approver, CONCAT(Approved4, ' | ', CAST(appr4date as DATE)) as fourth_approver, CONCAT(Approved5, ' | ', CAST(appr5date as DATE)) as fifth_approver, FinalStatus as status, COALESCE(is_deleted,0) as is_deleted")
            ->where('EmpId', '=', $data?->Employee)
            ->whereBetween(DB::raw('CAST(' . $where_param[$data?->Type] . ' as DATE)'), [date('Y-m-d', strtotime($data?->start_date)), date('Y-m-d', strtotime($data?->end_date))])
            ->orderBy('DateFiled', 'asc')
            ->get();

        return $data;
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
        $helper = new HelpersCtrl();

        $signatories = array();
        $approvers = EmployeeEnrollment::find($EmpID);

        if (!empty($approvers)) {

            $sign_arr = (array) [
                $approvers->Supervisor > 0 ? $helper->getEmployeeDetails($approvers->Supervisor) : '',
                $approvers->Manager > 0 ? $helper->getEmployeeDetails($approvers->Manager) : '',
                $approvers->Executive1 > 0 ? $helper->getEmployeeDetails($approvers->Executive1) : '',
                $approvers->Executive2 > 0 ? $helper->getEmployeeDetails($approvers->Executive2) : '',
                $approvers->Executive3 > 0 ? $helper->getEmployeeDetails($approvers->Executive3) : '',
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
        $helper = new HelpersCtrl();

        $history_data = (object) [
            'program_name' => 'HRv2 LVOBOTWFH Monitoring',
            'action_type' => 'Arrival of OB',
            'UserID' => $request?->UserID,
            'employee' => null,
        ];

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

            $helper->saveTransactionHistory($history_data);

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
        ];

        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
        ];

        $histModel = $tables[$request->type]->hist;

        $data = $histModel->find($request->RecordNo);

        if (empty($data)) {
            return response()->json(['message' => 'No filed application was found, please try again.'], 400);
        }

        return response()->json($data);
    }

    public function saveFiledApplication(Request $request)
    {
        $tables = (array) [
            'LV' => (object) ['hist' => LeaveHist::class],
            'OBT' => (object) ['hist' => OBApplications::class],
            'OT' => (object) ['hist' => OTHist::class],
            'UT' => (object) ['hist' => UTHist::class],
            'CRD' => (object) ['hist' => ApprovedCRD::class],
            'OBL' => (object) ['hist' => ApprovedOBL::class],
            'WFH' => (object) ['hist' => WFHApplications::class],
        ];

        $histModel = $tables[$request->type]->hist;

        $data = $histModel->find($request->RecordNo);

        if (empty($data)) {
            return response()->json(['message' => 'No filed application was found, please try again.'], 400);
        }

        return response()->json($data);
    }

    private function checkIfDuplicate($data)
    {
        $where_param = (array) [
            'LV' => "StartDate",
            'OBT' => "DepDate",
            'OT' => "StartTime",
            'UT' => "UtDate",
            'CRD' => "Date1",
            'OBL' => "OBDate",
            'WFH' => "StartTime",
        ];

        $tables = (array) [
            'LV' => LeaveHist::class,
            'OBT' => OBApplications::class,
            'OT' => OTHist::class,
            'UT' => UTHist::class,
            'CRD' => ApprovedCRD::class,
            'OBL' => ApprovedOBL::class,
            'WFH' => WFHApplications::class,
        ];

        $histModel = $tables[$data->type];

        $data = $histModel::where('EmpId', '=', $data->Employee)
            ->whereBetween(DB::raw('CAST(' . $where_param[$data?->Type] . ' as DATE)'), [date('Y-m-d', strtotime($data?->start_date)), date('Y-m-d', strtotime($data?->end_date))])
            ->where('RecordNo', '!=', $data->RecordNo)
            ->where('is_deleted', '=', 0)
            ->first();

        $status = false;

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }
}
