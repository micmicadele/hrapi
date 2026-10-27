<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\TransactionHistoryService;
use App\Services\Common\DateRangeService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ExitInterview;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollExtraction\tEmployeeStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeStatusCtrl extends Controller
{
    protected $rules = [
        'Employee' => ['required',],
        'reason' => ['required'],
        'remarks'  => ['required'],
    ];

    protected $messages = [
        'Employee.required' => 'Please indicate employee!',
        'reason.required' => 'Please indicate reason!',
        'remarks.required' => 'Please indicate remarks!',
    ];

    public function checkIfValid($uid)
    {
        $is_valid = true;

        $data = tEmployeeStatus::selectRaw(
            '
            cancel,
            cast(include as date) as include,
            cast(exclude as date) as exclude
            '
        )
            ->where('uid', '=', $uid)
            ->first();

        if (empty($data) || $data->cancel == 1) {
            $is_valid = false;
        }

        $date_to_check = $data?->include ? $data?->include : $data?->exclude;

        $fixedDateString = str_replace([':AM', ':PM'], ['AM', 'PM'], $date_to_check);


        $date_periods = (array) [
            date('Y-m-01', strtotime($fixedDateString)),
            date('Y-m-t', strtotime($fixedDateString)),
        ];

        $check_if_attendance_is_processed = TempDTRFinal::whereRaw('trdate between ? and ?', $date_periods)
            ->first();

        $check_if_payroll_is_posted = DTRFinal::whereRaw('trdate between ? and ?', $date_periods)
            ->first();

        if (!empty($check_if_attendance_is_processed) || !empty($check_if_payroll_is_posted)) {
            $is_valid = false;
        }

        return $is_valid;
    }


    public function checkIfValidSave($data)
    {
        $is_valid = true;

        $date_to_check = $data['include'] ? $data['include'] : $data['exclude'];

        $date_periods = (array) [
            date('Y-m-01', strtotime($date_to_check)),
            date('Y-m-t', strtotime($date_to_check)),
        ];

        $check_if_attendance_is_processed = TempDTRFinal::whereRaw('trdate between ? and ?', $date_periods)
            ->first();

        $check_if_payroll_is_posted = DTRFinal::whereRaw('trdate between ? and ?', $date_periods)
            ->first();

        if (!empty($check_if_attendance_is_processed) || !empty($check_if_payroll_is_posted)) {
            $is_valid = false;
        }

        return $is_valid;
    }

    public function checkIfDuplicate($data)
    {
        $is_existing = false;

        $data = tEmployeeStatus::select('uid')
            ->where('empid', '=', $data['Employee'])
            ->where('reason', '=', $data['reason'])
            ->where('include', '=', $data['include'])
            ->where('exclude', '=', $data['exclude'])
            ->where('separation', '=', $data['separation'])
            ->where('cancel', '=', 0)
            ->first();

        if (!empty($data)) {
            $is_existing = true;
        }

        return $is_existing;
    }

    public function index($month, $year)
    {
        $date_period = (object) ['start_period' => $year . '-01-01', 'end_period' => $year . '-12-31'];

        if ($month) {
            $date_period = app(DateRangeService::class)->monthRange($year, $month);
        }

        $data = tEmployeeStatus::selectRaw(
            "tEmployee_status.uid,
            RTRIM(tEmployee.EmpID) as EmpID,
            RTRIM(tEmployee.Wname) as wName,
            RTRIM(tEmployee.Division) as Division,
            RTRIM(tEmployee.Department) as Department,
            RTRIM(tEmployee.Positn) as Position,
            (tEmployee.dHired) as dateHired,
            RTRIM(tEmployee_status.remarks) as Remarks,
            RTRIM(tEmployee_status.reason) as Reason,
            tEmployee_status.include,
            tEmployee_status.exclude,
            tEmployee_status.separation,
            tEmployee_status.updatedate as dateEncoded,
            CASE
            WHEN RTRIM(tEmployee_status.reason) = 'NEW HIRED' THEN 1
            WHEN RTRIM(tEmployee_status.reason) = 'RETURN TO WORK' THEN 2
            WHEN RTRIM(tEmployee_status.reason) = 'RESIGNED'
            OR RTRIM(tEmployee_status.reason) = 'RETIRED'
            OR RTRIM(tEmployee_status.reason) = 'AWOL'
            OR RTRIM(tEmployee_status.reason) = 'RETRENCHED'
            OR RTRIM(tEmployee_status.reason) = 'DECEASED'
            OR RTRIM(tEmployee_status.reason) = 'TERMINATED'
            OR RTRIM(tEmployee_status.reason) = 'END OF CONTRACT'
            OR RTRIM(tEmployee_status.reason) = 'Habitual/ Excessive Absence'
            THEN 3
            WHEN RTRIM(tEmployee_status.reason) = 'SICK LEAVE' THEN 4
            WHEN RTRIM(tEmployee_status.reason) = 'MATERNITY LEAVE' THEN 5
            WHEN RTRIM(tEmployee_status.reason) = 'SUSPENSION' THEN 6
            ELSE 6
            END AS type,
            (SELECT TOP(1) CONCAT(RTRIM(Lname), ', ', RTRIM(Fname), ' ', LEFT(Mname,1), '.') from tEmployee where EmpID = tEmployee_status.updateby) as encoder
            "
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_status.empid')
            ->where('tEmployee.EmpID', '<=', 4000)
            ->where('tEmployee_status.cancel', '=', 0)
            ->where(function ($query) use ($date_period) {
                $query->whereBetween('include', [$date_period->start_period, $date_period->end_period])
                    ->orWhereBetween('exclude', [$date_period->start_period, $date_period->end_period])
                    ->orWhereBetween('separation', [$date_period->start_period, $date_period->end_period]);
            })
            ->orderBy('tEmployee_status.updatedate', 'asc')
            ->get();



        return response()->json($data);
    }

    private function tagAsInactive()
    {
        $date_period = (object) [
            'start_period' => date('Y-m-01'),
            'end_period' => date('Y-m-t'),
        ];

        $latest_entries = tEmployeeStatus::select('empid')
            ->where('tEmployee.EmpID', '<=', 4000)
            ->where('tEmployee_status.cancel', '=', 0)
            ->WhereBetween('separation', [$date_period->start_period, $date_period->end_period])
            ->orderBy('tEmployee_status.updatedate', 'asc')
            ->get();

        if (count($latest_entries) == 0) {
            return;
        }

        foreach ($latest_entries as $record) {

            $ee_info = EmployeeInformation::where('EmpID', $record->empid)
                ->update([]);
        }
    }

    public function show(string $uid)
    {
        $data = tEmployeeStatus::find($uid);

        if (empty($data) || $data->cancel == 1) {
            return response()->json(['message' => 'No data found!, please try again'], 400);
        }

        $is_valid = $this->checkIfValid($uid);

        if (!$is_valid) {
            return response()->json(['message' => 'Data is not accessible, payroll is either processed or posted'], 400);
        }

        return response()->json($data);
    }

    public function save(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Employment Status Entry for ID # ' . $request->Employee,
            'employee' => $request->Employee,
            'UserID' => $request->UserID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request->all());

        if ($is_duplicate) {
            return response()->json(['message' => 'This employee status has already been encoded'], 400);
        }

        $is_not_savable = $this->checkIfValidSave($request->all());

        if (!$is_not_savable) {
            return response()->json(['message' => 'Saving cancelled, payroll is either processed or posted'], 400);
        }

        try {
            DB::beginTransaction();

            $ee = EmployeeInformation::find($request->Employee);

            if (empty($ee)) {
                return response()->json(['message' => 'Employee not found!'], 400);
            }

            $payroll_cutoff = '';
            $includeInPayroll = 0;

            if ($request->include !== '' && $request->include !== null) {
                $includeInPayroll = 1;
                $include = strtotime($request->include);
                $date = date('d', $include);

                if (trim($ee->PayFreq) == 'Semi-Monthly') {
                    $five = date('m/16/Y', strtotime('-1 month', ($include)));
                }

                if ($date == 5) {
                    $payroll_cutoff = date('m/16/Y', strtotime($five));
                } elseif ($date == 20) {
                    $payroll_cutoff = date('m/1/Y', ($include));
                } elseif ($date == 15) {
                    $payroll_cutoff = date('m/1/Y', ($include));
                } else {
                    $payroll_cutoff = date('m/16/Y', ($include));
                }
            }

            if ($request->reason == 'RETURN TO WORK') {

                $employmentStatus = $ee->eRem;

                if ($ee->eRem == 'Inactive') {
                    $employmentStatus =  'Active';
                }

                $data_to_update = ['separatedate' => null, 'separatereason' => null, 'eRem' => $employmentStatus];

                $ee->update($data_to_update);
            }

            $today = date('Y-m-d H:i:s');

            tEmployeeStatus::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'payfreq' => trim($ee->PayFreq),
                    'empid' => $request->Employee,
                    'payrollcutoff' => $payroll_cutoff,
                    'updatedate' => $today,
                    'updateby' => $request->UserID,
                    'in_payroll' => $includeInPayroll
                ]
            );

            if ($request->reason == 'RESIGNED' || $request->reason == 'RETIRED' || $request->reason == 'END OF CONTRACT' || $request->reason == 'RETRENCHED' || $request->reason == 'TERMINATED' || $request->reason == 'DECEASED') {

                if ($request->reason !== 'TERMINATED' && $request->reason !== 'DECEASED') {
                    ExitInterview::updateOrCreate(
                        ['Empid' => $request->Employee],
                        ['Empid' => $request->Employee, 'posted' => 1, 'postdate' => $today, 'forwardto' => $request->Employee, 'final' => 0, 'separation' => $request->separation]
                    );
                }

                if (!empty($ee)) {

                    $eRem = $ee->eRem;

                    if ($request->reason == 'DECEASED' || $request->reason == 'TERMINATED') {
                        $eRem = 'Inactive';
                    }

                    $ee->update(['eRem' => $eRem, 'separatedate' => $request->separation, 'separatereason' => $request->reason]);
                }
            }

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully saved the employee status!"]);
        } catch (QueryException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteRow($uid)
    {
        $data = tEmployeeStatus::find($uid);

        if (empty($data) || $data->cancel == 1) {
            return response()->json(['message' => 'No data found!, please try again'], 400);
        }

        $is_valid = $this->checkIfValid($uid);

        if (!$is_valid) {
            return response()->json(['message' => 'Data is not accessible, payroll is either processed or posted'], 400);
        }
        try {
            DB::beginTransaction();

            $data->update(['cancel' => 1]);


            $exit = ExitInterview::where('Empid', '=', $data->empid)
                ->where('final', '!=', 99);

            if (!empty($exit->first())) {
                EmployeeInformation::where('EmpID', '=', $data->empid)
                    ->update(['separatedate' => null, 'separatereason' => null]);

                $exit->update(['final' => 99, 'posted' => 0]);
            }


            if ($data->reason == 'DECEASED' || $data->reason == 'TERMINATED') {
                EmployeeInformation::where('EmpID', '=', $data->empid)
                    ->update(['eRem' => 'Active']);
            }

            DB::commit();
            return response()->json(['message' => 'You have successfully cancelled the employee status!'], 200);
        } catch (QueryException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
