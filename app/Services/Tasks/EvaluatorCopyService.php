<?php

namespace App\Services\Tasks;

use RuntimeException;
use Illuminate\Support\Facades\DB;

class EvaluatorCopyService
{
    private const DEFAULT_ATTRIBUTE_GROUPS = [
        [
            'code' => 2,
            'attributes' => [
                'Ability to assume the position of co-department employee in their absence.',
                'Ability to maintain harmony & harness team effort in the department.',
                'Judgement: Ability to make a decision or form an opinion objectively.',
                'Ability to handle time management and to work under pressure.',
                'Resourcefulness and reliability as a worker.',
                'Efficiency in extending assistance to co-employees.',
                'Readiness and willingness to perform other duties as need arises or as required by superiors.',
                'Clarity in communicating ideas both in oral and written.',
                'Punctuality and regularity in reporting for work.',
            ],
        ],
        [
            'code' => 3,
            'attributes' => [
                'Trustworthy:  Can keep confidential information/matters to self.',
                'Integrity:  Honest, morally upright.',
                'Cooperation:  Ability to work harmoniously with others towards the achievement of goals.',
                'Willingly and easily fits into the group.',
                'Exemplifies desirable values and attitude.  Patient and tolerant of others` shortcomings.',
                'Dignified and refined in her manner of dressing as well as bearing.',
                'Shows respect to Superiors and authority.',
                'Renders extra service to the company beyond that of normal duties.',
                'Display good customer relations.',
                'Efficiency in getting different views, opinions, concerns from others.  Encourages free and open communication (suggestions, comments, criticisms).',
            ],
        ],
    ];

    public function __construct(private EvaluationProfessionalSkillDuplicateRemovalService $professionalSkillDuplicateRemoval)
    {
    }

    public function createSingle(array $data): int
    {
        return DB::connection('sqlsrv')->transaction(function () use ($data) {
            $employee = DB::connection('sqlsrv')
                ->table('tEmployee')
                ->where('EmpID', $data['empid'])
                ->first();

            if (!$employee) {
                throw new RuntimeException('Employee record was not found.');
            }

            $position = trim((string) ($employee->Positn ?? ''));

            if ($position === '') {
                throw new RuntimeException('Employee position was not found.');
            }

            $hasExistingEvaluationForPosition = DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->where('EmpID', $data['empid'])
                ->whereRaw('LTRIM(RTRIM(Position)) = ?', [$position])
                ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
                ->exists();

            if ($hasExistingEvaluationForPosition) {
                throw new RuntimeException('This employee already has an evaluation for the same position. Please use Recopy Evaluation instead.');
            }

            $this->checkDuplicate($data);

            $forwardTo = $this->resolveForwardTo($data);
            $approvalLevel = $this->resolveApprovalLevel($data, $forwardTo);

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
                    'Firstevaluate' => $data['first'],
                    'Secondevaluate' => $data['second'],
                    'Thirdevaluate' => $data['third'],
                    'Final' => 0,
                    'ApprLevel' => $approvalLevel,
                    'Posted' => $this->initialPostedStatus($data),
                    'postdate' => $data['post'],
                    'Forwardto' => $forwardTo,
                    'is_deleted' => 0,
                    'monthyear' => $data['to'],
                    'brcode' => $employee->branchacct ?? null,
                    'lastupdate' => now(),
                    'effectivity' => $data['effectivity'],
                ], 'HeadID');

            $this->insertJobDescriptionBodyRows($data, $employee, $headId);
            $this->insertDefaultAttributeRows($data, $headId);
            $this->professionalSkillDuplicateRemoval->deleteDuplicateParents($headId);

            return (int) $headId;
        });
    }

    public function copySingle(array $data): int
    {
        return DB::connection('sqlsrv')->transaction(function () use ($data) {
            $previous = DB::connection('sqlsrv')
                ->table('tEvaluatorhead')
                ->where('empid', $data['empid'])
                ->where('startperiod', $data['prevfrom'])
                ->where('endperiod', $data['prevto'])
                ->whereRaw(
                    "LOWER(REPLACE(LTRIM(RTRIM(type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                    [$data['prevtype']]
                )
                ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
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

            $this->checkDuplicate($data);

            $evaluators = $this->resolveEvaluatorAssignments($data, $previous);
            $forwardTo = $this->resolveForwardTo($evaluators);
            $approvalLevel = $this->resolveApprovalLevel($evaluators, $forwardTo);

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
                    'Posted' => $this->initialPostedStatus($data),
                    'postdate' => $data['post'],
                    'Forwardto' => $forwardTo,
                    'is_deleted' => 0,
                    'monthyear' => $data['to'],
                    'brcode' => $employee->Division ?? null,
                    'lastupdate' => now(),
                    'effectivity' => $data['effectivity'],
                ], 'HeadID');

            $this->copyBodyRows($data, $headId);
            $this->fixBodyHierarchy($headId, $data);
            $this->professionalSkillDuplicateRemoval->deleteDuplicateParents($headId);

            return (int) $headId;
        });
    }

    private function checkDuplicate(array $data): void
    {
        // Prevent duplicate evaluations when saving at the same time.
        $exists = DB::connection('sqlsrv')
            ->table('tEvaluatorhead')
            ->where('EmpID', $data['empid'])
            ->whereRaw(
                "LOWER(REPLACE(LTRIM(RTRIM(Type)), '-', ' ')) = ?",
                [strtolower(str_replace('-', ' ', trim($data['etype'])))]
            )
            ->whereRaw('LTRIM(RTRIM(Startperiod)) = ?', [trim($data['to'])])
            ->whereRaw('LTRIM(RTRIM(Endperiod)) = ?', [trim($data['from'])])
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw new RuntimeException(
                'This employee already has an evaluation with the same evaluation type and period. Please open the existing evaluation.'
            );
        }
    }

    private function initialPostedStatus(array $data): int
    {
        if (empty($data['post'])) {
            return 0;
        }

        return \Carbon\Carbon::parse($data['post'])->isSameDay(now()) ? 1 : 0;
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

    private function resolveApprovalLevel(array $data, int $forwardTo): int
    {
        if ($forwardTo > 0 && $forwardTo === (int) $data['first']) {
            return 3;
        }

        if ($forwardTo > 0 && $forwardTo === (int) $data['second']) {
            return 2;
        }

        return 1;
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
                source.empid,
                source.head,
                source.code,
                CASE
                    WHEN NULLIF(LTRIM(RTRIM(CAST(source.sub AS varchar(50)))), '') IS NULL THEN '0'
                    ELSE source.sub
                END,
                source.attribute,
                '',
                ?,
                0,
                0,
                ?,
                ?,
                CASE
                    WHEN source.code IN (2, 3) AND ISNULL(source.ordinal, 0) = 0
                        THEN ROW_NUMBER() OVER (PARTITION BY source.code ORDER BY source.uid)
                    ELSE source.ordinal
                END,
                CASE
                    WHEN source.code IN (0, 1) THEN CONCAT('__recopy_source_uid:', source.uid, '__')
                    ELSE ''
                END,
                0,
                ?
            FROM tEvaluatorbody as source
            WHERE source.empid = ?
              AND source.startperiod = ?
              AND source.endperiod = ?
              AND LOWER(REPLACE(LTRIM(RTRIM(source.type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))
              AND NOT (
                  source.code = 0
                  AND ISNULL(source.na, 0) = 1
              )
              AND NOT (
                  source.code = 1
                  AND ISNULL(source.na, 0) = 1
                  AND NOT EXISTS (
                      SELECT 1
                      FROM tEvaluatorbody as child
                      WHERE child.headuid = source.headuid
                        AND child.head = source.uid
                        AND child.code = 0
                        AND ISNULL(child.na, 0) <> 1
                  )
              )
              AND NOT (
                  source.code = 1
                  AND EXISTS (
                      SELECT 1
                      FROM tEvaluatorbody as child
                      WHERE child.headuid = source.headuid
                        AND child.head = source.uid
                        AND child.code = 0
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM tEvaluatorbody as child
                      WHERE child.headuid = source.headuid
                        AND child.head = source.uid
                        AND child.code = 0
                        AND ISNULL(child.na, 0) <> 1
                  )
              )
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

    private function fixBodyHierarchy(int $headId, array $data): void
    {
        $copiedParents = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->select('uid', 'evaluatorremarks')
            ->where('headuid', $headId)
            ->where('code', 1)
            ->where('evaluatorremarks', 'like', '__recopy_source_uid:%')
            ->get();

        foreach ($copiedParents as $copiedParent) {
            $sourceParentUid = $this->sourceUidFromRecopyMarker($copiedParent->evaluatorremarks ?? '');

            if (!$sourceParentUid) {
                continue;
            }

            DB::connection('sqlsrv')
                ->table('tEvaluatorbody')
                ->where('headuid', $headId)
                ->where('uid', $copiedParent->uid)
                ->update([
                    'head' => 0,
                    'code' => 1,
                    'evaluatorremarks' => '',
                ]);

            DB::connection('sqlsrv')
                ->table('tEvaluatorbody')
                ->where('headuid', $headId)
                ->where('head', $sourceParentUid)
                ->where('code', 0)
                ->update([
                    'head' => $copiedParent->uid,
                    'evaluatorremarks' => '',
                ]);
        }

        DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->where('headuid', $headId)
            ->where('evaluatorremarks', 'like', '__recopy_source_uid:%')
            ->update(['evaluatorremarks' => '']);
    }

    private function sourceUidFromRecopyMarker(string $marker): ?int
    {
        if (preg_match('/__recopy_source_uid:(\d+)__/', $marker, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    private function insertJobDescriptionBodyRows(array $data, object $employee, int $headId): void
    {
        $position = trim((string) ($employee->Positn ?? ''));

        if ($position === '') {
            throw new RuntimeException('Employee position was not found.');
        }

        $positionProfile = DB::connection('sqlsrv')
            ->table('lbPositn')
            ->select('PosID')
            ->whereRaw('LTRIM(RTRIM(Positn)) = ?', [$position])
            ->first();

        if (!$positionProfile) {
            throw new RuntimeException('No profiled position was found for this employee.');
        }

        $parents = DB::connection('sqlsrv')
            ->table('lb_jobDescription')
            ->select('id', 'head', 'type', 'order', 'desc')
            ->where('position_id', $positionProfile->PosID)
            ->where(function ($query) {
                $query->where('type', 1)
                    ->orWhere('head', 0);
            })
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        if ($parents->isEmpty()) {
            $this->seedJobDescriptionFromLatestEvaluation(
                (int) $positionProfile->PosID,
                $position,
                $headId
            );

            $parents = DB::connection('sqlsrv')
                ->table('lb_jobDescription')
                ->select('id', 'head', 'type', 'order', 'desc')
                ->where('position_id', $positionProfile->PosID)
                ->where(function ($query) {
                    $query->where('type', 1)
                        ->orWhere('head', 0);
                })
                ->orderBy('order')
                ->orderBy('id')
                ->get();
        }

        if ($parents->isEmpty()) {
            throw new RuntimeException('No job description found for this employee position.');
        }

        foreach ($parents as $parent) {
            $parentBodyId = DB::connection('sqlsrv')
                ->table('tEvaluatorbody')
                ->insertGetId([
                    'empid' => $data['empid'],
                    'head' => 0,
                    'code' => 1,
                    'sub' => 0,
                    'attribute' => trim((string) ($parent->desc ?? '')),
                    'remarks' => '',
                    'type' => $data['etype'],
                    'punctual' => 0,
                    'accuracy' => 0,
                    'startperiod' => $data['to'],
                    'endperiod' => $data['from'],
                    'ordinal' => (int) ($parent->order ?? 0),
                    'evaluatorremarks' => '',
                    'na' => 0,
                    'headuid' => $headId,
                ], 'uid');

            $children = DB::connection('sqlsrv')
                ->table('lb_jobDescription')
                ->select('id', 'head', 'type', 'order', 'desc')
                ->where('position_id', $positionProfile->PosID)
                ->where('type', 2)
                ->where('head', $parent->id)
                ->orderBy('order')
                ->orderBy('id')
                ->get();

            foreach ($children as $child) {
                DB::connection('sqlsrv')
                    ->table('tEvaluatorbody')
                    ->insert([
                        'empid' => $data['empid'],
                        'head' => $parentBodyId,
                        'code' => 0,
                        'sub' => 0,
                        'attribute' => trim((string) ($child->desc ?? '')),
                        'remarks' => '',
                        'type' => $data['etype'],
                        'punctual' => 0,
                        'accuracy' => 0,
                        'startperiod' => $data['to'],
                        'endperiod' => $data['from'],
                        'ordinal' => (int) ($child->order ?? 0),
                        'evaluatorremarks' => '',
                        'na' => 0,
                        'headuid' => $headId,
                    ]);
            }
        }
    }

    private function seedJobDescriptionFromLatestEvaluation(
        int $positionId,
        string $position,
        int $excludeHeadId
    ): void {
        $latestEvaluation = DB::connection('sqlsrv')
            ->table('tEvaluatorhead')
            ->select('HeadID')
            ->whereRaw('LTRIM(RTRIM(Position)) = ?', [$position])
            ->where('HeadID', '<>', $excludeHeadId)
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->orderByDesc('HeadID')
            ->first();

        if (!$latestEvaluation) {
            return;
        }

        $rows = DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->select('uid', 'head', 'code', 'ordinal', 'attribute')
            ->where('headuid', $latestEvaluation->HeadID)
            ->whereNotIn('code', [2, 3])
            ->orderByRaw('CASE WHEN head = 0 THEN ordinal ELSE (SELECT ordinal FROM tEvaluatorbody parent WHERE parent.uid = tEvaluatorbody.head) END ASC')
            ->orderByDesc('code')
            ->orderBy('ordinal')
            ->orderBy('uid')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $parents = $rows
            ->filter(fn($row) => (int) $row->code === 1 || (int) $row->head === 0)
            ->sortBy([
                ['ordinal', 'asc'],
                ['uid', 'asc'],
            ])
            ->values();

        $children = $rows
            ->filter(fn($row) => (int) $row->code !== 1 && (int) $row->head !== 0)
            ->groupBy(fn($row) => (int) $row->head);

        foreach ($parents as $parentIndex => $parent) {
            $description = trim((string) ($parent->attribute ?? ''));

            if ($description === '') {
                continue;
            }

            $parentJobDescriptionId = DB::connection('sqlsrv')
                ->table('lb_jobDescription')
                ->insertGetId([
                    'position_id' => $positionId,
                    'head' => 0,
                    'type' => 1,
                    'order' => (int) ($parent->ordinal ?: $parentIndex + 1),
                    'desc' => $description,
                    'remarks' => 'Loaded from latest evaluation',
                    'added_by' => 'System Generated ' . now()->format('Y-m-d H:i'),
                ], 'id');

            $parentChildren = $children
                ->get((int) $parent->uid, collect())
                ->sortBy([
                    ['ordinal', 'asc'],
                    ['uid', 'asc'],
                ])
                ->values();

            foreach ($parentChildren as $childIndex => $child) {
                $childDescription = trim((string) ($child->attribute ?? ''));

                if ($childDescription === '') {
                    continue;
                }

                DB::connection('sqlsrv')
                    ->table('lb_jobDescription')
                    ->insert([
                        'position_id' => $positionId,
                        'head' => $parentJobDescriptionId,
                        'type' => 2,
                        'order' => (int) ($child->ordinal ?: $childIndex + 1),
                        'desc' => $childDescription,
                        'remarks' => 'Loaded from latest evaluation',
                        'added_by' => 'System Generated ' . now()->format('Y-m-d H:i'),
                    ]);
            }
        }
    }

    private function insertDefaultAttributeRows(array $data, int $headId): void
    {
        $rows = [];

        foreach (self::DEFAULT_ATTRIBUTE_GROUPS as $group) {
            foreach ($group['attributes'] as $index => $attribute) {
                $rows[] = [
                    'empid' => $data['empid'],
                    'head' => (string) $data['empid'] . (string) $group['code'],
                    'code' => $group['code'],
                    'sub' => 0,
                    'attribute' => $attribute,
                    'remarks' => '',
                    'type' => $data['etype'],
                    'punctual' => 0,
                    'accuracy' => 0,
                    'startperiod' => $data['to'],
                    'endperiod' => $data['from'],
                    'ordinal' => $index + 1,
                    'evaluatorremarks' => ' ',
                    'na' => 0,
                    'headuid' => $headId,
                ];
            }
        }

        DB::connection('sqlsrv')
            ->table('tEvaluatorbody')
            ->insert($rows);
    }
}
