<?php

namespace App\Http\Controllers\Dashboard;

use App\Services\Dashboard\DashboardService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AnalyticsCtrl extends Controller
{
    public function fetchEEInformation(Request $request)
    {
        return response()->json(app(DashboardService::class)->getEEInfoDashboard($request->EmpID));
    }

    public function myPerformanceComparison(Request $request)
    {
        if ($request->hasAny(['empid', 'EmpID', 'employee_id', 'EmployeeID'])) {
            return response()->json([
                'message' => 'Employee selection is not allowed for this dashboard chart.',
            ], 422);
        }

        $employeeId = $this->authenticatedEmployeeId($request);

        if (blank($employeeId)) {
            return response()->json([
                'message' => 'Unable to determine logged-in employee.',
            ], 401);
        }

        return response()->json(
            app(DashboardService::class)->getMyPerformanceComparison($employeeId)
        );
    }

    public function fetchHRAnalytics($year)
    {
        return response()->json(app(DashboardService::class)->getHrAnalytics($year));
    }


    public function fetchRetentionRate($year)
    {
        return response()->json(app(DashboardService::class)->getRetentionRate($year));
    }

    public function tallyOfDTRFinalPerBranch($year, $month = null)
    {
        return response()->json(app(DashboardService::class)->getDtrFinalBranchTally($year, $month));
    }

    public function getScheduledLeave($year) {}

    private function authenticatedEmployeeId(Request $request): ?string
    {
        $user = $request->user();

        if ($user?->EmpID) {
            return (string) $user->EmpID;
        }

        if ($user?->empid) {
            return (string) $user->empid;
        }

        return $request->header('X-Employee-ID');
    }
}
