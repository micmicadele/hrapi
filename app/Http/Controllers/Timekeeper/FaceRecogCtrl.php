<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\TimeScheduleService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\EarlyDismissal;
use App\Models\PayrollExtraction\TDTRBranch;
use DateTime;
use Illuminate\Support\Facades\DB;

class FaceRecogCtrl extends Controller
{
    public function getEmployeeInformation(string $employee_id)
    {
        $currentDate = date('Y-m-d');

        $employee_information = EmployeeInformation::select(
            DB::raw("CONCAT(RTRIM(Lname), ', ', RTRIM(Fname)) as full_name"),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Positn) as Position'),
            'EmpID',
            'TimeID',
            'LevelID',
        )
            ->where('EmpID', '=', $employee_id)
            ->first();

        if (!empty($employee_information)) {
            $dtr_info = $this->getRenderedLogs($currentDate, $employee_information);

            $employee_information->Schedule = $this->getRequiredLogs($currentDate, $employee_information, $dtr_info);
            return $employee_information;
        }

        return response()->json($employee_information);
    }

    public function getRenderedLogs(string $tr_date, object $employee_info)
    {
        $date = new DateTime($tr_date);

        $check_log = TDTRBranch::select('empid')
            ->where('empid', '=', $employee_info->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('trdate')
            ->first();

        if (empty($check_log)) {
            TDTRBranch::where('empid', '=', $employee_info->EmpID)
                ->whereDate('trdate', '=', $date->format('Y-m-d'))
                ->delete();

            $data = (array) [
                'empid' => $employee_info->EmpID,
                'trdate' => $date->format('Y-m-d'),
                'timeid' => $employee_info->LevelID,
            ];

            TDTRBranch::create($data);
        }
        ////added remarks to the selection to retrieve it
        $raw_logs = TDTRBranch::select('timeid')
            ->where('empid', '=', $employee_info->EmpID)
            ->whereDate('trdate', '=', $date->format('Y-m-d'))
            ->orderBy('trdate')
            ->first();

        return $raw_logs;
    }

    public function getTimeSchedColumns(string $tr_date)
    {
        return app(TimeScheduleService::class)->getTimeSchedColumns($tr_date);
    }

    public function getRequiredLogs(string $tr_date, object $ee_info, object $dtr_info)
    {
        $date = new DateTime($tr_date);

        $no_of_logs = 0;

        $requiredLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $schedule = $this->getSchedule($dtr_info->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = $this->getSchedule($ee_info->TimeID, $date->format('Y-m-d'));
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

        if ($isDismissed) {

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
            }
        }

        return (array) ['is_required' => true, 'no_of_logs' => $no_of_logs, 'requiredLogs' => $requiredLogs];
    }

    public function getSchedule(int $timeid, string $tr_date)
    {
        return app(TimeScheduleService::class)->getSchedule($timeid, $tr_date, ['NextDayLogOut']);
    }

    public function getDismissal(string $tr_date, string $division)
    {
        $date = new DateTime($tr_date);

        $dismissal = EarlyDismissal::select('dateDismiss')
            ->whereDate('dateDismiss', '=', $date->format('Y-m-d'))
            ->where(function ($query) use ($division) {
                $query->where('branch', '=', '')
                    ->orWhere('branch', '=', $division);
            })
            ->first();

        return $dismissal;
    }
}
