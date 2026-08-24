<?php

namespace App\Services\Employee;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Position;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EmployeeInformationReportService
{
    public function __construct(
        private readonly EmployeeInformationService $employeeInformationService,
    ) {}

    public function updateJobClassifications(array $rows): void
    {
        foreach ($rows as $row) {
            $employeeId = $this->rowValue($row, 'empid');

            if ($employeeId === null) {
                continue;
            }

            $employee = EmployeeInformation::find($employeeId);

            if (empty($employee)) {
                continue;
            }

            $jobClassification = $this->rowValue($row, 'job_classification');

            if ($jobClassification !== '' && $jobClassification !== null) {
                Position::where(DB::raw('RTRIM(Positn)'), trim($employee?->Positn))
                    ->update(['job_classification' => $jobClassification]);
            }

            $employee->update([
                'job_classification' => $jobClassification,
            ]);
        }
    }

    public function getRowData(array $rows)
    {
        $data = [];
        foreach ($rows as $row) {
            $data[] = $this->rowValue($row, 'job_classification');
        }

        return $data;
    }

    public function extract(array $filters, int $userLevel): Collection
    {
        if (($filters['includeAge'] ?? false) || ($filters['includeYears'] ?? false)) {
            $this->employeeInformationService->syncAgeAndLengthOfService();
        }

        $query = EmployeeInformation::selectRaw($this->selectedColumns($filters, $userLevel))
            ->leftJoin('ZXBSAmt', 'tEmployee.EmpID', '=', 'ZXBSAmt.EmpID')
            ->where('tEmployee.EmpID', '<', 4000);

        if (!empty($filters['branch'])) {
            $query->where('tEmployee.Division', $filters['branch']);
        }

        if (!empty($filters['company'])) {
            $query->where('tEmployee.PayCo', $filters['company']);
        }

        if (!empty($filters['payfreq'])) {
            $query->where('tEmployee.PayFreq', $filters['payfreq']);
        }

        if (!empty($filters['birthmonth'])) {
            $query->where(DB::raw('MONTH(tEmployee.DOB)'), (int) $filters['birthmonth']);
        }

        if (!empty($filters['gender'])) {
            $query->where('tEmployee.Sex', $filters['gender']);
        }

        if (!empty($filters['level']) && count($filters['level']) > 0) {
            $query->whereIn('tEmployee.LevelID', $filters['level']);
        }

        if ($filters['activeOnly'] ?? false) {
            $query->where('tEmployee.eRem', 'Active');
        } else {
            $query->where('tEmployee.eRem', 'Inactive');
        }

        if (!empty($filters['dateFrom']) && !empty($filters['dateTo'])) {
            $query->whereBetween(DB::raw('CAST(tEmployee.dHired as date)'), [$filters['dateFrom'], $filters['dateTo']]);
        }

        if (!empty($filters['dateFrom']) && empty($filters['dateTo'])) {
            $query->where(DB::raw('CAST(tEmployee.dHired as date)'), '>', $filters['dateFrom']);
        }

        if (empty($filters['dateFrom']) && !empty($filters['dateTo'])) {
            $query->where(DB::raw('CAST(tEmployee.dHired as date)'), '<', $filters['dateTo']);
        }

        if (!empty($filters['sorting'])) {
            foreach ($filters['sorting'] as $sort) {
                $query->orderBy($sort);
            }
        }

        return $query->get();
    }

    private function selectedColumns(array $filters, int $userLevel): string
    {
        $columns = implode(',', $filters['columns'] ?? []);

        if ((int) $userLevel == 4) {
            $userLevel = 3;
        }

        if ($filters['includeSalary'] ?? false) {
            if ($columns !== '') {
                $columns .= ',';
            }

            $columns .= "
        CASE
            WHEN tEmployee.LevelID >= {$userLevel}
            THEN COALESCE(ZXBSAmt.BSAmt,0)
            ELSE 0
        END as Salary
    ";
        }

        if ($filters['includeAge'] ?? false) {
            if ($columns !== '') {
                $columns .= ',';
            }

            $columns .= 'tEmployee.age';
        }

        if ($filters['includeYears'] ?? false) {
            if ($columns !== '') {
                $columns .= ',';
            }

            $columns .= 'tEmployee.taon as LengthOfService';
        }

        return $columns;
    }

    private function rowValue(array|object $row, string $key): mixed
    {
        if (is_array($row)) {
            return $row[$key] ?? null;
        }

        return $row->{$key} ?? null;
    }
}
