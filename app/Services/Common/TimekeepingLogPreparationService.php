<?php

namespace App\Services\Common;

use App\Models\Libraries\ApprovedOB;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\TDTRBranch;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TimekeepingLogPreparationService
{
    public function __construct(private PunchDeduplicationService $punchDeduplication) {}

    public function sortLogs(string|int $employeeId, object $datePeriods): bool
    {
        try {
            // Finalized/paid days are immutable — never auto-rewrite them.
            // Corrections for those go through the normal time-adjustment
            // process instead (same rule TimeLogsExtractorCtrl::extract
            // already applies).
            $logs = TDTRBranch::select('tdtrbranch.empid', 'in1', 'out1', 'in2', 'out2', 'trdate', 'tdtrbranch.uniqueid')
                ->where('tdtrbranch.empid', '=', $employeeId)
                ->whereBetween('trdate', [date('Y-m-d', strtotime($datePeriods->start_period)), date('Y-m-d', strtotime($datePeriods->end_period))])
                ->where(DB::raw('COALESCE(tdtrbranch.posted,0)'), '!=', 1)
                ->orderBy('trdate', 'asc')
                ->get();

            foreach ($logs as $value) {
                $punches = array_map(
                    fn($time) => ['time' => $time, 'genuine' => true],
                    array_filter([$value['in1'], $value['out1'], $value['in2'], $value['out2']])
                );

                $mapped = $this->punchDeduplication->process($punches);

                $newArray = [
                    'in1' => $mapped['in1']?->format('Y-m-d H:i:s.v'),
                    'out1' => $mapped['out1']?->format('Y-m-d H:i:s.v'),
                    'in2' => $mapped['in2']?->format('Y-m-d H:i:s.v'),
                    'out2' => $mapped['out2']?->format('Y-m-d H:i:s.v'),
                ];

                TDTRBranch::where('uniqueid', '=', $value['uniqueid'])
                    ->where('empid', '=', $value['empid'])
                    ->where('trdate', '=', $value['trdate'])
                    ->update($newArray);
            }

            return true;
        } catch (QueryException) {
            return false;
        }
    }

    public function arrangeLogs(string|int $employeeId, object $datePeriods): bool
    {
        $beginningDate = new DateTime($datePeriods->start_period);
        $endingDate = new DateTime($datePeriods->end_period);

        $days = new DatePeriod(
            $beginningDate,
            new DateInterval('P1D'),
            $endingDate->modify('+1 day'),
        );

        foreach ($days as $value) {
            $currentDate = $value->format('Y-m-d');

            $day = TDTRBranch::select('tDtrBranch.empid', 'tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'lbTimeSched.NextDayLogOut', 'tDtrBranch.uniqueid')
                ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tDtrBranch.timeid')
                ->where('tDtrBranch.empid', '=', $employeeId)
                ->whereDate('tDtrBranch.trdate', $currentDate)
                ->where(DB::raw('COALESCE(tDtrBranch.posted,0)'), '!=', 1)
                ->orderBy('tDtrBranch.trdate', 'asc')
                ->first();

            if (empty($day)) {
                continue;
            }

            $mainDay = [
                'in1' => $day?->in1,
                'out1' => $day?->out1,
                'in2' => $day?->in2,
                'out2' => $day?->out2,
            ];

            $renderedLog1 = (is_null($day?->in1) || empty($day?->in1)) ? null : new DateTime($day?->in1);
            $renderedLog2 = (is_null($day?->out1) || empty($day?->out1)) ? null : new DateTime($day?->out1);
            $renderedLog3 = (is_null($day?->in2) || empty($day?->in2)) ? null : new DateTime($day?->in2);
            $renderedLog4 = (is_null($day?->out2) || empty($day?->out2)) ? null : new DateTime($day?->out2);

            $logs = [
                $renderedLog1,
                $renderedLog2,
                $renderedLog3,
                $renderedLog4,
            ];

            $minAndMaxLogs = app(TimekeepingMathService::class)->getMinAndMaxLogs($logs);

            if (!($minAndMaxLogs['min'] instanceof DateTime) || !($minAndMaxLogs['max'] instanceof DateTime)) {
                continue;
            }

            $interval = $minAndMaxLogs['min']->diff($minAndMaxLogs['max']);
            $hours = $interval->h + ($interval->days * 24);

            if ($hours < 6 && $day->NextDayLogOut == 1 && !$this->hasFiledApplications($employeeId, $currentDate)) {
                if ($minAndMaxLogs['min'] == $minAndMaxLogs['max'] || (((($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i) < 30))) {
                    $nextDay = date('Y-m-d', strtotime('+1 day ', strtotime($day['trdate'])));

                    $checkNextDayLog = TDTRBranch::select('tDtrBranch.empid', 'tDtrBranch.in1', 'tDtrBranch.out1', 'tDtrBranch.in2', 'tDtrBranch.out2', 'tDtrBranch.trdate', 'tDtrBranch.uniqueid')
                        ->where('tDtrBranch.empid', '=', $employeeId)
                        ->where('tDtrBranch.trdate', '=', $nextDay)
                        ->where(DB::raw('COALESCE(tDtrBranch.posted,0)'), '!=', 1)
                        ->first();

                    if (!empty($checkNextDayLog)) {
                        $secondDay = [
                            $checkNextDayLog->in1,
                            $checkNextDayLog->out1,
                            $checkNextDayLog->in2,
                            $checkNextDayLog->out2,
                        ];

                        $updated = false;

                        foreach ($mainDay as $key => $entry) {
                            if (is_null($entry)) {
                                $mainDay[$key] = $checkNextDayLog->in1;
                                $updated = true;
                                break;
                            }
                        }

                        if (!$updated) {
                            end($mainDay);
                            $lastKey = key($mainDay);
                            $mainDay[$lastKey] = $checkNextDayLog->in1;
                        }

                        $newArray = [
                            'in1' => null,
                            'out1' => null,
                            'in2' => null,
                            'out2' => null,
                        ];

                        unset($secondDay[0]);

                        $filteredLogs = array_filter($secondDay);
                        sort($filteredLogs);

                        foreach ($filteredLogs as $key => $correctedLogs) {
                            switch ($key) {
                                case 0:
                                    $newArray['in1'] = $correctedLogs;
                                    break;
                                case 1:
                                    $newArray['out1'] = $correctedLogs;
                                    break;
                                case 2:
                                    $newArray['in2'] = $correctedLogs;
                                    break;
                                case 3:
                                    $newArray['out2'] = $correctedLogs;
                                    break;
                            }
                        }

                        $mainUpdate = TDTRBranch::find($day?->uniqueid);

                        if (!empty($mainUpdate)) {
                            $mainUpdate->update($mainDay);
                        }

                        $secondUpdate = TDTRBranch::find($checkNextDayLog->uniqueid);

                        if (!empty($secondUpdate)) {
                            $secondUpdate->update($newArray);
                        }
                    }
                }
            }
        }

        return true;
    }

    public function hasFiledApplications(string|int $employeeId, string $date): bool
    {
        $leave = LVMgt::select()
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dFrom as DATE) and CAST(dTo as DATE)', [$date])
            ->where('is_deleted', '=', '0')
            ->orderBy('dFrom', 'asc')
            ->first();

        $officialBusiness = ApprovedOB::select('EmpID')
            ->where('EmpID', '=', $employeeId)
            ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date])
            ->where('is_deleted', '=', '0')
            ->orderBy('dDepDate', 'asc')
            ->first();

        return !empty($leave) || !empty($officialBusiness);
    }
}
