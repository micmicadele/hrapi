<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\Department;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\Position;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\ManagerAttendanceSummary;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class LibraryCtrl extends Controller
{
    public function getBranches()
    {
        $branches = BranchLibrary::select('brloc', 'brcode')
            ->whereIn('Company', ['EGMPC', 'CREMATORY', 'MORTUARY', 'VENTURES', 'KIA'])
            ->orderBy('brloc', 'asc')
            ->get();

        if ($branches) {
            return response()->json($branches);
        }
    }

    public function getBranch($brcode)
    {
        $branches = BranchLibrary::where('brcode', '=', $brcode)
            ->first();

        return $branches;
    }

    public function getActiveEmployees()
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID', (DB::raw('RTRIM(PinCde) as PinCde')))
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function getAllEmployees()
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID', (DB::raw('RTRIM(PinCde) as PinCde')))
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function getEmployeesOfBranch(Request $request)
    {
        $year = $request->year;
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $request->branch)
            ->whereNotIn('EmpID', function ($query) use ($year) {
                $query->select('empId')
                    ->from('tApe')
                    ->where('year', '=', $year);
            })
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function getCutoffs()
    {
        $cutoff = AttendanceSummary::select(DB::raw('RTRIM(pmonth) as month'), DB::raw('RTRIM(pyear) as year'), DB::raw("MONTH(pmonth + '1,1') as month_order"))
            ->where('pyear', '=', date('Y'))
            ->distinct('month', 'year')
            ->orderBy('month_order', 'asc')
            ->orderBy('year', 'asc')
            ->get();

        if ($cutoff) {
            return response()->json($cutoff);
        }
    }

    public function getDepartments()
    {
        $depts = Department::orderBy('DeptName', 'ASC')->get();

        if ($depts) {
            return response()->json($depts);
        }
    }

    public function getPositions()
    {
        $positn = Position::orderBy('Positn', 'ASC')->distinct()->get();

        if ($positn) {
            return response()->json($positn);
        }
    }

    public function getJobDescription($id)
    {
        $JD = JobDescription::where('position_id', $id)->get();

        if ($JD) {
            return response()->json($JD);
        }
    }

    public function getExecutives()
    {
        $execs = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('levelid', '=', 1)
            ->orWhere('positn', '=', 'HRMD MANAGER')
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($execs) {
            return response()->json($execs);
        }
    }

    public function getManagersAndUp()
    {
        $execs = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('levelid', '<=', 2)
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($execs) {
            return response()->json($execs);
        }
    }

    public function getSupervisoryEmployees()
    {
        $execs = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('levelid', '=', 3)
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        if ($execs) {
            return response()->json($execs);
        }
    }

    public function getStaff(string $empid, $lvl)
    {
        $level_id = explode(',', $lvl);

        $manager = tEmployee::select('Division', 'Department')
            ->where('EmpID', '=', $empid)
            ->where('EmpID', '<', 4000)
            ->first();

        $Division = trim($manager->Division);
        $Department = trim($manager->Department);

        if ($Division == 'Eternal Gardens - Head Office') {
            $staff = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
                ->where('eRem', '=', 'Active')
                ->whereIn('levelid', $level_id)
                ->where('Division', '=', $Division)
                ->where('Department', '=', $Department)
                ->where('EmpID', '<', 4000)
                ->orderBy('wname')
                ->get();
        } elseif ($Division == 'KIA - Batangas' || $Division == 'Batangas Ventures') {
            $staff = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
                ->where('eRem', '=', 'Active')
                ->whereIn('levelid', $level_id)
                ->where('Division', '=', $Division)
                ->where('EmpID', '<', 4000)
                ->orderBy('wname')
                ->get();
        } else {
            $BR_Location = explode('-', $Division);

            $staff = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
                ->where('eRem', '=', 'Active')
                ->whereIn('levelid', $level_id)
                ->where('Division', 'LIKE', '%' . $BR_Location[1] . '%')
                ->where('EmpID', '<', 4000)
                ->orderBy('wname')
                ->get();
        }


        if ($staff) {
            return response()->json($staff);
        }

        return response()->json([]);
    }

    public function getApprovers(string $EmpID)
    {
        $approvers = LBUsers::find($EmpID);

        return response()->json([$approvers]);
    }

    public function getHolidays($brcode)
    {
    }

    public function getSignatoriesForScheletalSched($brcode, $UserID)
    {
        $helper = new HelpersCtrl();

        $curr_emp_details = $helper->getEmployeeDetails($UserID);
        $branch_details = $this->getBranch($brcode);

        $employees = EmployeeInformation::where('erem', 'Active')
            ->where('Division', $branch_details->BrLoc)
            ->where(function ($query) {
                $query->where('positn', 'like', '%MANAGER%')
                    ->orWhere('positn', 'like', '%Supervisor%')
                    ->orWhere('positn', 'like', '%OFFICER - IN - CHARGE%');
            })
            ->orderBy('Wname')
            ->get();
    }
}
