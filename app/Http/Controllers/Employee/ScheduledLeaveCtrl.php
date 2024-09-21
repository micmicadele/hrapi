<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\ScheduledLeave;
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
        $data = ScheduledLeave::where('empID', '=', $EmpID)
            ->where('nyear', '=', $year)
            ->orderBy('leaveFrom', 'asc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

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

        return response()->json($data);
    }

    public function delete($id)
    {
        $data = ScheduledLeave::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        try {

            if ($data->isRescheduled != 0) {
                return response()->json(['message' => 'This leave has already been re-scheduled.'], 400);
            }

            $data->delete();

            return response()->json(['message' => 'Scheduled leave was successfully removed.']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function printScheduledLeave($EmpID, $year) {}
}
