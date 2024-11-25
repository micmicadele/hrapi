<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LogsEncoders;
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
            ->first();

        if (empty($user_details) && !$is_hr) {
            return response()->json(['message' => 'You do not have access to this feature!'], 400);
        }

        $query = EmployeeInformation::selectRaw('RTRIM(Wname) as Wname, EmpID')
            ->where('eRem', 'Active')
            ->where('LevelID', '<=', 2);

        if ($is_hr == 1) {
            $managers = $query->orderBy('Wname', 'asc')
                ->get();
        } else {
            $managers = $query->whereIn('EmpID', explode(',', $user_details->manager_id))
                ->orderBy('Wname', 'asc')
                ->get();
        }

        return response()->json($managers);
    }

    public function initializeForm(Request $request)
    {
        $helper = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();

        $date_periods = $helper->dateRangeHandler((int) $request->year, (int) $request->month);

        $start_period = new DateTime($date_periods->start_period);
        $end_period = new DateTime($date_periods->end_period);

        //check if posted
        $finalized_dtr = TempDTRFinal::select('empid')
            ->where('empid', '=', $request?->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-d'), $end_period->format('Y-m-d')])
            ->first();

        $payroll_posted = DTRFinal::select('empid')
            ->where('empid', '=', $request?->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-d'), $end_period->format('Y-m-d')])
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
            $end_period,
        );

        $employee_details = $data_fetch->getEmployeeInformation($request?->EmpID)->getData();

        if (empty($employee_details)) {
            return response()->json(['message' => 'Employee was not found, please try again!'], 400);
        }

        foreach ($days as $key => $value) {

            $tr_date = $value->format('Y-m-d');

            $log = TDTRBranch::select('empid', 'timeid', 'trdate')
                ->where('empid', '=', $employee_details->EmpID)
                ->whereDate('trdate', '=', $tr_date);

            $check_log = $log->orderBy('trdate')
                ->first();

            if (empty($check_log)) {
                TDTRBranch::where('empid', '=', $employee_details->EmpID)
                    ->whereDate('trdate', '=', $tr_date)
                    ->delete();

                $data = (array) [
                    'empid' => $employee_details->EmpID,
                    'trdate' => $tr_date,
                    'timeid' => $employee_details->TimeID,
                ];

                TDTRBranch::create($data);
            }
        }

        $employee_details->raw_logs =
            TDTRBranch::select('empid', 'in1', 'out1', 'in2', 'out2', DB::raw('CAST(trdate as date) as trdate'), DB::raw('in1 as old_in1, out1 as old_out1, in2 as old_in2, out2 as old_out2'),  'uniqueid')
            ->where('empid', '=', $employee_details->EmpID)
            ->whereBetween('trdate', [$start_period->format('Y-m-d'), $end_period->format('Y-m-d')])
            ->orderBy('trdate')
            ->get();


        //history
        $data = (object) [
            'program_name' => 'HRv2 MANAGERS LOGS ENCODING',
            'action_type' => 'INITIALIZATION OF FORM FOR MANAGERS LOGS ENCODING ID#' . $employee_details->EmpID,
            'UserID' => $request->UserID,
        ];

        $helper->saveTransactionHistory($data);

        return response()->json($employee_details);
    }

    public function store(Request $request)
    {
        $helper = new HelpersCtrl();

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
                'program_name' => 'HRv2 MANAGERS LOGS ENCODING',
                'action_type' => 'SAVING OF MANAGERS LOGS ENCODING ID#' . $request?->EmpID,
                'UserID' => $request->UserID,
            ];

            $helper->saveTransactionHistory($data);

            DB::commit();
            return response()->json(['message' => 'Data has been saved!']);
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
