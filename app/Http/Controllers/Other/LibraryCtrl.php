<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Services\Common\LibraryReferenceService;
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
        return app(LibraryReferenceService::class)->getBranch($brcode);
    }

    public function getBranchByDivName($BrLoc)
    {
        return app(LibraryReferenceService::class)->getBranchByDivisionName($BrLoc);
    }

    public function getActiveEmployees(Request $request, $type)
    {
        $employees = tEmployee::select(
            DB::raw("CASE WHEN eRem = 'Active' THEN RTRIM(wname) ELSE CONCAT(RTRIM(wname), ' - ', 'Inactive') END as wname"),
            'EmpID',
            'Positn',
            'LevelID as Level',
            (DB::raw('RTRIM(eRem) as eRem')),
            DB::raw("
        CASE
           WHEN LevelID = 4.1 THEN 'Consultant'
            WHEN LevelID = 4 THEN 'Rank & File'
            WHEN LevelID = 3 THEN 'Supervisor'
            WHEN LevelID = 2 THEN 'Manager'
            WHEN LevelID = 1 THEN 'Executive'
            ELSE 'Not Defined'
        END AS LevelID
    "),
            DB::raw('RTRIM(Division) as Division'),
            (DB::raw('RTRIM(PinCde) as PinCde'))
        );

        if ($type == 'Active') {
            $employees->where('eRem', '=', 'Active');
        }

        if ($request->filled('Department')) {
            $employees->whereRaw('LTRIM(RTRIM(Department)) = ?', [trim($request->Department)]);
        }

        $data = $employees->whereNotBetween('EmpID', [4000, 20014])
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
        $query = tEmployee::select(DB::raw('RTRIM(Wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $request->Branches);

        if ($request->PayFreq) {
            $query->where('PayFreq', '=', $request->PayFreq);
        }

        $employees = $query->where('EmpID', '<', 4000)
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

    public function getEvaluators()
    {
        $evaluators = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where('eRem', '=', 'Active')
            ->orderBy('wname')
            ->get();

        return response()->json($evaluators);
    }

    public function getFinalEvaluators()
    {
        $evaluators = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID')
            ->where(function ($query) {
                $query->where('eRem', '=', 'Active')
                    ->whereBetween('LevelID', [1, 3]);
            })
            ->orWhereIn('EmpID', [386, 554])
            ->orderBy('wname')
            ->get();

        return response()->json($evaluators);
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
                $level_id = [2, 3, 4, 4.1];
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
        return app(LibraryReferenceService::class)->getSkeletalScheduleHolidays($Division);
    }

    public function getSignatoriesForScheletalSched($Department, $branch_details)
    {
        return app(LibraryReferenceService::class)->getSkeletalScheduleSignatories($Department, $branch_details);
    }

    public function getAllEmployeesOfBranch($Division)
    {
        return app(LibraryReferenceService::class)->getEmployeesOfBranch($Division);
    }
}
