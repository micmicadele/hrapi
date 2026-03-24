<?php

namespace App\Services\Tasks;

use App\Models\Employee\EmployeeInformation;

class StaffScheduleApprovalService
{
    public function resolveApproverId(?string $division, bool|int $isHr = false): int
    {
        if ($this->shouldUseHrApprover($division, $isHr)) {
            return 350;
        }

        return $this->findDivisionManagerId($division) ?? 350;
    }

    public function getNextApproverMap(?string $division): array
    {
        $initialApproverId = $this->resolveApproverId($division);

        if ($initialApproverId === 350) {
            return [350 => null];
        }

        return [
            $initialApproverId => 350,
            350 => null,
        ];
    }

    private function findDivisionManagerId(?string $division): ?int
    {
        $location = $this->extractLocation($division);

        if ($location === null) {
            return null;
        }

        return EmployeeInformation::where('LevelID', 2)
            ->where('Division', 'LIKE', '%' . $location . '%')
            ->where('eRem', 'Active')
            ->where('Positn', 'like', '%MANAGER%')
            ->orderBy('EmpID', 'asc')
            ->value('EmpID');
    }

    private function shouldUseHrApprover(?string $division, bool|int $isHr): bool
    {
        return (bool) $isHr || str_contains((string) $division, 'Head Office');
    }

    private function extractLocation(?string $division): ?string
    {
        if (blank($division)) {
            return null;
        }

        return last(explode(' - ', $division));
    }
}
