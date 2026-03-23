<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LBUsers;
use Illuminate\Support\Facades\DB;

class EmployeeLookupService
{
    public function getApproverData(string $employeeId): array
    {
        $approvers = LBUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $employeeId)
            ->first();

        $data = [
            $approvers?->Supervisor => $approvers?->Supervisor,
            $approvers->Supervisor => $approvers?->Manager,
            $approvers?->Manager => $approvers?->Executive1,
            $approvers?->Executive1 => $approvers?->Executive2,
            $approvers?->Executive3 => 0,
        ];

        foreach ($data as $key => $value) {
            if ($value === 0 && isset($data[$key])) {
                $data[$key] = $data[$data[$key]];
            }
        }

        return ['Approver' => $data, 'User_Data' => $approvers];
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
            ->first();
    }
}
