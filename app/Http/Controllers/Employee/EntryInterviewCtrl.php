<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee\EntryInterview;
use App\Models\Employee\EntryInterviewAnswers;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EntryInterviewCtrl extends Controller
{
    protected $rules = [
        'empId' => ['required'],
    ];

    protected $messages = [
        'empId.required' => 'Please select an Employee!',
    ];

    protected $update_rules = [
        'entry_interview_head_id' => ['required'],
        'empid' => ['required'],
    ];

    protected $update_messages = [
        'entry_interview_head_id.required' => 'This Interview does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];

    protected $posting_rules = [
        'entry_interview_head_id' => ['required'],
        'empid' => ['required'],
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
        'entry_interview_head_id.required' => 'This Interview does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];


    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = EntryInterview::select('tEmployee.wname', 'tEmployee.dHired', 'tbl_entry_interview.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tbl_entry_interview.empId')
            ->orderBy('EmpID', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'empId' => $request->empId,

        ];

        $is_existing = $this->checkForDuplicate($data);

        if ($is_existing) {
            return response()->json(['message' => 'Entry Interview for this employee was already scheduled or finished.'], 400);
        }

        try {
            $head = EntryInterview::create($request->all());

            if ($head) {
                EntryInterviewAnswers::create(['entry_interview_head_id' => $head->id] + ['empid' => $request->empId]);
            }

            return response()->json(['message' => 'Entry Interview for this employee has been set.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkForDuplicate(object $data)
    {
        $is_existing = EntryInterview::where('empId', '=', $data->empId)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $headid, string $empid)
    {
        $head = EntryInterview::select('tEmployee.Wname', 'tEmployee.Fname', 'tEmployee.Department', 'tEmployee.Positn', 'tbl_entry_interview.language', 'tEmployee.Division', 'tEmployee.dHired', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'entry_interview_answers.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tbl_entry_interview.empId')
            ->leftJoin('entry_interview_answers', 'entry_interview_answers.entry_interview_head_id', '=', 'tbl_entry_interview.id')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tbl_entry_interview.empId')
            ->where('tbl_entry_interview.id', '=', $headid)
            ->where('tbl_entry_interview.empId', '=', $empid)
            ->where('tbl_entry_interview.status', '=', 0)
            ->first();


        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "You're not supposed to be here."], 400);
    }


    public function print(string $headid)
    {
        $head = EntryInterview::select('tEmployee.Wname', 'tEmployee.Department', 'tEmployee.Positn', 'tbl_entry_interview.language', 'tEmployee.Division', 'tEmployee.dHired', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'entry_interview_answers.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tbl_entry_interview.empId')
            ->leftJoin('entry_interview_answers', 'entry_interview_answers.entry_interview_head_id', '=', 'tbl_entry_interview.id')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tbl_entry_interview.empId')
            ->where('tbl_entry_interview.id', '=', $headid)
            ->where('tbl_entry_interview.status', '!=', 0)
            ->first();


        if (!empty($head)) {
            return response()->json($head, 200);
        }

        return response()->json(['message' => "Entry Interview is not yet posted."], 400);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $headid)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->posting_messages);
        } else {
            $validator = Validator::make($request->all(), $this->update_rules, $this->update_messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assessment = EntryInterviewAnswers::where('entry_interview_head_id', '=', $headid)
            ->where('empid', '=', $request->empid)
            ->first();

        try {
            //update language
            EntryInterview::where('id', '=', $headid)
                ->where('empId', '=', $request->empid)
                ->update(['language' => $request->language]);

            $assessment->update($request->all());

            if ($request->is_posting == true) {
                $assessment_head = EntryInterview::find($headid);
                if (!empty($assessment_head)) {
                    if ($assessment_head->status == 0) {
                        $assessment_head->update(['status' => 1] + ['date_answered' => date('Y-m-d')]);

                        $hr_personnel = PersonToNotify::where('feature', '=', 4)->first();

                        Notification::create([
                            'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                            'transaction_id' => $headid,
                            'transaction_type' => '5',
                            'remarks' => 'Entry Interview Posted!',
                            'status' => 0,
                        ]);
                    }
                }
            }

            return response()->json(['message' => 'Entry Interview answers has been successfully saved'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function setInterview(Request $request, string $headid)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        try {
            EntryInterview::where('id', '=', $headid)
                ->where('empId', '=', $request->empId)
                ->update(
                    ['zoom_link' => $request->zoom_link] +
                        ['interview_status' => $request->interview_type] +
                        ['interview_date' => date('Y-m-d', strtotime($request->interview_date_time))] +
                        ['interview_date_time' => date('Y-m-d H:i:s', strtotime($request->interview_date_time))]
                );

            return response()->json(['message' => ($request->interview_type == 1 ? 'Zoom' : 'Face to Face') . ' interview was set.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function tagInterviewAsFinished(string $headid, string $empid)
    {
        try {
            //update language
            EntryInterview::where('id', '=', $headid)
                ->where('empId', '=', $empid)
                ->update(['interview_status' => 3] + ['status' => 2]);

            return response()->json(['message' => 'Interview was tagged as done.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
