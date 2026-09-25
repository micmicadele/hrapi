<?php

namespace App\Services\Common;

use App\Models\PayrollExtraction\TDTRBranch;
use DateTime;
use Illuminate\Support\Facades\DB;

class TimekeepingRenderedLogService
{
    /**
     * Creates today's tDtrBranch row if none exists yet. The kiosk lookup,
     * the extractor, manager encoding, and staff scheduling can all call
     * this for the same employee-day at shift start, so the check-then-
     * insert is done inside a transaction with a row lock
     * (`lockForUpdate()` on SQL Server emits `WITH (rowlock, updlock,
     * holdlock)`, which holds a range lock on the (empid, trdate) predicate
     * until commit and blocks a concurrent insert for the same day) rather
     * than as two unguarded queries. This narrows the race; it isn't a
     * substitute for a unique (empid, trdate) index, which needs existing
     * duplicate rows purged first — tracked separately as a DBA follow-up.
     */
    public function ensureDailyDtrRow(string $transactionDate, int|string $employeeId, int|string|null $timeId, array $attributes = []): void
    {
        $date = new DateTime($transactionDate);

        DB::connection('sqlsrv')->transaction(function () use ($date, $employeeId, $timeId, $attributes) {
            $existingLog = TDTRBranch::select('empid', 'uniqueid')
                ->where('empid', '=', $employeeId)
                ->whereDate('trdate', '=', $date->format('Y-m-d'))
                ->orderBy('uniqueid', 'desc')
                ->lockForUpdate()
                ->first();

            if (!empty($existingLog)) {
                return;
            }

            TDTRBranch::create([
                'empid' => $employeeId,
                'trdate' => $date->format('Y-m-d'),
                'timeid' => $timeId,
            ] + $attributes);
        });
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

        $checkedLogs = TDTRBranch::select('uniqueid', 'empid', 'timeid', 'trdate')
            ->where('empid', '=', $employeeInfo->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('uniqueid', 'desc')
            ->get();

        if ($checkedLogs->isEmpty()) {
            $this->ensureDailyDtrRow($transactionDate, $employeeInfo->EmpID, $employeeInfo->TimeID);
        } else {
            // F5: duplicate rows for the same employee-day (a check-then-
            // insert race in ensureDailyDtrRow, before it took a lock).
            // Keep the newest (first, since ordered by uniqueid desc) and
            // delete the rest. Previously this only ran for EmpID < 4000
            // and reset its own counter after each delete, so with 3+
            // duplicates it deleted every OTHER row instead of all but the
            // newest, and it left the extras in place for contractuals.
            $newest = $checkedLogs->shift();

            if ($newest->timeid == 0) {
                TDTRBranch::where('uniqueid', '=', $newest->uniqueid)->update(['timeid' => $employeeInfo->TimeID]);
            }

            foreach ($checkedLogs as $duplicate) {
                TDTRBranch::where('uniqueid', '=', $duplicate->uniqueid)->delete();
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
            'uniqueid',
            'posted'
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
