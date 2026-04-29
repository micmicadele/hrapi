<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DailyLogsRecordCtrl extends Controller
{
    public function printDTR(Request $request)
    {
        $EmpID = $request->EmpID;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserID = $request->UserID;

        $history_data = (object) [
            'program_name' => 'PeopleHub DTR PER EMP',
            'action_type' => 'Extract DTR of Employee #' . $EmpID,
            'UserID' => $UserID,
            'employee' => $EmpID,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $date_periods = (object) ['start_period' => $start_period, 'end_period' => $end_period];

        $head = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($EmpID);

        if (empty($head)) {
            return response()->json(['message' => 'Employee does not exist, please try again!'], 400);
        }

        $head->start_period = $date_periods->start_period;
        $head->end_period = $date_periods->end_period;

        $data = $this->processDTR($EmpID, $date_periods);
        if ($data instanceof Response) {
            return $data;
        }

        $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_emp', ['head' => $head, 'data' => $data])->setPaper('legal', 'portrait');
        return $pdf->stream('daily-time-record-per-emp-.' . $EmpID . ".pdf"); // ->download
    }

    public function printBranchDTR(Request $request)
    {
        $main_array = (array) [];

        $division = $request->division;
        $pay_freq = $request->pay_freq;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserID = $request->UserID;

        $employees = EmployeeInformation::select('EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.Division', '=', trim($division))
            ->where('tEmployee.PayFreq', '=', trim($pay_freq))
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tEmployee.EmpID', 'asc')
            ->get();

        if (count($employees) == 0) {
            return response()->json(['message' => 'No Employees found on the selected branch!'], 400);
        }

        foreach ($employees as $emp) {
            $history_data = (object) [
                'program_name' => 'PeopleHub DTR PER EMP',
                'action_type' => 'Extract DTR of Branch -' . $division,
                'UserID' => $UserID,
                'employee' => $emp->EmpID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            $date_periods = (object) ['start_period' => $start_period, 'end_period' => $end_period];

            $head = app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($emp->EmpID);

            $head->start_period = $date_periods->start_period;
            $head->end_period = $date_periods->end_period;

            $data = $this->processDTR($emp->EmpID, $date_periods);
            if ($data instanceof Response) {
                return $data;
            }

            array_push($main_array, ['head' => $head, 'data' => $data]);
        }

        $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_branch', ['main' => $main_array])->setPaper('legal', 'portrait');
        return $pdf->stream('daily-time-record-per-branch-.' . $division . ".pdf"); // ->download
    }

    public function processDTR(string $employee_id, $date_periods)
    {
        return app(ComputationCtrl::class)->processDTR($employee_id, $date_periods);
    }

    public function getFinalizedDTR(string $employee_id, object $date_periods)
    {
        return app(ComputationCtrl::class)->getFinalizedDTR($employee_id, $date_periods);
    }
}
