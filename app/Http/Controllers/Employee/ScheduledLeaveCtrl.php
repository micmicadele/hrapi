<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ScheduledLeave;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\Notification;
use App\Models\Tasks\EmployeeEnrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $data = ScheduledLeave::where('empID', '=', $EmpID)
            ->where('nyear', '=', $year)
            ->where('isRescheduled', '!=', 1)
            ->orderBy('leaveFrom', 'asc')
            ->get();

        return response()->json($data);
    }

    public function forApproval($EmpID)
    {
        $data = ScheduledLeave::select('tScheduledLeave.*', 'tEmployee.Wname as name')
            ->leftJoin('tEmployee', 'tScheduledLeave.empID', '=', 'tEmployee.EmpID')
            ->where('tScheduledLeave.approver', '=', $EmpID)
            ->where('tScheduledLeave.isRescheduled', '=', 0)
            ->orderBy('tScheduledLeave.leaveFrom', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getEmployeeDetails($EmpID, $year)
    {
        $utilities = new HelpersCtrl();

        $data = EmployeeInformation::select(DB::raw('CAST(tEmployee.dHired as date) as DateHired'), 'tEmployee.TimeID', DB::raw('RTRIM(tEmployee.Division) as Division'))
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $EmpID)
            ->first();

        if (empty($data)) {
            return response()->json(['message' => 'Employee might be inactive or non existing, please try again!'], 400);
        }

        $service_data = $utilities->getInfoBetweenDate($data->DateHired, date('Y-m-d'));

        $data->year_in_service = $service_data->y;
        $data->rest_days = $this->getTimeSchedule($data->TimeID);
        $data->dates_with_events = $this->getRestDaysAndHolidays($data->Division, $data->TimeID, $year ? $year : date('Y'));

        return response()->json($data);
    }

    public function getRestDaysAndHolidays($Division, $TimeID, $year)
    {
        $startDate = new DateTime($year . '-01-01');
        $endDate = new DateTime($year . '-12-31');
        $endDate->modify('+1 day');

        $time_schedule = TimeSchedLibrary::find($TimeID);

        $final_array = array();

        while ($startDate < $endDate) {

            $today = $startDate->format('w');
            $is_rd = false;
            $is_hol = false;

            $rest_day = (object) [
                'Sunday' => is_null($time_schedule->timeinsun1) && is_null($time_schedule->timeoutsun1) ? 0 : 10,
                'Monday' => is_null($time_schedule->timein1) && is_null($time_schedule->timeout1) ? 1 : 10,
                'Tuesday' => is_null($time_schedule->timeintue1) && is_null($time_schedule->timeouttue1) ? 2 : 10,
                'Wednesday' => is_null($time_schedule->timeinwed1) && is_null($time_schedule->timeoutwed1) ? 3 : 10,
                'Thursday' => is_null($time_schedule->timeinthu1) && is_null($time_schedule->timeoutthu1) ? 4 : 10,
                'Friday' => is_null($time_schedule->timeinfri1) && is_null($time_schedule->timeoutfri1) ? 5 : 10,
                'Saturday' => is_null($time_schedule->timeinsat1) && is_null($time_schedule->timeoutsat1) ? 6 : 10,
            ];

            if ($rest_day->Sunday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Monday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Tuesday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Wednesday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Thursday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Friday == $today) {
                $is_rd = true;
            } elseif ($rest_day->Saturday == $today) {
                $is_rd = true;
            }

            //fetch if transaction date is a holiday
            $holiday = Holiday::where('CalDate', '=', $startDate->format('Y-m-d'))->get();

            foreach ($holiday as $hol) {
                if (trim($hol->Branch) == trim($Division) || $hol->Branch == null) {
                    $is_hol = true;
                }
            }

            $event_details = (object) [
                'date' => $startDate->format('Y/m/d'),
                'is_restday' => $is_rd,
                'is_holiday' => $is_hol,
            ];

            if ($is_rd || $is_hol) {

                array_push($final_array, $event_details);
            }

            $startDate->modify('+1 day');
        }

        return $final_array;
    }

    public function getTimeSchedule($TimeID)
    {
        $time_schedule = TimeSchedLibrary::find($TimeID);

        $rest_day = (array) [
            'Monday' => is_null($time_schedule->timein1) && is_null($time_schedule->timeout1) ? 1 : 10,
            'Tuesday' => is_null($time_schedule->timeintue1) && is_null($time_schedule->timeouttue1) ? 2 : 10,
            'Wednesday' => is_null($time_schedule->timeinwed1) && is_null($time_schedule->timeoutwed1) ? 3 : 10,
            'Thursday' => is_null($time_schedule->timeinthu1) && is_null($time_schedule->timeoutthu1) ? 4 : 10,
            'Friday' => is_null($time_schedule->timeinfri1) && is_null($time_schedule->timeoutfri1) ? 5 : 10,
            'Saturday' => is_null($time_schedule->timeinsat1) && is_null($time_schedule->timeoutsat1) ? 6 : 10,
            'Sunday' => is_null($time_schedule->timeinsun1) && is_null($time_schedule->timeoutsun1) ? 0 : 10,
        ];

        $rest_days = '';

        foreach ($rest_day as $key => $value) {
            if ($value != 10) {
                $rest_days = $rest_days . ($rest_days == '' ? '' : '/') . $key;
            }
        }

        return $rest_days;
    }

    public function computeCredits(Request $request)
    {
        $data = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Division) as Division'), 'tEmployee.TimeID')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $request->empID)
            ->first();

        $time_schedule = TimeSchedLibrary::find($data->TimeID);

        $schedules = $request->schedule;

        foreach ($schedules as &$sched) {
            $sched['totalLeave'] = 0;

            $startDate = new DateTime($sched['leaveFrom']);
            $endDate = new DateTime($sched['leaveTo']);
            $endDate->modify('+1 day');

            while ($startDate < $endDate) {
                $sched['totalLeave']++;

                $today = $startDate->format('w');
                $is_rd = false;

                $rest_day = (object) [
                    'Sunday' => is_null($time_schedule->timeinsun1) && is_null($time_schedule->timeoutsun1) ? 0 : 10,
                    'Monday' => is_null($time_schedule->timein1) && is_null($time_schedule->timeout1) ? 1 : 10,
                    'Tuesday' => is_null($time_schedule->timeintue1) && is_null($time_schedule->timeouttue1) ? 2 : 10,
                    'Wednesday' => is_null($time_schedule->timeinwed1) && is_null($time_schedule->timeoutwed1) ? 3 : 10,
                    'Thursday' => is_null($time_schedule->timeinthu1) && is_null($time_schedule->timeoutthu1) ? 4 : 10,
                    'Friday' => is_null($time_schedule->timeinfri1) && is_null($time_schedule->timeoutfri1) ? 5 : 10,
                    'Saturday' => is_null($time_schedule->timeinsat1) && is_null($time_schedule->timeoutsat1) ? 6 : 10,
                ];

                if ($rest_day->Sunday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Monday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Tuesday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Wednesday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Thursday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Friday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                } elseif ($rest_day->Saturday == $today) {
                    $is_rd = true;
                    $sched['totalLeave']--;
                }

                //fetch if transaction date is a holiday
                $holiday = Holiday::where('CalDate', '=', $startDate->format('Y-m-d'))->get();
                foreach ($holiday as $hol) {
                    if (trim($hol->Branch) == trim($data->Division) || $hol->Branch == null) {
                        if ($is_rd == false) {
                            $sched['totalLeave']--;
                        }
                    }
                }

                $startDate->modify('+1 day');
            }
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
                $approver_details = EmployeeEnrollment::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
                    ->where('EmpId', '=', $sched['empID'])
                    ->first();

                $scheduled_leave = ScheduledLeave::updateOrCreate(
                    ['id' => $sched['id']],
                    $sched
                        +
                        [
                            'modifiedBy' => $sched['empID'],
                            'modifiedAt' => date('Y-m-d'),
                            'isRescheduled' => 0,
                            'reschedReference' => 0,
                            'approver' =>  $approver_details?->Supervisor,
                        ],
                );


                Notification::create([
                    'EmpID' => $approver_details?->Supervisor,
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

                $approver_details = EmployeeEnrollment::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
                    ->where('EmpId', '=', $sched['empID'])
                    ->first();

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
                        'approver' => $approver_details?->Supervisor,
                    ],
                );
            }

            Notification::create([
                'EmpID' => $approver_details?->Supervisor,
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
        $is_duplicate = ScheduledLeave::select('empID')
            ->where('empID', '=', $data['empID'])
            ->whereNotIn('isRescheduled', [0, 1, 3])
            ->where('id', '!=', $id)
            ->where(function ($query) use ($data) {
                $query->whereBetween('leaveFrom', [$data['leaveFrom'], $data['leaveTo']])
                    ->orWhereBetween('leaveTo', [$data['leaveFrom'], $data['leaveTo']]);
            })
            ->first();

        if (!empty($is_duplicate)) {
            return true;
        }

        return false;
    }

    public function printScheduledLeave($EmpID, $year)
    {

        $employee_information = EmployeeInformation::select('EmpID', 'Wname', 'Division', 'Positn')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $EmpID)
            ->first();

        if (empty($employee_information)) {
            return response()->json(['message' => 'No employee information was found, please try again!'], 400);
        }

        $schedule = ScheduledLeave::where('empID', '=', $EmpID)
            ->where('nyear', '=', $year)
            ->orderBy('leaveFrom', 'asc')
            ->get();

        $pdf = Pdf::loadView('ScheduledLeave.print-scheduled-leave', ['head' => $employee_information, 'body' => $schedule])->setPaper('letter', 'portrait');
        return $pdf->stream('scheduled_leave_empid#_.' . $EmpID . ".pdf"); // ->stream

    }

    public function getLeaveSchedules($UserID, $year)
    {
        $final_array = array();

        $startDate = new DateTime($year . '-01-01');
        $endDate = new DateTime($year . '-12-31');
        $endDate->modify('+1 day');

        $employee_information = EmployeeInformation::select('EmpID', 'LevelID', 'Department', 'Division', 'img_src')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $UserID)
            ->first();

        if (empty($employee_information)) {
            return response()->json(['message' => 'No employee information was found, please try again!'], 400);
        }

        while ($startDate < $endDate) {

            $current_date = $startDate->format('Y-m-d');

            $params = (object) [
                'empid' => $employee_information->EmpID,
                'level' => $employee_information->LevelID,
                'date' => $current_date,
                'division' => trim($employee_information->Division),
                'department' => trim($employee_information->Department),
            ];

            $employees = $this->fetchSchedule($params);

            if (count($employees) > 0) {
                $date_data = (object) [
                    'date' => $startDate->format('Y/m/d'),
                    'ee' => $employees,
                ];

                array_push($final_array, $date_data);
            }

            $startDate->modify('+1 day');
        }

        return $final_array;
    }

    public function fetchSchedule($data)
    {
        $sched = ScheduledLeave::select(
            'tEmployee.EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Name"),
            'tScheduledLeave.leaveFrom',
            'tScheduledLeave.leaveTo',
            'tScheduledLeave.totalLeave',
            'tEmployee.img_src',
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tScheduledLeave.empID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tScheduledLeave.isRescheduled', '=', 2)
            ->whereRaw('? between CAST(tScheduledLeave.leaveFrom AS DATE) AND CAST(tScheduledLeave.leaveTo AS DATE)', [$data->date]);

        if ($data->level <= 2 && $data->department != 'HRMD') {
            $sched->where('tEmployee.Division', '=', $data->division);
            if ($data->division == 'Eternal Gardens - Head Office') {
                $sched->where('tEmployee.Department', '=', $data->department);
            }
        } else if ($data->level > 2 && $data->department != 'HRMD') {
            $sched->where('tEmployee.EmpID', '=', $data->empid);
        }

        $data = $sched->orderBy('Wname', 'asc')
            ->get();

        return $data;
    }


    public function approveSchedLeaveRequest(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $approver_details = EmployeeEnrollment::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
                    ->where('EmpId', '=', $value['EmpID'])
                    ->first();

                $next_approver = (array) [
                    $approver_details->Supervisor => $approver_details->Manager != 0 ? $approver_details->Manager : null,
                    $approver_details->Manager => $approver_details->Executive1 != 0 ?  $approver_details->Executive1 : null,
                    $approver_details->Executive1 => $approver_details->Executive2 != 0 ? $approver_details->Executive2 : null,
                    $approver_details->Executive2 => $approver_details->Executive3 != 0 ? $approver_details->Executive3 : null,
                    $approver_details->Executive3 => null,
                ];

                $id = $value['id'];

                $sched_leave = ScheduledLeave::find($id);

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $status = 2;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif (!is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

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

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 8)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }
}
