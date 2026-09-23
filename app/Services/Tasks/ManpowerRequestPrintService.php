<?php

namespace App\Services\Tasks;

use App\Models\Libraries\ExecutivePositions;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\ManpowerRequest;
use Illuminate\Support\Facades\DB;

class ManpowerRequestPrintService
{
    private const DEFAULT_NOTED_BY = 'MOJICA, EVAN ROJALES';

    public function getPrintData(string|int|null $id): array
    {
        if (blank($id)) {
            return $this->error('MRF was not found', 400);
        }

        $mrfId = str_pad((int) $id, 8, '0', STR_PAD_LEFT);

        $manpower = ManpowerRequest::select('tmrf.*', 'lbBranch.BrAddress', DB::raw("RTRIM(lbBranch.Company) as Company"))
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tmrf.branch')
            ->where('rsno', '=', $mrfId)
            ->first();

        if (empty($manpower)) {
            return $this->error('MRF was not found', 400);
        }

        return [
            'head' => $manpower,
            'signatories' => (object) [
                'requested_by' => $this->resolveEmployeeDetails($manpower->requestby, $manpower->Company, 'requested'),
                'check_by' => $this->resolveEmployeeDetails($manpower->chkby, $manpower->Company),
                'check_by_1' => $this->resolveEmployeeDetails($manpower->chkby1, $manpower->Company),
                'recommending' => $this->resolveEmployeeDetails($manpower->recapp, $manpower->Company),
                'approveby' => $this->resolveEmployeeDetails($manpower->approveby, $manpower->Company),
                'noted_by' => $this->resolveEmployeeDetails(self::DEFAULT_NOTED_BY),
            ],
            'filename' => 'MRF#_.' . $mrfId . '.pdf',
        ];
    }

    private function resolveEmployeeDetails(?string $employeeName, string $company = '', string $type = ''): array
    {
        if (blank($employeeName)) {
            return $this->emptySignatory();
        }

        $oldExecs = (array) [
            'CABANGON, D. EDGARD A.',
            'CABANGON, D. EDWARD A.'
        ];

        if (in_array($employeeName, $oldExecs)) {
            return [
                'Wname' => trim((string) $employeeName),
                'Positn' => $employeeName == 'CABANGON, D. EDGARD A.' ? 'Chairman and CEO, Eternal Group and Ventures' : 'Chairman and CEO, KIA',
            ];
        }

        $employee = tEmployee::select(
            'EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ', LEFT(Mname,1), '.') as Wname"),
            DB::raw('RTRIM(Positn) as Positn'),
            'LevelID',
            'Division',
        )
            ->where('wname', 'LIKE', '%' . $employeeName . '%')
            ->orderBy('EmpID', 'desc')
            ->first();

        if (empty($employee)) {
            return $this->emptySignatory();
        }

        if ((int) $employee->LevelID >= 3 && $type === 'requested' && trim((string) $employee->Division) !== 'Eternal Gardens - Head Office') {
            $manager = tEmployee::select(
                'EmpID',
                DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
                DB::raw('RTRIM(Positn) as Positn'),
                'LevelID',
                'Division',
            )
                ->where('eRem', '=', 'Active')
                ->where('Division', '=', trim((string) $employee->Division))
                ->where('LevelID', '<=', 2)
                ->orderBy('Positn', 'asc')
                ->first();

            return $this->formatSignatory($manager ?: $employee, $company);
        }

        return $this->formatSignatory($employee, $company);
    }

    private function formatSignatory(object $employee, string $company = ''): array
    {
        $position = trim((string) $employee->Positn);

        if ((int) $employee->LevelID === 1 && filled($company)) {
            $executivePosition = ExecutivePositions::select('position')
                ->where('company', '=', trim($company))
                ->where('EmpID', '=', $employee->EmpID)
                ->first();

            $position = trim((string) ($executivePosition?->position ?: $position));
        }

        return [
            'Wname' => trim((string) $employee->Wname),
            'Positn' => $position,
        ];
    }

    private function emptySignatory(): array
    {
        return ['Wname' => '', 'Positn' => ''];
    }

    private function error(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
