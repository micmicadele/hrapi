<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\DateRangeService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingApplicationLookupService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingCreditService;
use App\Services\Common\TimekeepingMathService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Services\Common\TimekeepingRecordLookupService;
use App\Services\Common\TimeScheduleService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\LeaveApplications;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\TimeSchedLibrary;
use DateTime;
use Illuminate\Support\Facades\DB;

class DataFetchCtrl extends Controller
{
    //get time id
    public function getAllTimeID()
    {
        $time_id = TimeSchedLibrary::select('timeid', DB::raw('RTRIM(descript) as description'))
            ->where("time_status", 0)
            ->orderBy('timeid', 'asc')
            ->get();

        if (count($time_id) > 0) {
            return response()->json($time_id);
        }
        return response()->json([]);
    }

    //fetch Employee Information
    public function getAllEmployees(string $status = 'Active')
    {
        $employee_details = EmployeeInformation::select('EmpID', DB::raw('RTRIM(Wname) as Wname'))
            ->where('eRem', '=', $status)
            ->where('EmpID', '<', 4000)
            ->orderBy('Wname', 'asc')
            ->get();

        if (count($employee_details) > 0) {
            return response()->json($employee_details);
        }
        return response()->json([]);
    }

    public function getEmployeesByBranch(string $division, string $pay_freq, string $status, string $employee_id)
    {
        $status = $status === '' ? 'Active' : $status;

        $employee_details = EmployeeInformation::select('EmpID', DB::raw('RTRIM(Wname) as Wname'))
            ->where('Division', '=', $division)
            ->where('PayFreq', '=', $pay_freq)
            ->where('eRem', '=', $status)
            ->where('EmpID', '!=', $employee_id)
            ->where('EmpID', '<', 4000)
            ->orderBy('Wname', 'asc')
            ->get();

        if (count($employee_details) > 0) {
            return response()->json($employee_details);
        }
        return response()->json([]);
    }

    public function isExempted(string $division, $tr_date)
    {
        return app(TimekeepingRecordLookupService::class)->isEmergencyLeaveExempted($division, $tr_date);
    }

    public function getEmployeeInformation(string $employee_id)
    {
        return response()->json(app(EmployeeLookupService::class)->getTimekeepingEmployeeDetails($employee_id));
    }

    //fetch pending
    public function getPendingLeave(string $employee_id, string $month, int $year, $type)
    {

        $date_periods = app(DateRangeService::class)->monthRange($year, $month);

        $leave = LeaveApplications::where('EmpID', '=', $employee_id)
            ->whereBetween('StartDate', [$date_periods->start_period, $date_periods->end_period])
            ->where('LeaveType', 'LIKE', '%' . $type . '%')
            ->where(function ($query) {
                $query->where('FinalStatus', '=', 2)
                    ->orWhere('FinalStatus', '=', 0);
            })
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        if (count($leave) > 0) {
            return response()->json($leave);
        }

        return response()->json([]);
    }

    public function getPendingOB(string $employee_id, string $month, string $year)
    {
        $date_periods = app(DateRangeService::class)->monthRange($year, $month);

        $ob = OBApplications::select('DepDate as Departure_Time', 'EstNoDays as Estimated_Days', 'Purpose')
            ->where('EmpID', '=', $employee_id)
            ->whereBetween('DepDate', [$date_periods->start_period, $date_periods->end_period])
            ->whereYear('ArvDate', '>', 2000)
            ->whereYear('ArvDateEdit', '>', 2000)
            ->where(function ($query) {
                $query->where('FinalStatus', '=', 2)
                    ->orWhere('FinalStatus', '=', 0);
            })
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        if (count($ob) > 0) {
            return response()->json($ob);
        }

        return response()->json([]);
    }

    public function getUneditedOB(string $employee_id, string $month, int $year)
    {

        $date_periods = app(DateRangeService::class)->monthRange($year, $month);

        $ob = ApprovedOB::select('bDepTime as Departure_Time', 'EstNumDays as Estimated_Days', 'Description as Purpose')
            ->where('EmpID', '=', $employee_id)
            ->whereBetween('dFrom', [$date_periods->start_period, $date_periods->end_period])
            ->where(function ($query) {
                $query->whereYear('ArvDateEdit', '<', 2000)
                    ->orWhere('ArvDateEdit', '=', null);
            })
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        if (count($ob) > 0) {
            return response()->json($ob);
        }

        return response()->json([]);
    }

    // fetching of other details
    public function getSchedule(int $timeid, string $tr_date)
    {
        return app(TimeScheduleService::class)->getSchedule($timeid, $tr_date);
    }

    public function getBusinessLunch(string $tr_date, string $employee_id)
    {
        return app(TimekeepingApplicationLookupService::class)->getBusinessLunch($tr_date, $employee_id);
    }

    public function getChangeRestDay(string $tr_date, string $employee_id)
    {
        return app(TimekeepingRecordLookupService::class)->getChangeRestDay($tr_date, $employee_id);
    }

    public function changeTimeIDFromCRD(string $tr_date, string $employee_id, object $crd_hist)
    {
        app(TimekeepingRecordLookupService::class)->changeTimeIdFromCRD($tr_date, $employee_id, $crd_hist);
    }

    public function getHoliday(string $tr_date, $division)
    {
        $holiday = app(AttendanceCalendarService::class)->getHoliday($tr_date, $division);

        return (array) ['details' => $holiday, 'is_holiday' => !empty($holiday)];
    }

    public function getOvertime(string $tr_date, string $employee_id, $is_next_day_log_out)
    {
        return app(TimekeepingApplicationLookupService::class)->getOvertime($tr_date, $employee_id, $is_next_day_log_out);
    }

    public function getOvertimeForNightDiff(string $tr_date, string $employee_id, $is_next_day_log_out)
    {
        return app(TimekeepingApplicationLookupService::class)->getOvertimeForNightDiff($tr_date, $employee_id, $is_next_day_log_out);
    }

    public function getLeave(string $employee_id, string $tr_date, string $type)
    {
        return app(TimekeepingRecordLookupService::class)->getLeave($employee_id, $tr_date, $type);
    }

    public function getWFH(string $employee_id, string $tr_date)
    {
        return app(TimekeepingApplicationLookupService::class)->getWFH($employee_id, $tr_date);
    }

    public function getTotalEL(string $employee_id, string $start_date, string $division)
    {
        return app(TimekeepingRecordLookupService::class)->getTotalEL($employee_id, $start_date, $division);
    }

    public function getSuspension(string $employee_id, string $tr_date)
    {
        return app(TimekeepingApplicationLookupService::class)->getSuspension($employee_id, $tr_date);
    }

    public function getBusinessTrip(string $employee_id, string $tr_date, int $level_id)
    {
        return app(TimekeepingAttendanceContextService::class)->getBusinessTrip($employee_id, $tr_date, $level_id);
    }

    public function getTKRemarks(string $employee_id, string $tr_date)
    {
        return app(TimekeepingRecordLookupService::class)->getTKRemarks($employee_id, $tr_date);
    }

    public function approvedTimeAdjustment(string $employee_id, string $tr_date)
    {
        return app(TimekeepingRecordLookupService::class)->getApprovedTimeAdjustment($employee_id, $tr_date);
    }

    public function getWorkSuspension(string $tr_date, string $division)
    {
        return app(AttendanceCalendarService::class)->getWorkSuspension($tr_date, $division);
    }

    public function getDismissal(string $tr_date, string $division)
    {
        return app(TimekeepingAttendanceContextService::class)->getDismissal($tr_date, $division);
    }

    public function isFlexi(int $timeid)
    {
        return app(TimeScheduleService::class)->isFlexi($timeid);
    }

    public function getRequiredLogs(string $tr_date, object $ee_info, object $dtr_info, $work_suspension)
    {
        return app(TimekeepingAttendanceContextService::class)->getRequiredLogs($tr_date, $ee_info, $dtr_info, $work_suspension);
    }

    public function getRenderedLogs(string $tr_date, object $employee_info)
    {
        return app(TimekeepingRenderedLogService::class)->getRenderedLogs($tr_date, $employee_info);
    }

    public static function getMinAndMaxLogs(array $logs)
    {
        return app(TimekeepingMathService::class)->getMinAndMaxLogs($logs);
    }

    public function updateExecArvDate(string $employee_id, $tr_date)
    {
        app(TimekeepingAttendanceContextService::class)->updateExecutiveArrivalDate($employee_id, $tr_date);
    }

    public function updateSuspensions(string $employee_id)
    {
        app(TimekeepingApplicationLookupService::class)->syncSuspensions($employee_id);
    }

    public function computeWFH($result, $time_id_details, object $ee_info)
    {
        return app(TimekeepingCreditService::class)->computeWFH($result, $time_id_details, $ee_info);
    }

    public function computeLeave($time_id_details, $dtr_details, $leave, $credit, $ob, $ot)
    {
        return app(TimekeepingCreditService::class)->computeLeave($time_id_details, $dtr_details, $leave, $credit, $ob, $ot);
    }

    public function computeBusinessTrip(object $ee_info, $ob, $dtr_details, $tr_date)
    {
        return app(TimekeepingCreditService::class)->computeBusinessTrip($ee_info, $ob, $dtr_details, $tr_date);
    }

    public function computeSuspension($suspension)
    {
        if (!empty($suspension)) {
            return 1;
        } else {
            return 0;
        }
    }

    public function computeOTLates($minutes)
    {
        return app(TimekeepingMathService::class)->computeOTLates($minutes);
    }

    public function computeOTUndertime($minutes)
    {
        return app(TimekeepingMathService::class)->computeOTUndertime($minutes);
    }

    public function getTimeSchedColumns(string $tr_date)
    {
        return app(TimeScheduleService::class)->getTimeSchedColumns($tr_date);
    }

    public function getOTCodes($requiredLogs, $holiday, $work_suspension)
    {
        return app(TimekeepingCreditService::class)->getOTCodes($requiredLogs, $holiday, $work_suspension);
    }

    public function getDTRPendingLeave($employee_id, $tr_date, $type)
    {
        return app(TimekeepingApplicationLookupService::class)->getDtrPendingLeave($employee_id, $tr_date, $type);
    }
}
