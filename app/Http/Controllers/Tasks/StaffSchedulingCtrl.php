<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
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
        $employees = $request->employees;
        $days = $request->days;
        $shiftDuration = $request->shift_duration; // Total shift duration (e.g., 9 hours)
        $noOfLogs = $request->no_of_logs; // Number of logs per shift (e.g., 2 or 4)
        $overlap = $request->overlap; // Overlap between shifts
        
        $schedule = [];
        $startHour = 8; // Start the first shift at 8 AM
        $dayHours = 24; // Total hours in a day
        $breakTime = 1; // Break time in hours for 4 logs
        
        foreach ($days as $day) {
            $schedule[$day] = [];
            $currentHour = $startHour; // Reset currentHour for each day
        
            foreach ($employees as $employee) {
                $logs = [];
        
                if ($noOfLogs == 2) {
                    // Single time-in and time-out
                    $startTime = $currentHour;
                    $endTime = ($startTime + $shiftDuration) % $dayHours;
        
                    $logs[] = [
                        'time_in_1' => sprintf('%02d:00', $startTime),
                        'time_out_1' => sprintf('%02d:00', $endTime),
                    ];
        
                    // Advance currentHour for the next employee
                    $currentHour = $startTime + $shiftDuration - $overlap;
        
                } elseif ($noOfLogs == 4) {
                    // Two time-ins and time-outs with a break
                    $firstPeriod = ($shiftDuration - $breakTime) / 2;
        
                    // First period
                    $startTime1 = $currentHour;
                    $endTime1 = ($startTime1 + $firstPeriod) % $dayHours;
        
                    $logs[] = [
                        'time_in_1' => sprintf('%02d:00', $startTime1),
                        'time_out_1' => sprintf('%02d:00', $endTime1),
                    ];
        
                    // Second period
                    $startTime2 = ($endTime1 + $breakTime) % $dayHours;
                    $endTime2 = ($startTime2 + $firstPeriod) % $dayHours;
        
                    $logs[] = [
                        'time_in_2' => sprintf('%02d:00', $startTime2),
                        'time_out_2' => sprintf('%02d:00', $endTime2),
                    ];
        
                    // Advance currentHour for the next employee
                    $currentHour = $startTime2 + $firstPeriod - $overlap;
                }
        
                // Reset to the start of the next day if we've covered 24 hours
                if ($currentHour >= $dayHours) {
                    $currentHour -= $dayHours;
                }
        
                // Add the logs to the day's schedule for the employee
                $schedule[$day][] = [
                    'employee' => $employee,
                    'logs' => $logs,
                ];
            }
        }
        
        return $schedule;
        
    }
}
