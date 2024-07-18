<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\Scheduling\StaffScheduling;
use App\Models\Tasks\Scheduling\StaffSchedulingBody;
use Illuminate\Http\Request;

class StaffSchedulingCtrl extends Controller
{
    //
    public function getAllSchedules(Request $request)
    {
        $query_param = (array) [
            $request->start_period,
            $request->end_period,
        ];

        $staff_schedules = StaffScheduling::select('*')
            ->whereIn('schedule_start', $query_param)
            ->where('status', '!=', 3)
            ->get();
        //3 is cancelled

        return response()->json($staff_schedules);
    }

    public function save(Request $request)
    {
    }

    public function show($empid, $sched_id)
    {

        $schedule = StaffScheduling::where('EmpID', $empid)
            ->where('sched_id', $sched_id)
            ->first();

        if (!empty($schedule)) {

            $sched_body = StaffSchedulingBody::where('sched_id', $sched_id)
                ->orderBy('trdate')
                ->get();

            return response()->json(['head' => $schedule, 'body' => $sched_body]);
        }

        return response()->json(['message' => 'Schedule does not exist.'], 400);
    }
}
