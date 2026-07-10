<?php

namespace App\Services\Tasks;

use App\Models\Employee\EmployeeInformation;
use App\Models\Others\HRApprovers;

class StaffScheduleApprovalService
{
    public function resolveApproverId(?string $division, bool|int $isHr = false): int
    {
        if ($this->shouldUseHrApprover($division, $isHr)) {
            return 350;
        }

        return $this->findDivisionManagerId($division) ?? 350;
    }

    public function getNextApproverMap(?string $division, ?string $payfreq = null, bool|int $isHr = false): array
    {
        $initialApproverId = $this->resolveApproverId($division, $isHr);
        $hrApproverId = $this->resolveHrApproverId($division, $payfreq) ?? 350;

        if ($initialApproverId === 350) {
            return [350 => null];
        }

        if ($initialApproverId === $hrApproverId) {
            return [
                $initialApproverId => 350,
                350 => null,
            ];
        }

        if ($hrApproverId === 350) {
            return [
                $initialApproverId => 350,
                350 => null,
            ];
        }

        return [
            $initialApproverId => $hrApproverId,
            $hrApproverId => 350,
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

    private function resolveHrApproverId(?string $division, ?string $payfreq): ?int
    {
        $query = HRApprovers::select('Empid');

        if ($division == 'Eternal Gardens - Head Office') {
            $query->where('division', '=', $division);
        } else {
            $query->where('payfreq', '=', $payfreq);
        }

        $approverId = $query->orderBy('Empid', 'asc')->value('Empid');

        return filled($approverId) ? (int) $approverId : null;
    }
}
