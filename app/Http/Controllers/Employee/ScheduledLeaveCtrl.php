<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ScheduledLeave;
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

        $is_duplicate = $this->checkIfDuplicate($request, $request?->id);

        if ($is_duplicate) {
            return response()->json(['message' => 'This schedule already exists, please check overlapping or duplicate schedules!'], 400);
        }

        try {

            $entry = ScheduledLeave::updateOrCreate(
                ['id' => $request?->id],
                $request->all(),
            );

            if ($entry) {
                return response()->json(['message' => 'Scheduled leave has been saved!']);
            }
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

    public function postSchedule(Request $request)
    {
        try {
            ScheduledLeave::where('empID', '=', $request->empID)
                ->where('nyear', '=', $request->nyear)
                ->where('isRescheduled', '!=', 1)
                ->update(['isRescheduled' => 2]);

            return response()->json(['message' => 'Filed schedules has been posted!'], 200);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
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
                }
                return response()->json(['message' => 'This leave has already been ' . $status . '.'], 400);
            }

            $data->delete();

            return response()->json(['message' => 'Scheduled leave was successfully removed.']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function checkIfDuplicate($data, $id)
    {
        $is_duplicate = ScheduledLeave::select('empID')
            ->where('empID', '=', $data->empID)
            ->whereNotIn('isRescheduled', [0, 1])
            ->where('id', '!=', $id)
            ->where(function ($query) use ($data) {
                $query->where('leaveFrom', '=', $data->leaveFrom)
                    ->orWhere('leaveTo', '=', $data->leaveTo);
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
}
