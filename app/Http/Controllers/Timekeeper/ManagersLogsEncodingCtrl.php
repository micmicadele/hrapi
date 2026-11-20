<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\DateRangeService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LogsEncoders;
use App\Models\Libraries\Contractuals;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ManagersLogsEncodingCtrl extends Controller
{
    //
    protected $rules = [
        'empid' => ['required'],
        'trdate' => ['required'],
        'timeid' => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'Please indicate employee id!',
        'trdate.required' => 'Please indicate transaction date!',
        'timeid.required' => 'Please indicate time id!',
    ];

    public function getManagers($empid, $is_hr)
    {
        $user_details = LogsEncoders::where('encoder', $empid)
            ->where('status', '!=', 3)
            ->first();

        if (empty($user_details) && !$is_hr) {
            return response()->json(['message' => 'You do not have access to this feature!'], 400);
        }

        $user_access = EmployeeInformation::select('LevelID', 'Division', 'Department', 'eRem')
            ->where('EmpID', '=', $empid)
            ->first();

        if (empty($user_access) || $user_access?->eRem == 'Inactive') {
            return response()->json(['message' => 'You do not have access to this feature!'], 400);
        }

        $query = EmployeeInformation::selectRaw('RTRIM(Wname) as Wname, EmpID');

        if ($is_hr == 1) {

            if ($empid != 350) {
                $query->where('Department', '!=', $user_access?->Department)
                    ->where('EmpID', '!=', $empid);
            }

            $managers = $query
                ->orderBy('Wname', 'asc')
                ->get();
        } else {
            $managers = $query
                ->whereIn('EmpID', explode(',', $user_details->manager_id))
                ->orderBy('Wname', 'asc')
                ->get();
        }

        if ($is_hr == 1) {
            $non_regular_personnel = Contractuals::selectRaw("UPPER(RTRIM(fullname)) as Wname, empid as EmpID")
                ->whereIn('type', ['intern', 'fav'])
                ->where('is_active', 1)
                ->get();

            $managers = $managers
                ->concat($non_regular_personnel)
                ->sortBy('Wname')
                ->values();
        }


        return response()->json($managers);
    }

    public function initializeForm(Request $request)
    {
        $date_periods = app(DateRangeService::class)->monthRange((int) $request->year, (int) $request->month);

        $start_period = new DateTime($date_periods->start_period);
        $end_period = new DateTime($date_periods->end_period);

        //check if posted
        $finalized_dtr = TempDTRFinal::select('empid')
            ->where('empid', '=', $request?->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-01'), $end_period->format('Y-m-t')])
            ->first();

        $payroll_posted = DTRFinal::select('empid')
            ->where('empid', '=', $request?->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-01'), $end_period->format('Y-m-t')])
            ->first();

        if (!empty($finalized_dtr)) {
            return response()->json(['message' => 'The selected month has already been finalized!'], 400);
        }

        if (!empty($payroll_posted)) {
            return response()->json(['message' => 'The selected month has already been posted!'], 400);
        }

        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period->modify('+1 day'),
        );

        if ($request?->EmpID < 4000) {
            $employee_details = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($request?->EmpID);
        } else {
            $employee_details = app(EmployeeLookupService::class)->getNonRegularPersonnelDetails($request?->EmpID);
        }


        if (empty($employee_details)) {
            return response()->json(['message' => 'Employee was not found, please try again!'], 400);
        }

        foreach ($days as $key => $value) {
            $tr_date = $value->format('Y-m-d');
            app(TimekeepingRenderedLogService::class)->ensureDailyDtrRow($tr_date, $employee_details->EmpID, $employee_details->TimeID);
        }

        $employee_details->raw_logs =
            TDTRBranch::select('empid', 'in1', 'out1', 'in2', 'out2', DB::raw('trdate'), DB::raw('in1 as old_in1, out1 as old_out1, in2 as old_in2, out2 as old_out2'),  'uniqueid')
            ->where('empid', '=', $employee_details->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-01'), $start_period->format('Y-m-t')])
            ->orderBy('trdate')
            ->get();

        //history
        $data = (object) [
            'program_name' => 'PeopleHub Time Log Management',
            'action_type' => 'INITIALIZATION OF FORM FOR Time Log Management ID#' . $employee_details->EmpID,
            'UserID' => $request->UserID,
            'employee' => $employee_details->EmpID,
            'transaction_date' => date('Y-m-d H:i:s'),
        ];

        app(TransactionHistoryService::class)->record($data);

        return response()->json($employee_details);
    }

    public function store(Request $request)
    {

        if (empty($request?->logs)) {
            return response()->json(['message' => 'No data to process, please try again!'], 400);
        }

        try {
            foreach ($request->logs as $value) {
                $validator = Validator::make($value, $this->rules, $this->messages);

                if ($validator->fails()) {
                    return response()->json(['message' => $validator->errors()->first()], 400);
                }

                $log = TDTRBranch::find($value?->uniqueid);

                $log->update([
                    'in1' => $value?->in1 ? date('Y-m-d H:i', strtotime($value->in1)) : null,
                    'out1' => $value?->out1 ? date('Y-m-d H:i', strtotime($value->out1)) : null,
                    'in2' => $value?->in2 ? date('Y-m-d H:i', strtotime($value->in2)) : null,
                    'out2' => $value?->out2 ? date('Y-m-d H:i', strtotime($value->out2)) : null
                ]);
            }
            //history
            $data = (object) [
                'program_name' => 'PeopleHub Time Log Management',
                'action_type' => 'Saving of Logs on Time Log Management with ID#' . $request?->EmpID,
                'UserID' => $request->UserID,
                'employee' => $request?->EmpID,
                'transaction_date' => date('Y-m-d H:i:s', strtotime($log?->trdate)),
            ];

            app(TransactionHistoryService::class)->record($data);

            DB::commit();
            return response()->json(['message' => 'Updated Logs saved successfully!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }
}
