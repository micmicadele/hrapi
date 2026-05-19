<?php

namespace App\Services\Tasks;

use RuntimeException;
use Illuminate\Support\Facades\DB;

class EvaluatorCopyService
{
    public function createSingle(array $data): void
    {
        DB::connection('sqlsrv')->transaction(function () use ($data) {
            $employee = DB::connection('sqlsrv')
                ->table('tEmployee')
                ->where('EmpID', $data['empid'])
                ->first();

            if (!$employee) {
                return;
            }

            $forwardTo = $this->resolveForwardTo($data);
            $approvalLevel = $this->resolveApprovalLevel($data);

            DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->insert([
                    'EmpID' => $data['empid'],
                    'Position' => $employee->Positn ?? null,
                    'Type' => $data['etype'],
                    'Startperiod' => $data['to'],
                    'Endperiod' => $data['from'],
                    'ProfAttrib' => 0,
                    'WorkAttrib' => 0,
                    'PerAttrib' => 0,
                    'TotalRate' => 0,
                    'Firstevaluate' => $data['first'],
                    'Secondevaluate' => $data['second'],
                    'Thirdevaluate' => $data['third'],
                    'Final' => 0,
                    'ApprLevel' => $approvalLevel,
                    'Posted' => 0,
                    'postdate' => $data['post'],
                    'Forwardto' => $forwardTo,
                    'monthyear' => $data['to'],
                    'brcode' => $employee->branchacct ?? null,
                    'lastupdate' => now(),
                    'effectivity' => $data['effectivity'],
                ]);
        });
    }

    public function copySingle(array $data): void
    {
        DB::connection('sqlsrv')->transaction(function () use ($data) {
            $previous = DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->where('empid', $data['empid'])
                ->where('startperiod', $data['prevfrom'])
                ->where('endperiod', $data['prevto'])
                ->whereRaw(
                    "LOWER(REPLACE(LTRIM(RTRIM(type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                    [$data['prevtype']]
                )
                ->first();

            if (!$previous) {
                throw new RuntimeException('Source evaluation record was not found.');
            }

            $employee = DB::connection('sqlsrv')
                ->table('tEmployee')
                ->where('EmpID', $data['empid'])
                ->first();

            if (!$employee) {
                throw new RuntimeException('Employee record was not found.');
            }

            $evaluators = $this->resolveEvaluatorAssignments($data, $previous);
            $forwardTo = $this->resolveForwardTo($evaluators);
            $approvalLevel = $this->resolveApprovalLevel($evaluators);

            $headId = DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->insertGetId([
                    'EmpID' => $data['empid'],
                    'Position' => $employee->Positn ?? null,
                    'Type' => $data['etype'],
                    'Startperiod' => $data['to'],
                    'Endperiod' => $data['from'],
                    'ProfAttrib' => 0,
                    'WorkAttrib' => 0,
                    'PerAttrib' => 0,
                    'TotalRate' => 0,
                    'Firstevaluate' => $evaluators['first'],
                    'Secondevaluate' => $evaluators['second'],
                    'Thirdevaluate' => $evaluators['third'],
                    'Final' => 0,
                    'ApprLevel' => $approvalLevel,
                    'Posted' => 0,
                    'postdate' => $data['post'],
                    'Forwardto' => $forwardTo,
                    'monthyear' => $data['to'],
                    'brcode' => $employee->Division ?? null,
                    'lastupdate' => now(),
                    'effectivity' => $data['effectivity'],
                ], 'HeadID');

            $this->copyBodyRows($data, $headId);
            $this->fixBodyHierarchy($headId);
        });
    }

    private function resolveForwardTo(array $data): int
    {
        if ((int) $data['first'] !== 0) {
            return (int) $data['first'];
        }

        if ((int) $data['second'] !== 0) {
            return (int) $data['second'];
        }

        return (int) $data['third'];
    }

    private function resolveApprovalLevel(array $data): int
    {
        if ((int) $data['first'] !== 0) {
            return 0;
        }

        if ((int) $data['second'] !== 0) {
            return 1;
        }

        return 2;
    }

    private function resolveEvaluatorAssignments(array $data, object $previous): array
    {
        if (
            (int) $data['first'] === 0 &&
            (int) $data['second'] === 0 &&
            (int) $data['third'] === 0
        ) {
            return [
                'first' => (int) ($previous->Firstevaluate ?? 0),
                'second' => (int) ($previous->Secondevaluate ?? 0),
                'third' => (int) ($previous->Thirdevaluate ?? 0),
            ];
        }

        return [
            'first' => (int) $data['first'],
            'second' => (int) $data['second'],
            'third' => (int) $data['third'],
        ];
    }

    private function copyBodyRows(array $data, int $headId): void
    {
        DB::connection('sqlsrv')->statement(
            "
            INSERT INTO tEvaluatorbody (
                empid,
                head,
                code,
                sub,
                attribute,
                remarks,
                type,
                punctual,
                accuracy,
                startperiod,
                endperiod,
                ordinal,
                evaluatorremarks,
                na,
                headuid
            )
            SELECT
                empid,
                head,
                code,
                sub,
                attribute,
                '',
                ?,
                0,
                0,
                ?,
                ?,
                ordinal,
                '',
                0,
                ?
            FROM tEvaluatorbody
            WHERE empid = ?
              AND startperiod = ?
              AND endperiod = ?
              AND LOWER(REPLACE(LTRIM(RTRIM(type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))
            ",
            [
                $data['etype'],
                $data['to'],
                $data['from'],
                $headId,
                $data['empid'],
                $data['prevfrom'],
                $data['prevto'],
                $data['prevtype'],
            ]
        );
    }

    private function fixBodyHierarchy(int $headId): void
    {
        $parentRows = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->select('uid', 'ordinal')
            ->where('headuid', $headId)
            ->where('head', 0)
            ->get();

        foreach ($parentRows as $parent) {
            DB::connection('sqlsrv')
                ->table('tEvaluatorbody')
                ->where('headuid', $headId)
                ->where('head', '<>', 0)
                ->where('ordinal', $parent->ordinal)
                ->update(['head' => $parent->uid]);
        }
    }
}
