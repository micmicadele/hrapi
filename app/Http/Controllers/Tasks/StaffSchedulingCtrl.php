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
}
