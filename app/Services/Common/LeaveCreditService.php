<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\LeaveHistHist;
use App\Models\Libraries\LeaveHistory;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMPayMaster;
use Illuminate\Support\Facades\DB;

class LeaveCreditService
{
    public function loadLeaveLedger(): array
    {
        $sample = [];

        $lastMonthlyCredits = PayMaster::select('empid', 'sl', 'vl', DB::raw("'Monthly' as freq"))
            ->where('pmonth', 'June')
            ->where('pyear', '2025')
            ->where('empid', '<', 4000)
            ->get()
            ->toArray();

        $lastSemiCredits = SMPayMaster::selectRaw("empid, slleft as sl, vlleft as vl, 'Semi-Monthly' as freq")
            ->where('pmonth', 'June')
            ->where('pyear', '2025')
            ->where('empid', '<', 4000)
            ->get()
            ->toArray();

        $allEmployees = array_merge($lastMonthlyCredits, $lastSemiCredits);

        foreach ($allEmployees as $employee) {
            $hist = LeaveHistory::select('uid', 'vlearned', 'slearned')
                ->where('empid', $employee['empid'])
                ->where('nyear', 2025)
                ->first();

            if (empty($hist)) {
                continue;
            }

            $vlUsed = $hist->vlearned - $employee['vl'];
            $slUsed = $hist->slearned - $employee['sl'];

            $julyPayroll = AttendanceSummary::select('vacation_leave', 'emergency_leave', 'sick_leave')
                ->where('empid', $employee['empid'])
                ->where('pmonth', 'July')
                ->where('pyear', '2025')
                ->first();

            if (empty($julyPayroll)) {
                continue;
            }

            $vlUsed += $julyPayroll->vacation_leave + $julyPayroll->emergency_leave;
            $slUsed += $julyPayroll->sick_leave;

            $remainingVl = $hist->vlearned - $vlUsed;
            $remainingSl = $hist->slearned - $slUsed;

            LeaveHistory::where('uid', $hist->uid)->update([
                'vlused' => $vlUsed,
                'slused' => $slUsed,
                'vlbalance' => $remainingVl,
                'slbalance' => $remainingSl,
            ]);

            if ($employee['freq'] === 'Monthly') {
                PayMaster::where('pmonth', 'July')
                    ->where('pyear', '2025')
                    ->where('empid', $employee['empid'])
                    ->update([
                        'vl' => $remainingVl,
                        'sl' => $remainingSl,
                    ]);
            } else {
                SMPayMaster::where('pmonth', 'July')
                    ->where('pyear', '2025')
                    ->where('empid', $employee['empid'])
                    ->update([
                        'vlleft' => $remainingVl,
                        'slleft' => $remainingSl,
                    ]);
            }

            $sample[] = [
                'empid' => $employee['empid'],
                'vlearned' => $hist->vlearned,
                'slearned' => $hist->slearned,
                'slused' => $slUsed,
                'vlused' => $vlUsed,
                'remaining_vl' => $remainingVl,
                'remaining_sl' => $remainingSl,
            ];
        }

        return $sample;
    }

    public function applyEmergencyLeaveUsageAdjustments(): void
    {
        $data = DTRFinal::select('empid', DB::raw('SUM(el) as el_count'))
            ->whereBetween('trdate', ['2024-08-01', '2024-08-31'])
            ->where('el', '>', 0)
            ->groupBy('empid')
            ->orderBy('empid', 'asc')
            ->get();

        foreach ($data as $value) {
            $leaveCredits = LeaveHistory::find($value->empid);

            if (empty($leaveCredits)) {
                continue;
            }

            $leaveCredits->update([
                'vlbalance' => (float) $leaveCredits->vlbalance - (float) $value->el_count,
                'vlused' => (float) $leaveCredits->vlused + (float) $value->el_count,
            ]);
        }
    }

    public function extractLeaveDetails(int|string $year)
    {
        set_time_limit(0);

        $startDate = $year . '-01-01';
        $endDate = $year . '-12-31';

        $data = LeaveHistory::selectRaw('RTRIM(tEmployee.Wname) as Name, tEmployee.EmpID, CAST(vlearned as float) as starting_vl, CAST(slearned as float) as starting_sl')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'hr_tbl_leavehist.empid')
            ->where('nyear', $year)
            ->where('Division', '!=', 'Eternal Gardens - Head Office')
            ->where('PayFreq', '!=', 'Monthly')
            ->orderBy('tEmployee.Wname', 'asc')
            ->orderBy('tEmployee.Division', 'asc')
            ->get();

        foreach ($data as $value) {
            $value->starting_vl = round($value->starting_vl, 2);
            $value->starting_sl = round($value->starting_sl, 2);

            $compiled = DB::connection('sqlsrv')
                ->table(DB::raw("(SELECT DISTINCT
                    DTRFinal.empid as empid,
                    tEmployee.Division,
                    DTRFinal.trdate,
                    tEmployee.PayFreq,
                    COALESCE(DTRFinal.sl,0) as total_sl,
                    COALESCE(DTRFinal.vl,0) as total_vl,
                    COALESCE(DTRFinal.el,0) as total_el
                    FROM DTRFinal
                    LEFT JOIN tEmployee
                    ON DTRFinal.empid = tEmployee.EmpID
                    WHERE tEmployee.EmpID = ? and DTRFinal.trdate between ? and ?
                    group by DtrFinal.empid,tEmployee.PayFreq,division,trdate,dtrfinal.sl,dtrfinal.vl,dtrfinal.el
                ) as unique_entries"))
                ->selectRaw('SUM(total_sl) as total_sl,SUM(total_vl) as total_vl,SUM(total_el) as total_el')
                ->setBindings([$value->EmpID, $startDate, $endDate])
                ->first();

            if (empty($compiled)) {
                continue;
            }

            $usedVl = round((float) $compiled->total_vl + (float) $compiled->total_el, 2);
            $usedSl = round((float) $compiled->total_sl, 2);

            $value->ending_vl = round($value->starting_vl - $usedVl, 2);
            $value->ending_sl = round($value->starting_sl - $usedSl, 2);
            $value->used_vl = $usedVl;
            $value->used_sl = $usedSl;
            $value->filed_vl = '';
            $value->filed_el = '';
            $value->filed_sl = '';

            $filedLeaves = LVMgt::selectRaw('cast(dfrom as date) as date, lvtype')
                ->where('empid', $value->EmpID)
                ->whereBetween('dFrom', [$startDate, $endDate])
                ->whereBetween('dTo', [$startDate, $endDate])
                ->get();

            foreach ($filedLeaves as $leave) {
                if ($leave->lvtype === 'VACATION LEAVE') {
                    $value->filed_vl .= $leave->date . ',';
                }

                if ($leave->lvtype === 'SICK LEAVE') {
                    $value->filed_sl .= $leave->date . ',';
                }

                if ($leave->lvtype === 'EMERGENCY LEAVE') {
                    $value->filed_el .= $leave->date . ',';
                }
            }
        }

        return $data;
    }

    public function generateVLSL(array $rows): array
    {
        $final = [];

        foreach ($rows as $row) {
            $employeeId = $this->rowValue($row, 'EmpID');

            if ($employeeId === null || in_array($employeeId, array_column($final, 'EmpID'))) {
                continue;
            }

            $data = [
                'EmpID' => $employeeId,
                'Name' => '',
                'Division' => '',
                'VLLeftLastYear' => $this->floatRowValue($row, 'VLREMAINING'),
                'VLUsedJanFebMar' => 0,
                'VLEarned' => $this->floatRowValue($row, 'VLEARNED'),
                'VLUsedToDate' => 0,
                'VLFinal' => $this->floatRowValue($row, 'VLEARNED'),
            ];

            if (in_array($employeeId, [1470, 1253, 997, 1253], true)) {
                $data['VLLeftLastYear'] += 7;
            }

            $name = tEmployee::select(DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname)) as Name"), 'Division')
                ->where('EmpID', $employeeId)
                ->first();

            $data['Name'] = $name?->Name ?? 'No Name Found';
            $data['Division'] = trim($name?->Division ?? '') ?: 'No Division Found';

            $usedFirstQuarter = AttendanceSummary::selectRaw('empid, COALESCE(SUM(vacation_leave + emergency_leave),0) as used_vl')
                ->where('empid', $employeeId)
                ->whereIn('pmonth', ['February', 'March', 'April'])
                ->where('pyear', '2025')
                ->groupBy('empid')
                ->first();

            $usedToDate = AttendanceSummary::selectRaw('empid, COALESCE(SUM(vacation_leave + emergency_leave),0) as used_vl')
                ->where('empid', $employeeId)
                ->whereIn('pmonth', ['May', 'June', 'July', 'August', 'September'])
                ->where('pyear', '2025')
                ->groupBy('empid')
                ->first();

            $data['VLUsedJanFebMar'] = $usedFirstQuarter?->used_vl ?? 0;
            $data['VLUsedToDate'] = $usedToDate?->used_vl ?? 0;

            if ($data['VLLeftLastYear'] >= 0.5) {
                if ($data['VLLeftLastYear'] >= $data['VLUsedJanFebMar']) {
                    $data['VLLeftLastYear'] -= $this->roundToHalf($data['VLUsedJanFebMar']);
                } else {
                    $deduct = $this->roundToHalf($data['VLLeftLastYear']);
                    $excess = $this->roundToHalf($data['VLUsedJanFebMar'] - $deduct);

                    $data['VLUsedToDate'] += $excess;
                    $data['VLLeftLastYear'] = 0;
                    $data['VLUsedJanFebMar'] = $this->roundToHalf($data['VLUsedJanFebMar'] - $excess);
                }
            } elseif ($data['VLLeftLastYear'] < 0) {
                $carriedOver = abs($data['VLLeftLastYear']);
                $data['VLUsedToDate'] += $this->roundToHalf($data['VLUsedJanFebMar']) + $carriedOver;
                $data['VLLeftLastYear'] = 0;
                $data['VLUsedJanFebMar'] = 0;
            } else {
                $data['VLUsedToDate'] += $this->roundToHalf($data['VLUsedJanFebMar']);
                $data['VLUsedJanFebMar'] = 0;
            }

            $data['VLFinal'] = $data['VLEarned'] - $data['VLUsedToDate'];

            $final[] = $data;
        }

        return $final;
    }

    public function updateCredits(array $rows): array
    {
        $final = [];

        foreach ($rows as $row) {
            $employeeId = $this->rowValue($row, 'empid');
            $slBalance = $this->rowValue($row, 'slbalance');
            $vlBalance = $this->rowValue($row, 'vlbalance');

            $data = [
                'empid' => $employeeId,
                'vlused' => 0,
                'vlearned' => $vlBalance,
                'vlbalance' => $vlBalance,
                'slearned' => $slBalance,
                'slused' => 0,
                'slbalance' => $slBalance,
                'nyear' => 2026,
                'remarks' => 'Temporary Credits 2026',
            ];

            $existing = LeaveHistory::select(
                'vlbalance',
                'vlused',
                'vlearned',
                'slearned',
                'slused',
                'slbalance',
                'empid',
                'nyear',
                'remarks'
            )
                ->where('empid', $employeeId)
                ->where('nyear', 2025)
                ->first();

            LeaveHistory::where('empid', $employeeId)->update($data);

            if (!empty($existing)) {
                $isInHistory = LeaveHistHist::select('empid')
                    ->where('empid', $employeeId)
                    ->where('nyear', 2025)
                    ->first();

                if (empty($isInHistory)) {
                    LeaveHistHist::create([
                        'vlbalance' => $existing->vlbalance,
                        'vlused' => $existing->vlused,
                        'vlearned' => $existing->vlearned,
                        'slearned' => $existing->slearned,
                        'slused' => $existing->slused,
                        'slbalance' => $existing->slbalance,
                        'empid' => $existing->empid,
                        'nyear' => $existing->nyear,
                    ]);

                    LeaveHistory::where('empid', $employeeId)
                        ->where('nyear', '2025')
                        ->delete();
                }
            }

            $final[] = $data;
        }

        return [
            'data' => $rows,
            'final' => $final,
        ];
    }

    private function rowValue(array|object $row, string $key): mixed
    {
        if (is_array($row)) {
            return $row[$key] ?? null;
        }

        return $row->{$key} ?? null;
    }

    private function floatRowValue(array|object $row, string $key): float
    {
        $value = $this->rowValue($row, $key);

        if ($value === null || $value === '' || $value === '-') {
            return 0.0;
        }

        return (float) $value;
    }

    private function roundToHalf(float $value): float
    {
        return floor($value * 2) / 2;
    }
}
