<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\Libraries\BranchLibrary;
use App\Models\Tasks\EmployeeEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TemporaryBranchAssignmentCtrl extends Controller
{
    protected $rules = [
        'EmpID' => ['required'],
        'From' => ['required', 'date'],
        'Division' => ['required', 'string'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please select an Employee!',
        'From.required' => 'Please indicate date!',
        'Division.required' => 'Please indicate Division!',
    ];

    public function getDataHR($year)
    {
        $data = TemporaryBranchAssignment::select('tbl_temporary_branch.id', 'tEmployee.EmpID', 'tEmployee.Wname', 'tbl_temporary_branch.Division', 'From', 'To', 'Remarks', 'status')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_temporary_branch.EmpID')
            ->whereYear('From', $year)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($data);
    }

    public function getDataNonHR($year, $UserID)
    {
        $Requestor = EmployeeInformation::select('Department')
            ->where('EmpID', $UserID)
            ->first();

        $data = TemporaryBranchAssignment::select('tbl_temporary_branch.id', 'tEmployee.EmpID', 'tEmployee.Wname', 'tbl_temporary_branch.Division', 'From', 'To', 'Remarks', 'status')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_temporary_branch.EmpID')
            ->where('tEmployee.Department', trim($Requestor->Department))
            ->whereYear('From', $year)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'Temporary Branch Assignment',
            'action_type' => 'Save Temporary Branch Assignment of employee # ' . $request->EmpID . ' on ' . $request->From . ' to ' . $request->To . ' at ' . $request->Division,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        DB::beginTransaction();
        try {

            $check_if_existing = $this->checkIfDuplicate($request->all(), 0);

            if (!empty($check_if_existing)) {
                return $check_if_existing;
            }
            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $branch_manager = EmployeeInformation::select('EmpID')
                ->where('Division', '=', $request->Division)
                ->where('eRem', '=', 'Active')
                ->whereIn('LevelID', [1, 2])
                ->where('Positn', 'LIKE', '%MANAGER%')
                ->first();

            $approvers = EmployeeEnrollment::find($request->EmpID);

            TemporaryBranchAssignment::create($request->all() + ['previous_approver' => $approvers?->Manager]);

            $is_DefinedBranch = BranchLibrary::where('BrLoc', $request->Division)->first();

            if (!empty($branch_manager) && !empty($is_DefinedBranch)) {
                $approvers->update(['Manager' => $branch_manager->EmpID]);
            }

            DB::commit();
            return response()
                ->json(['message' => "Data has been saved!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = TemporaryBranchAssignment::select(
            'tbl_temporary_branch.id',
            'tEmployee.EmpID',
            'tEmployee.Wname',
            'tbl_temporary_branch.Division',
            'tbl_temporary_branch.From',
            'tbl_temporary_branch.To',
            'Remarks'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_temporary_branch.EmpID')
            ->where('tbl_temporary_branch.id', '=', $id)
            ->first();

        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $history_data = (object) [
            'program_name' => 'Temporary Branch Assignment',
            'action_type' => 'Update Temporary Branch Assignment of employee # ' . $request->EmpID . ' on ' . $request->From . ' to ' . $request->To . ' at ' . $request->Division,
            'UserID' => $request->UserID,
            'employee' => $request->EmpID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        DB::beginTransaction();
        try {

            $check_if_existing = $this->checkIfDuplicate($request->all(), $id);

            if (!empty($check_if_existing)) {
                return $check_if_existing;
            }

            $details = TemporaryBranchAssignment::find($id);

            if (empty($details)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID does not exist.'
                ]);
            }

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $branch_manager = EmployeeInformation::select('EmpID')
                ->where('Division', '=', $request->Division)
                ->where('eRem', '=', 'Active')
                ->whereIn('LevelID', [1, 2])
                ->where('Positn', 'LIKE', '%MANAGER%')
                ->first();

            $is_DefinedBranch = BranchLibrary::where('BrLoc', $request->Division)->first();

            $approvers = EmployeeEnrollment::find($request->EmpID);

            if ($request->EmpID != $details->EmpID) {
                $details->update($request->all() + ['previous_approver' => $approvers?->Manager]);
            } else {
                $details->update($request->all());
            }

            if (!empty($branch_manager) && !empty($is_DefinedBranch)) {

                $approvers->update(['Manager' => $branch_manager->EmpID]);
            }


            DB::commit();
            return response()
                ->json(['message' => "Update successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {

        $data = TemporaryBranchAssignment::find($id);

        try {
            if (!empty($data)) {

                $approvers = EmployeeEnrollment::find($data->EmpID);

                if (!is_null($data->previous_approver)) {
                    $approvers->update(['Manager' => $data?->previous_approver]);
                }

                $data->delete();

                DB::commit();
                return response()->json(['message' => 'Data has been deleted.']);
            } else {
                return response()->json(['message' => 'No Data Found, Action has been cancelled.']);
            }
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function tagAsDone(string $id, string $end_date)
    {

        $data = TemporaryBranchAssignment::find($id);

        try {
            if (!empty($data)) {
                $From = date('Y-m-d', strtotime($data->From));
                $To = date('Y-m-d', strtotime($end_date));

                if ($From > $To) {
                    return response()->json(['message' => 'Invalid Date, return date is less than assignment start.'], 400);
                }

                $data->update(['status' => 1, 'To' => $To]);

                $approvers = EmployeeEnrollment::find($data->EmpID);

                if (!is_null($data->previous_approver)) {

                    $approvers->update(['Manager' => $data?->previous_approver]);
                }

                DB::commit();
                return response()->json(['message' => 'Branch assignment has been tagged as Done.']);
            } else {
                return response()->json(['message' => 'No Data Found, Action has been cancelled.'], 400);
            }
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkIfDuplicate(array $data, $id)
    {
        $is_existing = TemporaryBranchAssignment::select('EmpID')
            ->whereBetween('From', [$data['From'], $data['To']])
            ->whereBetween('To', [$data['From'], $data['To']])
            ->where('EmpID', '=', $data['EmpID'])
            ->whereIn('EmpID', [0])
            ->where('id', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
