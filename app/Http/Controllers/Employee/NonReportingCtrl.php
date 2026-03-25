<?php

namespace App\Http\Controllers\Employee;

use App\Services\Employee\NonReportingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NonReportingCtrl extends Controller
{
    public function getNonReporting(Request $request)
    {
        set_time_limit(0);

        return response()->json(
            app(NonReportingService::class)->buildDashboard($request->UserID)
        );
    }
}
