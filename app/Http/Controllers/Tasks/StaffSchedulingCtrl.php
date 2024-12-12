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
        $shiftDuration = $request->shift_duration;
        $overlap = $request->overlap;

        $schedule = [];
        $startHour = 8; // Start the first shift at 8 AM
        $dayHours = 24; // Total hours in a day

        foreach ($days as $day) {
            $schedule[$day] = [];
            $currentHour = $startHour;

            foreach ($employees as $index => $employee) {
                // Calculate shift start and end times
                $startTime = $currentHour;
                $endTime = ($startTime + $shiftDuration) % $dayHours;

                // Determine if the shift goes to the next day
                $nextDay = ($startTime > $endTime);

                // Format the start and end times into H:i format
                $startFormatted = sprintf('%02d:00', $startTime);
                $endFormatted = sprintf('%02d:00', $endTime);

                // Add the shift with the next_day flag
                $schedule[$day][] = [
                    'employee' => $employee,
                    'start' => $startFormatted,
                    'end' => $endFormatted,
                    'next_day' => $nextDay // Set next_day to true if the shift crosses midnight
                ];

                // Move to the next shift, ensuring the overlap
                $currentHour = $startTime + $shiftDuration - $overlap;

                // Reset to start of the next day if we've covered 24 hours
                if ($currentHour >= $dayHours) {
                    $currentHour -= $dayHours;  // Wrap around to the next day
                }
            }
        }

        return $schedule;
    }
}
