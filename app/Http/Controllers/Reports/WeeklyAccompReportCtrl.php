<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\WorkSuspension;
use App\Models\PayrollExtraction\TDTRBranch;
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

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->tr_date, $request->EmpID, $request?->id);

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

            WeeklyAccomplishmentReport::updateOrCreate(
                ['id' => $request->id],
                [
                    'EmpID' => $request->EmpID,
                    'Division' => $request->Division,
                    'Department' => $request->Department,
                    'tr_date' => $request->tr_date,
                    'accomplishment' => $request->accomplishment,
                ]
            );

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

    public function show($EmpID, $tr_date)
    {
        $war_data = WeeklyAccomplishmentReport::where('empid', $EmpID)
            ->whereDate('tr_date', $tr_date)
            ->first();

        return response()->json($war_data);
    }

    public function checkIfDuplicate(string $tr_date, string $EmpID,  $id = 0)
    {
        $is_existing = WeeklyAccomplishmentReport::select(
            'EmpID',
        )
            ->whereDate('tr_date', '=', $tr_date)
            ->where('EmpID', '=', $EmpID)
            ->where('id', '!=', $id)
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

        $pdf = Pdf::loadView(
            'Reports.WAR.print-indiv-war',
            ['head' => $Emp_info, 'body' => $final_array]
        )
            ->setPaper('letter', 'landscape');

        return $pdf->stream('Accomplishment_Report_Of_.' . $Emp_info->Wname . "_" . $date_from . "_" . $date_to . "_.pdf"); // ->download
    }

    public function checkEmployeeStatus($EmpID, $tr_date, &$row_data)
    {
        //leave
        $leave_details = ApprovedLeave::select('LvType', 'Description')
            ->where('EmpID', $EmpID)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$tr_date])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy('LeaveID', 'desc')
            ->first();

        if (!empty($leave_details)) {
            $row_data->accomplishment = ($row_data->accomplishment != '' ? $row_data->accomplishment : 'ON LEAVE') . ' - ' . $leave_details->LvType . ' | ' . $leave_details->Description;
            return;
        }

        //ob
        $ob_details = ApprovedOB::select('DestLoc', 'Description', 'accomplishment')
            ->where('EmpID', $EmpID)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dArvDate AS DATE)', [$tr_date])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->orderBy('WorkID', 'desc')
            ->first();

        if (!empty($ob_details)) {
            $row_data->accomplishment = ($row_data->accomplishment != '' ? $row_data->accomplishment : 'ON OFFICIAL BUSINESS') . ' - ' . $ob_details->DestLoc . ' | ' . $ob_details->Description . ' - Accomplishment: ' . $ob_details->accomplishment;
            return;
        }

        //suspension
        $sus_details = EmployeeSuspensions::where('empid', $EmpID)
            ->whereRaw('? between CAST(dFrom AS DATE) AND CAST(dTo AS DATE)', [$tr_date])
            ->first();

        if (!empty($sus_details)) {
            $row_data->accomplishment = ('ON SUSPENSION');
            return;
        }

        //rest day
        $is_rest_day = $this->getRequiredLogs($tr_date, $EmpID);

        if ($is_rest_day['no_of_logs'] == 0) {
            $row_data->accomplishment = ('REST DAY');
            return;
        }

        //holiday
        $is_holiday = $this->getHoliday($tr_date, $EmpID);

        if ($is_holiday['is_holiday']) {
            $row_data->accomplishment = ($is_holiday['details']->CalDesc);
            return;
        }

        $is_work_suspended = $this->getWorkSuspension($tr_date, $EmpID);

        if ($is_work_suspended['is_suspended']) {
            $row_data->accomplishment = ($is_work_suspended['details']->reason);
            return;
        }
    }

    public function getWorkSuspension($tr_date, $EmpID)
    {
        $is_suspended = false;
        $date = new DateTime($tr_date);

        $ee_info = EmployeeInformation::select('Division')
            ->where('EmpID', $EmpID)
            ->first();

        $Division = $ee_info->Division;

        $data = WorkSuspension::select('reason')
            ->whereDate('dateSuspend', $date)
            ->where('branch', '=', trim($Division))
            ->where('status', '=', 0)
            ->orderBy('dateSuspend', 'desc')
            ->first();

        if (!empty($data)) {
            $is_suspended = true;
        }

        return (array) ['details' => $data, 'is_suspended' => $is_suspended];
    }

    public function getHoliday(string $tr_date, $EmpID)
    {
        $is_holiday = false;
        $holiday_date = new DateTime($tr_date);

        $ee_info = EmployeeInformation::select('Division')
            ->where('EmpID', $EmpID)
            ->first();

        $Division = $ee_info->Division;

        $holiday = Holiday::whereDate('CalDate', '=', $holiday_date->format('Y-m-d'))
            ->where(function ($query) use ($Division) {
                $query->where('Branch', '=', null)
                    ->orWhere('Branch', '=', $Division);
            })
            ->first();

        if (!empty($holiday)) {
            $is_holiday = true;
        }

        return (array) ['details' => $holiday, 'is_holiday' => $is_holiday];
    }

    public function getRequiredLogs(string $tr_date, string $EmpID)
    {
        $tk_util = new DataFetchCtrl();

        $ee_info = EmployeeInformation::select('TimeID')
            ->where('EmpID', $EmpID)
            ->first();

        $dtr_info = TDTRBranch::select('timeid')
            ->whereDate('trdate', $tr_date)
            ->where('empid', $EmpID)
            ->first();

        $date = new DateTime($tr_date);

        $no_of_logs = 0;

        $requiredLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $schedule = $tk_util->getSchedule((int) $dtr_info?->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = $tk_util->getSchedule((int) $ee_info->TimeID, $date->format('Y-m-d'));
        }

        $requiredLogs['LOG1'] = (is_null($schedule->in1) || empty($schedule->in1)) ? null : new DateTime($schedule->in1);
        $requiredLogs['LOG2'] = (is_null($schedule->out1) || empty($schedule->out1)) ? null : new DateTime($schedule->out1);
        $requiredLogs['LOG3'] = (is_null($schedule->in2) || empty($schedule->in2)) ? null : new DateTime($schedule->in2);
        $requiredLogs['LOG4'] = (is_null($schedule->out2) || empty($schedule->out2)) ? null : new DateTime($schedule->out2);

        foreach ($requiredLogs as $key => $value) {
            $no_of_logs += (is_null($value)) ? 0 : 1;
        }

        return (array) ['is_required' => true, 'no_of_logs' => $no_of_logs];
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
