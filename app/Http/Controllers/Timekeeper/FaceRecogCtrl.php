<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\TimeSchedLibrary;
use DateTime;
use Illuminate\Support\Facades\DB;

class FaceRecogCtrl extends Controller
{
    public function getEmployeeInformation(string $employee_id)
    {
        $employee_information = EmployeeInformation::select(
            DB::raw('RTRIM(wname) as full_name'),
            DB::raw('RTRIM(Division) as Division'),
            DB::raw('RTRIM(Positn) as Position'),
            'EmpID',
            'TimeID',
            )
        ->where('EmpID', '=', $employee_id)
        ->first();

        if(!empty($employee_information)) {
            $employee_information['Schedule'] = $this->getRequiredLogs(date('Y-m-d'),$employee_information);
        }

        return response()->json($employee_information);
    }

    public function getSchedule(int $timeid, string $tr_date)
    {

        if ($tr_date == null || empty($tr_date)) {
            return 'Current Date not initialized';
        }

        $date = new DateTime($tr_date);

        $columns = $this->getTimeSchedColumns($date->format('Y-m-d'));

        // made it selectRaw for raw query selction of columns
        $time_id = TimeSchedLibrary::selectRaw($columns . ', NextDayLogOut')
            ->where('timeid', '=', $timeid)
            ->first();

        return $time_id;
    }

    public function getRequiredLogs(string $tr_date, object $ee_info)
    {
        $date = new DateTime($tr_date);

        $no_of_logs = 0;

        $requiredLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $schedule = $this->getSchedule($ee_info->TimeID, $date->format('Y-m-d'));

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

        return (array) ['is_required' => true, 'no_of_logs' => $no_of_logs, 'requiredLogs' => $requiredLogs, 'schedule' => $schedule];
    }
}
