<?php

namespace App\Services\Tasks;

use App\Models\Employee\EvaluatorHead;
use Carbon\Carbon;

class EvaluationPostingService
{
    public function postDueEvaluations(?int $year = null, mixed $today = null): array
    {
        $postDate = Carbon::parse($today ?? now())->toDateString();

        $query = EvaluatorHead::query()
            ->whereRaw('ISNULL(Final, 0) = 0')
            ->whereRaw('ISNULL(Posted, 0) = 0')
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->whereRaw('CAST(PostDate AS date) <= ?', [$postDate]);

        if (!empty($year)) {
            $query->whereYear('PostDate', $year);
        }

        $headIds = (clone $query)->pluck('HeadID')->values();
        $updated = $query->update([
            'Posted' => 1,
            'lastupdate' => now(),
        ]);

        return [
            'updated' => $updated,
            'head_ids' => $headIds,
        ];
    }
}
