<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\Notification;
use App\Models\Tasks\Scheduling\StaffScheduling;
use App\Models\Tasks\Scheduling\StaffSchedulingBody;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class StaffSchedulingCtrl extends Controller
{
    //
    protected $rules = [
        'Branches' => ['required'],
        'period_from' => ['required'],
        'period_to' => ['required'],
    ];

    protected $messages = [
        'Branches.required' => 'Please select division!',
        'period_from.required' => 'Please indicate start period!',
        'period_to.required' => 'Please indicate end period!',
    ];

    public function index()
    {
        $staff_schedules = StaffScheduling::select('*')
            ->orderBy('period_to', 'desc')
            ->get();

        return response()->json($staff_schedules);
    }

    public function store(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'HRv2 Staff Scheduling',
            'action_type' => 'Add Staff Schedule ',
            'UserID' => $request?->UserID,
            'transaction_date' => date('Y-m-d'),
        ];

        $helper = new HelpersCtrl();

        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages,
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate) {
            return response()->json(['message' => 'Schedule for the selected date period has already been set, please double check ang try again!'], 400);
        }

        try {

            $manager = EmployeeInformation::select('EmpID')
                ->where('LevelID', '=', 2)
                ->where('Division', '=', $request->Branches)
                ->where('eRem', '=', 'Active')
                ->where('Positn', 'like', '%MANAGER%')
                ->orderBy('EmpID', 'asc')
                ->first();

            $head = StaffScheduling::create(
                [
                    'approver' => empty($manager) ? 350 : $manager->EmpID,
                    'title' => 'Staff schedule for ' . $request->Branches . ' periods ' . $request->period_from . ' to ' . $request->period_to,
                    'division' => $request->Branches,
                ] +
                    $request->only([
                        'period_from',
                        'period_to'
                    ])
            );

            if ($head) {
                foreach ($request->staff as $staff) {
                    StaffSchedulingBody::create([
                        'head_id' => $head->schedule_id,
                        'EmpID' => $staff['empid'],
                        'in1' => $staff['in1'],
                        'out1' => $staff['out1'],
                        'in2' => $staff['in2'],
                        'out2' => $staff['out2'],
                        'rd' => implode(',', $staff['rest_days']),
                        'is_next_day' => $staff['is_next_day_out'],
                    ]);
                }

                //notify
                Notification::create([
                    'EmpID' => empty($manager) ? 350 : $manager->EmpID,
                    'transaction_id' => $head->schedule_id,
                    'transaction_type' => '12',
                    'remarks' => 'Staff schedule for approval!',
                    'status' => 0,
                ]);

                DB::commit();

                $helper->saveTransactionHistory($history_data);
                return response()->json(['message' => "Staff Schedule details has been saved!"]);
            }

            return response()->json(['message' => 'Something went wrong during saving, please check the data ang try again!'], 400);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function checkIfDuplicate($data, $sched_id = null)
    {
        $is_duplicate = false;

        $query = StaffScheduling::where('title', '=', 'Staff schedule for ' . $data->Branches . ' periods ' . $data->period_from . ' to ' . $data->period_to)
            ->where('division', '=', $data->Branches)
            ->whereDate('period_from', '=', date('Y-m-d', strtotime($data->period_from)))
            ->whereDate('period_to', '=', date('Y-m-d', strtotime($data->period_to)))
            ->where('schedule_id', '!=', $sched_id)
            ->first();

        if (!empty($query)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    public function update(Request $request, $id) {}

    public function show($id)
    {
        $schedule = StaffScheduling::find($id);

        if (!empty($schedule)) {

            $sched_body = StaffSchedulingBody::where('head_id', $id)
                ->orderBy('EmpID')
                ->get();

            $schedule->body = $sched_body;

            return response()->json($schedule);
        }

        return response()->json(['message' => 'Schedule does not exist.'], 400);
    }

    public function delete($id)
    {
        $is_existing = StaffScheduling::find($id);

        if (empty($is_existing)) {
            return response()->json(['message' => 'Reference id does`nt match any records, action was cancelled.'], 400);
        }

        try {
            $remove = $is_existing->delete();

            if ($remove) {
                StaffSchedulingBody::where('head_id', '=', $is_existing->schedule_id)
                    ->delete();
            }

            DB::commit();
            return response()->json(['message' => 'Schedule was successfully removed!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    function generateSchedule(Request $request)
    {
        $schedule = [];
        $startHour = 8; // Start the first shift at 8 AM
        $dayHours = 24; // Total hours in a day
        $breakTime = 1; // Break time in hours for 4 logs
        $overlap = 1; // Overlap between shifts

        $query = EmployeeInformation::selectRaw(
            "
            EmpID,
            CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname,
            LevelID,
            Division
            "
        )->where('Division', '=', $request->Branches)
            ->where('eRem', '=', 'Active')
            ->where('LevelID', '>=', 3);

        if (count($request?->Employees) > 0) {
            $query->whereIn('EmpID', $request->Employees);
        }

        $employees = $query->orderBy('Wname')
            ->get();

        if (empty($employees)) {
            return response()->json(['message' => 'Something went wrong, there are no employees found.'], 400);
        }

        $schedule = [];
        $currentHour = $startHour;

        foreach ($employees as $employee) {

            $noOfLogs = ($employee->LevelID == 3 ? 2 : 4);
            $shiftDuration = ($employee->Division == 'Eternal Gardens - Head Office' ? 10 : 9); // Total shift duration (e.g., 9 hours)
            $no_of_rd = ($employee->Division == 'Eternal Gardens - Head Office' ? 2 : 1);
            $is_next_day = false;

            if ($noOfLogs == 2) {
                // Single time-in and time-out
                $startTime = $currentHour;
                $endTime = ($startTime + $shiftDuration) % $dayHours;

                $logs = (object) [
                    'in1' => sprintf('%02d:00', $startTime),
                    'out1' => sprintf('%02d:00', $endTime),
                    'in2' => '-',
                    'out2' => '-',
                ];

                // Advance currentHour for the next employee
                $currentHour = $startTime + $shiftDuration - $overlap;
            } elseif ($noOfLogs == 4) {
                // Two time-ins and time-outs with a break
                $firstPeriod = ($shiftDuration - $breakTime) / 2;

                // First period
                $startTime1 = $currentHour;
                $endTime1 = ($startTime1 + $firstPeriod) % $dayHours;

                // Second period
                $startTime2 = ($endTime1 + $breakTime) % $dayHours;
                $endTime2 = ($startTime2 + $firstPeriod) % $dayHours;

                $logs = (object) [
                    'in1' => sprintf('%02d:00', $startTime1),
                    'out1' => sprintf('%02d:00', $endTime1),
                    'in2' => sprintf('%02d:00', $startTime2),
                    'out2' => sprintf('%02d:00', $endTime2),
                ];

                // Advance currentHour for the next employee
                $currentHour = $startTime2 + $firstPeriod - $overlap;
            }

            // Reset to the start of the next day if we've covered 24 hours
            if ($currentHour >= $dayHours) {
                $currentHour -= $dayHours;
                $is_next_day = true;
            }

            // Add the logs to the day's schedule for the employee
            $schedule[] = [
                'row_key' => rand(100, 999),
                'empid' => $employee->EmpID,
                'wname' => $employee->Wname,
                'in1' => $logs->in1,
                'out1' => $logs->out1,
                'in2' => $logs->in2,
                'out2' => $logs->out2,
                'no_of_rd_days' => $no_of_rd,
                'rest_days' => [],
                'is_next_day_out' => $is_next_day,
            ];
        }

        $included_emps = $employees->map(function ($employee) {
            return $employee->EmpID;
        })->toArray();

        return response()->json(['sched' => $schedule, 'Employees' => $included_emps]);
    }

    public function forApproval($EmpID)
    {
        $data = StaffScheduling::select('tbl_staff_scheduling.*')
            ->where('tbl_staff_scheduling.approver', '=', $EmpID)
            ->where('tbl_staff_scheduling.status', '=', 0)
            ->orderBy('tbl_staff_scheduling.schedule_id', 'asc')
            ->get();

        foreach ($data as &$value) {
            $value->sched = StaffSchedulingBody::select(DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), 'tbl_staff_scheduling_body.*')
                ->where('head_id', $value['schedule_id'])
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_staff_scheduling_body.EmpID')
                ->orderBy('EmpID')
                ->get();
        }

        return response()->json($data);
    }

    public function approveSchedule(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $manager = EmployeeInformation::select('EmpID')
                    ->where('LevelID', '=', 2)
                    ->where('Division', '=', $value['division'])
                    ->where('eRem', '=', 'Active')
                    ->where('Positn', 'like', '%MANAGER%')
                    ->orderBy('EmpID', 'asc')
                    ->first();

                $next_approver = (array) [
                    empty($manager) ? 350 : $manager->EmpID =>  empty($manager) ? null : 350,
                    350 =>  null,
                ];

                $id = $value['schedule_id'];

                $schedule = StaffScheduling::find($id);

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $status = 2;

                    //set time id for tdtr period
                    $this->setTimeID($id);

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif (!is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    //update notif
                    Notification::where('transaction_type', '=', 12)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $schedule->update(['approver' => $approver, 'status' => $status]);
            }

            return response()->json(['message' => 'Staff schedule has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function setTimeID($id)
    {
        try {
            $head = StaffScheduling::find($id);

            if (!empty($head)) {

                $schedules = StaffSchedulingBody::where('head_id', '=', $head->schedule_id)
                    ->get();

                //check time id first then if has existing entry on lbtimesched auto set for the date period, if none create new time id
                foreach ($schedules as $sched) {
                    // Map numeric days to column suffixes
                    $dayMapping = [
                        1 => '',
                        2 => 'tue',
                        3 => 'wed',
                        4 => 'thu',
                        5 => 'fri',
                        6 => 'sat',
                        7 => 'sun',
                    ];

                    // Convert the rest days string into an array
                    $restDays = explode(',', $sched->rd);

                    // Initialize the new schedule
                    $newSchedule = [
                        'NextDayLogOut' => $sched->is_next_day == 'true' ? 1 : 0,
                    ];

                    // Loop through all days to build the schedule
                    foreach ($dayMapping as $dayNum => $daySuffix) {
                        if (in_array($dayNum, $restDays)) {
                            // Rest day: set time columns to NULL
                            $newSchedule['timein' . $daySuffix . '1'] = null;
                            $newSchedule['timeout' . $daySuffix . '1'] = null;
                            $newSchedule['timein' . $daySuffix . '2'] = null;
                            $newSchedule['timeout' . $daySuffix . '2'] = null;
                        } else {
                            // Working day: set time columns based on $sched
                            $newSchedule['timein' . $daySuffix . '1'] = date('Y-m-01') . ' ' . $sched->in1 . ':00';
                            $newSchedule['timeout' . $daySuffix . '1'] = date('Y-m-01') . ' ' . $sched->out1 . ':00';
                            $newSchedule['timein' . $daySuffix . '2'] = date('Y-m-01') . ' ' . $sched->in2 . ':00';
                            $newSchedule['timeout' . $daySuffix . '2'] = date('Y-m-01') . ' ' . $sched->out2 . ':00';
                        }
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

                    //Insert the schedule if it does not exist
                    if (empty($isAlreadyProfiled)) {
                        // $isAlreadyProfiled = TimeSchedLibrary::create($newSchedule);
                        $isAlreadyProfiled = $newSchedule;
                    }

                    echo (json_encode($isAlreadyProfiled)) . ' | ';
                }
            }
        } catch (QueryException $e) {
            Log::info($e);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 12)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function printSchedule($id, $UserID) {

        $helper = new HelpersCtrl();

        $schedule = StaffScheduling::find($id);

        if (!empty($schedule)) {

            $sched_body = StaffSchedulingBody::select('tbl_staff_scheduling_body.*', DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"))
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_staff_scheduling_body.EmpID')
                ->where('tbl_staff_scheduling_body.head_id', $id)
                ->orderBy('tbl_staff_scheduling_body.EmpID')
                ->get();

            $schedule->body = $sched_body;

            $signatories = (object) [
                'prepared' => $helper->getEmployeeDetails($UserID),
            ];

            $pdf = Pdf::loadView('StaffSchedule.print_staff_schedule', ['data' => $schedule, 'signatories' => $signatories])->setPaper('letter', 'portrait');
            return $pdf->stream('staff_schedule_id_' . $id . ".pdf");
        }

        return response()->json(['message' => 'Schedule does not exist.'], 400);
    }
}
