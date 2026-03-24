<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\DateRangeService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingCreditService;
use App\Services\Common\TimeScheduleService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedTimeAdjustment;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\LeaveApplications;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TKRemarks;
use App\Models\Tasks\ELExempt;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Support\Facades\DB;

class DataFetchCtrl extends Controller
{
    //get time id
    public function getAllTimeID()
    {
        $time_id = TimeSchedLibrary::select('timeid', DB::raw('RTRIM(descript) as description'))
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
        //dates inside are exploded using ','
        $get_exemptions = ELExempt::where('status', 0)
            ->whereRaw('? between CAST(fromDate as date) and CAST(toDate as date)', [$tr_date])
            ->where(function ($query) use ($division) {
                $query->where('divisions', '=', $division)
                    ->orWhere('divisions', '=', 'All');
            })
            ->first();

        if (empty($get_exemptions)) {
            return false;
        }

        return true;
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
        $date = new DateTime($tr_date);

        $currentDate = $date->format('Y-m-d');

        $ob_lunch = ApprovedOBL::where('EmpID', '=', $employee_id)
            ->whereDate('OBDate', '=', $currentDate)
            ->where('FinalStatus', '=', 1)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->first();

        return $ob_lunch;
    }

    public function getChangeRestDay(string $tr_date, string $employee_id)
    {
        $date = new DateTime($tr_date);

        $currentDate = $date->format('Y-m-d');

        $crd = ApprovedCRD::where('EmpID', '=', $employee_id)
            ->whereDate('Date1', '=', $currentDate)
            ->where('FinalStatus', '=', 1)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->first();

        return $crd;
    }

    public function changeTimeIDFromCRD(string $tr_date, string $employee_id, object $crd_hist)
    {
        $date = new DateTime($tr_date);
        $newRD = new DateTime($crd_hist->Date2);

        $currentDate = $date->format('Y-m-d');
        $newRestDay = $newRD->format('Y-m-d');

        TDTRBranch::where('empid', '=', $employee_id)
            ->whereDate('trdate', '=', $currentDate)
            ->update(['timeid' => $crd_hist->TimeId1]);

        TDTRBranch::where('empid', '=', $employee_id)
            ->whereDate('trdate', '=', $newRestDay)
            ->update(['timeid' => $crd_hist->TimeId2]);
    }

    public function getHoliday(string $tr_date, $division)
    {
        $holiday = app(AttendanceCalendarService::class)->getHoliday($tr_date, $division);

        return (array) ['details' => $holiday, 'is_holiday' => !empty($holiday)];
    }

    public function getOvertime(string $tr_date, string $employee_id, $is_next_day_log_out)
    {
        $date = new DateTime($tr_date);
        $next_day = $date;

        // added selecting OvPurpose to retrieve and show it in ui
        if ($is_next_day_log_out == 1) {
            $overtime = ApprovedOvertime::select('tFrom', 'tTo', DB::raw('OvPurpose'))
                ->where('EmpID', '=', $employee_id)
                ->whereBetween('trdate', [$date->format('Y-m-d'), $next_day->modify('+1 day')->format('Y-m-d')])
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->orderBy('tFrom', 'asc')
                ->distinct()
                ->get();

            return $overtime;
        } else {
            $overtime = ApprovedOvertime::select('tFrom', 'tTo', DB::raw('OvPurpose'))
                ->where('EmpID', '=', $employee_id)
                ->whereDate('tFrom', $date->format('Y-m-d'))
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                // ->whereRaw('? between CAST(tFrom AS DATE)  AND CAST(tTo AS DATE)', [$date->format('Y-m-d')])
                ->orderBy('tFrom', 'asc')
                ->distinct()
                ->get();

            return $overtime;
        }
    }

    public function getOvertimeForNightDiff(string $tr_date, string $employee_id, $is_next_day_log_out)
    {
        $date = new DateTime($tr_date);
        $next_day = new DateTime($tr_date);

        ////added selecting OvPurpose to retrieve and show it in ui
        if ($is_next_day_log_out == 1) {
            $overtime = ApprovedOvertime::select('tFrom', 'tTo', DB::raw('OvPurpose'))
                ->where('EmpID', '=', $employee_id)
                ->whereBetween('trdate', [$date->format('Y-m-d'), $next_day->modify('+1 day')->format('Y-m-d')])
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->orderBy('tTo', 'desc')
                ->distinct()
                ->get();

            return $overtime;
        } else {
            $overtime = ApprovedOvertime::select('tFrom', 'tTo', DB::raw('OvPurpose'))
                ->where('EmpID', '=', $employee_id)
                ->whereDate('tFrom', $date->format('Y-m-d'))
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                // ->whereRaw('? between CAST(tFrom AS DATE)  AND CAST(tTo AS DATE)', [$date->format('Y-m-d')])
                ->orderBy('tTo', 'desc')
                ->distinct()
                ->get();

            return $overtime;
        }
    }

    public function getLeave(string $employee_id, string $tr_date, string $type)
    {
        $date = new DateTime($tr_date);
        //////Added selecting description to retreive description and show it in ui
        $leave = ApprovedLeave::select('dFrom', 'dTo', 'NumDays', 'Description', DB::raw('1 as status'))
            ->where('EmpID', '=', $employee_id)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->where('LvType', 'LIKE', '%' . $type . '%')
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        return $leave;
    }

    public function getWFH(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $WFH = ApprovedWFH::select('tWFH.*', 'tLBT_WfhHist.Reason as Description', 'tLBT_WfhHist.StartTime as dFrom', 'tLBT_WfhHist.EndTime as dTo')
            ->join('tLBT_WfhHist', 'tWFH.Projcode', '=', 'tLBT_WfhHist.Projcode')
            ->whereDate('tWFH.trdate', '=', $date->format('Y-m-d'))
            ->where('tLBT_WfhHist.EmpId', '=', $employee_id)
            ->whereRaw('COALESCE(tWFH.is_deleted,0) = ?', [0])
            ->get();

        return $WFH;
    }

    public function getTotalEL(string $employee_id, string $start_date, string $division)
    {
        $date = new DateTime($start_date);
        $year = $date->format('Y');
        $total_emergency_leave = 0;

        $leave = ApprovedLeave::select('dFrom', 'dTo', 'NumDays')
            ->where('EmpID', '=', $employee_id)
            ->where('LvType', 'LIKE', '%EMERGENCY%')
            ->whereDate('dFrom', '<', $date->format('Y-m-d'))
            ->whereYear('dTo', '=', $year)
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->distinct()
            ->get();

        if (count($leave) > 0) {

            foreach ($leave as $lv) {
                $start_period = new DateTime($lv['dFrom']);
                $end_period = new DateTime($lv['dTo']);

                $date_of_exempt = $start_period;
                //check if exempted
                $exempted = ELExempt::where('status', 0)
                    ->whereRaw('? between CAST(fromDate AS DATE) and CAST(toDate AS DATE)', [$date_of_exempt->format('Y-m-d')])
                    ->where(function ($query) use ($division) {
                        $query->where('divisions', '=', $division)
                            ->orWhere('divisions', '=', 'All');
                    })
                    ->first();

                //if exempted, skip counting
                if (!empty($exempted)) {
                    continue;
                }

                //loopable date range
                $days = new DatePeriod(
                    $start_period,
                    new DateInterval('P1D'),
                    $end_period->modify('+1 day'),
                );

                foreach ($days as $key => $value) {
                    $tr_date = $value->format('Y-m-d');

                    if ($tr_date < $date->format('Y-m-d')) {

                        $total_emergency_leave += 1;
                    }
                }
            }

            return $total_emergency_leave;
        }

        return 0;
    }

    public function getSuspension(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $this->updateSuspensions($employee_id);

        $suspension = EmployeeSuspensions::where('empid', '=', $employee_id)
            ->whereRaw('? between CAST(dFrom AS DATE)  AND CAST(dTo AS DATE)', [$date->format('Y-m-d')])
            ->get();

        return $suspension;
    }

    public function getBusinessTrip(string $employee_id, string $tr_date, int $level_id)
    {
        return app(TimekeepingAttendanceContextService::class)->getBusinessTrip($employee_id, $tr_date, $level_id);
    }

    public function getTKRemarks(string $employee_id, string $tr_date)
    {
        $remarks = TKRemarks::where('empid', '=', $employee_id)
            ->whereDate('trdate', '=', date('Y-m-d', strtotime($tr_date)))
            ->first();

        return $remarks;
    }

    public function approvedTimeAdjustment(string $employee_id, string $tr_date)
    {
        $date = new DateTime($tr_date);

        $time_adjustment = ApprovedTimeAdjustment::select('status')
            ->where('EmpID', '=', $employee_id)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->first();

        return $time_adjustment;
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
        $time_id = TimeSchedLibrary::select('isFlexi')
            ->where('timeid', '=', $timeid)
            ->first();

        return $time_id?->isFlexi == 1 ? true : false;
    }

    public function getRequiredLogs(string $tr_date, object $ee_info, object $dtr_info, $work_suspension)
    {
        return app(TimekeepingAttendanceContextService::class)->getRequiredLogs($tr_date, $ee_info, $dtr_info, $work_suspension);
    }

    public function getRenderedLogs(string $tr_date, object $employee_info)
    {
        $date = new DateTime($tr_date);

        $renderedLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $log_count = 0;

        $log = TDTRBranch::select('uniqueid', 'empid', 'timeid', 'trdate')
            ->where('empid', '=', $employee_info->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'));

        $check_log = $log->orderBy('trdate')
            ->get();

        if (count($check_log) == 0) {
            TDTRBranch::where('empid', '=', $employee_info->EmpID)
                ->whereDate('trdate', '=', $date->format('Y-m-d'))
                ->delete();

            $data = (array) [
                'empid' => $employee_info->EmpID,
                'trdate' => $date->format('Y-m-d'),
                'timeid' => $employee_info->TimeID,
            ];

            TDTRBranch::create($data);
        } else {
            //
            foreach ($check_log as $key => $value) {
                //delete duplicate and keep only 1
                $log_count++;

                if ($value->timeid == 0) {
                    $log->update(['timeid' => $employee_info->TimeID]);
                }

                //delete duplicates
                if ($log_count > 1) {
                    TDTRBranch::where('uniqueid', '=', $value->uniqueid)
                        ->delete();

                    $log_count = 0;
                }
            }
        }
        ////added remarks to the selection to retrieve it
        $raw_logs = TDTRBranch::select('in1', 'out1', 'in2', 'out2', 'trdate', 'timeid', 'in1brcode', 'out1brcode', 'in2brcode', 'out2brcode', DB::raw('RTRIM(Remarks) as Remarks'), 'uniqueid')
            ->where('empid', '=', $employee_info->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('trdate')
            ->first();

        $renderedLogs['LOG1'] = (is_null($raw_logs->in1) || empty($raw_logs->in1)) ? null : new DateTime($raw_logs->in1);
        $renderedLogs['LOG2'] = (is_null($raw_logs->out1) || empty($raw_logs->out1)) ? null : new DateTime($raw_logs->out1);
        $renderedLogs['LOG3'] = (is_null($raw_logs->in2) || empty($raw_logs->in2)) ? null : new DateTime($raw_logs->in2);
        $renderedLogs['LOG4'] = (is_null($raw_logs->out2) || empty($raw_logs->out2)) ? null : new DateTime($raw_logs->out2);

        $no_of_logs = 0;

        foreach ($renderedLogs as $value) {
            $no_of_logs += (is_null($value)) ? 0 : 1;
        }

        $logs = (array) [
            $renderedLogs['LOG1'],
            $renderedLogs['LOG2'],
            $renderedLogs['LOG3'],
            $renderedLogs['LOG4'],
        ];

        $min_and_max_logs = $this->getMinAndMaxLogs($logs);

        return (array) ['min_and_max_logs' => $min_and_max_logs, 'no_of_logs' => $no_of_logs, 'renderedLogs' => $renderedLogs, 'dtr_info' => $raw_logs];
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
        $violation = EmployeeViolations::select('UniqueId', 'susdates')
            ->where('susdates', '!=', '')
            ->where('empid', '=', $employee_id)
            ->whereDate('memoserved', '<=', date("Y-m-d"))
            ->where('done', '=', 0)
            ->where('cancel', '=', 0)
            ->get();

        if (count($violation) > 0) {

            foreach ($violation as $val) {

                $susdates = explode(',', $val['susdates']);

                if (count($susdates) > 0) {

                    $headid = $val['UniqueId'];

                    foreach ($susdates as $key => $value) {

                        $sus_date = date('Y-m-d', strtotime($value));

                        $is_suspension = EmployeeSuspensions::select('headuid')
                            ->where('headuid', '=', $headid)
                            ->where('empid', '=', $employee_id)
                            ->whereDate('dFrom', '=', $sus_date)
                            ->first();

                        if (empty($is_suspension)) {

                            $data = (array) [
                                'headuid' => $headid,
                                'empid' => $employee_id,
                                'dFrom' => $sus_date,
                                'dTo' => $sus_date,
                            ];

                            EmployeeSuspensions::create($data);
                        }
                    }
                }
            }
        }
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
        $lates = 0;
        switch ($minutes) {
            case $minutes >= 1 && $minutes <= 15:
                $lates = 15;
                break;
            case $minutes >= 16 && $minutes <= 30:
                $lates = 30;
                break;
            case $minutes >= 31 && $minutes <= 45:
                $lates = 45;
                break;
            case $minutes >= 46 && $minutes <= 60:
                $lates = 60;
                break;
            default:
                $lates = 0;
                break;
        }
        return $lates;
    }

    public function computeOTUndertime($minutes)
    {
        $ut = 0;
        switch ($minutes) {
            case $minutes >= 1 && $minutes <= 14:
                $ut = 0;
                break;
            case $minutes >= 15 && $minutes <= 29:
                $ut = 15;
                break;
            case $minutes >= 30 && $minutes <= 44:
                $ut = 30;
                break;
            case $minutes >= 45 && $minutes <= 59:
                $ut = 45;
                break;
            case $minutes >= 60:
                $ut = 60;
                // no break
            default:
                $ut = 0;
                break;
        }
        return $ut;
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
        $leave = LeaveApplications::select('StartDate as dFrom', 'EndDate as dTo', 'NoOfDays as NumDays', 'Reason as Description', 'FinalStatus as status')
            ->where('EmpID', '=', $employee_id)
            ->where('StartDate', $tr_date)
            ->where('LeaveType', 'LIKE', '%' . $type . '%')
            ->where(function ($query) {
                $query->where('FinalStatus', '=', 2)
                    ->orWhere('FinalStatus', '=', 0);
            })
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        return $leave;
    }
}
