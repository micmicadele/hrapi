<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Services\Common\TransactionHistoryService;
use App\Services\Tasks\StaffScheduleApprovalService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\Tasks\Scheduling\StaffScheduling;
use App\Models\Tasks\Scheduling\StaffSchedulingBody;
use Barryvdh\DomPDF\Facade\Pdf;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function index($UserID, $is_hr)
    {
        $User_Info = EmployeeInformation::select('Division')->where('EmpID', '=', $UserID)->first();

        $staff_schedules = StaffScheduling::select('*');

        if ($is_hr == 0) {
            $location = last(explode(' - ', $User_Info?->Division ?? ''));

            $staff_schedules->where('division', 'LIKE', '%' . $location . '%');
        }

        $data = $staff_schedules
            ->where('status', '!=', 4)
            ->orderBy('period_to', 'desc')
            ->get();

        return response()->json($data);
    }

    public function getBranchAccess($UserID, $is_hr)
    {
        $User_Info = EmployeeInformation::select('Division', 'LevelID')->where('EmpID', '=', $UserID)->first();

        $branches = BranchLibrary::selectRaw('BrLoc as brloc');

        if ($is_hr == 0) {
            if (intval($User_Info?->LevelID) <= 2) {

                $location = last(explode(' - ', $User_Info?->Division ?? ''));

                $branches->where('BrLoc', 'LIKE', '%' . $location . '%');
            } else {
                $branches->where('BrLoc', '=', $User_Info?->Division);
            }
        }

        $data = $branches->orderBy('BrLoc', 'asc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub Staff Scheduling',
            'action_type' => 'Add Staff Schedule ',
            'UserID' => $request?->UserID,
            'transaction_date' => date('Y-m-d h:i:s'),
        ];

        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages,
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if ($request->period_from > $request->period_to) {
            return response()->json(['message' => 'Invalid date range, please double check and try again!'], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate['dup']) {
            return response()->json(['message' => 'Schedule for the selected date period has already been set, please double check ang try again!', 'data' => $is_duplicate['data']], 400);
        }

        try {
            $approverId = app(StaffScheduleApprovalService::class)->resolveApproverId($request->Branches, $request->is_hr);

            $head = StaffScheduling::create(
                [
                    'approver' => $approverId,
                    'title' => 'Staff schedule for ' . $request->PayFreq . '  ' . $request->Branches . ' periods ' . $request->period_from . ' to ' . $request->period_to,
                    'division' => $request->Branches,
                    'payfreq' => $request->PayFreq,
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
                    'EmpID' => $approverId,
                    'transaction_id' => $head->schedule_id,
                    'transaction_type' => '12',
                    'remarks' => 'Staff schedule for approval!',
                    'status' => 0,
                ]);

                DB::commit();

                app(TransactionHistoryService::class)->record($history_data);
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
        $body = [];
        $is_duplicate = false;

        $query = StaffScheduling::where('division', '=', $data->Branches)
            ->whereBetween('period_from', [date('Y-m-d', strtotime($data->period_from)), date('Y-m-d', strtotime($data->period_to))])
            ->whereBetween('period_to', [date('Y-m-d', strtotime($data->period_from)), date('Y-m-d', strtotime($data->period_to))])
            ->where('schedule_id', '!=', $sched_id)
            ->whereIn('status', [0, 1, 2])
            ->first();

        if (!empty($query)) {

            $body = StaffSchedulingBody::selectRaw("CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname), ' ',LEFT(tEmployee.Mname,1), '.') as Wname, tEmployee.EmpID as EmpID")
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_staff_scheduling_body.EmpID')
                ->where('tbl_staff_scheduling_body.head_id', '=', $query->schedule_id)
                ->whereIn('tbl_staff_scheduling_body.EmpID', array_column($data->staff, 'empid'))
                ->get();

            if (count($body) > 0) {
                $is_duplicate = true;
            }
        }

        return ['dup' => $is_duplicate, 'data' => $body];
    }

    public function update(Request $request, $id)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub Staff Scheduling',
            'action_type' => 'Edit Staff Schedule ' . $id,
            'UserID' => $request?->UserID,
            'transaction_date' => date('Y-m-d h:i:s'),
        ];

        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages,
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if ($request->period_from > $request->period_to) {
            return response()->json(['message' => 'Invalid date range, please double check and try again!'], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request, $id);

        if ($is_duplicate['dup']) {
            return response()->json(['message' => 'Schedule for the selected date period has already been set, please double check ang try again!', 'data' => $is_duplicate['data']], 400);
        }

        try {
            $approverId = app(StaffScheduleApprovalService::class)->resolveApproverId($request->Branches, $request->is_hr);

            $head = StaffScheduling::updateOrCreate(
                ['schedule_id' => $id],
                [
                    'approver' => $approverId,
                    'title' => 'Staff schedule for ' . $request->PayFreq . '  ' . $request->Branches . ' periods ' . $request->period_from . ' to ' . $request->period_to,
                    'division' => $request->Branches,
                    'payfreq' => $request->PayFreq,
                ] +
                    $request->only([
                        'period_from',
                        'period_to'
                    ])
            );

            if ($head) {
                StaffSchedulingBody::where('head_id', '=', $head->schedule_id)
                    ->delete();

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

                Notification::where('transaction_id', '=', $head->schedule_id)
                    ->where('transaction_type', '=', '12')
                    ->update([
                        'EmpID' => $approverId,
                        'status' => 0,
                    ]);

                app(TransactionHistoryService::class)->record($history_data);
                DB::commit();
                return response()->json(['message' => "Staff Schedule details has been saved!"]);
            }

            return response()->json(['message' => 'Something went wrong during saving, please check the data ang try again!'], 400);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function show($id)
    {
        $schedule = StaffScheduling::find($id);

        if (!empty($schedule)) {

            if ($schedule?->status == 4) {
                return response()->json(['message' => 'Schedule does not exist.'], 400);
            }

            if ($schedule?->status == 2) {
                return response()->json(['message' => 'Schedule is already approved!'], 400);
            }

            $sched_body = StaffSchedulingBody::select(
                'tbl_staff_scheduling_body.*',
                DB::raw('tbl_staff_scheduling_body.rd as rest_days'),
                DB::raw('tbl_staff_scheduling_body.EmpID as empid'),
                DB::raw('tbl_staff_scheduling_body.is_next_day as is_next_day_out'),
                DB::raw("CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname), ' ',LEFT(tEmployee.Mname,1), '.') as wname"),
                DB::raw("CASE WHEN tEmployee.Division != 'Eternal Gardens - Head Office' THEN 1 ELSE 2 END AS no_of_rd_days ")
            )
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_staff_scheduling_body.EmpID')
                ->where('tbl_staff_scheduling_body.head_id', $id)
                ->orderBy('tbl_staff_scheduling_body.EmpID')
                ->get();

            $schedule->body = $sched_body;

            foreach ($schedule->body as &$value) {
                $value->rest_days = explode(',', $value->rest_days);
            }

            return response()->json($schedule);
        }

        return response()->json(['message' => 'Schedule does not exist.'], 400);
    }

    // public function delete($id)
    // {
    //     $is_existing = StaffScheduling::find($id);

    //     if (empty($is_existing)) {
    //         return response()->json(['message' => 'Reference id does`nt match any records, action was cancelled.'], 400);
    //     }

    //     try {
    //         $remove = $is_existing->delete();

    //         if ($remove) {
    //             StaffSchedulingBody::where('head_id', '=', $is_existing->schedule_id)
    //                 ->delete();
    //         }

    //         DB::commit();
    //         return response()->json(['message' => 'Schedule was successfully removed!']);
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return response()->json(['message' => $e->getMessage()], 400);
    //     }
    // }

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

            $noOfLogs = ($employee->LevelID == 3 || str_contains($employee->Division, 'Eternal Chapels') ? 2 : 4);
            $shiftDuration = ($employee->Division == 'Eternal Gardens - Head Office' ? 10 : 9); // Total shift duration (e.g., 9 hours)
            $no_of_rd = (str_contains($employee->Division, 'Head Office') ? 2 : 1);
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
        })
            ->toArray();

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
            $value->sched = StaffSchedulingBody::select(DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), DB::raw("RTRIM(Positn) as Positn"), 'tbl_staff_scheduling_body.*')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_staff_scheduling_body.EmpID')
                ->where('head_id', $value['schedule_id'])
                ->orderBy('EmpID')
                ->get();
        }

        return response()->json($data);
    }

    public function approveSchedule(Request $request)
    {
        set_time_limit(0);

        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['schedule_id'];

                $schedule = StaffScheduling::find($id);

                if (empty($schedule)) {
                    continue;
                }

                $next_approver = app(StaffScheduleApprovalService::class)->getNextApproverMap($schedule->division, $schedule->payfreq);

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
                    $description = '';
                    $time_id_set = null;
                    $uniqueTimes = [];
                    $restDayLabels = [];

                    // Map numeric days to column suffixes
                    $dayMapping = [
                        1 => ['suffix' => '', 'label' => 'Monday'],
                        2 => ['suffix' => 'tue', 'label' => 'Tuesday'],
                        3 => ['suffix' => 'wed', 'label' => 'Wednesday'],
                        4 => ['suffix' => 'thu', 'label' => 'Thursday'],
                        5 => ['suffix' => 'fri', 'label' => 'Friday'],
                        6 => ['suffix' => 'sat', 'label' => 'Saturday'],
                        7 => ['suffix' => 'sun', 'label' => 'Sunday'],
                    ];

                    // Convert the rest days string into an array
                    $restDays = array_map('intval', array_filter(explode(',', (string) $sched->rd)));

                    // Initialize the new schedule
                    $newSchedule = [];

                    $time_is_set = false;
                    $double_check_next_day = false;
                    $next_day_is_checked = false;
                    // Loop through all days to build the schedule
                    foreach ($dayMapping as $dayNum => $dayMeta) {
                        $daySuffix = $dayMeta['suffix'];

                        if (in_array($dayNum, $restDays)) {
                            // Rest day: set time columns to NULL
                            $restDayLabels[] = $dayMeta['label'];

                            $newSchedule['timein' . $daySuffix . '1'] = null;
                            $newSchedule['timeout' . $daySuffix . '1'] = null;
                            $newSchedule['timein' . $daySuffix . '2'] = null;
                            $newSchedule['timeout' . $daySuffix . '2'] = null;
                        } else {
                            if ($time_is_set == false) {
                                $segment = '';

                                if ($sched->in1 != '-' && $sched->out1 != '-') {
                                    $segment .= date('g:i A', strtotime($sched->in1)) .
                                        ' - ' .
                                        date('g:i A', strtotime($sched->out1));
                                }

                                if ($sched->in2 != '-' && $sched->out2 != '-') {
                                    $segment .= ' / ' .
                                        date('g:i A', strtotime($sched->in2)) .
                                        ' - ' .
                                        date('g:i A', strtotime($sched->out2));
                                }

                                if ($segment !== '' && !in_array($segment, $uniqueTimes)) {
                                    $uniqueTimes[] = $segment;
                                }

                                $time_is_set = true;

                                //check if schedule is next day
                                if ($next_day_is_checked == false) {
                                    $in = explode(":", $sched->in1);
                                    $out = explode(":", $sched->out2 == '-' ? $sched->out1 :  $sched->out2);

                                    $double_check_next_day = (int)$out[0] < (int)$in[0] ||
                                        ((int)$out[0] == (int)$in[0] && (int)$out[1] < (int)$in[1]);

                                    if ($double_check_next_day) {
                                        $next_day_is_checked = true;
                                        $sched->is_next_day = 1;

                                        $newSchedule = [
                                            'NextDayLogOut' => $sched->is_next_day == '1' ? 1 : 0,
                                        ];
                                    }
                                }
                            }
                            // Working day: set time columns based on $sched
                            $newSchedule['timein' . $daySuffix . '1'] = ($sched->in1 == '-') ? null : date('Y-m-01') . ' ' . $sched->in1 . ':00';
                            $newSchedule['timeout' . $daySuffix . '1'] = ($sched->out1 == '-') ? null : date('Y-m-01') . ' ' . $sched->out1 . ':00';
                            $newSchedule['timein' . $daySuffix . '2'] = ($sched->in2 == '-') ? null : date('Y-m-01') . ' ' . $sched->in2 . ':00';
                            $newSchedule['timeout' . $daySuffix . '2'] = ($sched->out2 == '-') ? null : date('Y-m-01') . ' ' . $sched->out2 . ':00';
                        }
                    }

                    $description = implode(', ', $uniqueTimes);

                    if (!empty($restDayLabels)) {
                        $description .= ' RD: ' . implode(', ', $restDayLabels);
                    }

                    if ($sched->is_next_day == '1' || $next_day_is_checked) {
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
                        if ($isAlreadyProfiled) {
                            $time_id_set = $timeid_new;
                        }
                    } else {
                        $time_id_set = $isAlreadyProfiled->timeid;
                    }

                    $start_period = new DateTime(str_replace([':AM', ':PM'], '', $head->period_from));
                    $end_period = new DateTime(str_replace([':AM', ':PM'], '', $head->period_to));

                    //loopable date range
                    $days = new DatePeriod(
                        $start_period,
                        new DateInterval('P1D'),
                        $end_period->modify('+1 day'),
                    );

                    //set time id
                    foreach ($days as $key => $value) {
                        $tr_date = $value->format('Y-m-d');
                        $log = TDTRBranch::select('empid', 'timeid', 'trdate')
                            ->where('empid', '=', $sched->EmpID)
                            ->whereDate('trdate', '=', $tr_date);

                        $check_log = $log->orderBy('trdate')
                            ->first();

                        if (empty($check_log)) {
                            app(TimekeepingRenderedLogService::class)->ensureDailyDtrRow(
                                $tr_date,
                                $sched->EmpID,
                                $time_id_set,
                                [
                                    'Remarks' => 'TIME ID was Auto set by PeopleHub Staff Scheduling with ID: ' . $head->schedule_id,
                                ]
                            );
                        } else {
                            $log->update(['timeid' => $time_id_set, 'Remarks' => $check_log->Remarks . ' - TIME ID was Auto set by PeopleHub Staff Scheduling with ID: ' . $head->schedule_id]);
                        }
                    }
                    //end setting

                }
                return response()->json(['message' => 'Schedule has been approved']);
            }
            return response()->json(['message' => 'Invalid ID, no data found!'], 400);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 12)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function printSchedule($id, $UserID)
    {
        return $this->streamSchedulePdf($id, $UserID);
    }

    public function printSchedulePost(Request $request)
    {
        return $this->streamSchedulePdf(
            $request->id ?? $request->schedule_id,
            $request->UserID ?? $request->user_id,
        );
    }

    private function streamSchedulePdf($id, $UserID)
    {
        if (blank($id) || blank($UserID)) {
            return response()->json(['message' => 'Schedule ID and User ID are required.'], 400);
        }

        $schedule = StaffScheduling::find($id);

        if (!empty($schedule)) {

            if ($schedule->status == 4) {
                return response()->json(['message' => 'Schedule does not exist.'], 400);
            }

            $sched_body = StaffSchedulingBody::select('tbl_staff_scheduling_body.*', DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"))
                ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_staff_scheduling_body.EmpID')
                ->where('tbl_staff_scheduling_body.head_id', $id)
                ->orderBy('tbl_staff_scheduling_body.EmpID')
                ->get();

            $schedule->body = $sched_body;

            $signatories = (object) [
                'prepared' => app(EmployeeLookupService::class)->getEmployeeDetails($UserID),
            ];

            $pdf = Pdf::loadView('StaffSchedule.print_staff_schedule', ['data' => $schedule, 'signatories' => $signatories])->setPaper('letter', 'portrait');
            return $pdf->stream('staff_schedule_id_' . $id . ".pdf");
        }

        return response()->json(['message' => 'Schedule does not exist.'], 400);
    }

    public function delete(Request $request)
    {
        $headuid = $request->headuid;

        $schedule = StaffScheduling::find($headuid);

        if (empty($schedule)) {
            return response()->json(['message' => 'Removal of schedule has been cancelled, no record found.'], 404);
        }

        if ($schedule->status != 0) {
            return response()->json(['message' => 'Action has been cancelled, you can only remove pending schedules.'], 404);
        }

        try {
            DB::beginTransaction();

            $schedule->update(['status' => 4, 'approver' => $request->empid]);

            StaffSchedulingBody::where('tbl_staff_scheduling_body.head_id', $headuid)
                ->update(['status' => 4]);

            $this->disableNotif($headuid);

            DB::commit();
            return response()->json(['message' => 'Staff schedule has been removed.'], 200);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
