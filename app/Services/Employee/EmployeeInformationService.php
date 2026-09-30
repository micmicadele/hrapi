<?php

namespace App\Services\Employee;

use App\Models\Employee\EmployeeDependents;
use App\Models\Employee\EmployeeEducation;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\PreviousEmployeeRecord;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\Libraries\LeaveHistory;
use App\Models\Libraries\Position;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollExtraction\ZXBSAmt;
use App\Services\Common\DateDifferenceService;
use App\Services\Common\TransactionHistoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EmployeeInformationService
{
    public const EMPLOYEE_FIELDS = [
        'Lname',
        'Fname',
        'Mname',
        'SSSNo',
        'TIN',
        'PAGNo',
        'NickN',
        'DOB',
        'hunit',
        'hbuilding',
        'hlot',
        'hstreet',
        'hregion',
        'hsubd',
        'hbrgy',
        'hcity',
        'hprovince',
        'punit',
        'pbuilding',
        'plot',
        'pstreet',
        'psubd',
        'pbrgy',
        'pcity',
        'pprovince',
        'pregion',
        'POB',
        'HAddr',
        'HTelno',
        'PAddr',
        'PTelno',
        'corp_email',
        'Email',
        'Sex',
        'Height',
        'Weight',
        'Religion',
        'Citizen',
        'ConPer',
        'ConNum',
        'CStatus',
        'Wname',
        'Division',
        'DivID',
        'Department',
        'DeptID',
        'Positn',
        'eStatus',
        'eRem',
        'dHired',
        'job_classification',
        'PinCde',
        'LevelID',
        'TimeID',
        'BSalary',
        'CoType',
        'PayFreq',
        'PayCo',
        'ECOLA1',
        'GPtodate',
        'TExempt',
        'NoDep',
        'PAGCON',
        'Suffix',
        'SL',
        'VL',
        'eSSSstat',
        'PhilHealthID',
        'atmAcctNum',
        'eReason',
        'Mother',
        'Father',
        'dateMe',
        'CompanyType',
        'Spouse',
        'JOB',
        'permanency',
        'separatedate',
        'separatereason',
        'EMailAddress',
        'pagIBIGMP2acctno',
        'PagIBIGMP2',
        'payslippin',
        'leveltype',
    ];

    public const EDUCATION_FIELDS = [
        'ESchool',
        'EFrom',
        'Eto',
        'ERemarks',
        'HSchool',
        'HFrom',
        'HTo',
        'HRemarks',
        'VSchool',
        'VCourse',
        'VFrom',
        'VTo',
        'VRemarks',
        'CSchool',
        'CCourse',
        'CFrom',
        'CTo',
        'CRemarks',
        'GradSchool1',
        'GradCourse1',
        'GradFrom1',
        'GradTo1',
        'GradRemarks1',
        'GradSchool2',
        'GradCourse2',
        'GradFrom2',
        'GradTo2',
        'GradRemarks2',
        'PRCLicense',
        'Remarks',
    ];

    private const DUPLICATE_IDENTITY_FIELDS = [
        'atmAcctNum',
        'SSSNo',
        'TIN',
        'PAGNo',
        'pagIBIGMP2acctno',
        'PhilHealthID',
    ];

    public function __construct(
        private readonly DateDifferenceService $dateDifferenceService,
        private readonly TransactionHistoryService $transactionHistoryService,
    ) {}

    public function getEmployeeDirectory(): Collection
    {
        return $this->employeeDirectoryQuery()
            ->where('EmpID', '<', 4000)
            ->orderBy('EmpID', 'desc')
            ->get();
    }

    public function getEmployeeDirectoryEntry(string $employeeId): Collection
    {
        return $this->employeeDirectoryQuery()
            ->where('EmpID', $employeeId)
            ->orderBy('EmpID', 'desc')
            ->get();
    }

    public function findDuplicateIdentityRecord(array $attributes, string|int $ignoredEmployeeId): ?EmployeeInformation
    {
        $duplicateValues = collect(self::DUPLICATE_IDENTITY_FIELDS)
            ->mapWithKeys(fn($field) => [$field => $attributes[$field] ?? null])
            ->filter(fn($value) => !empty($value));

        if ($duplicateValues->isEmpty()) {
            return null;
        }

        return EmployeeInformation::select('EmpID', 'Wname')
            ->where('EmpID', '!=', $ignoredEmployeeId)
            ->where(function ($query) use ($duplicateValues) {
                foreach ($duplicateValues as $field => $value) {
                    $query->orWhere(function ($subQuery) use ($field, $value) {
                        $subQuery->where($field, $value)
                            ->whereNotNull($field);
                    });
                }
            })
            ->first();
    }

    public function createEmployee(array $attributes, object $historyData): EmployeeInformation
    {
        return DB::connection('sqlsrv')->transaction(function () use ($attributes, $historyData) {
            $employeeId = $attributes['EmpID'];
            $employeePayload = $this->employeePayload($attributes);

            $employee = EmployeeInformation::updateOrCreate(
                ['EmpID' => $employeeId],
                $employeePayload
            );

            $this->syncJobClassification($employee?->Positn, $attributes['job_classification'] ?? null);

            $this->createPreviousEmployeeRecord(['EmpID' => $employeeId] + $employeePayload);

            EmployeeEducation::updateOrCreate(
                ['EmpId' => $employeeId],
                $this->educationPayload($attributes)
            );

            $this->replaceDependents($employeeId, $attributes['Dependents'] ?? []);

            ZXBSAmt::updateOrCreate(
                ['EmpID' => $employeeId],
                [
                    'EmpID' => $employeeId,
                    'UserID' => $attributes['UserID'] ?? null,
                    'UserDate' => date('Y-m-d h:i'),
                ]
            );

            LeaveHistory::create([
                'empid' => $employeeId,
                'slbalance' => 0,
                'vlbalance' => 0,
                'vlearned' => 0,
                'slused' => 0,
                'vlused' => 0,
                'slearned' => 0,
                'remarks' => 'New Encoded Employee by ~ ' . $attributes['UserID'] . date('YmdHiA'),
                'nyear' => date('Y'),
            ]);

            DB::connection('sqlsrv')
                ->table('tLastNum')
                ->update(['lastempnum' => $employeeId]);

            Notification::create([
                'EmpID' => 0000,
                'transaction_id' => $employeeId,
                'transaction_type' => '14',
                'remarks' => 'Requests for corporate email!',
                'status' => 0,
            ]);

            $this->transactionHistoryService->record($historyData);

            return $employee;
        });
    }

    public function updateEmployee(string $employeeId, array $attributes, object $historyData): ?EmployeeInformation
    {
        return DB::connection('sqlsrv')->transaction(function () use ($employeeId, $attributes, $historyData) {
            $employee = EmployeeInformation::find($employeeId);

            if (empty($employee)) {
                return null;
            }

            if ($employee->TimeID != $attributes['TimeID']) {
                $this->updateTimeIDinTK($employeeId, $attributes['TimeID']);
            }

            $employee->PayrollCutoff = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $employee->PayrollCutoff)));

            $this->createPreviousEmployeeRecord($employee->getAttributes());

            $employee->update($this->employeePayload($attributes));

            $this->syncJobClassification($employee?->Positn, $attributes['job_classification'] ?? null);

            EmployeeEducation::updateOrCreate(
                ['EmpId' => $employeeId],
                $this->educationPayload($attributes)
            );

            $this->replaceDependents($employeeId, $attributes['Dependents'] ?? []);

            $this->transactionHistoryService->record($historyData);

            return $employee->fresh();
        });
    }

    private function updateTimeIDinTK($empid, $TimeID)
    {
        $date_to_use = null;

        $lastFinalizedDate = TempDTRFinal::where('empid', $empid)
            ->orderBy('trdate', 'desc')
            ->first();

        if (!empty($date_to_use)) {
            $date_to_use = $lastFinalizedDate?->trdate;
        }

        // Only update records after the latest posted date.

        $finalQuery = DTRFinal::where('empid', $empid);

        if (!empty((clone $finalQuery)->exists())) {
            $lastPostedDate = (clone $finalQuery)
                ->max('trdate');

            $date_to_use = $lastPostedDate;
        }

        if ($date_to_use) {
            TDTRBranch::where('empid', $empid)
                ->where('trdate', '>', $date_to_use)
                ->update([
                    'timeid' => $TimeID
                ]);
        }
    }

    public function getEmployeeProfile(string $employeeId, string $hrId): ?object
    {
        $primaryData = EmployeeInformation::select(
            'tEmployee.*',
            'tEducation.*',
            DB::raw("CAST(ZXBSAmt.BSAmt as numeric(10,2)) as BSAmt"),
        )
            ->leftJoin('tEducation', 'tEducation.EmpId', '=', 'tEmployee.EmpID')
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', $employeeId)
            ->first();

        if (empty($primaryData)) {
            return null;
        }

        $temporaryBranch = TemporaryBranchAssignment::select('Division')
            ->where('status', 0)
            ->where('EmpID', $employeeId)
            ->orderBy('id', 'desc')
            ->first();

        $hrDetails = EmployeeInformation::select('LevelID')
            ->where('EmpID', $hrId)
            ->first();

        if (((int) $hrDetails?->LevelID) > $primaryData->LevelID) {
            $primaryData->BSAmt = 0;
        }

        $primaryData->Dependents = EmployeeDependents::select('uid as no', 'DepName', 'DepRelation', 'DepDOB', 'remarks')
            ->where('EmpId', $employeeId)
            ->orderBy('uid', 'asc')
            ->get();

        $serviceDate = $this->dateDifferenceService->between(
            $primaryData->dHired,
            $primaryData->separatedate ?: date('Y-m-d')
        );
        $birthDate = $this->dateDifferenceService->between($primaryData->DOB, date('Y-m-d'));

        $primaryData->YearsInService = $this->dateDifferenceService->formatYearsAndMonths($serviceDate);
        $primaryData->CurrentAge = $this->dateDifferenceService->formatAge($birthDate);
        $primaryData->soloParentStatus = $primaryData->soloParentStatus == 1;
        $primaryData->TempBranch = $temporaryBranch?->Division ?? 'Not Assigned';

        return $primaryData;
    }

    public function getLatestEmployeeId(): int
    {
        $lastEmployeeNumber = DB::connection('sqlsrv')
            ->table('tLastNum')
            ->max(DB::raw('CAST(lastempnum as int)'));

        return $lastEmployeeNumber + 1;
    }

    public function getContributionStatus(string $employeeId): ?EmployeeInformation
    {
        return EmployeeInformation::select('EmpID', DB::raw('RTRIM(sect) as sect'), DB::raw('RTRIM(eSSSstat) as eSSSstat'))
            ->where('EmpID', $employeeId)
            ->first();
    }

    public function updateContributionStatus(string $employeeId, array $attributes, object $historyData): bool
    {
        $employee = $this->getContributionStatus($employeeId);

        if (empty($employee)) {
            return false;
        }

        DB::connection('sqlsrv')->transaction(function () use ($employeeId, $attributes, $historyData) {
            EmployeeInformation::where('EmpID', $employeeId)->update([
                'eSSSstat' => $attributes['eSSSstat'] ?? null,
                'sect' => $attributes['sect'] ?? null,
            ]);

            $this->transactionHistoryService->record($historyData);
        });

        return true;
    }

    public function setCorporateEmail(string $employeeId, string $email, object $historyData): bool
    {
        $employee = EmployeeInformation::find($employeeId);

        if (empty($employee)) {
            return false;
        }

        DB::connection('sqlsrv')->transaction(function () use ($employeeId, $email, $employee, $historyData) {
            $employee->update(['corp_email' => $email]);

            Notification::where('transaction_type', 14)
                ->where('transaction_id', $employeeId)
                ->update(['status' => 1]);

            $this->transactionHistoryService->record($historyData);
        });

        return true;
    }

    public function syncAgeAndLengthOfService(): void
    {
        $employees = EmployeeInformation::selectRaw('EmpID, CAST(dHired as date) as dHired, CAST(DOB as date) as dBirth')
            ->orderBy('wname', 'asc')
            ->get();

        $today = date('Y-m-d');

        foreach ($employees as $employee) {
            if (!$employee?->dHired || !$employee?->dBirth) {
                continue;
            }

            $hireDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $employee->dHired)));
            $birthDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $employee->dBirth)));

            $age = $this->dateDifferenceService->between($birthDate, $today);
            $length = $this->dateDifferenceService->between($hireDate, $today);

            EmployeeInformation::where('EmpID', $employee->EmpID)
                ->update([
                    'age' => $age->y,
                    'taon' => $length->y . ' year(s) and ' . $length->m . ' month(s)',
                ]);
        }
    }

    private function employeeDirectoryQuery(): Builder
    {
        return EmployeeInformation::select(
            'EmpID',
            DB::raw('RTRIM(tEmployee.wname) as name'),
            DB::raw('RTRIM(tEmployee.Positn) as position'),
            DB::raw('RTRIM(tEmployee.Division) as division'),
            'dHired',
            DB::raw('RTRIM(tEmployee.eRem) as status')
        );
    }

    private function employeePayload(array $attributes): array
    {
        $payload = collect($attributes)
            ->only(self::EMPLOYEE_FIELDS)
            ->toArray();

        $payload['soloParentStatus'] = ($attributes['soloParentStatus'] ?? false) === true ? 1 : 0;

        return $payload;
    }

    private function educationPayload(array $attributes): array
    {
        return collect($attributes)
            ->only(self::EDUCATION_FIELDS)
            ->toArray();
    }

    private function createPreviousEmployeeRecord(array $attributes): void
    {
        $payload = collect($attributes)
            ->only((new PreviousEmployeeRecord())->getFillable())
            ->toArray();

        if (empty($payload)) {
            return;
        }

        $payload['dateUpdated'] = now()->toDateString();

        PreviousEmployeeRecord::query()->insert($payload);
    }

    private function replaceDependents(string|int $employeeId, mixed $dependents): void
    {
        EmployeeDependents::where('EmpId', $employeeId)->delete();

        if (!is_iterable($dependents)) {
            return;
        }

        foreach ($dependents as $dependent) {
            if (!is_array($dependent) && !is_object($dependent)) {
                continue;
            }

            EmployeeDependents::create([
                'EmpId' => $employeeId,
                'DepName' => $this->dependentValue($dependent, 'DepName'),
                'DepRelation' => $this->dependentValue($dependent, 'DepRelation'),
                'DepDOB' => $this->dependentValue($dependent, 'DepDOB'),
                'remarks' => $this->dependentValue($dependent, 'remarks'),
            ]);
        }
    }

    private function dependentValue(array|object $dependent, string $field): mixed
    {
        if (is_array($dependent)) {
            return $dependent[$field] ?? null;
        }

        return $dependent->{$field} ?? null;
    }

    private function syncJobClassification(?string $positionName, ?string $jobClassification): void
    {
        if ($jobClassification === '' || $jobClassification === null || $positionName === null) {
            return;
        }

        Position::where(DB::raw('RTRIM(Positn)'), trim($positionName))
            ->update(['job_classification' => $jobClassification]);
    }
}
