<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ExtractColumns;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\Department;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\PayingCompany;
use App\Models\Libraries\Position;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Libraries\ViolationPenalty;
use App\Models\Libraries\ViolationTypes;
use App\Models\Other\Menu;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class LibraryCtrl extends Controller
{

    public function getExtractColumns()
    {
        $data = ExtractColumns::select('colname', 'coldesc')
            ->get();

        return response()->json($data);
    }

    public function getBranches($EmpID, $type)
    {
        // $BrCodes = array();

        // $division = EmployeeInformation::select('BrCode')
        //     ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
        //     ->where('EmpID', '=', $EmpID)
        //     ->first();

        // $menu = Menu::select('*')->where('emp_id', '=', $EmpID)->first();

        // if (!empty($division) && empty($menu)) {
        //     $BrCodes[] = $division->BrCode;
        // } else {
        //     $BrCodes = $menu->division ? explode(',', $menu->division) : [];
        // }

        $query = BranchLibrary::selectRaw('brloc, RTRIM(brcode) as brcode')
            ->whereIn('Company', ['EGMPC', 'CREMATORY', 'MORTUARY', 'VENTURES', 'KIA', 'GARDEN PAWS']);

        // if ($type == 'restricted') {
        //     $query->whereIn('BrCode', $BrCodes);
        // }

        $branches = $query->orderBy('brloc', 'asc')
            ->get();

        return response()->json($branches);
    }

    public function getViolationTypes()
    {
        $data = ViolationTypes::get();

        return response()->json($data);
    }

    public function getDAPenalties()
    {
        $data = ViolationPenalty::get();

        return response()->json($data);
    }

    public function getDepartments()
    {
        $dept = Department::where('EGType', 1)
            ->orderBy('DeptID')
            ->get();

        return response()->json($dept);
    }

    public function getBranch($brcode)
    {
        $branch = BranchLibrary::where('brcode', '=', $brcode)
            ->first();

        return $branch;
    }

    public function getBranchByDivName($BrLoc)
    {
        $branch = BranchLibrary::where('BrLoc', '=', $BrLoc)
            ->first();

        return $branch;
    }

    public function getActiveEmployees($type)
    {
        $employees = tEmployee::select(
            DB::raw("CASE WHEN eRem = 'Active' THEN RTRIM(wname) ELSE CONCAT(RTRIM(wname), ' - ', 'Inactive') END as wname"),
            'EmpID',
            DB::raw("
        CASE
            WHEN LevelID = 4 THEN 'Rank & File'
            WHEN LevelID = 3 THEN 'Supervisor'
            WHEN LevelID = 2 THEN 'Manager'
            WHEN LevelID = 1 THEN 'Executive'
            ELSE 'Unknown'
        END AS LevelID
    "),
            DB::raw('RTRIM(Division) as Division'),
            (DB::raw('RTRIM(PinCde) as PinCde'))
        );

        if ($type == 'Active') {
            $employees->where('eRem', '=', 'Active');
        }

        $data = $employees->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        return response()->json($data);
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

    public function getEmployeesOfMultiBranch(Request $request)
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('eRem', '=', 'Active')
            ->whereIn('Division', [$request->Branch])
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        return response()->json($employees);
    }

    public function getEmployeesOfBranch(Request $request)
    {
        $year = $request->year;
        $employees = tEmployee::select(DB::raw('RTRIM(Wname) as wname'), 'EmpID')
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

    public function getEmployeesByBranch(Request $request)
    {
        $employees = tEmployee::select(DB::raw('RTRIM(Wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $request->Branches)
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        return response()->json($employees);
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

    public function getPayCo()
    {
        $data = PayingCompany::orderBy('PayCo', 'asc')->get();

        return response()->json($data);
    }

    public function getTimeSched()
    {
        $data = TimeSchedLibrary::where('time_status', '=', 0)
            ->orderBy('timeid', 'asc')->get();

        return response()->json($data);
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
        $position = Position::find($id);

        if (empty($position)) {
            return response()->json(['message' => 'Position not found.'], 400);
        }

        $job_description = JobDescription::where('position_id', '=', $position->PosID)
            ->where('type', '=', 1)
            ->orderBy('position_id')
            ->orderBy('order')
            ->get();

        foreach ($job_description as &$jd) {
            $jd->subDescription = JobDescription::where('position_id', '=', $position->PosID)
                ->where('head', '=', $jd->id)
                ->where('type', '=', 2)
                ->orderBy('position_id')
                ->orderBy('order')
                ->get();
        }

        return response()->json(['position' => $position, 'jd' => $job_description]);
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
        $execs = tEmployee::select(DB::raw("CASE WHEN eRem = 'Active' THEN RTRIM(wname) ELSE CONCAT(RTRIM(wname), ' - ', 'Inactive') END as wname"), 'EmpID', DB::raw('RTRIM(Positn) as Positn'), DB::raw('RTRIM(Division) as Division'))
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

    public function getStaff(Request $request)
    {
        $level_id = $request->LevelID;
        $empid = $request->EmpID;

        if (($empid) == '' || empty($empid)) {
            return response()->json([], 200);
        }

        try {
            $manager = tEmployee::select('Division', 'Department', 'LevelID')
                ->where('EmpID', $empid)
                ->where('EmpID', '<', 4000)
                ->first();

            $Division = trim($manager->Division);
            $Department = trim($manager->Department);

            if ($manager->LevelID == 2) {
                $level_id = [2, 3, 4];
            } else if ($manager->LevelID == 1) {
                $level_id = [1, 2, 3];
            }

            $staff = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
                ->where('eRem', '=', 'Active')
                ->whereIn('LevelID', $level_id)
                ->where('EmpID', '!=', $empid)
                ->where('EmpID', '<', 4000);

            if ($Division == 'Eternal Gardens - Head Office' && $manager->LevelID >= 2) {
                $staff->where('Division', '=', $Division)
                    ->where('Department', '=', $Department);
            } elseif ($Division == 'KIA - Batangas' || $Division == 'Batangas Ventures' || $manager->LevelID == 1) {
                $staff->where('Division', '=', $Division);
            } else {
                $BR_Location = explode('-', $Division);

                $staff->where('Division', 'LIKE', '%' . $BR_Location[1] . '%');
            }

            $results = $staff
                ->orderBy('wname')
                ->get();


            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong,' . $e->getMessage()], 400);
        }
    }

    public function getApprovers(string $EmpID)
    {
        $approvers = LBUsers::find($EmpID);

        return response()->json([$approvers]);
    }

    public function getHolidays($Division)
    {
        date_default_timezone_set("Asia/Singapore");

        $start = date('Y-m-t', strtotime('last day of -1 month'));
        $end = date('Y-m-d', strtotime('last day of +1 month'));

        $query = DB::table('lbHolCal')
            ->select('CalDesc', 'HCalID', 'Caldate', 'holcode1', 'lbHoliday.HolType')
            ->leftJoin('lbHoliday', 'lbHolCal.holcode1', '=', 'lbHoliday.HolID')
            ->whereBetween('caldate', [$start, $end]);

        if ($Division !== 'Eternal Gardens - Head Office') {
            $query->where(function ($query)  use ($Division) {
                $query->whereNull('Branch')
                    ->orWhere('Branch', '=', $Division);
            });
        }

        $holidays = $query->get();

        return ($holidays);
    }

    public function getSignatoriesForScheletalSched($Department, $branch_details)
    {

        $query = DB::table('tEmployee')
            ->select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), DB::raw('RTRIM(tEmployee.Positn) as Positn'), 'EmpID',)
            ->where('erem', 'Active')
            ->where(function ($query) {
                $query->where('positn', 'like', '%MANAGER%')
                    ->orWhere('positn', 'like', '%Supervisor%')
                    ->orWhere('positn', 'like', '%OFFICER - IN - CHARGE%');
            });

        if ($Department == 'Central Engineering') {
            $query->where('department', $Department)
                ->where('positn', 'like', '%MANAGER%');
        } elseif ($branch_details->BrCode == '000') {
            $query->where(function ($query) {
                $query->where('Division', 'like', '%Cagayan De Oro%')
                    ->orWhere('Division', 'like', '%Opol%');
            });
        } else {

            $branch_loc = explode('-', $branch_details->BrLoc);

            $query->where(function ($query) use ($branch_loc) {
                $query->where('Division', 'like', '%' . ($branch_loc[1] ?? $branch_loc[0]) . '%');
            });
        }

        $signatories = $query
            ->orderBy('Wname')
            ->get();

        return ($signatories);
    }

    public function getAllEmployeesOfBranch($Division)
    {
        $employees = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), DB::raw('RTRIM(tEmployee.Positn) as Positn'), 'EmpID', 'tEmployee.TimeID', DB::raw('RTRIM(lbTimeSched.descript) as descript'))
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tEmployee.TimeID')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $Division)
            ->orderBy('Wname')
            ->get();

        return $employees;
    }
}
