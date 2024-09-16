<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmploymentRecords;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmploymentRecordsCtrl extends Controller
{
    protected $rules = [
        'EmpId' => ['required',],
        'dFrom' => ['required'],
        'CoName'  => ['required'],
        'division' => ['required'],
        'Department' => ['required'],
        'Positn' => ['required'],
        'Salary' => ['required'],
        'Remarks' => ['required'],
    ];

    protected $messages = [
        'EmpId.required' => 'Please indicate employee!',
        'dFrom.required' => 'Please indicate date of recognition/award',
        'CoName.required' => 'Please indicate company name!',
        'division.required' => 'Please indicate division!',
        'Department.required' => 'Please indicate department!',
        'Positn.required' => 'Please indicate position!',
        'Salary.required' => 'Please indicate salary!',
        'Remarks.required' => 'Please indicate remarks!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($EmpID)
    {
        $data = EmploymentRecords::selectRaw(
            "
                tEmployment.uid,
                tEmployment.EmpId,
                CAST(tEmployment.dFrom as date) as dFrom,
                RTRIM(tEmployment.CoName) as CoName,
                RTRIM(tEmployment.division) as division,
                RTRIM(tEmployment.Department) as Department,
                RTRIM(tEmployment.Positn) as Positn,
                RTRIM(tEmployment.Remarks) as Remarks,
                CASE
                WHEN tEmployee.LevelID <= 2 THEN tEmployment.Salary
                ELSE 0 END as Salary_to_Show"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployment.EmpId')
            ->where('tEmployment.EmpId', '=', $EmpID)
            ->where('tEmployment.edited', '=', '0')
            ->orderBy('tEmployment.uid', 'asc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //save
        $history_data = (object) [
            'program_name' => 'HRv2',
            'action_type' => 'Employment Record Entry for ID # ' . $request->EmpId,
            'UserID' => $request->UserID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            EmploymentRecords::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'lastupdated' => $request->UserID,
                    'lastupdatedon' => date('Y-m-d H:i:s'),
                ]
            );

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            
            return response()
                ->json(['message' => "You have successfully saved the employee record!"]);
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
    public function destroy(string $id, $UserID)
    {
        //
        $record = EmploymentRecords::find($id);

        if (!empty($record)) {

            $record->update([
                'edited' => 'DELETED',
                'lastupdated' => $UserID,
                'lastupdatedon' => date('Y-m-d H:i:s')
            ]);

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'Employment Record Removal for ID # ' . $record?->EmpId . ' and UID # ' . $id,
                'UserID' => $UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            return response()->json(['message' => 'Deleted the record successfully!']);
        }

        return response()->json(['message' => 'Record was not found, failed to remove record!'], 400);
    }
}
