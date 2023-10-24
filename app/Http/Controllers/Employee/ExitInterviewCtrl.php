<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmploymentHistory;
use App\Models\Employee\ExitInterview;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use DateTime;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ExitInterviewCtrl extends Controller
{
    protected $rules = [

    ];

    protected $posting_rules = [
        'Empid' => ['required'],
        'Q1' => ['required', 'max:255'],
        'Q2' => ['required', 'max:255'],
        'Q3' => ['required', 'max:255'],
        'Q4' => ['required', 'max:255'],
        'Q5' => ['required', 'max:255'],
        'Q6' => ['required', 'max:255'],
        'Q7' => ['required', 'max:255'],
        'Q8' => ['required', 'max:255'],
        'Q9' => ['required', 'max:255'],
        'Q10' => ['required', 'max:255'],
    ];

    protected $posting_messages = [
        'max' => 'Answers are limited to 255 characters.',
        'required' => 'Please complete the Interview',
        'Empid.required' => 'You are not authorized to do this!',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = ExitInterview::select('tEmployee_exit.*', DB::raw('RTRIM(tEmployee.wname) as name'), 'division', 'department', 'positn as position', 'dHired')
        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
        ->orderBy('uid', 'desc')
        ->get();

        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

    }

    /**
     * Display the specified resource.
     */
    public function show(string $headid, string $empid)
    {
        $head = ExitInterview::select('tEmployee.Wname', 'zxbsamt.bsamt', 'tEmployee.Sex', 'tEmployee.Fname', 'tEmployee.levelid', 'tEmployee.separatedate', 'tEmployee.Department', 'tEmployee.Positn', 'tEmployee.Division', DB::raw('CAST(tEmployee.dHired as date) as dHired'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'tEmployee_exit.*')
        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
        ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee_exit.Empid')
        ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee_exit.Empid')
        ->where('tEmployee_exit.uid', '=', $headid)
        ->where('tEmployee_exit.Empid', '=', $empid)
        ->where('tEmployee_exit.posted', '=', 1)
        ->first();

        $entry_data = EmploymentHistory::where('Empid', '=', $empid)
        ->orderBy('uid', 'asc')
        ->first();

        $head->entry_salary = $entry_data->Salary;
        $head->entry_position = $entry_data->Positn;

        $head->lengthofservice = $this->getLengthOfService($head->dHired, $head->separation);

        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "You're not supposed to be here."], 400);
    }

    public function getLengthOfService($date1, $date2)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        return $diff->y . ' year(s)' . ' and ' . $diff->m . ' month(s)';
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->posting_messages);
        } else {
            $validator = Validator::make($request->all(), $this->rules, $this->posting_messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assessment = ExitInterview::find($request->Empid);

        try {

            $assessment->update($request->all());

            if ($request->is_posting == true) {

                if (!empty($assessment_head)) {
                    if ($assessment->done == 0) {
                        $assessment->update(['done' => 1] + ['donedate' => date('Y-m-d h:i:s')]);

                        $hr_personnel = PersonToNotify::where('feature', '=', 5)->first();

                        Notification::create([
                            'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                            'transaction_id' => $request->Empid,
                            'transaction_type' => '6',
                            'remarks' => 'Exit Interview Posted!',
                            'status' => 0,
                        ]);
                    }
                }
            }

            return response()->json(['message' => 'Exit Interview answers has been successfully saved'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $data = ExitInterview::find($id);
        try {
            if ($data) {
                $data->delete();

                return response()->json(['message' => 'Exit Interview has been successfully removed.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function print(string $headid)
    {
        $head = ExitInterview::select('tEmployee.Wname', 'tEmployee.EmpID as Employee_ID', 'tEmployee.Department', 'tEmployee.Positn', 'tEmployee.Division', 'tEmployee.dHired', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'tEmployee_exit.*')
        ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
        ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee_exit.Empid')
        ->where('tEmployee_exit.uid', '=', $headid)
        ->first();

        $EmploymentHist = EmploymentHistory::where('EmpId', '=', $head->Employee_ID)->orderBy('uid', 'asc')->first();

        $head->EmploymentHistory = $EmploymentHist;

        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "Exit Interview does not exist."], 400);
    }
}
