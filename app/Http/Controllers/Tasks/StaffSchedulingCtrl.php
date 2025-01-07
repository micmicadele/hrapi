<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Tasks\Scheduling\StaffScheduling;
use App\Models\Tasks\Scheduling\StaffSchedulingBody;
use Illuminate\Http\Request;

class StaffSchedulingCtrl extends Controller
{
    //
    protected $rules = [
        'division' => ['required'],
        'period_from' => ['required'],
        'period_to' => ['required'],
    ];

    protected $messages = [
        'division.required' => 'Please select division!',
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

    public function store(Request $request) {}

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

    public function delete($id) {}

    public function approveSchedule(Request $request) {}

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
            ];
        }

        $included_emps = $employees->map(function($employee) {
            return $employee->EmpID;
        })->toArray();

        return response()->json(['sched' => $schedule, 'Employees' => $included_emps]);
    }
}
