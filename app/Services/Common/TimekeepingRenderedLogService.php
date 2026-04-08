<?php

namespace App\Services\Common;

use App\Models\PayrollExtraction\TDTRBranch;
use DateTime;

class TimekeepingRenderedLogService
{
    public function ensureDailyDtrRow(string $transactionDate, int|string $employeeId, int|string|null $timeId, array $attributes = []): void
    {
        $date = new DateTime($transactionDate);

        $existingLog = TDTRBranch::select('empid', 'uniqueid')
            ->where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('uniqueid', 'desc')
            ->first();

        if (!empty($existingLog)) {
            TDTRBranch::where('empid', '=', $employeeId)
                ->whereDate('trdate', '=', $date->format('Y-m-d'))
                ->where('uniqueid', '!=', $existingLog->uniqueid)
                ->where('modified', '=', 0)
                ->delete();

            return;
        }

        TDTRBranch::where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->delete();

        TDTRBranch::create([
            'empid' => $employeeId,
            'trdate' => $date->format('Y-m-d'),
            'timeid' => $timeId,
        ] + $attributes);
    }

    public function getRenderedLogs(string $transactionDate, object $employeeInfo): array
    {
        $date = new DateTime($transactionDate);

        $renderedLogs = [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $logCount = 0;

        $logQuery = TDTRBranch::select('uniqueid', 'empid', 'timeid', 'trdate')
            ->where('empid', '=', $employeeInfo->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'));

        $checkedLogs = $logQuery->orderBy('trdate')->get();

        if ($checkedLogs->isEmpty()) {
            $this->ensureDailyDtrRow($transactionDate, $employeeInfo->EmpID, $employeeInfo->TimeID);
        } else {
            foreach ($checkedLogs as $value) {
                $logCount++;

                if ($value->timeid == 0) {
                    $logQuery->update(['timeid' => $employeeInfo->TimeID]);
                }

                if ($logCount > 1) {
                    TDTRBranch::where('uniqueid', '=', $value->uniqueid)->delete();
                    $logCount = 0;
                }
            }
        }

        $rawLogs = TDTRBranch::select(
            'in1',
            'out1',
            'in2',
            'out2',
            'trdate',
            'timeid',
            'in1brcode',
            'out1brcode',
            'in2brcode',
            'out2brcode',
            \Illuminate\Support\Facades\DB::raw('RTRIM(Remarks) as Remarks'),
            'uniqueid'
        )
            ->where('empid', '=', $employeeInfo->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('trdate')
            ->first();

        $renderedLogs['LOG1'] = (is_null($rawLogs->in1) || empty($rawLogs->in1)) ? null : new DateTime($rawLogs->in1);
        $renderedLogs['LOG2'] = (is_null($rawLogs->out1) || empty($rawLogs->out1)) ? null : new DateTime($rawLogs->out1);
        $renderedLogs['LOG3'] = (is_null($rawLogs->in2) || empty($rawLogs->in2)) ? null : new DateTime($rawLogs->in2);
        $renderedLogs['LOG4'] = (is_null($rawLogs->out2) || empty($rawLogs->out2)) ? null : new DateTime($rawLogs->out2);

        $numberOfLogs = 0;

        foreach ($renderedLogs as $value) {
            $numberOfLogs += is_null($value) ? 0 : 1;
        }

        $minAndMaxLogs = app(TimekeepingMathService::class)->getMinAndMaxLogs([
            $renderedLogs['LOG1'],
            $renderedLogs['LOG2'],
            $renderedLogs['LOG3'],
            $renderedLogs['LOG4'],
        ]);

        return [
            'min_and_max_logs' => $minAndMaxLogs,
            'no_of_logs' => $numberOfLogs,
            'renderedLogs' => $renderedLogs,
            'dtr_info' => $rawLogs,
        ];
    }

    public function getDailyDtrRow(string $transactionDate, int|string $employeeId, int|string|null $timeId, array $columns = ['*']): ?object
    {
        $date = new DateTime($transactionDate);

        $this->ensureDailyDtrRow($transactionDate, $employeeId, $timeId);

        return TDTRBranch::select(...$columns)
            ->where('empid', '=', $employeeId)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('trdate')
            ->first();
    }
}
