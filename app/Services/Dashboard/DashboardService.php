<?php

namespace App\Services\Dashboard;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\LeaveHistory;
use App\Models\Libraries\OBApplications;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\ELExempt;
use App\Services\Common\DateRangeService;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getEEInfoDashboard(int|string $empid): array
    {
        $now = Carbon::now();

        $my_data = EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(Fname) as Fname'),
            DB::raw('RTRIM(Lname) as Lname'),
            DB::raw('RTRIM(NickN) as NickN'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Department) as Department'),
            DB::raw('RTRIM(Positn) as Positn'),
            'img_src'
        )
            ->where('EmpID', $empid)
            ->first();

        if (empty($my_data)) {
            return ['my_info' => null, 'whos_in' => collect()];
        }

        $this->getDTRDetails($my_data, $now);

        $this->getLeaveCredits($my_data, $now);

        return [
            'my_info' => $my_data,
            'whos_in' => $this->getAllDepartmentMembers($my_data->Division, $my_data->Department, $empid)
                ->map(function ($employee) use ($now) {
                    $this->getDTRDetails($employee, $now);
                    return $employee;
                })
                ->sortByDesc('is_in')
                ->values(),
        ];
    }

    public function getMyPerformanceComparison(int|string $employeeId): array
    {
        $employee = EmployeeInformation::query()
            ->select('EmpID', DB::raw("RTRIM(Wname) as Wname"))
            ->where('EmpID', $employeeId)
            ->first();

        if (!$employee) {
            return [
                'message' => 'Employee record was not found.',
                'categories' => [],
                'current' => [],
                'previous' => [],
                'improved' => [],
                'declined' => [],
            ];
        }

        $evaluations = DB::connection('sqlsrv')
            ->table('tEvaluatorhead')
            ->select(
                'HeadID',
                'EmpID',
                DB::raw('RTRIM(Type) as Type'),
                'StartPeriod',
                'EndPeriod',
                'ProfAttrib',
                'WorkAttrib',
                'PerAttrib',
                'TotalRate'
            )
            ->where('EmpID', $employee->EmpID)
            ->whereRaw('ISNULL(Final, 0) = 1')
            ->orderByDesc('EndPeriod')
            ->orderByDesc('HeadID')
            ->limit(2)
            ->get();

        if ($evaluations->count() < 2) {
            return [
                'employee' => trim((string) $employee->Wname),
                'message' => 'No previous evaluation available for comparison.',
                'categories' => [],
                'current' => [],
                'previous' => [],
                'improved' => [],
                'declined' => [],
            ];
        }

        $current = $evaluations->first();
        $previous = $evaluations->get(1);
        $categories = [
            'Professional Skills',
            'Work Attributes',
            'Personal Attributes',
        ];

        return [
            'employee' => trim((string) $employee->Wname),
            'current_evaluation' => $this->formatEvaluationLabel($current),
            'previous_evaluation' => $this->formatEvaluationLabel($previous),
            'categories' => $categories,
            'current' => $this->performanceRadarScores((int) $current->HeadID),
            'previous' => $this->performanceRadarScores((int) $previous->HeadID),
            'current_percentages' => $this->storedPerformancePercentages($current),
            'previous_percentages' => $this->storedPerformancePercentages($previous),
            'percentage_maxes' => $this->storedPerformanceMaxes(),
            'percentage_differences' => $this->storedPerformanceDifferences($current, $previous),
            'improved' => $this->attributeInsights((int) $current->HeadID, (int) $previous->HeadID, 'improved'),
            'declined' => $this->attributeInsights((int) $current->HeadID, (int) $previous->HeadID, 'declined'),
        ];
    }

    private function storedPerformancePercentages(object $evaluation): array
    {
        return [
            $this->formatStoredPercentage($evaluation->ProfAttrib ?? 0),
            $this->formatStoredPercentage($evaluation->WorkAttrib ?? 0),
            $this->formatStoredPercentage($evaluation->PerAttrib ?? 0),
        ];
    }

    private function formatStoredPercentage(int|float|string|null $value): string
    {
        $score = round((float) ($value ?? 0), 2);

        return rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.');
    }

    private function storedPerformanceMaxes(): array
    {
        return [60, 20, 20];
    }

    private function storedPerformanceDifferences(object $current, object $previous): array
    {
        return [
            $this->formatStoredPercentage(($current->ProfAttrib ?? 0) - ($previous->ProfAttrib ?? 0)),
            $this->formatStoredPercentage(($current->WorkAttrib ?? 0) - ($previous->WorkAttrib ?? 0)),
            $this->formatStoredPercentage(($current->PerAttrib ?? 0) - ($previous->PerAttrib ?? 0)),
        ];
    }

    private function attributeInsights(int $currentHeadId, int $previousHeadId, string $direction): array
    {
        $currentRows = $this->evaluationAttributeScores($currentHeadId);
        $previousRows = $this->evaluationAttributeScores($previousHeadId);

        $insights = $currentRows
            ->map(function ($currentRow, $key) use ($previousRows) {
                $previousScore = $previousRows->get($key);

                if (!$previousScore) {
                    return null;
                }

                $difference = round($currentRow['score'] - $previousScore['score'], 1);

                if ($difference === 0.0) {
                    return null;
                }

                return [
                    'attribute' => $currentRow['attribute'],
                    'difference' => $difference,
                ];
            })
            ->filter();

        if ($direction === 'declined') {
            return $insights
                ->filter(fn($row) => $row['difference'] < 0)
                ->sortBy('difference')
                ->take(3)
                ->map(fn($row) => ['attribute' => $row['attribute']])
                ->values()
                ->all();
        }

        return $insights
            ->filter(fn($row) => $row['difference'] > 0)
            ->sortByDesc('difference')
            ->take(3)
            ->map(fn($row) => ['attribute' => $row['attribute']])
            ->values()
            ->all();
    }

    private function evaluationAttributeScores(int $headId): Collection
    {
        $rows = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->select('uid', 'head', 'code', 'attribute', 'punctual', 'accuracy', 'na')
            ->where('headuid', $headId)
            ->whereIn('code', [0, 1, 2, 3])
            ->where(function ($query) {
                $query->whereNull('na')
                    ->orWhere('na', '!=', 1);
            })
            ->get();

        $childParentIds = $rows
            ->where('code', 0)
            ->pluck('head')
            ->map(fn($head) => (int) $head)
            ->filter()
            ->unique();

        return $rows
            ->filter(function ($row) use ($childParentIds) {
                if ((int) $row->code === 1 && $childParentIds->contains((int) $row->uid)) {
                    return false;
                }

                return filled(trim((string) $row->attribute));
            })
            ->flatMap(function ($row) {
                $attribute = $this->normalizeAttributeName($row->attribute);
                $scores = [];

                if (filled($row->punctual)) {
                    $scores[$attribute . '|punctual'] = [
                        'attribute' => $attribute . ' - Punctuality',
                        'score' => $this->ratingToFivePointScale($row->punctual),
                    ];
                }

                if (filled($row->accuracy)) {
                    $scores[$attribute . '|accuracy'] = [
                        'attribute' => $attribute . ' - Accuracy',
                        'score' => $this->ratingToFivePointScale($row->accuracy),
                    ];
                }

                return $scores;
            })
            ->filter(fn($row) => $row['score'] > 0);
    }

    private function normalizeAttributeName(?string $attribute): string
    {
        $attribute = trim(preg_replace('/\s+/', ' ', (string) $attribute));

        return $attribute === '' ? 'Attribute' : $attribute;
    }

    private function performanceRadarScores(int $headId): array
    {
        return [
            $this->professionalRadarScore($headId),
            $this->attributeRadarScore($headId, 2),
            $this->attributeRadarScore($headId, 3),
        ];
    }

    private function professionalRadarScore(int $headId): float
    {
        $rows = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->where('headuid', $headId)
            ->where(function ($query) {
                $query->where('code', 0)
                    ->orWhere(function ($parentQuery) {
                        $parentQuery->where('code', 1)
                            ->whereNotExists(function ($childQuery) {
                                $childQuery->select(DB::raw(1))
                                    ->from('tEvaluatorbody as child')
                                    ->whereColumn('child.headuid', 'tEvaluatorbody.headuid')
                                    ->whereColumn('child.head', 'tEvaluatorbody.uid')
                                    ->where('child.code', 0);
                            });
                    });
            })
            ->where(function ($query) {
                $query->whereNull('na')
                    ->orWhere('na', '!=', 1);
            })
            ->get(['punctual', 'accuracy']);

        $ratings = $rows->flatMap(fn($row) => [
            $this->ratingToFivePointScale($row->punctual),
            $this->ratingToFivePointScale($row->accuracy),
        ])->filter(fn($value) => $value > 0);

        return $this->averageRating($ratings);
    }

    private function attributeRadarScore(int $headId, int $code): float
    {
        $ratings = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->where('headuid', $headId)
            ->where('code', $code)
            ->get(['accuracy'])
            ->map(fn($row) => $this->ratingToFivePointScale($row->accuracy))
            ->filter(fn($value) => $value > 0);

        return $this->averageRating($ratings);
    }

    private function ratingToFivePointScale(int|string|null $rating): float
    {
        return match ((int) $rating) {
            1 => 3.25,
            2 => 3.75,
            3 => 4.25,
            4 => 5.0,
            default => 0.0,
        };
    }

    private function averageRating(Collection $ratings): float
    {
        if ($ratings->isEmpty()) {
            return 0.0;
        }

        return round((float) $ratings->avg(), 1);
    }

    private function formatEvaluationLabel(object $evaluation): string
    {
        $startPeriod = $this->formatEvaluationPeriod($evaluation->StartPeriod ?? null);
        $endPeriod = $this->formatEvaluationPeriod($evaluation->EndPeriod ?? null);
        $periodCover = trim($startPeriod . ' to ' . $endPeriod);
        $type = trim((string) $evaluation->Type);

        if ($periodCover === 'to') {
            return $type;
        }

        return trim($periodCover . ' ' . $type);
    }

    private function formatEvaluationPeriod(?string $period): string
    {
        $period = trim((string) $period);

        if ($period === '') {
            return '';
        }

        try {
            return Carbon::createFromFormat('Y-m', $period)->format('M Y');
        } catch (\Throwable $error) {
            return $period;
        }
    }

    private function getLeaveCredits(object $employeedetails, ?Carbon $now = null)
    {
        $division = trim((string) $employeedetails->Division);

        $credits = LeaveHistory::where('nyear', '=', ($now)->copy()->format('Y'))
            ->where('empid', '=', $employeedetails->EmpID)
            ->select(
                'slbalance',
                'vlbalance',
                'vlearned',
                'slearned',
                'slused',
                'vlused'
            )
            ->first();

        $employeedetails->vl = $credits ? round($credits->vlearned, 2) : 0;
        $employeedetails->vlused = $credits ? round($credits->vlbalance, 2) : 0;
        $employeedetails->vlrate = $credits && $credits->vlearned > 0
            ? ($credits->vlearned - $credits->vlused) / $credits->vlearned
            : 0;

        $employeedetails->sl = $credits ? round($credits->slearned, 2) : 0;
        $employeedetails->slused = $credits ? round($credits->slbalance, 2) : 0;
        $employeedetails->slrate = $credits && $credits->slearned > 0
            ? ($credits->slearned - $credits->slused) / $credits->slearned
            : 0;

        $totalEmergencyLeave = 0;
        //total used EL
        $leave = ApprovedLeave::select('dFrom', 'dTo', 'NumDays')
            ->where('EmpID', '=', $employeedetails->EmpID)
            ->where('LvType', 'LIKE', '%EMERGENCY%')
            ->whereDate('dFrom', '<', date('Y-m-d'))
            ->whereYear('dTo', '=', date('Y'))
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->distinct()
            ->get();

        if (count($leave) === 0) {
            return 0;
        }

        foreach ($leave as $leaveRecord) {
            $startPeriod = new DateTime($leaveRecord['dFrom']);
            $endPeriod = new DateTime($leaveRecord['dTo']);

            $exempted = ELExempt::where('status', 0)
                ->whereRaw('? between CAST(fromDate AS DATE) and CAST(toDate AS DATE)', [$startPeriod->format('Y-m-d')])
                ->where(function ($query) use ($division) {
                    $query->where('divisions', '=', $division)
                        ->orWhere('divisions', '=', 'All');
                })
                ->first();

            if (!empty($exempted)) {
                continue;
            }

            $days = new DatePeriod(
                $startPeriod,
                new DateInterval('P1D'),
                $endPeriod->modify('+1 day'),
            );

            foreach ($days as $value) {
                $transactionDate = $value->format('Y-m-d');

                if ($transactionDate < date('Y-m-d')) {
                    $totalEmergencyLeave += 1;
                }
            }
        }

        // if ($totalEmergencyLeave > 5) {
        //     $totalEmergencyLeave = 5;
        // }

        $paidAllowance = 5;
        $used = round($totalEmergencyLeave, 2);

        $employeedetails->el = max($paidAllowance - $used, 0);
        $employeedetails->elrate = min($used / $paidAllowance, 1);
        $employeedetails->elused = $used;
    }

    private function getDTRDetails(object &$employeedetails, ?Carbon $now = null)
    {
        $dtr_info = TDTRBranch::select('tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'tDtrBranch.timeid', 'lbTimeSched.descript')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tDtrBranch.timeid')
            ->whereDate('trdate', ($now)->copy()->format('Y-m-d'))
            ->where('tDtrBranch.EmpID', '=', $employeedetails->EmpID)
            ->first();

        $has_ob = OBApplications::where('EmpId', $employeedetails->EmpID)
            ->where('FinalStatus', 1)
            ->whereRaw("? between CAST(DepDate as DATE) and COALESCE(CAST(ArvDate as DATE),'" . ($now)->copy()->format('Y-m-d') . "')", [($now)->copy()->format('Y-m-d')])
            ->whereRaw('COALESCE(Cancelled,0) = ?', [0])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->exists();

        $employeedetails->dtr = $dtr_info ?? (object) ['in1' => null, 'out1' => null, 'in2' => null, 'out2' => null, 'trdate' => ($now)->copy()->format('Y-m-d'), 'descript' => 'None'];
        $employeedetails->is_in = !empty($dtr_info?->in1) || $has_ob;
    }

    private function getAllDepartmentMembers(?string $division = null, ?string $department = null, int|string|null $excludeEmployeeId = null): Collection
    {
        $query = EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(Fname) as Fname'),
            DB::raw('RTRIM(Lname) as Lname'),
            DB::raw('RTRIM(NickN) as NickN'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Department) as Department'),
            DB::raw('RTRIM(Positn) as Positn'),
            'img_src'
        );

        if ($division) {
            $query->where('Division', '=', $division);
        }

        if ($department && $division == 'Eternal Gardens - Head Office') {
            $query->where('Department', '=', $department);
        }

        if (!is_null($excludeEmployeeId)) {
            $query->where('EmpID', '!=', $excludeEmployeeId);
        }

        return $query->where('eRem', '=', 'Active')
            ->whereNull('separatedate')
            ->orderBy('Fname', 'asc')
            ->get();
    }

    public function getHrAnalytics(int|string $year): array
    {
        $totalEmployees = tEmployee::selectRaw(
            'RTRIM(PayFreq) as payFrequency,
             COUNT(EmpID) as totalActiveEmployees'
        )
            ->where('eRem', '=', 'Active')
            ->groupBy('PayFreq')
            ->get();

        $latestEmployee = tEmployee::selectRaw(
            "CONCAT(RTRIM(Lname), ',', RTRIM(Fname), ' ', LEFT(Mname,1), '.') as employeeName,
             img_src"
        )
            ->where('eRem', '=', 'Active')
            ->whereNull('separatedate')
            ->where('EmpID', '<', 4000)
            ->orderBy('EmpID', 'desc')
            ->first();

        $formattedTotals = [
            'Monthly' => 0,
            'Semi-Monthly' => 0,
        ];

        foreach ($totalEmployees as $value) {
            $frequency = $value->payFrequency === 'Monthly' ? 'Monthly' : 'Semi-Monthly';
            $formattedTotals[$frequency] = str_pad($value->totalActiveEmployees, 3, '0', STR_PAD_LEFT);
        }

        return [
            'totalEmployees' => $formattedTotals,
            'latestEmployee' => $latestEmployee ?: ['employeeName' => '', 'img_src' => ''],
        ];
    }

    public function getRetentionRate(int|string $year): array
    {
        $retentionDetails = tEmployee::selectRaw(
            "COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE separatedate IS NOT NULL
                       AND YEAR(separatedate) = ?), 0) AS resigned_employees,
             COALESCE((SELECT COUNT(EmpID)
                       FROM tEmployee
                       WHERE YEAR(dHired) = ?
                       AND eRem = 'Active'), 0) AS hired_employees",
            [$year, $year]
        )->first();

        $frequency = tEmployee::selectRaw(
            "MONTH(separatedate) as month,
             COALESCE(COUNT(EmpID), 0) as total_resigned"
        )
            ->whereNotNull('separatedate')
            ->whereYear('separatedate', '=', $year)
            ->groupBy(DB::raw('MONTH(separatedate)'))
            ->orderBy(DB::raw('MONTH(separatedate)'))
            ->get()
            ->keyBy('month');

        $resignationFrequency = collect(range(1, 12))
            ->map(fn($month) => [
                'month' => $month,
                'total_resigned' => $frequency->get($month)->total_resigned ?? 0,
            ])
            ->toArray();

        return [
            'retention_details' => $retentionDetails,
            'resignation_frequency' => $resignationFrequency,
        ];
    }

    public function getDtrFinalBranchTally(int|string $year, int|string|null $month = null): Collection
    {
        $summaryDetails = DTRFinal::selectRaw(
            "RTRIM(tEmployee.Division) as Division,
             RTRIM(tEmployee.PayFreq) as PayFrequency,
             SUM(COALESCE(DtrFinal.late,0)) as totalLate,
             SUM(COALESCE(DtrFinal.ut,0)) as totalUndertime,
             SUM(COALESCE(DtrFinal.ot,0)) as totalOvertime,
             SUM(COALESCE(DtrFinal.nd,0)) as totalNightDiff,
             SUM(COALESCE(DtrFinal.absent,0)) as totalAbsences,
             SUM(COALESCE(DtrFinal.sl,0)) as totalSL,
             SUM(COALESCE(DtrFinal.el,0)) as totalEL,
             SUM(COALESCE(DtrFinal.vl,0)) as totalVL,
             SUM(COALESCE(DtrFinal.bl,0)) as totalBL,
             SUM(COALESCE(DtrFinal.pl,0)) as totalPL,
             SUM(COALESCE(DtrFinal.ml,0)) as totalML,
             SUM(COALESCE(DtrFinal.ob,0)) as totalOB,
             SUM(COALESCE(DtrFinal.wfh,0)) as totalWFH,
             SUM(COALESCE(DtrFinal.sus,0)) as totalSuspension"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'DtrFinal.empid');

        if (!is_null($month)) {
            $datePeriods = app(DateRangeService::class)->monthRange((int) $year, (int) $month);

            $summaryDetails->whereBetween(DB::raw('CAST(DtrFinal.trdate as date)'), [$datePeriods->start_period, $datePeriods->end_period]);
        } else {
            $summaryDetails->whereYear('DtrFinal.trdate', $year);
        }

        return $summaryDetails->groupBy('Division')
            ->groupBy('PayFrequency')
            ->orderBy('Division')
            ->orderBy('PayFrequency')
            ->get();
    }
}
