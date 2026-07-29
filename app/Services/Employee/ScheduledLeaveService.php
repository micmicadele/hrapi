<?php

namespace App\Services\Employee;

use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ScheduledLeave;
use App\Services\Common\AttendanceCalendarService;
use App\Services\Common\DateDifferenceService;
use DateTime;
use Illuminate\Support\Facades\DB;

class ScheduledLeaveService
{
    public function getEmployeeSchedules(string|int $employeeId, string|int $year)
    {
        return ScheduledLeave::where('empID', '=', $employeeId)
            ->where('nyear', '=', $year)
            ->where('isRescheduled', '!=', 1)
            ->orderBy('leaveFrom', 'asc')
            ->get();
    }

    public function getForApproval(string|int $employeeId)
    {
        return ScheduledLeave::select('tScheduledLeave.*', 'tEmployee.Wname as name')
            ->leftJoin('tEmployee', 'tScheduledLeave.empID', '=', 'tEmployee.EmpID')
            ->where('tScheduledLeave.approver', '=', $employeeId)
            ->where('tScheduledLeave.isRescheduled', '=', 0)
            ->orderBy('tScheduledLeave.leaveFrom', 'asc')
            ->get();
    }

    public function getEmployeeCalendarDetails(string|int $employeeId, string|int $year): ?object
    {
        $employee = EmployeeInformation::select(
            DB::raw('CAST(tEmployee.dHired as date) as DateHired'),
            'tEmployee.TimeID',
            DB::raw('RTRIM(tEmployee.Division) as Division')
        )
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $employeeId)
            ->first();

        if (empty($employee)) {
            return null;
        }

        $serviceData = app(DateDifferenceService::class)->between($employee->DateHired, date('Y-m-d'));
        $attendanceCalendar = app(AttendanceCalendarService::class);

        $employee->year_in_service = $serviceData->y;
        $employee->rest_days = $attendanceCalendar->getRestDayNames($employee->TimeID);
        $employee->dates_with_events = $attendanceCalendar->getRestDayAndHolidayEvents(
            $employee->Division,
            $employee->TimeID,
            $year ?: date('Y'),
        );

        return $employee;
    }

    public function computeCredits(string|int $employeeId, array $schedules): ?array
    {
        $employee = EmployeeInformation::select(
            DB::raw('RTRIM(tEmployee.Division) as Division'),
            'tEmployee.TimeID'
        )
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $employeeId)
            ->first();

        if (empty($employee)) {
            return null;
        }

        $attendanceCalendar = app(AttendanceCalendarService::class);

        foreach ($schedules as &$schedule) {
            $schedule['totalLeave'] = $attendanceCalendar->countChargeableLeaveDays(
                $employee->Division,
                $employee->TimeID,
                $schedule['leaveFrom'],
                $schedule['leaveTo'],
            );
        }

        return $schedules;
    }

    public function hasDuplicateSchedule(array $data, mixed $id): bool
    {
        $duplicate = ScheduledLeave::select('empID')
            ->where('empID', '=', $data['empID'])
            ->whereNotIn('isRescheduled', [0, 1, 3])
            ->where('id', '!=', $id)
            ->where(function ($query) use ($data) {
                $query->whereBetween('leaveFrom', [$data['leaveFrom'], $data['leaveTo']])
                    ->orWhereBetween('leaveTo', [$data['leaveFrom'], $data['leaveTo']]);
            })
            ->first();

        return !empty($duplicate);
    }

    public function getPrintableEmployeeSchedule(string|int $employeeId, string|int $year): ?array
    {
        $employee = EmployeeInformation::select('EmpID', 'Wname', 'Division', 'Positn')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $employeeId)
            ->first();

        if (empty($employee)) {
            return null;
        }

        $schedule = ScheduledLeave::where('empID', '=', $employeeId)
            ->where('nyear', '=', $year)
            ->orderBy('leaveFrom', 'asc')
            ->get();

        return [
            'head' => $employee,
            'body' => $schedule,
        ];
    }

    public function getLeaveSchedules(string|int $userId, string|int $year): ?array
    {
        $finalArray = [];

        $startDate = new DateTime($year . '-01-01');
        $endDate = new DateTime($year . '-12-31');
        $endDate->modify('+1 day');

        $employee = EmployeeInformation::select('EmpID', 'LevelID', 'Department', 'Division', 'img_src')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $userId)
            ->first();

        if (empty($employee)) {
            return null;
        }

        while ($startDate < $endDate) {
            $currentDate = $startDate->format('Y-m-d');

            $params = (object) [
                'empid' => $employee->EmpID,
                'level' => $employee->LevelID,
                'date' => $currentDate,
                'division' => trim($employee->Division),
                'department' => trim($employee->Department),
            ];

            $employees = $this->fetchSchedulesForDate($params);

            if (count($employees) > 0) {
                $finalArray[] = (object) [
                    'date' => $startDate->format('Y/m/d'),
                    'ee' => $employees,
                ];
            }

            $startDate->modify('+1 day');
        }

        return $finalArray;
    }

    public function fetchSchedulesForDate(object $data)
    {
        $schedule = ScheduledLeave::select(
            'tEmployee.EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Name"),
            'tScheduledLeave.leaveFrom',
            'tScheduledLeave.leaveTo',
            'tScheduledLeave.totalLeave',
            'tEmployee.img_src',
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tScheduledLeave.empID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tScheduledLeave.isRescheduled', '=', 2)
            ->whereRaw('? between CAST(tScheduledLeave.leaveFrom AS DATE) AND CAST(tScheduledLeave.leaveTo AS DATE)', [$data->date]);

        if ($data->level <= 2 && $data->department != 'HRMD') {
            $schedule->where('tEmployee.Division', '=', $data->division);

            if ($data->division == 'Eternal Gardens - Head Office') {
                $schedule->where('tEmployee.Department', '=', $data->department);
            }
        } elseif ($data->level > 2 && $data->department != 'HRMD') {
            $schedule->where('tEmployee.EmpID', '=', $data->empid);
        }

        return $schedule->orderBy('Wname', 'asc')->get();
    }
}
