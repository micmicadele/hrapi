<?php

namespace App\Services\Employee;

use App\Models\Employee\EmployeeInformation;
use App\Services\Common\AttendanceCalendarService;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\NonReportingEmployees;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\OBApplications;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NonReportingService
{
    public function extractNonReporting(?string $userId = null, ?Carbon $asOf = null): Collection
    {
        $asOf = ($asOf ?? Carbon::now())->copy();

        return $this->getCandidates($asOf)
            ->map(fn($employee) => $this->appendAbsenceStatus($employee, $asOf))
            ->filter(fn($employee) => $employee->is_non_reporting)
            ->values();
    }

    public function buildDashboard(): Collection
    {
        return $this->getProfiled();
    }

    private function getProfiled()
    {
        return NonReportingEmployees::select('tEmployee.EmpID', 'tEmployee.Wname', 'tbl_non_reporting_employees.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_non_reporting_employees.empid')
            ->orderBy('uid', 'desc')
            ->get();
    }

    public function getDetails(?string $id = null)
    {
        $data = $this->fetchInfo($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found'], 400);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'This entry has already been disapproved.'], 422);
        }

        if ($data->status == 1) {
            return response()->json(['message' => 'This entry has already been approved.'], 422);
        }

        $data->last_log = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->last_log)));
        $data->periodFrom = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->periodFrom)));
        $data->periodTo = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->periodTo)));

        return response()->json($data);
    }

    private function fetchInfo($id = null)
    {
        return NonReportingEmployees::find($id);
    }

    private function getApprovers(?string $empid = null)
    {
        return app(EmployeeLookupService::class)->getEmployeeApproverDetails($empid);
    }

    public function saveNonReportingEmployees(Request $data)
    {
        $supervisor = $this->getApprovers($data->empid);

        $data['forwarded_to'] = $supervisor->Supervisor;

        $non_reporting = NonReportingEmployees::updateOrCreate(['uid' => $data->uid], $data->except('uid'));

        Notification::create([
            'EmpID' => $supervisor->Supervisor,
            'transaction_id' => $non_reporting->uid,
            'transaction_type' => '18',
            'remarks' => 'Non Reporting Employee for Approval!',
            'status' => 0,
        ]);
    }

    public function cancelMemo($uid)
    {
        NonReportingEmployees::where('uid', '=', $uid)
            ->update(['status' => 3]);
    }

    public function fetchDetails(string $id)
    {
        return NonReportingEmployees::select(
            "tbl_non_reporting_employees.*",
            'lbBranch.BrLoc',
            'lbBranch.Company',
            'tEmployee.Division',
            'tEmployee.Wname',
            'tEmployee.Positn',
            'tEmployee.Department',
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_non_reporting_employees.empid')
            ->leftJoin('lbBranch', 'tEmployee.Division', 'lbBranch.BrLoc')
            ->where('tbl_non_reporting_employees.uid', $id)
            ->first();
    }

    public function checkIfDuplicate(Request $data)
    {
        $is_duplicate = false;

        $details = NonReportingEmployees::select('empid')
            ->where('empid', '=', $data->empid)
            ->whereBetween('periodFrom', [$data->periodFrom, $data->periodTo])
            ->whereBetween('periodTo', [$data->periodFrom, $data->periodTo])
            ->whereIn('status', [0, 1])
            ->first();

        if (!empty($details)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    private function getCandidates(Carbon $asOf): Collection
    {
        $cutoff = $asOf->copy()->subDays(3)->startOfDay()->format('Y-m-d');

        $latestLogs = TDTRBranch::select(
            'empid',
            DB::raw('MAX(in1) as last_log'),
            DB::raw('MAX(trdate) as last_row')
        )
            ->whereYear('trdate', $asOf->format('Y'))
            ->groupBy('empid');

        return DB::table(DB::raw("({$latestLogs->toSql()}) as t"))
            ->mergeBindings($latestLogs->getQuery())
            ->select(
                DB::raw('e.EmpID as empid'),
                DB::raw('RTRIM(e.Wname) as fullname'),
                DB::raw('RTRIM(e.Division) as Division'),
                't.last_log',
                't.last_row'
            )
            ->selectRaw('COALESCE(t.last_log, t.last_row) as last_activity_date')
            ->selectRaw(
                'DATEDIFF(DAY, CAST(COALESCE(t.last_log, t.last_row) as date), ?) as days_absent',
                [$asOf->format('Y-m-d')]
            )
            ->join('tEmployee as e', 'e.EmpID', '=', 't.empid')
            ->whereDate('e.separatedate', '<', $cutoff)
            ->where('e.eRem', 'Active')
            ->where('e.EmpID', '<', 4000)
            ->whereRaw('CAST(COALESCE(t.last_log, t.last_row) as date) <= ?', [$cutoff])
            ->orderByDesc('days_absent')
            ->orderBy('fullname')
            ->get();
    }

    private function appendAbsenceStatus(object $employee, Carbon $asOf): object
    {
        $startDate = Carbon::parse(str_replace([':AM', ':PM'], '', $employee->last_activity_date))->addDay()->startOfDay();
        $endDate = $asOf->copy()->startOfDay();

        $unexcusedDates = [];

        while ($startDate->lte($endDate)) {
            $status = $this->resolveDateStatus($employee, $startDate);

            if (!$status['is_excused']) {
                $unexcusedDates[] = $startDate->format('Y-m-d');
            }

            $startDate->addDay();
        }

        $employee->is_non_reporting =  count($unexcusedDates) > 0;

        return $employee;
    }

    private function resolveDateStatus(object $employee, Carbon $date): array
    {
        $reasons = [];

        if ($this->hasApprovedLeave($employee->empid, $date)) {
            $reasons[] = 'leave';
        }

        if ($this->hasOB($employee->empid, $date)) {
            $reasons[] = 'business_trip';
        }

        if ($this->hasSuspension($employee->empid, $date)) {
            $reasons[] = 'suspension';
        }

        if ($this->hasWorkSuspension($employee->Division, $date)) {
            $reasons[] = 'work_suspension';
        }

        if ($this->isHoliday($employee->Division, $date)) {
            $reasons[] = 'holiday';
        }

        if ($this->isRestDay($employee->empid, $date)) {
            $reasons[] = 'rest_day';
        }

        return [
            'is_excused' => count($reasons) > 0,
            'details' => (object) [
                'date' => $date->format('Y-m-d'),
                'reasons' => $reasons,
            ],
        ];
    }

    private function hasOB(string|int $employeeId, Carbon $date): bool
    {
        return OBApplications::where('EmpId', $employeeId)
            ->where('FinalStatus', 1)
            ->whereRaw("? between CAST(DepDate as DATE) and COALESCE(CAST(ArvDate as DATE),'" . $date->format('Y-m-d') . "')", [$date->format('Y-m-d')])
            ->whereRaw('COALESCE(Cancelled,0) = ?', [0])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->exists();
    }

    private function hasApprovedLeave(string|int $employeeId, Carbon $date): bool
    {
        return LeaveHist::where('EmpId', $employeeId)
            ->where('FinalStatus', 1)
            ->whereRaw('? between CAST(StartDate as DATE) and CAST(EndDate as DATE)', [$date->format('Y-m-d')])
            ->whereRaw('COALESCE(Cancelled,0) = ?', [0])
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->exists();
    }

    private function hasSuspension(string|int $employeeId, Carbon $date): bool
    {
        return EmployeeSuspensions::where('empid', $employeeId)
            ->whereRaw('? between CAST(dFrom as DATE) and CAST(dTo as DATE)', [$date->format('Y-m-d')])
            ->exists();
    }

    private function hasWorkSuspension(?string $division, Carbon $date): bool
    {
        return !empty(app(AttendanceCalendarService::class)->getWorkSuspension($date, $division));
    }

    private function isHoliday(?string $division, Carbon $date): bool
    {
        return app(AttendanceCalendarService::class)->isHoliday($date, $division);
    }

    private function isRestDay($empid, Carbon $date): bool
    {
        return app(AttendanceCalendarService::class)->isRestDay($empid, $date);
    }

    public function getForApproval(string $empid)
    {
        return NonReportingEmployees::select("tEmployee.Wname", "tbl_non_reporting_employees.*")
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_non_reporting_employees.empid')
            ->where('status', 0)
            ->where('forwarded_to', $empid)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function approvalOfNonReporting(Request $request)
    {
        foreach ($request->Data as $value) {

            $request->validate([
                'Data' => 'required',
                'action' => 'required',
            ]);

            $history_data = (object) [
                'program_name' => 'PeopleHub Non Reporting Employees',
                'action_type' => $value['action'] . ' of Non Reporting Employees ' . date('Y-m-d H:i A'),
                'UserID' => $request->UserID,
                'employee' => $value['EmpID'],
            ];

            app(TransactionHistoryService::class)->record($history_data);

            $next_approver = app(EmployeeLookupService::class)->getNextApproverMap($value['EmpID']);

            $id = $value['id'];

            $non_reporting_details = NonReportingEmployees::find($id);

            $status = 0;
            $approver = $value['approver'];

            $employee_details = EmployeeInformation::select('PayFreq', 'Division')
                ->where('EmpID', $value['EmpID'])
                ->first();

            $hr_staff = [
                1746,
                1436,
                1447,
            ];

            //add hr staff if maam evan is next, also ensure that after the staff final approver is next
            if (in_array($value['approver'], $hr_staff)) {
                $next_appr = 350;
            } else {
                $next_appr = !is_null($next_approver[$approver]) ? $next_approver[$approver] : null;
            }

            if (!is_null($next_appr) && $next_appr == 350 && !in_array($value['approver'], $hr_staff) && !in_array($value['EmpID'], $hr_staff)) {
                if ((trim($employee_details?->Division) == 'Eternal Gardens - Head Office' || trim($employee_details?->Division) == 'Eternal Chapels - Head Office') && $employee_details?->PayFreq == 'Monthly') {
                    $next_appr = 1746;
                } else if ($employee_details?->PayFreq == 'Monthly') {
                    $next_appr = 1447;
                } else {
                    $next_appr = 1436;
                }
            }

            if (is_null($next_appr) && $value['action'] == 'Approved' && !empty($non_reporting_details)) {
                $status = 1;
                //update notif
                $this->disableNotif($id);
            } elseif ($value['action'] == 'Disapproved') {
                $status = 3;

                //update notif
                $this->disableNotif($id);
            } elseif (!is_null($next_appr) && $value['action'] == 'Approved') {
                $approver = $next_appr;

                //update notif
                Notification::where('transaction_type', '=', 18)
                    ->where('transaction_id', '=', $id)
                    ->update(['EmpID' => $approver]);
            }

            $non_reporting_details->update(['status' => $status, 'forwarded_to' => $approver]);
        }

        return 'Non reporting employee(s) has been ' . $request->action;
    }

    private function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 18)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }
}
