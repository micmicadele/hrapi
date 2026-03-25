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
}
