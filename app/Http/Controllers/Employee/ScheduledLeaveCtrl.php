<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Employee\ScheduledLeaveService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ScheduledLeave;
use App\Models\Other\Notification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ScheduledLeaveCtrl extends Controller
{
    public function rules()
    {
        return [
            'empID' => 'required',
            'leaveFrom' => 'required',
            'leaveTo' => 'required',
            'nyear' => 'required',
        ];
    }

    public function messages()
    {
        return [
            'empID.required' => 'Please indicate employee!',
            'leaveFrom.required' => 'Please complete leave dates.',
            'leaveTo.required' => 'Please complete leave dates.',
            'nyear.required' => 'Invalid year provided, please try again.'
        ];
    }
    //
    public function index($EmpID, $year)
    {
        return response()->json(app(ScheduledLeaveService::class)->getEmployeeSchedules($EmpID, $year));
    }

    public function forApproval($EmpID)
    {
        return response()->json(app(ScheduledLeaveService::class)->getForApproval($EmpID));
    }

    public function getEmployeeDetails($EmpID, $year)
    {
        $data = app(ScheduledLeaveService::class)->getEmployeeCalendarDetails($EmpID, $year);

        if (empty($data)) {
            return response()->json(['message' => 'Employee might be inactive or non existing, please try again!'], 400);
        }

        return response()->json($data);
    }

    public function getRestDaysAndHolidays($Division, $TimeID, $year)
    {
        return app(AttendanceCalendarService::class)->getRestDayAndHolidayEvents($Division, $TimeID, $year);
    }

    public function getTimeSchedule($TimeID)
    {
        return app(AttendanceCalendarService::class)->getRestDayNames($TimeID);
    }

    public function computeCredits(Request $request)
    {
        $schedules = app(ScheduledLeaveService::class)->computeCredits($request->empID, $request->schedule);

        if (is_null($schedules)) {
            return response()->json(['message' => 'Employee might be inactive or non existing, please try again!'], 400);
        }

        return response()->json($schedules);
    }

    public function store(Request $request)
    {
        foreach ($request->schedule as $sched) {

            $validator = Validator::make($sched, $this->rules(), $this->messages());

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }

            $is_duplicate = $this->checkIfDuplicate($sched, $sched['id']);

            if ($is_duplicate) {
                return response()->json(['message' => 'This schedule already exists, please check overlapping or duplicate schedules!'], 400);
            }
        }

        try {
            foreach ($request->schedule as $sched) {
                $approverId = app(EmployeeLookupService::class)->getInitialApproverId($sched['empID']);

                $scheduled_leave = ScheduledLeave::updateOrCreate(
                    ['id' => $sched['id']],
                    $sched
                        +
                        [
                            'modifiedBy' => $sched['empID'],
                            'modifiedAt' => date('Y-m-d'),
                            'isRescheduled' => 0,
                            'reschedReference' => 0,
                            'approver' => $approverId,
                        ],
                );

                Notification::create([
                    'EmpID' => $approverId,
                    'transaction_id' => $scheduled_leave->id,
                    'transaction_type' => '8',
                    'remarks' => 'Scheduled Leave for Approval!',
                    'status' => 0,
                ]);
            }

            return response()->json(['message' => 'Scheduled leave has been saved!']);

            //add logic
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function update(Request $request, $id)
    {

        foreach ($request->schedule as $sched) {

            $validator = Validator::make($sched, $this->rules(), $this->messages());

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }

            $is_duplicate = $this->checkIfDuplicate($sched, $id);

            if ($is_duplicate) {
                return response()->json(['message' => 'This schedule already exists, please check overlapping or duplicate schedules!'], 400);
            }
        }

        try {
            $old = ScheduledLeave::find($id);

            if (empty($old)) {
                return response()->json(['message' => 'No data found.'], 400);
            }

            foreach ($request->schedule as $sched) {
                $approverId = app(EmployeeLookupService::class)->getInitialApproverId($sched['empID']);

                $scheduled_leave = ScheduledLeave::create(
                    [
                        'empID' => $sched['empID'],
                        'leaveFrom' => $sched['leaveFrom'],
                        'leaveTo' => $sched['leaveTo'],
                        'totalLeave' => $sched['totalLeave'],
                        'nyear' => $sched['nyear'],
                        'modifiedBy' => $sched['empID'],
                        'modifiedAt' => date('Y-m-d'),
                        'isRescheduled' => 0,
                        'reschedReference' => $old->id,
                        'approver' => $approverId,
                    ],
                );
            }

            Notification::create([
                'EmpID' => $approverId,
                'transaction_id' => $scheduled_leave->id,
                'transaction_type' => '8',
                'remarks' => 'Scheduled Leave for Approval!',
                'status' => 0,
            ]);

            $old->update(['isRescheduled' => 1]);

            //disable notif
            $this->disableNotif($id);

            return response()->json(['message' => 'Leave has been re-scheduled!']);
            //add logic
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function show($id)
    {
        $data = ScheduledLeave::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        $status = 're-scheduled';

        if ($data->isRescheduled == 1) {

            return response()->json(['message' => 'This leave has already been ' . $status . '.'], 400);
        }

        return response()->json($data);
    }

    public function delete($id)
    {
        $data = ScheduledLeave::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        try {
            $status = 're-scheduled';

            if ($data->isRescheduled != 0) {
                if ($data->isRescheduled == 2) {
                    $status = 'posted';
                } else if ($data->isRescheduled == 3) {
                    $status = 'disapproved';
                }

                return response()->json(['message' => 'This leave has already been ' . $status . '.'], 400);
            }

            $data->delete();

            //disable notif
            $this->disableNotif($id);

            return response()->json(['message' => 'Scheduled leave was successfully removed.']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function checkIfDuplicate($data, $id)
    {
        return app(ScheduledLeaveService::class)->hasDuplicateSchedule($data, $id);
    }

    public function printScheduledLeave($EmpID, $year)
    {
        return $this->streamScheduledLeavePdf($EmpID, $year);
    }

    public function printScheduledLeavePost(Request $request)
    {
        return $this->streamScheduledLeavePdf(
            $request->EmpID ?? $request->empID,
            $request->year,
        );
    }

    private function streamScheduledLeavePdf($EmpID, $year)
    {
        if (blank($EmpID) || blank($year)) {
            return response()->json(['message' => 'Employee ID and year are required.'], 400);
        }

        $printData = app(ScheduledLeaveService::class)->getPrintableEmployeeSchedule($EmpID, $year);

        if (empty($printData)) {
            return response()->json(['message' => 'No employee information was found, please try again!'], 400);
        }

        $pdf = Pdf::loadView('ScheduledLeave.print-scheduled-leave', $printData)->setPaper('letter', 'portrait');
        return $pdf->stream('scheduled_leave_empid#_.' . $EmpID . ".pdf"); // ->stream
    }

    public function getLeaveSchedules($UserID, $year)
    {
        $data = app(ScheduledLeaveService::class)->getLeaveSchedules($UserID, $year);

        if (is_null($data)) {
            return response()->json(['message' => 'No employee information was found, please try again!'], 400);
        }

        return $data;
    }

    public function fetchSchedule($data)
    {
        return app(ScheduledLeaveService::class)->fetchSchedulesForDate($data);
    }

    public function approveSchedLeaveRequest(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $next_approver = app(EmployeeLookupService::class)->getNextApproverMap($value['EmpID']);

                $id = $value['id'];

                $sched_leave = ScheduledLeave::find($id);

                $status = 0;
                $approver = $value['approver'];

                $employee_details = EmployeeInformation::select('PayFreq', 'Division')
                    ->where('EmpID', $value['EmpID'])
                    ->first();

                $hr_staff = [
                    1746,
                    1436,
                    1447,
                ];

                //add hr staff if maam evan is next, also ensure that after the staff final approver is next
                if (in_array($value['approver'], $hr_staff)) {
                    $next_appr = 350;
                } else {
                    $next_appr = !is_null($next_approver[$approver]) ? $next_approver[$approver] : null;
                }

                if (!is_null($next_appr) && $next_appr == 350 && !in_array($value['approver'], $hr_staff) && !in_array($value['EmpID'], $hr_staff)) {
                    if ((trim($employee_details?->Division) == 'Eternal Gardens - Head Office' || trim($employee_details?->Division) == 'Eternal Chapels - Head Office') && $employee_details?->PayFreq == 'Monthly') {
                        $next_appr = 1746;
                    } else if ($employee_details?->PayFreq == 'Monthly') {
                        $next_appr = 1447;
                    } else {
                        $next_appr = 1436;
                    }
                }

                if ($next_appr && $value['action'] == 'Approved') {
                    $status = 2;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif (!$next_appr && $value['action'] == 'Approved') {
                    $approver = $next_appr;

                    //update notif
                    Notification::where('transaction_type', '=', 8)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $sched_leave->update(['approver' => $approver, 'isRescheduled' => $status]);
            }

            return response()->json(['message' => 'Scheduled leave requests has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 8)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }
}
