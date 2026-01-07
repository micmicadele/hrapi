<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\Libraries\ApprovedCRD;
use App\Models\Libraries\ApprovedLeave;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\ApprovedOBL;
use App\Models\Libraries\ApprovedOvertime;
use App\Models\Libraries\ApprovedTimeAdjustment;
use App\Models\Libraries\ApprovedWFH;
use App\Models\Libraries\EarlyDismissal;
use App\Models\Libraries\Holiday;
use App\Models\Libraries\LeaveApplications;
use App\Models\Libraries\OBApplications;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Libraries\WorkSuspension;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TKRemarks;
use App\Models\Tasks\ELExempt;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Support\Facades\DB;

class DataFetchCtrl extends Controller
{
    public function roundLeave($leave, $yearDiff)
    {
        if ($yearDiff <= 0 || $leave <= 0) {
            return 0;
        } else {
            return round($leave, 2);
        }
    }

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

    public function getEmployeesByBranch(string $division, string $pay_freq, string $status = 'Active', string $employee_id)
    {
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
        $helper = new HelpersCtrl();

        $employee_details = EmployeeInformation::select(
            'tEmployee.EmpID',
            'tEmployee.Fname',
            'tEmployee.Lname',
            DB::raw("RTRIM(Wname) as Wname"),
            'tEmployee.LevelID',
            DB::raw("RTRIM(Positn) as Positn"),
            'tEmployee.Division',
            'tEmployee.dHired',
            'tEmployee.eRem',
            'tEmployee.separateDate',
            'tEmployee.Sex',
            'tEmployee.TimeID',
            'tEmployee.PayFreq',
            'tEmployee.eStatus',
            'tEmployee.img_src',
            DB::raw('SUM(hr_tbl_leavehist.slbalance) as SL'),
            DB::raw('SUM(hr_tbl_leavehist.vlbalance) as VL'),
            DB::raw("RTRIM(lbBranch.BrCode) as BrCode"),
            DB::raw("RTRIM(lbBranch.Company) as Company"),
        )
            ->leftJoin('hr_tbl_leavehist', 'tEmployee.EmpID', '=', 'hr_tbl_leavehist.empid')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->groupBy(
                'tEmployee.EmpID',
                'tEmployee.Fname',
                'tEmployee.Lname',
                'tEmployee.Wname',
                'tEmployee.LevelID',
                'tEmployee.Division',
                'tEmployee.Positn',
                'tEmployee.dHired',
                'tEmployee.eRem',
                'tEmployee.separateDate',
                'tEmployee.Sex',
                'tEmployee.TimeID',
                'tEmployee.PayFreq',
                'lbBranch.BrCode',
                'lbBranch.Company',
                'tEmployee.eStatus',
                'tEmployee.img_src'
            )
            ->where('tEmployee.EmpID', '=', $employee_id)
            ->first();

        // Compute years in service
        $dateHired = new DateTime($employee_details->dHired);
        $currentDate = new DateTime();

        if (!empty($employee_details->separateDate)) {
            $currentDate = new DateTime($employee_details->separateDate);
        }

        $interval = $helper->getInfoBetweenDate($dateHired->format('Y-m-d'), $currentDate->format('Y-m-d'));

        $monthDiff = $interval->format('%m');
        $yearDiff = $interval->format('%y');

        $service = "-";

        if ($yearDiff == 1) {
            $service = $yearDiff . " YEAR IN SERVICE";
        }
        if ($yearDiff > 1) {
            $service = $yearDiff . " YEARS IN SERVICE";
        }
        if ($yearDiff <= 0 && $monthDiff == 1) {
            $service = $monthDiff . " MONTH IN SERVICE";
        }
        if ($yearDiff <= 0 && $monthDiff > 1) {
            $service = $monthDiff . " MONTHS IN SERVICE";
        }

        $employee_details->YearsInService = $service;

        //set leave to proper
        $employee_details->VL = $this->roundLeave($employee_details->VL, $yearDiff);
        $employee_details->SL = $this->roundLeave($employee_details->SL, $yearDiff);


        return response()->json($employee_details);
    }

    //fetch pending
    public function getPendingLeave(string $employee_id, string $month, int $year, $type)
    {
        $helper = new HelpersCtrl();

        $date_periods = $helper->dateRangeHandler($year, $month);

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
        $helper = new HelpersCtrl();
        $date_periods = $helper->dateRangeHandler($year, $month);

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
        $helper = new HelpersCtrl();

        $date_periods = $helper->dateRangeHandler($year, $month);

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

        if ($tr_date == null || empty($tr_date)) {
            return 'Current Date not initialized';
        }

        $date = new DateTime($tr_date);

        $columns = $this->getTimeSchedColumns($date->format('Y-m-d'));

        // made it selectRaw for raw query selction of columns
        $time_id = TimeSchedLibrary::selectRaw($columns . ', NextDayLogOut' . ', isFlexi, timeid') //Jp Changes March 26, 2024
            ->where('timeid', '=', $timeid)
            ->first();

        return $time_id;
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
        $is_holiday = false;
        $holiday_date = new DateTime($tr_date);

        $holiday = Holiday::where('CalDate', '=', $holiday_date)
            ->where(function ($query) use ($division) {
                $query->where('Branch', '=', null)
                    ->orWhere('Branch', '=', $division);
            })
            ->first();

        if (!empty($holiday)) {
            $is_holiday = true;
        }

        return (array) ['details' => $holiday, 'is_holiday' => $is_holiday];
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
        $date = new DateTime($tr_date);

        if ($level_id <= 2) {
            $this->updateExecArvDate($employee_id, $tr_date);
        }

        if ($level_id <= 2) {
            $ob = ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
                ->where('EmpID', '=', $employee_id)
                ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(ExecArvDate AS DATE)', [$date->format('Y-m-d')])
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->orderBy('WorkID', 'desc')
                ->first();

            return $ob;
        } else {
            $ob = ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
                ->where('EmpID', '=', $employee_id)
                ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date->format('Y-m-d')])
                ->whereYear('dArvDate', '>', 2000)
                ->whereYear('ArvDateEdit', '>', 2000)
                ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                ->orderBy('WorkID', 'desc')
                ->first();

            return $ob;
        }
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
        $date = new DateTime($tr_date);

        $work_sus = WorkSuspension::select('reason')
            ->whereDate('dateSuspend', '=', $date->format('Y-m-d'))
            ->where(function ($query) use ($division) {
                $query->where('branch', '=', null)
                    ->orWhere('branch', '=', $division);
            })
            ->where('status', '=', 0)
            ->first();

        return $work_sus;
    }

    public function getDismissal(string $tr_date, string $division)
    {
        $date = new DateTime($tr_date);

        $dismissal = EarlyDismissal::select('dateDismiss', 'hoursRequired')
            ->whereDate('dateDismiss', '=', $date->format('Y-m-d'))
            ->where(function ($query) use ($division) {
                $query->where('branch', '=', '')
                    ->orWhere('branch', '=', $division);
            })
            ->where('status', '!=',  2)
            ->first();

        return $dismissal;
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
        $date = new DateTime($tr_date);

        $no_of_logs = 0;

        $requiredLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        if (!empty($work_suspension)) {
            return (array) ['is_required' => false, 'min_and_max_logs' => ['max' => 0, 'min' => 0], 'no_of_logs' => 0, 'requiredLogs' => $requiredLogs, 'schedule' => (object) [
                'in1' => null,
                'out1' => null,
                'in2' => null,
                'out2' => null,
                'NextDayLogOut' => 0,
                'isFlexi' => 0,
            ]];
        }

        $schedule = $this->getSchedule($dtr_info->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = $this->getSchedule($ee_info->TimeID, $date->format('Y-m-d'));

            if (empty($schedule)) {
                return (array) ['is_required' => false, 'min_and_max_logs' => ['max' => 0, 'min' => 0], 'no_of_logs' => 0, 'requiredLogs' => $requiredLogs, 'schedule' => (object) [
                    'in1' => null,
                    'out1' => null,
                    'in2' => null,
                    'out2' => null,
                    'NextDayLogOut' => 0,
                    'isFlexi' => 0,
                ]];
            }
        }

        $requiredLogs['LOG1'] = (is_null($schedule->in1) || empty($schedule->in1)) ? null : new DateTime($schedule->in1);
        $requiredLogs['LOG2'] = (is_null($schedule->out1) || empty($schedule->out1)) ? null : new DateTime($schedule->out1);
        $requiredLogs['LOG3'] = (is_null($schedule->in2) || empty($schedule->in2)) ? null : new DateTime($schedule->in2);
        $requiredLogs['LOG4'] = (is_null($schedule->out2) || empty($schedule->out2)) ? null : new DateTime($schedule->out2);

        foreach ($requiredLogs as $key => $value) {
            if (!is_null($value)) {
                $value->setDate($date->format('Y'), $date->format('m'), $date->format('d'));
            }

            $no_of_logs += (is_null($value)) ? 0 : 1;
        }

        // IF EARLY DISMISSAL FOUND, REPLACE LOG2, OR LOG4
        $isDismissed = $this->getDismissal($date->format('Y-m-d'), $ee_info->Division);

        if ($isDismissed && $schedule->NextDayLogOut == 0) {

            if ($no_of_logs == 2) {
                $requiredLogs['LOG2'] = new DateTime($isDismissed->dateDismiss);
            }

            if ($no_of_logs == 4) {
                $requiredLogs['LOG4'] = new DateTime($isDismissed->dateDismiss);
            }
        }

        // Modify the out if Next day logout
        if ($schedule->NextDayLogOut == 1) {
            if ($no_of_logs > 2) {
                if (!is_null($requiredLogs['LOG4'])) {
                    $requiredLogs['LOG4'] = $requiredLogs['LOG4']->modify('+1 day');
                } else {
                    if ($requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                        $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
                    }
                }
            } elseif ($no_of_logs == 2) {
                if ($requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                    $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
                }
            }
        }

        $logs = (array) [
            $requiredLogs['LOG1'],
            $requiredLogs['LOG2'],
            $requiredLogs['LOG3'],
            $requiredLogs['LOG4'],
        ];

        $min_and_max_logs = $this->getMinAndMaxLogs($logs);

        $is_required = $no_of_logs > 0 ? true : false;

        return (array) ['is_required' => $is_required, 'min_and_max_logs' => $min_and_max_logs, 'no_of_logs' => $no_of_logs, 'requiredLogs' => $requiredLogs, 'schedule' => $schedule];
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
        // Remove null values from $logs
        $valid_logs = array_filter($logs, function ($log) {
            return $log !== null;
        });

        if (empty($valid_logs)) {
            return (array) ['max' => 0, 'min' => 0];
        }

        return (array) ['max' => max($valid_logs), 'min' => min($valid_logs)];
    }

    public function updateExecArvDate(string $employee_id, $tr_date)
    {
        $ob = ApprovedOB::select('dFrom', 'EstNumDays', 'dArvDate')
            ->where('empid', '=', $employee_id)
            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
            ->get();

        //update
        if (count($ob) > 0) {

            foreach ($ob as $val) {
                if (is_null($val['dArvDate'])) {

                    if ($val['EstNumDays'] <= 1) {

                        ApprovedOB::where('empid', '=', $employee_id)
                            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                            ->update(['ExecArvDate' => date('Y-m-d', strtotime($val['dFrom']))]);
                    } elseif ($val['EstNumDays'] >= 2) {
                        $total_days_to_add = (float) $val['EstNumDays'] - 1;

                        $arrival_date = new DateTime($val['dFrom']);

                        //add days to arrival date
                        $arrival_date->modify('+' . $total_days_to_add . 'day');

                        ApprovedOB::where('empid', '=', $employee_id)
                            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                            ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                            ->update(['ExecArvDate' => $arrival_date->format('Y-m-d')]);
                    }
                } else {
                    ApprovedOB::where('empid', '=', $employee_id)
                        ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                        ->whereRaw('COALESCE(is_deleted,0) = ?', [0])
                        ->update(['ExecArvDate' => date('Y-m-d', strtotime($val['dArvDate']))]);
                }
            }
        }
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

        $isRestDay = $time_id_details['no_of_logs'] == 0;

        if (count($result) == 0 && $isRestDay) {
            return 0;
        }

        foreach ($result as $key => $value) {

            if (((int) explode('_', $value->Projcode)[0]) == $ee_info->EmpID) {
                return number_format((float) $value->noofday, 1);
            } else {
                return 0;
            }
        }
    }

    public function computeLeave($time_id_details, $dtr_details, $leave, $credit, $ob, $ot)
    {

        $computation = new ComputationCtrl();

        $isRestDay = $time_id_details['no_of_logs'] == 0;

        if (count($leave) == 0 || $isRestDay) {
            return 0;
        }

        // Check if leave credits is now only 0.5
        if ($credit == 0.5) {
            return 0.5;
        }

        // Check if Leave has halfday
        // count dito yung leave kung isa lang, wala naman siguro na tatlong 0.5 na leave -kerbs
        if (strpos($leave[0]->NumDays, '0.5') !== false && count($leave) == 1) {

            // may half day and may leave
            // may 8am 12pm 1pm then nag-leave after. (el / sl)
            $num_of_logs = $time_id_details['no_of_logs'] >= 2;
            $half_day_dtr = $computation->getTotalHours($dtr_details['min_and_max_logs']) <= 6
                && $computation->getTotalHours($dtr_details['min_and_max_logs']) > 0;

            // ask here
            // if (($half_day_dtr && $num_of_logs > 1) || (float) $ob == 0.5 || count($ot) > 0) {
            if (($half_day_dtr && $num_of_logs) || (float) $ob == 0.5 || count($ot) > 0) {
                return 0.5;
            }
            // may leave pero hindi na nag log/s
            elseif ($leave[0]->NumDays == 0.5 && !$half_day_dtr) {
                return 0.5;
            } else {
                return $num_of_logs;
            }
        } else {
            return 1;
        }
    }

    public function computeBusinessTrip(object $ee_info, $ob, $dtr_details, $tr_date)
    {
        $computation = new ComputationCtrl();

        if (!$ob) {
            return 0;
        }

        $ob_details = $ob;

        if ($ob_details?->EstNumDays == 0.5) {
            return 0.5;
        }

        $d1 = new \DateTime($ob_details?->dDepTime);
        $d2 = ($ee_info->LevelID <= 2) ? new DateTime($ob_details?->ExecArvDate) : new DateTime($ob_details?->dArvTime);

        if ($d2 > $d1) {
            // ex. day 1 whole day d1: apr 10
            // day 2 whole day, here is the issue
            // day 3, 2hrs lang d2: apr 12

            if ($d2->format('m-d-y') != $d1->format('m-d-y')) {

                // scenario: will check if ee filed multiple ob days
                // this will check if the dArv is the last day of ob
                if ($tr_date == $d2->format('Y-m-d')) {
                    $new_Arv = clone $d2;
                    $new_Arv = $new_Arv->setTime(0, 0);
                    $nextday_interval = $new_Arv->diff($d2);

                    // if the last day hour interval is less than 4, set ob to zero
                    if ($nextday_interval->format('%h') < 4) {
                        return 0;
                    }
                }

                return 1;
            }

            $interval = $d1->diff($d2);

            if ($interval->format('%h') <= 5 && $interval->format('%d') <= 1) {
                return 0.5;
            }
        }

        if (strpos($ob_details?->EstNumDays, '.5') !== false) {
            if ($dtr_details['no_of_logs'] > 0 && $computation->getTotalHours($dtr_details['min_and_max_logs']) <= 5) {
                return 0.5;
            }
        }

        return 1;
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

        $columns = "";

        $date = new DateTime($tr_date);

        $dayName = $date->format('D');

        switch ($dayName) {
            case 'Mon':
                $columns = "timein1 as in1, timeout1 as out1, timein2 as in2,timeout2 as out2";
                break;
            case 'Tue':
                $columns = "timeintue1 as in1, timeouttue1 as out1, timeintue2 as in2, timeouttue2 as out2";
                break;
            case 'Wed':
                $columns = "timeinwed1 as in1, timeoutwed1 as out1, timeinwed2 as in2, timeoutwed2 as out2";
                break;
            case 'Thu':
                $columns = "timeinthu1 as in1, timeoutthu1 as out1, timeinthu2 as in2, timeoutthu2 as out2";
                break;
            case 'Fri':
                $columns = "timeinfri1 as in1, timeoutfri1 as out1, timeinfri2 as in2, timeoutfri2 as out2";
                break;
            case 'Sat':
                $columns = "timeinsat1 as in1, timeoutsat1 as out1, timeinsat2 as in2, timeoutsat2 as out2";
                break;
            case 'Sun':
                $columns = "timeinsun1 as in1, timeoutsun1 as out1, timeinsun2 as in2, timeoutsun2 as out2";
                break;
        }

        return $columns;
    }

    public function getOTCodes($requiredLogs, $holiday, $work_suspension)
    {
        /**
         *  OT Code Table
         *
        Type                      Code       Sum
        -----------------------------------------------
        | Regular                     1        1      |
        | Restday                     2        2      |
        | Legal                       3        3      |
        | Special                     6        6      |
        | Restday + Special           5        8      |
        | Restday + Legal             4        5      |
        | Legal + Special             7        9      |
        | Restday + Legal + Special   8        11     |
        -----------------------------------------------

         **/
        $sum = 0;
        $code = 0;

        if ($holiday['is_holiday']) {
            $sum += ($requiredLogs['is_required']) ? 0 : 2;
            $sum += ($holiday['details']->HolType == 'Legal') ? 3 : 0;
            $sum += ($holiday['details']->HolType == 'Special') ? 6 : 0;
        } else if (!empty($work_suspension)) {
            $sum += 1;
        } else {
            $sum += ($requiredLogs['no_of_logs'] > 0) ? 1 : 2;
        }

        switch ($sum) {
            case 1:
                $code = 1;
                break;
            case 2:
                $code = 2;
                break;
            case 3:
                $code = 3;
                break;
            case 6:
                $code = 6;
                break;
            case 8:
                $code = 5;
                break;
            case 5:
                $code = 4;
                break;
            case 9:
                $code = 7;
                break;
            case 11:
                $code = 8;
                break;
            default:
                $code = 0;
                break;
        }

        return $code;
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
