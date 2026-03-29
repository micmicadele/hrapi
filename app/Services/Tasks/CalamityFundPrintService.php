<?php

namespace App\Services\Tasks;

use App\Models\Tasks\CalamityFund;
use App\Services\Common\EmployeeLookupService;
use Illuminate\Support\Facades\DB;

class CalamityFundPrintService
{
    public function getExtractedReportData(string|int|null $type, string|int|null $year, string|int|null $userId): array
    {
        if (blank($type) || blank($year) || blank($userId)) {
            return $this->error('No Data found...', 400);
        }

        $statusFilter = (int) $type === 4 ? [0, 1, 2, 3] : [(int) $type];

        $head = CalamityFund::select('status')
            ->whereIn('status', $statusFilter)
            ->whereYear('effectivityDate', $year)
            ->distinct('status')
            ->get();

        if ($head->count() === 0) {
            return $this->error('No Data found...', 400);
        }

        $requestedDetails = app(EmployeeLookupService::class)->getEmployeeDetails($userId);

        foreach ($head as $row) {
            $row->year = $year;
            $row->prepared = $requestedDetails?->Wname ?: '';
            $row->preparedpos = trim((string) ($requestedDetails?->Positn ?: ''));

            $row->body = CalamityFund::select(DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), 'tCfd.*')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tCfd.empId')
                ->where('status', $row->status)
                ->whereYear('effectivityDate', $year)
                ->orderBy('Wname')
                ->get();
        }

        return [
            'data' => $head,
            'filename' => 'CALAMITY_FUND_REPORT_' . $year . '.pdf',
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
