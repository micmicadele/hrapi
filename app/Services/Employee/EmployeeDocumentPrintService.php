<?php

namespace App\Services\Employee;

use App\Models\Employee\CertificateOfEmployment;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmploymentRecords;
use App\Models\Employee\RecognitionsAndAwards;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\ZXBSAmt;
use App\Models\Tasks\TrainingAndEvalBody;
use App\Models\Tasks\TrainingBond;
use App\Services\Common\EmployeeLookupService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeDocumentPrintService
{
    public function getCoePrintData(string|int $id, string|int $viewerId): array
    {
        $coe = CertificateOfEmployment::find($id);

        if (empty($coe)) {
            return $this->error('Certificate of Employment not found', 404);
        }

        $employee = tEmployee::selectRaw('tEmployee.sex,tEmployee.LevelID, tEmployee.separatedate,tEmployee.positn,tEmployee.fname,tEmployee.lname,tEmployee.mname,tEmployee.suffix,tEmployee.dhired,tEmployee.payFreq,tEmployee.CStatus,tEmployee.division as busname')
            ->where('tEmployee.EmpID', $coe->empId)
            ->first();

        if (empty($employee)) {
            return $this->error('Employee not found', 404);
        }

        $staffInfo = tEmployee::select('LevelID')
            ->where('Empid', '=', $viewerId)
            ->first();

        if (empty($staffInfo)) {
            return $this->error('Requesting employee not found', 404);
        }

        $salary = ZXBSAmt::where('EmpID', $coe->empId)->first();
        $hrmd = app(EmployeeLookupService::class)->getEmployeeDetails($coe->empId == 350 ? 5 : 350);
        $canSeeSalary = $this->canViewEmployeeSalary($staffInfo->LevelID, $employee->LevelID);

        $employee->salary = $canSeeSalary ? ($salary?->BSAmt ?: 0) : 0;
        $employee->prefixName = $this->resolvePrefixName($employee->CStatus, $employee->sex);
        $employee->hrmd_pos = $hrmd?->Positn ?: '';
        $employee->hrmd = ($coe->empId == 350 ? 'MR. ' : 'MS. ') . $hrmd?->FullName;

        return [
            'coe' => $coe,
            'employee' => $employee,
            'currentDate' => Carbon::now(),
            'filename' => 'CERTIFICATE_OF_EMPLOYMENT_ID_' . $coe->empId . '_' . $id . '.pdf',
        ];
    }

    public function getTrainingCertificatePrintData(string|int $eventId, string|int $employeeId): array
    {
        $eventInfo = TrainingAndEvalBody::select(
            'table_training_and_eval_head.*',
            'table_training_and_eval_body.status',
            DB::raw("CONCAT(RTRIM(tEmployee.Fname),' ',LEFT(tEmployee.Mname,1), '. ' ,RTRIM(tEmployee.Lname)) as Wname")
        )
            ->leftJoin('table_training_and_eval_head', 'table_training_and_eval_head.event_id', '=', 'table_training_and_eval_body.event_id')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_training_and_eval_body.empid')
            ->where('table_training_and_eval_body.empid', $employeeId)
            ->where('table_training_and_eval_head.event_id', $eventId)
            ->orderBy('event_date_time', 'desc')
            ->first();

        if (empty($eventInfo)) {
            return $this->error('No data found!', 400);
        }

        return [
            'head' => $eventInfo,
            'filename' => 'Certificate_for_training#_' . $eventId . '_EmpID#_' . $employeeId . '.pdf',
        ];
    }

    public function getEmploymentRecordPrintData(string|int $employeeId, string|int $UserID): array
    {
        $employee = EmployeeInformation::selectRaw(
            '
            tEmployee.EmpID,
            RTRIM(tEmployee.Wname) as FullName,
            RTRIM(lbBranch.Company) as CoName,
            RTRIM(lbBranch.Add1) as Address,
            RTRIM(tEmployee.Division) as Division,
            RTRIM(tEmployee.Department) as Department,
            RTRIM(tEmployee.Positn) as Position,
            tEmployee.HAddr,
            tEmployee.PAddr,
            tEmployee.HTelno as TelNum,
            tEmployee.Email as EmailAddress,
            tEmployee.DOB,
            tEmployee.POB,
            tEmployee.Sex,
            tEmployee.CStatus,
            tEmployee.eStatus,
            tEmployee.LevelID,
            tEmployee.dHired,
            DATEDIFF(YEAR,tEmployee.DOB,getdate()) as Age,
            tEmployee.SSSNo,
            tEmployee.TIN,
            tEmployee.PAGNo,
            tEmployee.PhilHealthID,
            tEmployee.permanency,
            tEmployee.separatedate,
            tEmployee.img_src
            '
        )
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $employeeId)
            ->first();

        if (empty($employee)) {
            return $this->error('No Employee data was found!', 400);
        }

        $education = EmployeeEducation::find($employeeId);
        $this->appendHighestEducation($employee, $education);

        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $UserID)
            ->first();

        return [
            'head' => $employee,
            'user' => $user,
            'records' => [
                'promotion' => EmploymentRecords::where('EmpId', '=', $employeeId)
                    ->where('edited', '=', '0')
                    ->orderBy('dFrom', 'desc')
                    ->get(),
                'seminars' => TrainingBond::select('SemDateFrom', 'SemDateTo', 'SemTitle', 'Speaker')
                    ->where('EmpID', '=', $employeeId)
                    ->orderBy('SemDateFrom', 'desc')
                    ->get(),
                'recognition' => RecognitionsAndAwards::where('EmpID', '=', $employeeId)
                    ->orderBy('Date', 'desc')
                    ->get(),
            ],
            'filename' => 'Personnel_Record_Emp#_' . $employeeId . '.pdf',
        ];
    }

    public function getTrainingBondPrintData(string|int $uid, string $documentType): array
    {
        $details = TrainingBond::select(
            DB::raw("CONCAT(RTRIM(Fname), ' ',LEFT(Mname,1), '. ',RTRIM(Lname)) as WholeName"),
            DB::raw('RTRIM(CAST(tEmployee.HAddr as varchar(max))) as HomeAddress'),
            DB::raw('RTRIM(tEmployee.Positn) as Position'),
            DB::raw('RTRIM(tEmployee.Division) as Division'),
            'tSemAttend.*',
            DB::raw('convert(varchar, CAST(tSemAttend.StartBond as date), 23) as BondStart'),
            DB::raw('convert(varchar, CAST(tSemAttend.EndBond as date), 23) as BondEnd'),
            DB::raw('RTRIM(lbBranch.Company) as Company'),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSemAttend.EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tSemAttend.uid', $uid)
            ->first();

        if (empty($details)) {
            return $this->error('Training bond does not exist, please double check and try again!', 400);
        }

        $details->signatory = app(EmployeeLookupService::class)->getCompanyApprover($details->Company);

        return [
            'details' => $details,
            'filename' => 'TRAINING_BOND_' . strtoupper($documentType) . '_' . $details->EmpID . '.pdf',
        ];
    }

    private function appendHighestEducation(object $employee, ?EmployeeEducation $schools): void
    {
        if (empty($schools)) {
            return;
        }

        $educationLevels = [
            ['school' => 'GradSchool2', 'course' => 'GradCourse2', 'yearGrad' => 'GradTo2'],
            ['school' => 'GradSchool1', 'course' => 'GradCourse1', 'yearGrad' => 'GradTo1'],
            ['school' => 'CSchool', 'course' => 'CCourse', 'yearGrad' => 'CTo'],
            ['school' => 'VSchool', 'course' => 'VCourse', 'yearGrad' => 'VTo'],
            ['school' => 'HSchool', 'course' => null, 'yearGrad' => 'HTo'],
            ['school' => 'ESchool', 'course' => null, 'yearGrad' => 'ETo'],
        ];

        foreach ($educationLevels as $level) {
            $columnName = $level['school'];

            if (is_null($schools->$columnName) || trim($schools->$columnName) === '') {
                continue;
            }

            $employee->School = trim($schools->$columnName);
            $employee->Course = $level['course'] ? $schools->{$level['course']} : '-';
            $employee->YearGrad = $schools->{$level['yearGrad']};

            return;
        }
    }

    private function canViewEmployeeSalary(mixed $viewerLevelId, mixed $employeeLevelId): bool
    {
        if ($viewerLevelId == 1) {
            return $employeeLevelId >= 1 && $employeeLevelId <= 4;
        }

        if ($viewerLevelId == 2) {
            return $employeeLevelId >= 2 && $employeeLevelId <= 4;
        }

        if ($viewerLevelId == 3 || (int) $viewerLevelId == 4) {
            return $employeeLevelId >= 3 && $employeeLevelId <= 4;
        }

        return false;
    }

    private function resolvePrefixName(mixed $civilStatus, mixed $sex): string
    {
        if (trim((string) $civilStatus) === 'Married' && trim((string) $sex) === 'Female') {
            return 'Mrs.';
        }

        if (trim((string) $sex) === 'Male') {
            return 'Mr.';
        }

        return 'Ms.';
    }

    private function error(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
