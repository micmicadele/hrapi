<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\EmployeeLookupService;
use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\Contractuals;
use App\Models\Libraries\ContracualOvertime;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\Tasks\TimeLogsNitGen;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ContractualsCtrl extends Controller
{
    protected $rules = [
        'firstname' => ['required', 'string'],
        'lastname' => ['required', 'string'],
        'type' => ['required'],
    ];

    protected $messages = [
        'firstname.required' => 'Please indicate first name!',
        'lastname.required' => 'Please indicate last name!',
        'type.required' => 'Please indicate type!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contractuals = Contractuals::orderBy('empid', 'desc')
            ->where('is_active', 1)
            ->get();

        return response()->json($contractuals);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if (is_null($request?->empid)) {
            $request['added_on'] = date('Y-m-d');
        } {
            $request['updated_on'] = date('Y-m-d');
        }

        $ranges = (array) [
            'fav' => [6000, 7000],
            'sec' => [8000, 9000],
            'intern' => [5000, 5999],
        ];

        $range = $ranges[($request?->type)];

        $employee_id = is_null($request?->empid) ? $this->determineEmployeeID($request->type, $range) : $request?->empid;

        $is_existing = $this->checkIfDuplicate($request->firstname, $request->lastname, $request->type, $employee_id);

        if ($is_existing) {
            return response()->json(['message' => 'Personnel has already been profiled.'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            //set empid
            $request['empid'] = $employee_id;

            Contractuals::updateOrCreate(
                ['empid' => $employee_id],
                $request->all()
                    +
                    [
                        'updated_on' => date('Y-m-d')
                    ],
            );

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Saving successful!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = Contractuals::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Personnel not found.'], 400);
            }

            if ($data->is_active == 0) {
                return response()->json(['message' => 'Personnel is inactive.'], 400);
            }

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    private function checkIfDuplicate(string $firstname, string $lastname, $type, $empid = 0)
    {
        $is_duplicate = false;

        $contractuals = Contractuals::select('empid')
            ->where('firstname', $firstname)
            ->where('lastname', $lastname)
            ->where('type', $type)
            ->where('empid', '!=', $empid)
            ->where('is_active', 1)
            ->first();

        if (!empty($contractuals)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    public function determineEmployeeID(string $type, array $id_range)
    {
        $Employee_ID = Contractuals::where('type', '=', $type)
            ->whereBetween('empid', $id_range)
            ->max(DB::raw('CAST(empid as int)'));

        if ($Employee_ID == 0) {
            return $id_range[0] + 1;
        }

        return floatval($Employee_ID) + 1;
    }

    public function tagAsInactive($id)
    {
        try {
            $contractuals = Contractuals::find($id);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Personnel not found.'], 400);
            }

            $contractuals->update([
                'is_active' => 0,
            ]);

            return response()->json(['message' => 'Personnel has been tagged as inactive.']);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function fetchLogs(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'Employee' => ['required'],
                'dateFrom' => ['required'],
                'dateTo' => ['required'],
            ],
            messages: [
                'Employee.required' => 'Please indicate personnel!',
                'dateFrom.required' => 'Please indicate complete date period!',
                'dateTo.required' => 'Please indicate complete date period!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $contractuals = Contractuals::find($request->Employee);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Personnel not found, please try again!'], 400);
            }

            if ($contractuals->type == 'sec') {
                $query = TimeLogsNitGen::select('TransactionTime')
                    ->whereBetween(DB::raw('CAST(TransactionTime as date)'), [$request->dateFrom, $request->dateTo])
                    ->where('userid', '=', $request->Employee)
                    ->orderBy('TransactionTime');
            } else {
                $query = TDTRBranch::selectRaw('trdate, in1, out1, in2, out2, in1brcode, out1brcode, in2brcode, out2brcode, uniqueid, otcode')
                    ->where('empid', '=', $request->Employee)
                    ->whereBetween(DB::raw('CAST(trdate as date)'), [$request->dateFrom, $request->dateTo])
                    ->whereNotNull('in1')
                    ->orderBy('trdate');
            }

            $logs = $query->get();

            if (count($logs) == 0) {

                if ($contractuals->type == 'sec') {
                    $query = TDTRBranch::selectRaw('trdate, in1, out1, in2, out2, in1brcode, out1brcode, in2brcode, out2brcode, uniqueid, otcode')
                        ->where('empid', '=', $request->Employee)
                        ->whereBetween(DB::raw('CAST(trdate as date)'), [$request->dateFrom, $request->dateTo])
                        ->whereNotNull('in1')
                        ->orderBy('trdate');

                    $logs = $query->get();

                    //change report type;
                    $contractuals->type = 'fav';

                    if (count($logs) == 0) {
                        return response()->json(['message' => 'No logs found, please try a different date period.'], 400);
                    }
                } else {
                    return response()->json(['message' => 'No logs found, please try a different date period.'], 400);
                }
            }

            if ($contractuals->type == 'intern') {
                $sched = TimeSchedLibrary::where('timeid', $contractuals->timeschedule ?? 1)->first();

                foreach ($logs as &$log) {

                    $allowance = (float) $contractuals->allowance;

                    $logDate = Carbon::parse($log->trdate);

                    $dayMap = [
                        'Monday'    => ['timein1', 'timeout1', 'timein2', 'timeout2'],
                        'Tuesday'   => ['timeintue1', 'timeouttue1', 'timeintue2', 'timeouttue2'],
                        'Wednesday' => ['timeinwed1', 'timeoutwed1', 'timeinwed2', 'timeoutwed2'],
                        'Thursday'  => ['timeinthu1', 'timeoutthu1', 'timeinthu2', 'timeoutthu2'],
                        'Friday'    => ['timeinfri1', 'timeoutfri1', 'timeinfri2', 'timeoutfri2'],
                        'Saturday'  => ['timeinsat1', 'timeoutsat1', 'timeinsat2', 'timeoutsat2'],
                        'Sunday'    => ['timeinsun1', 'timeoutsun1', 'timeinsun2', 'timeoutsun2'],
                    ];

                    [$in1Col, $out1Col, $in2Col, $out2Col] = $dayMap[$logDate->format('l')];

                    $schedIn1 = $sched->{$in1Col};
                    $schedOut1 = $sched->{$out1Col};
                    $schedIn2 = $sched->{$in2Col};
                    $schedOut2 = $sched->{$out2Col};

                    // Rest day
                    if (
                        empty($schedIn1) &&
                        empty($schedOut1) &&
                        empty($schedIn2) &&
                        empty($schedOut2)
                    ) {
                        $log->rendered_hours = 0;
                        $log->allowance = 0;
                        $log->late_minutes = 0;
                        $log->undertime_minutes = 0;
                        $log->deduction = 0;

                        continue;
                    }

                    $scheduleIns = collect([$schedIn1, $schedIn2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $timeOnly = Carbon::parse($time)->format('H:i:s');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });

                    $scheduleOuts = collect([$schedOut1, $schedOut2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $timeOnly = Carbon::parse($time)->format('H:i:s');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });

                    $scheduledStart = $scheduleIns->min();
                    $scheduledEnd = $scheduleOuts->max();


                    $scheduled_hours = ($scheduledStart->diffInHours($scheduledEnd) - 1);

                    if ($scheduled_hours <= 0) {
                        $log->rendered_hours = 0;
                        $log->allowance = 0;
                        $log->late_minutes = 0;
                        $log->undertime_minutes = 0;
                        $log->deduction = 0;

                        continue;
                    }

                    $actualIns = collect([$log->in1, $log->in2, $log->out1, $log->out2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $parsedTime = Carbon::parse($time);

                            $timeOnly = $parsedTime
                                ->minute(intdiv($parsedTime->minute, 15) * 15)
                                ->second(0)
                                ->format('H:i:s');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });

                    $actualOuts = collect([$log->in1, $log->in2, $log->out1, $log->out2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $parsedTime = Carbon::parse($time);

                            $timeOnly = $parsedTime
                                ->minute(intdiv($parsedTime->minute, 15) * 15)
                                ->second(0)
                                ->format('H:i:s');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });


                    $actualStart = $actualIns->count() ? $actualIns->min() : null;
                    $actualEnd   = $actualOuts->count() ? $actualOuts->max() : null;

                    $lateMinutes = 0;

                    if ($actualStart && $actualStart->gt($scheduledStart)) {
                        $lateMinutes = $scheduledStart->diffInMinutes($actualStart);
                    }

                    $undertimeMinutes = 0;

                    if ($actualEnd && $actualEnd->lt($scheduledEnd)) {
                        $undertimeMinutes = $actualEnd->diffInMinutes($scheduledEnd);
                    }

                    $renderedMinutes = 0;

                    if ($actualStart && $schedOut1) {

                        $firstPeriodEnd = Carbon::parse(
                            $logDate->format('Y-m-d') . ' ' .
                                Carbon::parse($schedOut1)->format('H:i:00')
                        );

                        // Do not count time before scheduled start
                        $firstPeriodStart = $actualStart->gt($scheduledStart)
                            ? $actualStart
                            : $scheduledStart;

                        if ($firstPeriodStart->lt($firstPeriodEnd)) {
                            $renderedMinutes += $firstPeriodStart->diffInMinutes($firstPeriodEnd);
                        }
                    }

                    if ($actualEnd && $schedIn2) {

                        $secondPeriodStart = Carbon::parse(
                            $logDate->format('Y-m-d') . ' ' .
                                Carbon::parse($schedIn2)->format('H:i:00')
                        );

                        // Do not count time after scheduled end
                        $secondPeriodEnd = $actualEnd->lt($scheduledEnd)
                            ? $actualEnd
                            : $scheduledEnd;

                        if ($secondPeriodStart->lt($secondPeriodEnd)) {
                            $renderedMinutes += $secondPeriodStart->diffInMinutes($secondPeriodEnd);
                        }
                    }

                    if (!$schedIn2 && !$schedOut1) {

                        $timeInToUse = $actualStart && $actualStart->gt($scheduledStart)
                            ? $actualStart
                            : $scheduledStart;

                        $timeOutToUse = $actualEnd && $actualEnd->lt($scheduledEnd)
                            ? $actualEnd
                            : $scheduledEnd;

                        if ($timeInToUse->lt($timeOutToUse)) {
                            $renderedMinutes = $timeInToUse->diffInMinutes($timeOutToUse);
                        }
                    }

                    $rendered_hours = $renderedMinutes / 60;

                    $overtime_hours = 0;

                    if ($log->otcode > 0 && $actualEnd && $actualEnd->gt($scheduledEnd)) {
                        $overtime_hours = $scheduledEnd->diffInMinutes($actualEnd) / 60;
                    }

                    $requiredMinutes = 8 * 60;

                    // If rendered is below 8 hours, calculate the missing duty minutes.
                    // If rendered is 8+ hours, there is no undertime deduction.
                    $undertimeForDeduction = max(
                        0,
                        $requiredMinutes - $renderedMinutes
                    );

                    // Late is ALWAYS deducted
                    $totalMinutesLost = $lateMinutes + $undertimeForDeduction;

                    $perMinuteRate = $allowance / $requiredMinutes;

                    $deduction = round(
                        $totalMinutesLost * $perMinuteRate,
                        2
                    );

                    $deduction = min($deduction, $allowance);

                    $remainingAllowance = max(
                        0,
                        $allowance - $deduction
                    );

                    if ($undertimeMinutes > 480) {
                        $remainingAllowance = 0;
                    }

                    $log->rendered_hours = $rendered_hours;
                    $log->late_minutes = $lateMinutes;
                    $log->undertime_minutes = $undertimeMinutes;

                    $log->allowance = $remainingAllowance;


                    $displayIn = collect([$log->in1, $log->in2, $log->out1, $log->out2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $timeOnly = Carbon::parse($time)->format('H:i:00');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });

                    $displayOut = collect([$log->in1, $log->in2, $log->out1, $log->out2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {

                            $timeOnly = Carbon::parse($time)->format('H:i:00');

                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' . $timeOnly
                            );
                        });

                    $log->LogIn = $displayIn?->format('h:i A');
                    $log->LogOut = $displayOut?->format('h:i A');

                    $displayHours = intdiv($renderedMinutes, 60);
                    $displayMinutes = $renderedMinutes % 60;

                    $log->hr_to_display =
                        $displayHours . ' : ' .
                        str_pad($displayMinutes, 2, '0', STR_PAD_LEFT);

                    if ($log->otcode > 0 && $actualEnd && $actualEnd->gt($scheduledEnd)) {

                        $displayOtMinutes = $scheduledEnd->diffInMinutes($actualEnd);

                        $displayOtHours = intdiv($displayOtMinutes, 60);
                        $displayOtRemainingMinutes = $displayOtMinutes % 60;

                        $log->ot_to_display =
                            $displayOtHours . ' : ' .
                            str_pad($displayOtRemainingMinutes, 2, '0', STR_PAD_LEFT);

                        $log->overtime = $overtime_hours;
                    } else {

                        $log->ot_to_display = '';
                        $log->overtime = '';
                    }

                    TDTRBranch::where('uniqueid', $log->uniqueid)
                        ->update([
                            'hours_rendered' => $rendered_hours + $overtime_hours,
                        ]);
                }

                //sum hours rendered for the entire period of his/her internship
                $totalRenderedHours = TDTRBranch::where('empid', $request->Employee)
                    ->whereBetween(DB::raw('CAST(trdate as date)'), [$request->dateFrom, $request->dateTo])
                    ->sum('hours_rendered');

                $contractuals->update(['rendered_hours' => $totalRenderedHours]);

                $contractuals->rendered_hours = $totalRenderedHours;
                $contractuals->schedule = $sched?->descript;
            }

            $signatories = (object) [
                'preparedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->prepBy),
                'checkedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->checkedBy),
                'approvedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->approvedBy),
            ];

            if ($request->reporttype == 'print') {
                $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_emp_' . $contractuals->type, [
                    'head' => $contractuals,
                    'data' => $logs,
                    'signatories' => $signatories,
                ])->setPaper('legal', 'portrait');

                return $pdf->stream("DTR_" . $request->empid . "_" . $request->dateFrom . "_" . $request->dateTo . ".pdf");
            }

            return response()->json(['head' => $contractuals, 'logs' => $logs]);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function printCOC(Request $request)
    {
        $contractuals = Contractuals::find($request->Employee);

        if (empty($contractuals)) {
            return response()->json(['message' => 'Personnel not found, please try again!'], 400);
        }

        $branch = BranchLibrary::select('BusName')
            ->where('BrLoc', $contractuals->division)
            ->first();

        $contractuals->division = $branch?->BusName ?? $contractuals->division;

        $report_type = 'incomplete';
        $orientation = 'portrait';

        if (((int) $contractuals->rendered_hours) >= ((int) $contractuals->required_hours)) {
            $report_type = 'complete';
            $orientation = 'landscape';
        }

        $pdf = Pdf::loadView('Intern.print_certificate_' . $report_type, [
            'head' => $contractuals,
            'currentDate' => Carbon::now(),
            'startDate' => Carbon::parse(str_replace([':AM', ':PM'], '', $contractuals->added_on)),
            'employee' => ['hrmd' => 'MS. EVAN ROJALES MOJICA', 'hrmd_pos' => 'AVP - HRMD'],

        ])->setPaper('letter', $orientation);

        return $pdf->stream("COC_" . $request->empid . "_" . $request->dateFrom . "_" . $request->dateTo . ".pdf");
    }

    public function fileOvertime(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'Employee' => ['required'],
                'dates.*' => ['required'],
            ],
            messages: [
                'Employee.required' => 'Please indicate personnel!',
                'dates.*.required' => 'Please indicate overtime date period(s)!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $contractuals = Contractuals::find($request->Employee);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Personnel not found, please try again!'], 400);
            }

            foreach ($request->dates as $dt) {
                $log = TDTRBranch::where('empid', $request->Employee)
                    ->whereDate('trdate', $dt['date'])
                    ->first();

                if (empty($log)) {
                    TDTRBranch::create([
                        'empid' => $request->Employee,
                        'trdate' => date('Y-m-d', strtotime($dt['date'])),
                        'timeid' => $contractuals->timeschedule,
                        'otcode' => 1,
                    ]);
                }

                $log->update(['otcode' => 1]);
            }

            return response()->json(['message' => 'Overtime has been filed!'], 200);
        } catch (QueryException | \Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
