<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeInformation;
use DateTime;

class EmployeeMetricsService
{
    public function __construct(
        private readonly DateDifferenceService $dateDifferenceService,
    ) {
    }

    public function yearsWorked()
    {
        $currentDate = new DateTime();

        $employees = EmployeeInformation::selectRaw("EmpID, CONCAT(RTRIM(Lname), ', ',RTRIM(Fname)) as Name, CAST(dHired as date) as Date_Hired, RTRIM(Division) as Division")
            ->where('EmpID', '<', 4000)
            ->whereDate('dHired', '<', '2025-02-01')
            ->orderBy('Division', 'asc')
            ->orderBy('Wname', 'asc')
            ->get();

        foreach ($employees as $employee) {
            $dateHired = new DateTime($employee->Date_Hired);
            $interval = $this->dateDifferenceService->between(
                $dateHired->format('Y-m-d'),
                $currentDate->format('Y-m-d')
            );

            $employee->Years_Worked = round(
                ((int) $interval->format('%y')) + (((int) $interval->format('%m')) / 12),
                3
            );
        }

        return $employees;
    }
}
