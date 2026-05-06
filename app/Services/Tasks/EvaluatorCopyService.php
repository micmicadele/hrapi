<?php

namespace App\Services\Tasks;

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
                ->where('type', $data['prevtype'])
                ->first();

            if (!$previous) {
                return;
            }

            $forwardTo = $this->resolveForwardTo($data);
            $approvalLevel = $this->resolveApprovalLevel($data);

            $headId = DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->insertGetId([
                    'EmpID' => $data['empid'],
                    'Position' => $previous->Position,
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
                    'brcode' => $previous->brcode ?? null,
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
            return 1;
        }

        if ((int) $data['second'] !== 0) {
            return 2;
        }

        return 3;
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
                punctual,
                accuracy,
                ?,
                ?,
                ordinal,
                '',
                na,
                ?
            FROM tEvaluatorbody
            WHERE empid = ?
              AND startperiod = ?
              AND endperiod = ?
            ",
            [
                $data['etype'],
                $data['to'],
                $data['from'],
                $headId,
                $data['empid'],
                $data['prevfrom'],
                $data['prevto'],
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
