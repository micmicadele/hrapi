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
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\OTHist;
use App\Models\Libraries\UTHist;
use App\Models\Libraries\WFHApplications;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\Tasks\EmployeeEnrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $query = EmployeeInformation::select('EmpID', 'Wname')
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

        return response()->json($employees);
    }

    public function delete(Request $request)
    {
        $helper = new HelpersCtrl();

        $history_data = (object) [
            'program_name' => 'HRv2 LVOBOTWFH Monitoring',
            'action_type' => 'Removal of Record',
            'UserID' => $request?->UserID,
            'employee' => null,
        ];

        $helper->saveTransactionHistory($history_data);

        $month = date('F', strtotime($request->first_date));
        $year = date('Y', strtotime($request->first_date));

        //check if payroll is posted
        $is_posted = PayMaster::select('empid')
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->where('spay', '1')
            ->first();

        if (!empty($is_posted)) {
            return response()->json(['message' => 'Action is cancelled, Payroll is already posted!']);
        }

        //check if with finalized dtr
        $is_finalized = DTRFinal::select('empid')
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->first();

        $is_temp_finalized = TempDTRFinal::select('empid')
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->first();

        if (!empty($is_finalized) || !empty($is_temp_finalized)) {
            return response()->json(['message' => 'Action is cancelled, DTR is already finalized!']);
        }

        $tables = (array) [
            'LV' => (object) ['hist' => LeaveHist::class, 'approved' =>  LVMgt::class],
            'OBT' => (object) ['hist' => OBApplications::class, 'approved' => ApprovedOB::class],
            'OT' => (object) ['hist' => OTHist::class, 'approved' => ApprovedOvertime::class],
            'UT' => (object) ['hist' => UTHist::class, 'approved' => UTHist::class],
            'CRD' => (object) ['hist' => ApprovedCRD::class, 'approved' => ApprovedCRD::class],
            'OBL' => (object) ['hist' => ApprovedOBL::class, 'approved' => ApprovedOBL::class],
            'WFH' => (object) ['hist' => WFHApplications::class, 'approved' => ApprovedWFH::class],
        ];


        //check all necessary.
        //add history
        $approvedModel = $tables[$request->type]->approved;
        $histModel = $tables[$request->type]->hist;

        try {

            $hist_data = $histModel::find($request->RecordNo);

            if (!empty($hist_data)) {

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
                        "EmpID = " . $hist_data->EmpId,
                        "LvType = " . $lv_types[$hist_data->LeaveType],
                        "CAST(dFrom as date) = " . date('Y-m-d', strtotime($hist_data->StartDate)),
                        "CAST(dTo as date) = " . date('Y-m-d', strtotime($hist_data->EndDate)),
                        "NumDays = " . $hist_data->NoOfDays,
                        "Description = " . $hist_data->Reason
                    ],
                    'OBT' => [
                        "EmpID = " . $hist_data->EmpId,
                        "DestLoc = " . $hist_data->Destination,
                        "OrigLoc = " . $hist_data->Origin,
                        "CAST(dFrom as date) = " . date('Y-m-d', strtotime($hist_data->DepDate)),
                        "Description = " . $hist_data->Purpose
                    ],
                    'OT' => [
                        "EmpID = " . $hist_data->EmpId,
                        "CAST(tFrom as date) = " . date('Y-m-d', strtotime($hist_data->StartTime)),
                        "CAST(tTo as date) = " . date('Y-m-d', strtotime($hist_data->EndTime)),
                        "OvPurpose = " . $hist_data->Purpose
                    ],
                    'WFH' => [
                        "Projcode = " . $hist_data->EmpId,
                    ],
                ];

                $approvedModel::whereRaw($query[$request->type])->delete();
                $hist_data->delete();
            }

            return response()->json(['message' => 'Filed application has been removed.'], 200);
        } catch (QueryException $e) {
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
            'OBT' => "EmpId, CAST(DepDate as DATETIME) as first_date, CASE WHEN ArvDate IS NULL THEN '' ELSE CAST(ArvDate as DATETIME) END AS second_date, CONCAT('OB ', EstNoDays, ' | ', Purpose) as particulars",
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
            ->selectRaw("RecordNo, CAST(DateFiled as DATE) as date_filed," . $col_names[$data?->Type] . ",CONCAT(Approved1, ' | ', CAST(appr1date as DATE)) as first_approver, CONCAT(Approved2, ' | ', CAST(appr2date as DATE)) as second_approver, CONCAT(Approved3, ' | ', CAST(appr3date as DATE)) as third_approver, CONCAT(Approved4, ' | ', CAST(appr4date as DATE)) as fourth_approver, CONCAT(Approved5, ' | ', CAST(appr5date as DATE)) as fifth_approver, FinalStatus as status")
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
}
