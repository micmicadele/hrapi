<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\EmployeeLookupService;
use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\Contractuals;
use App\Models\Libraries\ContracualOvertime;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\FaceRecogRawLogs;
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

            $status = 1;

            if ($contractuals->is_active == 1) {
                $status = 0;
            }

            $contractuals->update([
                'is_active' => $status,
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
                    $query = FaceRecogRawLogs::selectRaw('trtime as TransactionTime')
                        ->where('empid', '=', $request->Employee)
                        ->whereBetween(DB::raw('CAST(trtime as date)'), [$request->dateFrom, $request->dateTo])
                        ->distinct('trtime')
                        ->orderBy('trtime');

                    $logs = $query->get();

                    //change report type;

                    if (count($logs) == 0) {
                        return response()->json(['message' => 'No logs found, please try a different date period.'], 400);
                    }
                } else {
                    return response()->json(['message' => 'No logs found, please try a different date period.'], 400);
                }
            }



            if ($contractuals->type == 'intern') {
                $sched = TimeSchedLibrary::where(
                    'timeid',
                    $contractuals->timeschedule ?? 1
                )->first();

                // Total internship hours required.
                $requiredTotalHours = max(
                    0,
                    (float) ($contractuals->required_hours ?? 0)
                );

                $requiredTotalMinutes = (int) round(
                    $requiredTotalHours * 60
                );

                // Previously credited hours before the selected date range.
                $previousRenderedMinutes = (int) round(
                    TDTRBranch::where('empid', $request->Employee)
                        ->where(
                            DB::raw('CAST(trdate as date)'),
                            '<',
                            $request->dateFrom
                        )
                        ->sum('hours_rendered') * 60
                );

                $remainingRequiredMinutes = max(
                    0,
                    $requiredTotalMinutes - $previousRenderedMinutes
                );

                $logs = collect($logs)->sortBy('trdate')->values();

                foreach ($logs as $log) {
                    $allowance = max(0, (float) $contractuals->allowance);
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

                    [$in1Col, $out1Col, $in2Col, $out2Col] =
                        $dayMap[$logDate->format('l')];

                    $schedIn1 = $sched->{$in1Col};
                    $schedOut1 = $sched->{$out1Col};
                    $schedIn2 = $sched->{$in2Col};
                    $schedOut2 = $sched->{$out2Col};

                    // Rest day.
                    if (
                        empty($schedIn1) &&
                        empty($schedOut1) &&
                        empty($schedIn2) &&
                        empty($schedOut2) &&
                        $log->otcode == 0
                    ) {
                        $log->rendered_hours = 0;
                        $log->allowance = 0;
                        $log->late_minutes = 0;
                        $log->undertime_minutes = 0;
                        $log->deduction = 0;
                        $log->hr_to_display = '0 : 00';
                        $log->ot_to_display = '';
                        $log->overtime = '';

                        TDTRBranch::where('uniqueid', $log->uniqueid)
                            ->update(['hours_rendered' => 0]);

                        continue;
                    }

                    $scheduleIns = collect([$schedIn1, $schedIn2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {
                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' .
                                    Carbon::parse($time)->format('H:i:s')
                            );
                        });

                    $scheduleOuts = collect([$schedOut1, $schedOut2])
                        ->filter()
                        ->map(function ($time) use ($logDate) {
                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' .
                                    Carbon::parse($time)->format('H:i:s')
                            );
                        });

                    if (($scheduleIns->isEmpty() || $scheduleOuts->isEmpty()) && $log->otcode == 0) {
                        $log->rendered_hours = 0;
                        $log->allowance = 0;
                        $log->late_minutes = 0;
                        $log->undertime_minutes = 0;
                        $log->deduction = 0;
                        $log->hr_to_display = '0 : 00';
                        $log->ot_to_display = '';
                        $log->overtime = '';

                        TDTRBranch::where('uniqueid', $log->uniqueid)
                            ->update(['hours_rendered' => 0]);

                        continue;
                    }

                    $scheduledStart = $scheduleIns->min();
                    $scheduledEnd = $scheduleOuts->max();

                    $scheduledMinutes = max(
                        0,
                        $scheduledStart->diffInMinutes($scheduledEnd) - 60
                    );

                    if (($scheduledMinutes <= 0) && $log->otcode == 0) {
                        $log->rendered_hours = 0;
                        $log->allowance = 0;
                        $log->late_minutes = 0;
                        $log->undertime_minutes = 0;
                        $log->deduction = 0;
                        $log->hr_to_display = '0 : 00';
                        $log->ot_to_display = '';
                        $log->overtime = '';

                        TDTRBranch::where('uniqueid', $log->uniqueid)
                            ->update(['hours_rendered' => 0]);

                        continue;
                    }

                    $actualTimes = collect([
                        $log->in1,
                        $log->in2,
                        $log->out1,
                        $log->out2,
                    ])
                        ->filter()
                        ->map(function ($time) use ($logDate) {
                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' .
                                    Carbon::parse($time)->format('H:i:s')
                            );
                        })
                        ->values();

                    $actualStart = $actualTimes->isNotEmpty()
                        ? $actualTimes->min()
                        : null;

                    $actualEnd = $actualTimes->isNotEmpty()
                        ? $actualTimes->max()
                        : null;

                    // add if statement for rest day overtime
                    //if otcode > 0
                    if (((empty($schedIn1) &&
                        empty($schedOut1) &&
                        empty($schedIn2) &&
                        empty($schedOut2)) || ($scheduleIns->isEmpty() || $scheduleOuts->isEmpty()) || $scheduledMinutes <= 0) && $log->otcode == 1) {

                        //compute obeertaym
                    }

                    $lateMinutes = 0;

                    if ($actualStart && $actualStart->gt($scheduledStart)) {
                        $lateMinutes = $scheduledStart->diffInMinutes($actualStart);
                    }

                    $undertimeMinutes = 0;

                    if ($actualEnd && $actualEnd->lt($scheduledEnd)) {
                        $undertimeMinutes = $actualEnd->diffInMinutes($scheduledEnd);
                    }

                    // Calculate regular scheduled duty minutes.
                    $renderedMinutes = 0;

                    if ($actualStart && $schedOut1) {
                        $firstPeriodEnd = Carbon::parse(
                            $logDate->format('Y-m-d') . ' ' .
                                Carbon::parse($schedOut1)->format('H:i:s')
                        );

                        $firstPeriodStart = $actualStart->gt($scheduledStart)
                            ? $actualStart
                            : $scheduledStart;

                        if ($firstPeriodStart->lt($firstPeriodEnd)) {
                            $renderedMinutes +=
                                $firstPeriodStart->diffInMinutes($firstPeriodEnd);
                        }
                    }

                    if ($actualEnd && $schedIn2) {
                        $secondPeriodStart = Carbon::parse(
                            $logDate->format('Y-m-d') . ' ' .
                                Carbon::parse($schedIn2)->format('H:i:s')
                        );

                        $secondPeriodEnd = $actualEnd->lt($scheduledEnd)
                            ? $actualEnd
                            : $scheduledEnd;

                        if ($secondPeriodStart->lt($secondPeriodEnd)) {
                            $renderedMinutes +=
                                $secondPeriodStart->diffInMinutes($secondPeriodEnd);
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
                            $renderedMinutes =
                                $timeInToUse->diffInMinutes($timeOutToUse);
                        }
                    }

                    $renderedMinutes = max(0, (int) $renderedMinutes);

                    // Calculate actual overtime minutes.
                    $overtimeMinutes = 0;

                    if (
                        $log->otcode > 0 &&
                        $actualEnd &&
                        $actualEnd->gt($scheduledEnd)
                    ) {
                        $rawOvertimeMinutes =
                            $scheduledEnd->diffInMinutes($actualEnd);

                        $overtimeMinutes = intdiv(
                            max(0, $rawOvertimeMinutes),
                            15
                        ) * 15;
                    }

                    // Keep actual overtime separate from credited overtime.
                    $overtime_hours = $overtimeMinutes / 60;

                    // Total available duty + overtime for this day.
                    $totalWorkedMinutes = $renderedMinutes + $overtimeMinutes;

                    // Never credit more than the remaining required hours.
                    $totalCreditedMinutes = min(
                        max(0, $totalWorkedMinutes),
                        max(0, $remainingRequiredMinutes)
                    );

                    // Credit regular duty first.
                    $creditedMinutes = min(
                        $renderedMinutes,
                        $totalCreditedMinutes
                    );

                    // Credit overtime only if hours are still needed.
                    $creditedOtMinutes = max(
                        0,
                        $totalCreditedMinutes - $creditedMinutes
                    );

                    $rendered_hours = $creditedMinutes / 60;
                    $creditedOvertimeHours = $creditedOtMinutes / 60;

                    // Allowance calculation uses credited regular duty.
                    $dailyRequiredMinutes = 8 * 60;

                    $undertimeForDeduction = max(
                        0,
                        $dailyRequiredMinutes - $creditedMinutes
                    );

                    $totalMinutesLost = $lateMinutes + $undertimeForDeduction;

                    $perMinuteRate = $allowance / $dailyRequiredMinutes;

                    $deduction = round(
                        $totalMinutesLost * $perMinuteRate,
                        2
                    );

                    $deduction = min($deduction, $allowance);

                    $remainingAllowance = max(
                        0,
                        $allowance - $deduction
                    );

                    $proratedAllowance = round(
                        $allowance * (
                            $creditedMinutes / $dailyRequiredMinutes
                        ),
                        2
                    );

                    $remainingAllowance = min(
                        $remainingAllowance,
                        $proratedAllowance
                    );

                    if ($creditedMinutes <= 0) {
                        $remainingAllowance = 0;
                    }

                    if ($undertimeMinutes > 480) {
                        $remainingAllowance = 0;
                    }

                    $log->rendered_hours = max(0, $rendered_hours);
                    $log->late_minutes = max(0, $lateMinutes);
                    $log->undertime_minutes = max(0, $undertimeMinutes);
                    $log->deduction = $deduction;
                    $log->allowance = max(0, $remainingAllowance);

                    // Subtract BOTH credited duty and credited overtime.
                    $remainingRequiredMinutes = max(
                        0,
                        $remainingRequiredMinutes - $totalCreditedMinutes
                    );

                    // Display credited regular duty hours.
                    $displayHours = intdiv($creditedMinutes, 60);
                    $displayMinutes = $creditedMinutes % 60;

                    $log->hr_to_display =
                        $displayHours . ' : ' .
                        str_pad($displayMinutes, 2, '0', STR_PAD_LEFT);

                    // Display only overtime credited toward the target.
                    if ($creditedOtMinutes > 0) {
                        $displayOtHours = intdiv($creditedOtMinutes, 60);
                        $displayOtRemainingMinutes = $creditedOtMinutes % 60;

                        $log->ot_to_display =
                            $displayOtHours . ' : ' .
                            str_pad(
                                $displayOtRemainingMinutes,
                                2,
                                '0',
                                STR_PAD_LEFT
                            );

                        $log->overtime = $creditedOvertimeHours;
                    } else {
                        $log->ot_to_display = '';
                        $log->overtime = '';
                    }

                    // Preserve the actual clock-in and clock-out display.
                    $times = collect([
                        $log->in1,
                        $log->in2,
                        $log->out1,
                        $log->out2,
                    ])
                        ->filter()
                        ->map(function ($time) use ($logDate) {
                            return Carbon::parse(
                                $logDate->format('Y-m-d') . ' ' .
                                    Carbon::parse($time)->format('H:i:s')
                            );
                        })
                        ->sort()
                        ->values();

                    $log->LogIn = $times->first()?->format('h:i A');
                    $log->LogOut = $times->last()?->format('h:i A');

                    // Save only credited duty + credited overtime.
                    TDTRBranch::where('uniqueid', $log->uniqueid)
                        ->update([
                            'hours_rendered' => (
                                $creditedMinutes + $creditedOtMinutes
                            ) / 60,
                        ]);
                }

                // Sum credited hours for the selected date range.
                $totalRenderedHours = TDTRBranch::where(
                    'empid',
                    $request->Employee
                )
                    ->whereBetween(
                        DB::raw('CAST(trdate as date)'),
                        [$request->dateFrom, $request->dateTo]
                    )
                    ->sum('hours_rendered');

                // Cap the displayed/stored total at the internship requirement.
                $totalRenderedHours = min(
                    $requiredTotalHours,
                    max(0, $previousRenderedMinutes / 60 + $totalRenderedHours)
                );

                $contractuals->update([
                    'rendered_hours' => $totalRenderedHours,
                ]);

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
