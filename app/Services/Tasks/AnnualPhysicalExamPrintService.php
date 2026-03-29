<?php

namespace App\Services\Tasks;

use App\Models\Tasks\AnnualPhysicalExam;
use Illuminate\Support\Facades\DB;

class AnnualPhysicalExamPrintService
{
    public function getNoticePrintData(string|int|null $employeeId, string|int|null $year): array
    {
        if (blank($employeeId) || blank($year)) {
            return $this->error('No Data Found, Failed to Print!', 400);
        }

        $details = AnnualPhysicalExam::select(
            DB::raw('RTRIM(tEmployee.wname) as wname'),
            DB::raw('RTRIM(tEmployee.Positn) as positn'),
            'tEmployee.division',
            'tApe.clinical',
            'tApe.clinicalRecommendations',
            'tApe.followUpRecommendations',
            DB::raw('CAST(deadlineMedical as date) as deadlineMedical')
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.EmpID', '=', $employeeId)
            ->where('tApe.year', $year)
            ->where('tEmployee.eRem', '=', 'Active')
            ->first();

        if (empty($details)) {
            return $this->error('No Data Found, Failed to Print!', 400);
        }

        $recommendationSource = $details->followUpRecommendations ?: $details->clinicalRecommendations;

        return [
            'details' => $details,
            'recommendations' => array_values(array_filter(
                explode('|', (string) $recommendationSource),
                fn($item) => trim($item) !== ''
            )),
            'filename' => 'APE_NOTICE_' . $employeeId . '_' . $year . '.pdf',
        ];
    }

    private function error(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
