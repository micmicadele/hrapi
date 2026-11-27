<?php

namespace App\Services\Employee;

use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ExitInterview;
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

        return $query->get()->map(function ($item) use ($filters) {

            if (!$filters['activeOnly']) {

                $item->SeparateReason = '';

                //check if active or not
                $is_active = EmployeeInformation::select('eRem')
                    ->where('EmpID', $item->EmpID)
                    ->first();

                if ($is_active->eRem == 'Active') {
                    $item->SeparateReason = 'On Active Employment';
                } else {

                    $exit = ExitInterview::select('check1', 'question1')
                        ->where('Empid', $item->EmpID)
                        ->orderBy('uid', 'desc')
                        ->first();

                    $arr = [
                        1 => 'Career',
                        2 => 'Salary',
                        3 => 'Management',
                        4 => 'Health',
                        5 => 'Family Matters',
                        6 => 'Further Studies',
                        7 => 'Relocation/Migration/Work Abroad',
                        8 => 'Retirement',
                        9 => 'End of Contract',
                        10 => 'Drug Test Positive',
                        11 => 'AWOL',
                        12 => 'Terminated',
                        13 => 'Deceased',
                        14 => 'Others',
                    ];

                    $item->SeparateReason = match (true) {
                        empty($exit) => 'Unspecified',

                        (int) $exit->check1 === 14 || !empty($exit->question1)
                        => 'Others - ' . ($exit->question1 ?? ''),

                        default => $arr[$exit->check1] ?? 'Unspecified',
                    };
                }
            }

            return $item;
        });
    }

    private function selectedColumns(array $filters, int $userLevel): string
    {
        $filters['columns'] = $filters['columns'] ?? [];

        if (!in_array('tEmployee.EmpID', $filters['columns'])) {
            $filters['columns'][] = 'tEmployee.EmpID';
        }

        $columns = implode(',', $filters['columns']);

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
