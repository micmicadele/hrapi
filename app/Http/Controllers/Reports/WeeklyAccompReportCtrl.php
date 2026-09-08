<?php

namespace App\Http\Controllers\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\TimeScheduleService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\Reports\WeeklyAccomplishmentReport;
use App\Services\Common\TransactionHistoryService;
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

        $Employee_Details = EmployeeInformation::select(
            'Division',
            'Department',
        )
            ->where('EmpID', $request->EmpID)
            ->first();

        if (empty($Employee_Details)) {
            return response()->json(['message' => 'Something went wrong, please double check and try again!'], 422);
        }

        $request['Division'] = trim($Employee_Details->Division);
        $request['Department'] = trim($Employee_Details->Department);

        $history_data = (object) [
            'program_name' => 'PeopleHub Work Accomplishment Report Entry',
            'action_type' => 'Entry of WAR',
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        try {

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

    public function printReport(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make(
            $request->all(),
            [
                'date_from' => ['required'],
                'date_to' => ['required'],
                'Employee' => ['required'],
                'UserID' => ['required']
            ],
            [
                'Employee.required' => 'You are not authorized!',
                'UserID.required' => 'You are not authorized!',
                'date_from.required' => 'Please indicate date period!',
                'date_to.required' => 'Please indicate date period!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub Work Accomplishment Report PER EMP',
            'action_type' => 'Extract WAR of Emp #' . $request->Employee,
            'UserID' => $request->UserID,
            'employee' => $request->Employee,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $final_array = array();

        $Emp_info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'Department', 'Division', 'lbBranch.Company', 'Positn', 'LevelID', 'eRem')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('EmpID', $request->Employee)
            ->first();

        if (empty($Emp_info)) {
            return response()->json(['message' => 'Employee does not exist, please try another.'], 400);
        }

        $start_period = new DateTime($request->date_from);
        $end_period = new DateTime($request->date_to);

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
                ->where('EmpID', $request->Employee)
                ->orderBy('tr_date')
                ->first();

            if (!empty($data)) {
                $row_data->accomplishment = $data->accomplishment;
            }

            $this->checkEmployeeStatus($request->Employee, $tr_date, $row_data);

            array_push($final_array, $row_data);
        }

        $Emp_info->date_from = $request->date_from;
        $Emp_info->date_to = $request->date_to;

        $pdf = Pdf::loadView(
            'Reports.WAR.print-indiv-war',
            ['head' => $Emp_info, 'body' => $final_array]
        )
            ->setPaper('letter', 'landscape');

        return $pdf->stream('Accomplishment_Report_Of_.' . $Emp_info->Wname . "_" . $request->date_from . "_" . $request->date_to . "_.pdf"); // ->download
    }
    public function checkEmployeeStatus($EmpID, $tr_date, &$row_data)
    {
        $employeeContext = $this->getEmployeeScheduleContext($EmpID);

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
        $is_rest_day = $this->getRequiredLogs($tr_date, $EmpID, $employeeContext?->TimeID);

        if ($is_rest_day['no_of_logs'] == 0) {
            $row_data->accomplishment = ('REST DAY');
            return;
        }

        //holiday
        $is_holiday = $this->getHoliday($tr_date, $employeeContext?->Division);

        if ($is_holiday['is_holiday']) {
            $row_data->accomplishment = ($is_holiday['details']->CalDesc);
            return;
        }

        $is_work_suspended = $this->getWorkSuspension($tr_date, $employeeContext?->Division);

        if ($is_work_suspended['is_suspended']) {
            $row_data->accomplishment = ($is_work_suspended['details']->reason);
            return;
        }
    }

    private function getWorkSuspension($tr_date, $division)
    {
        $data = app(AttendanceCalendarService::class)->getWorkSuspension($tr_date, $division);

        return (array) ['details' => $data, 'is_suspended' => !empty($data)];
    }

    private function getHoliday(string $tr_date, $division)
    {
        $holiday = app(AttendanceCalendarService::class)->getHoliday($tr_date, $division);

        return (array) ['details' => $holiday, 'is_holiday' => !empty($holiday)];
    }
    private function getRequiredLogs(string $tr_date, string $EmpID, $defaultTimeId = null)
    {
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

        $schedule = app(TimeScheduleService::class)->getSchedule((int) $dtr_info?->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = app(TimeScheduleService::class)->getSchedule((int) $defaultTimeId, $date->format('Y-m-d'));
        }

        if (empty($schedule)) {
            return (array) ['is_required' => true, 'no_of_logs' => 0];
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

    private function getEmployeeScheduleContext(string $employeeId): ?object
    {
        return EmployeeInformation::select('Division', 'TimeID')
            ->where('EmpID', $employeeId)
            ->first();
    }

    public function printDepartmentReport(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make(
            $request->all(),
            [
                'date_from' => ['required'],
                'date_to' => ['required'],
                'Department' => ['required'],
                'Branches' => ['required'],
                'UserID' => ['required']
            ],
            [
                'Department.required' => 'Please indicate department!',
                'Branches.required' => 'Please indicate division!',
                'UserID.required' => 'You are not authorized!',
                'date_from.required' => 'Please indicate date period!',
                'date_to.required' => 'Please indicate date period!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $history_data = (object) [
            'program_name' => 'PeopleHub Work Accomplishment Report PER DEPT',
            'action_type' => 'Extract WAR of DEPT: ' . $request->Department . ' - ' . $request->Branches,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $final_array = array();

        $Emp_info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'EmpID', 'Department', 'Division', 'lbBranch.Company', 'Positn', 'LevelID', 'eRem')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('Division', $request->Branches)
            ->where('Department', $request->Department)
            ->whereIn('LevelID', [3, 4, 4.1])
            ->where('eRem', '=', 'Active')
            ->orderBy('Wname')
            ->get();

        if (count($Emp_info) == 0) {
            return response()->json(['message' => 'No employees for this department, please try another.'], 400);
        }

        $start_period = new DateTime($request->date_from);
        $end_period = new DateTime($request->date_to);

        //loopable date range
        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        foreach ($Emp_info as $ee_data) {

            $ee_data->date_from = $request->date_from;
            $ee_data->date_to = $request->date_to;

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
        return $pdf->stream('Accomplishment_Report_Of_.' . $request->Branches . " | " . $request->Department . "_" . $request->date_from . "_" . $request->date_to . "_.pdf"); // ->download
    }
}
