<?php

namespace App\Services\Common;

use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\BranchLibrary;
use Illuminate\Support\Facades\DB;

class LibraryReferenceService
{
    public function getBranch(string|int|null $branchCode): ?BranchLibrary
    {
        if (blank($branchCode)) {
            return null;
        }

        return BranchLibrary::where('brcode', '=', $branchCode)->first();
    }

    public function getBranchByDivisionName(?string $division): ?BranchLibrary
    {
        if (blank($division)) {
            return null;
        }

        return BranchLibrary::where('BrLoc', '=', $division)->first();
    }

    public function getSkeletalScheduleHolidays(?string $division)
    {
        date_default_timezone_set('Asia/Singapore');

        $start = date('Y-m-t', strtotime('last day of -1 month'));
        $end = date('Y-m-d', strtotime('last day of +1 month'));

        $query = DB::table('lbHolCal')
            ->select('CalDesc', 'HCalID', 'Caldate', 'holcode1', 'lbHoliday.HolType')
            ->leftJoin('lbHoliday', 'lbHolCal.holcode1', '=', 'lbHoliday.HolID')
            ->whereBetween('caldate', [$start, $end]);

        if ($division !== 'Eternal Gardens - Head Office') {
            $query->where(function ($query) use ($division) {
                $query->whereNull('Branch')
                    ->orWhere('Branch', '=', '')
                    ->orWhere('Branch', '=', 'National Holiday')
                    ->orWhere('Branch', '=', $division);
            });
        }

        return $query->get();
    }

    public function getSkeletalScheduleSignatories(?string $department, ?object $branchDetails)
    {
        $query = DB::table('tEmployee')
            ->select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), DB::raw('RTRIM(tEmployee.Positn) as Positn'), 'EmpID')
            ->where('erem', 'Active')
            ->where(function ($query) {
                $query->where('positn', 'like', '%MANAGER%')
                    ->orWhere('positn', 'like', '%Supervisor%')
                    ->orWhere('positn', 'like', '%OFFICER - IN - CHARGE%');
            });

        if ($department === 'Central Engineering') {
            $query->where('department', $department)
                ->where('positn', 'like', '%MANAGER%');
        } elseif (($branchDetails?->BrCode ?? null) === '000') {
            $query->where(function ($query) {
                $query->where('Division', 'like', '%Cagayan De Oro%')
                    ->orWhere('Division', 'like', '%Opol%');
            });
        } else {
            $branchLocation = explode('-', $branchDetails?->BrLoc ?? '');
            $locationKeyword = $branchLocation[1] ?? $branchLocation[0] ?? '';

            $query->where(function ($query) use ($locationKeyword) {
                $query->where('Division', 'like', '%' . $locationKeyword . '%');
            });
        }

        return $query->orderBy('Wname')->get();
    }

    public function getEmployeesOfBranch(?string $division)
    {
        return EmployeeInformation::select(
            DB::raw('RTRIM(tEmployee.Wname) as Wname'),
            DB::raw('RTRIM(tEmployee.Positn) as Positn'),
            'EmpID',
            'tEmployee.TimeID',
            DB::raw('RTRIM(lbTimeSched.descript) as descript')
        )
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tEmployee.TimeID')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $division)
            ->orderBy('Wname')
            ->get();
    }
}
