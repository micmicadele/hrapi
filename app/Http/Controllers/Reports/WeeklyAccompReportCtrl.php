<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\Reports\WeeklyAccomplishmentReport;
use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WeeklyAccompReportCtrl extends Controller
{
    //
    protected $rules = [
        'EmpID' => ['required', 'string'],
        'accomplishment' => ['required', 'string'],
    ];

    protected $messages = [
        'EmpID.required' => 'You are not authorized!',
        'accomplishment.required' => 'Please indicate accomplishment',
    ];

    public function index()
    {
        $data = WeeklyAccomplishmentReport::select(
            '*',
        )
            ->distinct('Division')
            ->orderBy('Division')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->tr_date, $request->EmpID);

        if ($is_existing) {
            return response()->json(['message' => 'Accomplishment report for ' . date('F d, Y', strtotime($request->tr_date))  . ' has already been set.'], 400);
        }

        try {

            $Employee_Details = EmployeeInformation::select(
                'Division',
                'Department',
            )
                ->where('EmpID', $request->EmpID)
                ->first();

            $request['Division'] = trim($Employee_Details->Division);
            $request['Department'] = trim($Employee_Details->Department);

            WeeklyAccomplishmentReport::create($request->all());

            DB::commit();
            return response()->json(['message' => 'Success!, Report has been saved.']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function checkIfDuplicate(string $tr_date, string $EmpID)
    {
        $is_existing = WeeklyAccomplishmentReport::select(
            'EmpID',
        )
            ->whereDate('tr_date', '=', $tr_date)
            ->where('EmpID', '=', $EmpID)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    public function printReport($date_from, $date_to, $EmpID, $UserID)
    {
        $final_array = array();

        $Emp_info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'Department', 'Division', 'lbBranch.Company', 'Positn', 'LevelID', 'eRem')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('EmpID', $EmpID)
            ->first();

        if (empty($Emp_info)) {
            return response()->json(['message' => 'Employee does not exist, please try another.'], 400);
        }

        $start_period = new DateTime($date_from);
        $end_period = new DateTime($date_to);

        //loopable date range
        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        //check details of employee
        foreach ($days as $dt) {
            $tr_date = $dt->format('Y-m-d');

            $row_data = (object)
            [
                'tr_date' => $tr_date,
                'accomplishment' => '',
            ];

            $data = WeeklyAccomplishmentReport::select('accomplishment')
                ->whereDate('tr_date', $tr_date)
                ->where('EmpID', $EmpID)
                ->orderBy('tr_date')
                ->first();
            if (!empty($data)) {
                $row_data->accomplishment = $data->accomplishment;
            }

            $this->checkEmployeeStatus($EmpID, $tr_date, $row_data);

            array_push($final_array, $row_data);
        }

        $Emp_info->date_from = $date_from;
        $Emp_info->date_to = $date_to;

        $pdf = Pdf::loadView('Reports.WAR.print-indiv-war', ['head' => $Emp_info, 'body' => $final_array])->setPaper('letter', 'landscape');
        return $pdf->stream('Accomplishment_Report_Of_.' . $Emp_info->Wname . "_" . $date_from . "_" . $date_to . "_.pdf"); // ->download
    }

    public function checkEmployeeStatus($EmpID, $tr_date, &$row_data)
    {
        //leave
        $leave_details = ApprovedLeave::select('LvType', 'Description')
            ->where('EmpID', $EmpID)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$tr_date])
            ->orderBy('LeaveID', 'desc')
            ->first();

        if (!empty($leave_details)) {
            $row_data->accomplishment = ($row_data->accomplishment != '' ? $row_data->accomplishment : 'ON LEAVE') . ' - ' . $leave_details->LvType . ' | ' . $leave_details->Description;
        }

        //ob
        $ob_details = ApprovedOB::select('DestLoc', 'Description', 'accomplishment')
            ->where('EmpID', $EmpID)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dArvDate AS DATE)', [$tr_date])
            ->orderBy('WorkID', 'desc')
            ->first();

        if (!empty($ob_details)) {
            $row_data->accomplishment = ($row_data->accomplishment != '' ? $row_data->accomplishment : 'ON OFFICIAL BUSINESS') . ' - ' . $ob_details->DestLoc . ' | ' . $ob_details->Description . ' - Accomplishment: ' . $ob_details->accomplishment;
        }
    }

    public function printDepartmentReport($date_from, $date_to, $department, $division, $UserID)
    {
        $final_array = array();

        $Emp_info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'EmpID', 'Department', 'Division', 'lbBranch.Company', 'Positn', 'LevelID', 'eRem')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('Division', $division)
            ->where('Department', $department)
            ->whereIn('LevelID', [3, 4])
            ->where('eRem', '=', 'Active')
            ->orderBy('Wname')
            ->get();

        if (count($Emp_info) == 0) {
            return response()->json(['message' => 'No employees for this department, please try another.'], 400);
        }

        $start_period = new DateTime($date_from);
        $end_period = new DateTime($date_to);

        //loopable date range
        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        foreach ($Emp_info as $ee_data) {

            $ee_data->date_from = $date_from;
            $ee_data->date_to = $date_to;

            $body = array();

            //check details of employee
            foreach ($days as $dt) {
                $tr_date = $dt->format('Y-m-d');

                $row_data = (object)
                [
                    'tr_date' => $tr_date,
                    'accomplishment' => '',
                ];

                $data = WeeklyAccomplishmentReport::select('accomplishment')
                    ->whereDate('tr_date', $tr_date)
                    ->where('EmpID', $ee_data->EmpID)
                    ->orderBy('tr_date')
                    ->first();

                if (!empty($data)) {
                    $row_data->accomplishment = $data->accomplishment;
                }

                $this->checkEmployeeStatus($ee_data->EmpID, $tr_date, $row_data);

                array_push($body, $row_data);
            }

            $ee_data->body = $body;

            array_push($final_array, $ee_data);
        }


        $pdf = Pdf::loadView('Reports.WAR.print-department-war', ['header' => $final_array])->setPaper('letter', 'landscape');
        return $pdf->stream('Accomplishment_Report_Of_.' . $division . " | " . $department . "_" . $date_from . "_" . $date_to . "_.pdf"); // ->download
    }
}
