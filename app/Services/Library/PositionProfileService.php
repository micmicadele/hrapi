<?php

namespace App\Services\Library;

use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\Position;
use Illuminate\Support\Facades\DB;

class PositionProfileService
{
    public function getProfileData(string|int|null $positionId, string|int|null $headId = null): ?array
    {
        if (blank($positionId) && filled($headId)) {
            $positionId = $this->getPositionIdFromEvaluation((int) $headId);
        }

        if (blank($positionId)) {
            return null;
        }

        $position = Position::find($positionId);

        if (empty($position)) {
            return null;
        }

        $jobDescription = $this->getProfileJobDescription((int) $position->PosID);

        if ($jobDescription->isEmpty() && filled($headId)) {
            $jobDescription = $this->getEvaluationJobDescription((int) $headId);
        }

        if ($jobDescription->isEmpty()) {
            $jobDescription = $this->getLatestEvaluationJobDescription(
                trim((string) $position->Positn)
            );
        }

        return [
            'position' => $position,
            'job_description' => $jobDescription,
            'filename' => 'jobDescription_' . $position->PosID . '.pdf',
        ];
    }

    private function getPositionIdFromEvaluation(int $headId): ?int
    {
        $head = EvaluatorHead::query()
            ->select(DB::raw("RTRIM(ISNULL(Position, '')) as Position"))
            ->where('HeadID', '=', $headId)
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->first();

        if (!$head || trim((string) $head->Position) === '') {
            return null;
        }

        $position = Position::query()
            ->select('PosID')
            ->whereRaw('LTRIM(RTRIM(Positn)) = ?', [trim((string) $head->Position)])
            ->first();

        return $position ? (int) $position->PosID : null;
    }

    private function getProfileJobDescription(int $positionId)
    {
        $jobDescription = JobDescription::where('position_id', '=', $positionId)
            ->where('type', '=', 1)
            ->orderBy('position_id')
            ->orderBy('order')
            ->get();

        foreach ($jobDescription as $jobDescriptionItem) {
            $jobDescriptionItem->subDescription = JobDescription::where('position_id', '=', $positionId)
                ->where('head', '=', $jobDescriptionItem->id)
                ->where('type', '=', 2)
                ->orderBy('position_id')
                ->orderBy('order')
                ->get();
        }

        return $jobDescription;
    }

    private function getEvaluationJobDescription(int $headId)
    {
        $rows = EvaluatorBody::query()
            ->select([
                'uid',
                'head',
                'code',
                'ordinal',
                DB::raw("RTRIM(ISNULL(attribute, '')) as attribute"),
            ])
            ->where('headuid', '=', $headId)
            ->whereNotIn('code', [2, 3])
            ->orderByRaw('CASE WHEN head = 0 THEN ordinal ELSE (SELECT ordinal FROM tEvaluatorbody parent WHERE parent.uid = tEvaluatorbody.head) END ASC')
            ->orderBy('code', 'desc')
            ->orderBy('ordinal', 'asc')
            ->orderBy('uid', 'asc')
            ->get();

        return $this->buildEvaluationJobDescriptionHierarchy($rows);
    }

    private function getLatestEvaluationJobDescription(string $position)
    {
        if ($position === '') {
            return collect();
        }

        foreach ($this->actingPositionAliases($position) as $positionAlias) {
            $latestEvaluation = EvaluatorHead::query()
                ->select('HeadID')
                ->whereRaw('LTRIM(RTRIM(Position)) = ?', [$positionAlias])
                ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
                ->orderByDesc('HeadID')
                ->first();

            if (!$latestEvaluation) {
                continue;
            }

            $jobDescription = $this->getEvaluationJobDescription(
                (int) $latestEvaluation->HeadID
            );

            if ($jobDescription->isNotEmpty()) {
                return $jobDescription;
            }
        }

        return collect();
    }

    private function buildEvaluationJobDescriptionHierarchy($rows)
    {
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

        return $parents->map(function ($parent, $parentIndex) use ($children) {
            $parentChildren = $children
                ->get((int) $parent->uid, collect())
                ->sortBy([
                    ['ordinal', 'asc'],
                    ['uid', 'asc'],
                ])
                ->values()
                ->map(fn($child, $childIndex) => (object) [
                    'id' => (int) $child->uid,
                    'head' => (int) $parent->uid,
                    'type' => 2,
                    'order' => (int) ($child->ordinal ?: $childIndex + 1),
                    'desc' => trim((string) $child->attribute),
                ]);

            return (object) [
                'id' => (int) $parent->uid,
                'head' => 0,
                'type' => 1,
                'order' => (int) ($parent->ordinal ?: $parentIndex + 1),
                'desc' => trim((string) $parent->attribute),
                'subDescription' => $parentChildren,
            ];
        });
    }

    private function actingPositionAliases(string $position): array
    {
        $position = trim($position);

        if ($position === '') {
            return [];
        }

        $withoutActing = preg_replace('/^acting(?:\s*[-\/]\s*|\s+)/i', '', $position);
        $aliases = [$position];

        if ($withoutActing !== $position) {
            $aliases[] = $withoutActing;
        } else {
            $aliases[] = 'ACTING ' . $position;
        }

        return array_values(array_unique(array_filter($aliases)));
    }
}
