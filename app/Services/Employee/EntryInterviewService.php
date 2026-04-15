<?php

namespace App\Services\Employee;

use App\Models\Employee\EntryInterview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class EntryInterviewService
{
    public function getActiveInterviewDetails(string|int|null $headId, string|int|null $employeeId): ?object
    {
        if (blank($headId) || blank($employeeId)) {
            return null;
        }

        return $this->baseDetailsQuery()
            ->where('tbl_entry_interview.id', '=', $headId)
            ->where('tbl_entry_interview.empId', '=', $employeeId)
            ->where('tbl_entry_interview.status', '=', 0)
            ->first();
    }

    public function getPostedInterviewDetails(string|int|null $headId): ?object
    {
        if (blank($headId)) {
            return null;
        }

        return $this->baseDetailsQuery()
            ->where('tbl_entry_interview.id', '=', $headId)
            ->where('tbl_entry_interview.status', '!=', 0)
            ->first();
    }

    private function baseDetailsQuery(): Builder
    {
        return EntryInterview::select(
            'tEmployee.Wname',
            'tEmployee.Fname',
            'tEmployee.Department',
            'tEmployee.Positn',
            'tbl_entry_interview.language',
            'tEmployee.Division',
            'tEmployee.dHired',
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'),
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'),
            'entry_interview_answers.*'
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tbl_entry_interview.empId')
            ->leftJoin('entry_interview_answers', 'entry_interview_answers.entry_interview_head_id', '=', 'tbl_entry_interview.id')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tbl_entry_interview.empId');
    }
}
