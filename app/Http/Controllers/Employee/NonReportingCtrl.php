<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\TDTRBranch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NonReportingCtrl extends Controller
{
    //
    public function getNonReporting(Request $request)
    {
        //sample if visor then fetch non reporting staff
        $UserID = $request->UserID;

        $parameters = Carbon::now()->subDays(3);

        $data = DB::table('tDtrBranch as t')
            ->select(
                'e.EmpID',
                DB::raw('RTRIM(e.Wname) as fullname'),
                DB::raw('MAX(t.in1) as last_log'),
                DB::raw('MAX(t.trdate) as last_row'),
                DB::raw('DATEDIFF(DAY, COALESCE(MAX(t.in1), MAX(t.trdate)), GETDATE()) as days_absent')
            )
            ->leftJoin('tEmployee as e', 'e.EmpID', '=', 't.empid')
            ->where('e.eRem', 'Active')
            ->where('e.EmpID', '<', 4000)
            ->groupBy('e.EmpID', 'e.Wname')
            ->havingRaw('COALESCE(MAX(t.in1), MAX(t.trdate)) <= ?', [$parameters])
            ->orderByDesc('days_absent')
            ->get();

        //check employee if with filed leave or suspension or kung ano pa
        //check ko muna
        $this->checkIfWithLeave($data);
        $this->checkIfWithSuspension($data);
        $this->checkIfWithWorkSus($data);
        $this->checkRestDays($data);

        return response()->json($data);
    }

    private function checkIfWithLeave(&$nonReporting)
    {
        //get data for
        foreach ($nonReporting as &$ee) {
        }

        return $nonReporting;
    }

    private function checkIfWithSuspension(&$nonReporting)
    {
        foreach ($nonReporting as &$ee) {
        }

        return $nonReporting;
    }

    private function checkIfWithWorkSus(&$nonReporting)
    {
        foreach ($nonReporting as &$ee) {
        }

        return $nonReporting;
    }

    private function checkRestDays(&$nonReporting)
    {
        //crd and rd
        foreach ($nonReporting as &$ee) {
        }

        return $nonReporting;
    }
}
