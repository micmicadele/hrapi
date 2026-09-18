<?php

namespace App\Http\Controllers\Timekeeper;

use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\TimekeepingAttendanceContextService;
use App\Services\Common\TimekeepingRenderedLogService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\Contractuals;
use Illuminate\Support\Facades\DB;

class FaceRecogCtrl extends Controller
{
    public function getEmployeeInformation(string $employee_id)
    {
        $currentDate = date('Y-m-d');

        if ((int) $employee_id < 4000) {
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
        } else {
            $employee_information = Contractuals::select(
                DB::raw("RTRIM(fullname) as full_name"),
                DB::raw("'' as Division"),
                DB::raw("'' as Position"),
                DB::raw('empid as EmpID'),
                DB::raw("'1' as TimeID"),
                DB::raw("'4' as LevelID"),
            )
                ->where('empid', '=', $employee_id)
                ->first();
        }

        if (!empty($employee_information)) {
            $dtr_info = $this->getRenderedLogs($currentDate, $employee_information);

            $employee_information->Schedule = $this->getRequiredLogs($currentDate, $employee_information, $dtr_info);
            return $employee_information;
        }

        return response()->json($employee_information);
    }

    public function getRenderedLogs(string $tr_date, object $employee_info)
    {
        // Was passing $employee_info->LevelID (1-4) here instead of the
        // employee's actual TimeID. That corrupted timeid persisted on
        // every day's tDtrBranch row created from this kiosk lookup (the
        // repair in TimekeepingRenderedLogService only fixes timeid == 0),
        // which then pointed late/undertime/absent/OT/ND at the wrong
        // schedule for that whole day. Fixed: pass TimeID.
        return app(TimekeepingRenderedLogService::class)->getDailyDtrRow(
            $tr_date,
            $employee_info->EmpID,
            $employee_info->TimeID,
            ['timeid']
        );
    }

    /**
     * Delegates to the same schedule resolution payroll uses
     * (TimekeepingAttendanceContextService::getRequiredLogs), instead of
     * the drifted copy that used to live here (it honored cancelled early
     * dismissals, never shifted an overnight 2-log Out to the next day,
     * and crashed on a null schedule for contractuals whose TimeID has no
     * lib_time_schedule row).
     */
    public function getRequiredLogs(string $tr_date, object $ee_info, object $dtr_info): array
    {
        $workSuspension = app(AttendanceCalendarService::class)->getWorkSuspension($tr_date, $ee_info->Division);

        return app(TimekeepingAttendanceContextService::class)->getRequiredLogs($tr_date, $ee_info, $dtr_info, $workSuspension);
    }
}
