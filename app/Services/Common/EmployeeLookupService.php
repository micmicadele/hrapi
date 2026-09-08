<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Contractuals;
use App\Models\Libraries\ExecutivePositions;
use App\Models\Libraries\LBUsers;
use DateTime;
use Illuminate\Support\Facades\DB;

class EmployeeLookupService
{
    public function getEmployeeApproverDetails(string|int|null $employeeId, int|string $defaultSupervisor = 350): object
    {
        if (blank($employeeId)) {
            return $this->defaultApproverDetails($defaultSupervisor);
        }

        return LBUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $employeeId)
            ->first() ?? $this->defaultApproverDetails($defaultSupervisor);
    }

    public function getOrderedApproverIds(string|int|null $employeeId, int|string $defaultSupervisor = 350): array
    {
        $approvers = $this->getEmployeeApproverDetails($employeeId, $defaultSupervisor);

        $orderedApprovers = array_values(array_filter([
            $approvers->Supervisor,
            $approvers->Manager,
            $approvers->Executive1,
            $approvers->Executive2,
            $approvers->Executive3,
        ], fn($approverId) => filled($approverId) && (int) $approverId > 0));

        if ($orderedApprovers === []) {
            return [(int) $defaultSupervisor];
        }

        return array_values(array_unique($orderedApprovers));
    }

    public function getInitialApproverId(string|int|null $employeeId, int|string $defaultSupervisor = 350): int|string
    {
        return $this->getOrderedApproverIds($employeeId, $defaultSupervisor)[0] ?? $defaultSupervisor;
    }

    public function getNextApproverMap(string|int|null $employeeId, int|string $defaultSupervisor = 350): array
    {
        $orderedApprovers = $this->getOrderedApproverIds($employeeId, $defaultSupervisor);
        $nextApproverMap = [];

        foreach ($orderedApprovers as $index => $approverId) {
            $nextApproverMap[$approverId] = $orderedApprovers[$index + 1] ?? null;
        }

        return $nextApproverMap;
    }

    public function getPrintSignatoryDetails(string|int|null $employeeId): object
    {
        if (blank($employeeId)) {
            return (object) ['EmpName' => '', 'Position' => ''];
        }

        return EmployeeInformation::selectRaw("RTRIM(Wname) as EmpName, RTRIM(Positn) as Position")
            ->where('EmpID', $employeeId)
            ->first() ?? (object) ['EmpName' => '', 'Position' => ''];
    }

    public function getCompanyApprover(
        string $company,
        string|int|null $employeeId = null,
        string $defaultPosition = 'PRESIDENT & COO',
        string $defaultName = 'NUMERIANO B. RODRIN'
    ): array {
        $query = ExecutivePositions::where('company', trim($company));

        if (filled($employeeId) && (int) $employeeId > 0) {
            $query->where('EmpID', $employeeId);
        }

        $approver = $query
            ->orderBy('EmpID', 'asc')
            ->first();

        return [
            'Positn' => $approver?->position ?: $defaultPosition,
            'Wname' => $approver?->name ?: $defaultName,
        ];
    }

    public function getApproverData(string $employeeId): array
    {
        return [
            'Approver' => $this->getNextApproverMap($employeeId),
            'User_Data' => $this->getEmployeeApproverDetails($employeeId),
        ];
    }

    public function getEmployeeDetails(string|int $employeeId): ?EmployeeInformation
    {
        return EmployeeInformation::select(
            'EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',RTRIM(Mname)) as FullName"),
            DB::raw("CONCAT(RTRIM(Fname), ' ',LEFT(Mname,1), '.' ,RTRIM(Lname)) as NameOtherFormat"),
            DB::raw('RTRIM(Positn) as Positn'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Department) as Department'),
            'LevelID',
        )
            ->where('EmpID', $employeeId)
            ->first() ?? new EmployeeInformation([
                'EmpID' => '',
                'Wname' => '',
                'FullName' => '',
                'NameOtherFormat' => '',
                'Positn' => '',
                'Division' => '',
                'Department' => '',
                'LevelID' => 4,
            ]);
    }

    public function getTimekeepingEmployeeDetails(string|int|null $employeeId): ?object
    {
        if (blank($employeeId)) {
            return null;
        }

        $employeeDetails = EmployeeInformation::select(
            'tEmployee.EmpID',
            'tEmployee.Fname',
            'tEmployee.Lname',
            DB::raw("RTRIM(Wname) as Wname"),
            'tEmployee.LevelID',
            DB::raw("RTRIM(Positn) as Positn"),
            'tEmployee.Division',
            'tEmployee.dHired',
            'tEmployee.eRem',
            'tEmployee.separateDate',
            'tEmployee.Sex',
            'tEmployee.TimeID',
            'tEmployee.PayFreq',
            'tEmployee.eStatus',
            'tEmployee.img_src',
            DB::raw('SUM(hr_tbl_leavehist.slbalance) as SL'),
            DB::raw('SUM(hr_tbl_leavehist.vlbalance) as VL'),
            DB::raw("RTRIM(lbBranch.BrCode) as BrCode"),
            DB::raw("RTRIM(lbBranch.Company) as Company"),
        )
            ->leftJoin('hr_tbl_leavehist', 'tEmployee.EmpID', '=', 'hr_tbl_leavehist.empid')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->groupBy(
                'tEmployee.EmpID',
                'tEmployee.Fname',
                'tEmployee.Lname',
                'tEmployee.Wname',
                'tEmployee.LevelID',
                'tEmployee.Division',
                'tEmployee.Positn',
                'tEmployee.dHired',
                'tEmployee.eRem',
                'tEmployee.separateDate',
                'tEmployee.Sex',
                'tEmployee.TimeID',
                'tEmployee.PayFreq',
                'lbBranch.BrCode',
                'lbBranch.Company',
                'tEmployee.eStatus',
                'tEmployee.img_src'
            )
            ->where('tEmployee.EmpID', '=', $employeeId)
            ->first();

        if (empty($employeeDetails)) {
            return null;
        }

        $service = '-';
        $yearDiff = 0;

        if (!empty($employeeDetails->dHired)) {
            $dateHired = new DateTime($employeeDetails->dHired);
            $currentDate = new DateTime(!empty($employeeDetails->separateDate) ? $employeeDetails->separateDate : date('Y-m-d'));

            $interval = app(DateDifferenceService::class)->between($dateHired->format('Y-m-d'), $currentDate->format('Y-m-d'));

            $monthDiff = (int) $interval->format('%m');
            $yearDiff = (int) $interval->format('%y');

            if ($yearDiff === 1) {
                $service = $yearDiff . ' YEAR IN SERVICE';
            } elseif ($yearDiff > 1) {
                $service = $yearDiff . ' YEARS IN SERVICE';
            } elseif ($monthDiff === 1) {
                $service = $monthDiff . ' MONTH IN SERVICE';
            } elseif ($monthDiff > 1) {
                $service = $monthDiff . ' MONTHS IN SERVICE';
            }
        }

        $employeeDetails->YearsInService = $service;
        $employeeDetails->VL = $this->roundLeave($employeeDetails->VL, $yearDiff);
        $employeeDetails->SL = $this->roundLeave($employeeDetails->SL, $yearDiff);

        return $employeeDetails;
    }

    public function getNonRegularPersonnelDetails(string|int|null $employeeId): ?object
    {
        if (blank($employeeId)) {
            return null;
        }

        $employeeDetails = Contractuals::select(
            'tContractual.empid as EmpID',
            'tContractual.firstname as Fname',
            'tContractual.lastname as Lname',
            DB::raw("RTRIM(fullname) as Wname"),
            DB::raw("RTRIM(role) as Positn"),
            'tContractual.division as Division',
            'tContractual.timeschedule as TimeID',
            'tContractual.added_on as dHired',
            DB::raw("RTRIM(lbBranch.BrCode) as BrCode"),
            DB::raw("RTRIM(lbBranch.Company) as Company"),
        )
            ->leftJoin('lbBranch', 'tContractual.division', '=', 'lbBranch.BrLoc')
            ->where('tContractual.empid', '=', $employeeId)
            ->first();

        if (empty($employeeDetails)) {
            return null;
        }

        $service = '-';
        $yearDiff = 0;

        if (!empty($employeeDetails->dHired)) {
            $dateHired = new DateTime($employeeDetails->dHired);
            $currentDate = new DateTime(date('Y-m-d'));

            $interval = app(DateDifferenceService::class)->between($dateHired->format('Y-m-d'), $currentDate->format('Y-m-d'));

            $monthDiff = (int) $interval->format('%m');
            $yearDiff = (int) $interval->format('%y');

            if ($yearDiff === 1) {
                $service = $yearDiff . ' YEAR IN SERVICE';
            } elseif ($yearDiff > 1) {
                $service = $yearDiff . ' YEARS IN SERVICE';
            } elseif ($monthDiff === 1) {
                $service = $monthDiff . ' MONTH IN SERVICE';
            } elseif ($monthDiff > 1) {
                $service = $monthDiff . ' MONTHS IN SERVICE';
            }
        }

        $employeeDetails->YearsInService = $service;
        $employeeDetails->VL = 0;
        $employeeDetails->SL = 0;

        return $employeeDetails;
    }

    private function defaultApproverDetails(int|string $defaultSupervisor): object
    {
        return (object) [
            'Supervisor' => (int) $defaultSupervisor,
            'Manager' => 0,
            'Executive1' => 0,
            'Executive2' => 0,
            'Executive3' => 0,
        ];
    }

    private function roundLeave(mixed $leave, int $yearDiff): float|int
    {
        if ($yearDiff <= 0 || (float) $leave <= 0) {
            return 0;
        }

        return round((float) $leave, 2);
    }
}
