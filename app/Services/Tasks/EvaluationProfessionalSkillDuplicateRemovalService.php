<?php

namespace App\Services\Tasks;

use Illuminate\Support\Facades\DB;

class EvaluationProfessionalSkillDuplicateRemovalService
{
    public function deleteDuplicateParents(int $headId): void
    {
        DB::connection('sqlsrv')->statement(
            "
            DECLARE @DuplicateParents TABLE (uid INT PRIMARY KEY);

            INSERT INTO @DuplicateParents (uid)
            SELECT uid
            FROM (
                SELECT
                    uid,
                    ROW_NUMBER() OVER (
                        PARTITION BY headuid, LOWER(LTRIM(RTRIM(attribute)))
                        ORDER BY uid
                    ) AS row_number
                FROM tEvaluatorbody
                WHERE headuid = ?
                  AND code = 1
                  AND NULLIF(LTRIM(RTRIM(attribute)), '') IS NOT NULL
            ) duplicates
            WHERE row_number > 1;

            DELETE child
            FROM tEvaluatorbody child
            INNER JOIN @DuplicateParents duplicate_parent
                ON duplicate_parent.uid = child.head
            WHERE child.headuid = ?
              AND child.code = 0;

            DELETE parent
            FROM tEvaluatorbody parent
            INNER JOIN @DuplicateParents duplicate_parent
                ON duplicate_parent.uid = parent.uid
            WHERE parent.headuid = ?
              AND parent.code = 1;
            ",
            [$headId, $headId, $headId]
        );
    }
}
