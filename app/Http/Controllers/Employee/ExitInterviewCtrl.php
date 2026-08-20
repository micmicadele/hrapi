<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Services\Employee\ExitInterviewQuestionService;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmploymentHistory;
use App\Models\Employee\ExitInterview;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Services\Common\TransactionHistoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use DateTime;
use Exception;

class ExitInterviewCtrl extends Controller
{
    protected $rules = [
        'Empid' => ['required'],
        'language' => ['required'],
        'email' => ['required'],
        'contact_number' => ['required'],
    ];

    protected $posting_rules = [
        'Empid' => ['required'],
        'language' => ['required'],
        'check1' => ['required'],
        'question3' => ['required', 'min:4', 'max:255'],
        'question4' => ['required', 'min:4', 'max:255'],
        'question5' => ['required', 'min:4', 'max:255'],
        'question6' => ['required', 'min:4', 'max:255'],
        'radio7' => ['required', 'min:2', 'max:255'],
        'radio8' => ['required', 'min:2', 'max:255'],
        'radio9' => ['required', 'min:2', 'max:255'],
        'question10' => ['required', 'min:4', 'max:255'],
        'radio11' => ['required', 'min:2', 'max:255'],
        'radio12' => ['required', 'min:2', 'max:255'],
        'radio13' => ['required', 'min:2', 'max:255'],
        'radio14' => ['required', 'min:2', 'max:255'],
        'question15' => ['required', 'min:4', 'max:255'],
        'question16' => ['required', 'min:4', 'max:255'],
        'radio17' => ['required', 'min:2', 'max:255'],
        'radio19' => ['required', 'min:2', 'max:255'],
        'radio20' => ['required', 'min:2', 'max:255'],
        'question20' => ['required', 'min:4', 'max:255'],
        'radio21' => ['required', 'min:2', 'max:255'],
        'radio22' => ['required', 'min:2', 'max:255'],
        'question22' => ['required', 'min:4', 'max:255'],
        'question23' => ['required', 'min:4', 'max:255'],
        'radio24' => ['required', 'min:2', 'max:255'],
        'radio25' => ['required', 'min:2', 'max:255'],
        'job25' => ['required', 'min:2', 'max:255'],
        'work25' => ['required', 'min:2', 'max:255'],
        'skills25' => ['required', 'min:2', 'max:255'],
        'worker25' => ['required', 'min:2', 'max:255'],
        'leader25' => ['required', 'min:2', 'max:255'],
        'super25' => ['required', 'min:2', 'max:255'],
        'admin25' => ['required', 'min:2', 'max:255'],
        'radio26' => ['required', 'min:2', 'max:255'],
        'radio27' => ['required', 'min:2', 'max:255'],
        'radio28' => ['required', 'min:2', 'max:255'],
        'question29' => ['required', 'min:4', 'max:255'],
        'radio30' => ['required', 'min:2', 'max:255'],
        'radio31' => ['required', 'min:2', 'max:255'],
        'radio32' => ['required', 'min:2', 'max:255'],
        'question33' => ['required', 'min:4', 'max:255'],
        'question34' => ['required', 'min:4', 'max:255'],
        'radio35' => ['required', 'min:2', 'max:255'],
        'radio36' => ['required', 'min:2', 'max:255'],
        'radio37' => ['required', 'min:2', 'max:255'],
        'question38' => ['required', 'min:4', 'max:255'],
        'question39' => ['required', 'min:4', 'max:255'],
    ];

    protected $messages = [
        'min' => 'Please provide proper answers for all the questions.',
        'max' => 'Answers are limited to 255 characters.',
        'required' => 'Please complete the Interview',
        'Empid.required' => 'You are not authorized to do this!',
    ];

    /**
     * Display a listing of the resource.
     */

    public function index($year)
    {
        $data = ExitInterview::select('tEmployee_exit.*', DB::raw('RTRIM(tEmployee.wname) as name'), 'division', 'department', 'positn as position', 'dHired')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
            ->whereYear('tEmployee_exit.separation', '=', $year)
            ->where(DB::raw('COALESCE(tEmployee_exit.final,0)'), '!=', 99)
            ->orderBy('uid', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function show(string $headid, string $empid)
    {
        $head = ExitInterview::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tEmployee.Fname', DB::raw('tEmployee.EMailAddress as email_from_temp'),  DB::raw('tEmployee.mobile as mobile_from_temp'), 'zxbsamt.bsamt', 'tEmployee.Sex', 'tEmployee.Fname', 'tEmployee.levelid', 'tEmployee.separatedate', 'tEmployee.Department', 'tEmployee.Positn', 'tEmployee.Division', DB::raw('CAST(tEmployee.dHired as date) as dHired'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'), DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'), 'tEmployee_exit.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee_exit.Empid')
            ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee_exit.Empid')
            ->where('tEmployee_exit.uid', '=', $headid)
            ->where('tEmployee_exit.Empid', '=', $empid)
            ->where('tEmployee_exit.posted', '!=', 99)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'Data is either non existing or cancelled, please check and try again!'], 400);
        }

        $entry_data = EmploymentHistory::where('Empid', '=', $empid)
            ->orderBy('uid', 'asc')
            ->first();

        $head['entry_salary'] = $entry_data?->Salary ? $entry_data->Salary : 'Not Indicated';
        $head['entry_position'] = $entry_data?->Positn ? trim($entry_data->Positn) : 'Not Indicated';

        $head['lengthofservice'] = $this->getLengthOfService(date('Y-m-d', strtotime($head['dHired'])), date('Y-m-d', strtotime($head['separation'])));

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

    public function update(Request $request, string $headid)
    {

        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->messages);
        } else {
            $validator = Validator::make($request->all(), $this->rules, $this->messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assessment = ExitInterview::find($request->Empid);

        if (empty($assessment) || $assessment->final == 99) {
            return response()->json(['message' => 'Data is either non existing or cancelled, please check and try again!'], 400);
        }

        try {
            $assessment->update($request->all());

            if ($request->is_posting == true) {
                if ($assessment->done == 0) {
                    $assessment->update(['done' => 1] + ['forwardto' => 1578] + ['donedate' => date('Y-m-d h:i:s')]);

                    $hr_personnel = PersonToNotify::where('feature', '=', 5)->first();

                    Notification::create([
                        'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                        'transaction_id' => $headid,
                        'transaction_type' => '6',
                        'remarks' => 'Exit Interview Posted!',
                        'status' => 0,
                    ]);
                }
            }

            return response()->json(['message' => 'Exit Interview answers has been successfully saved'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getPostedExitInterviews($EmpID)
    {
        $data = Notification::select('notifications.id', 'tEmployee_exit.Empid', 'tEmployee.Wname', 'tEmployee.Positn', 'tEmployee.Division', 'tEmployee.separatedate', 'tEmployee.separatereason')
            ->leftJoin('tEmployee_exit', 'notifications.transaction_id', '=', 'tEmployee_exit.Empid')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
            ->where('notifications.transaction_type', 6)
            ->where('notifications.EmpID', $EmpID)
            ->where('notifications.status', 0)
            ->get();

        return response()->json($data);
    }

    public function markInterviewAsRead(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $history_data = (object) [
                    'program_name' => 'PeopleHub Exit Interview',
                    'action_type' => $value['action'] . ' of exit interview notifications ' . date('Y-m-d H:i A'),
                    'UserID' => $request->UserID,
                    'employee' => null,
                ];

                app(TransactionHistoryService::class)->record($history_data);

                $id = $value['id'];

                $notif = Notification::find($id);

                $status = 1;

                $notif->update(['status' => $status]);
            }

            return response()->json(['message' => 'Interviews has been marked as ' . $request->action]);
        } catch (QueryException $e) {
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
            if ($data && $data->final != 99) {
                $data->update(['final' => 99]);

                return response()->json(['message' => 'Exit Interview has been successfully cancelled.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function print(Request $request)
    {
        set_time_limit(0);

        $headid = $request->headid;
        $empid = $request->empid;

        $head = ExitInterview::select(
            DB::raw('RTRIM(tEmployee.Wname) as Wname'),
            'zxbsamt.bsamt',
            'tEmployee.Sex',
            'tEmployee.Fname',
            'tEmployee.Lname',
            DB::raw("CONCAT(LEFT(tEmployee.Mname, 1), '.') AS Mname"),
            'tEmployee.levelid',
            'tEmployee.separatedate',
            'tEmployee.Department',
            'tEmployee.Positn',
            'tEmployee.Division',
            'tEmployee.dHired',
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'),
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'),
            'tEmployee_exit.*',
            'lbBranch.Company',
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tEmployee_exit.Empid')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee_exit.Empid')
            ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee_exit.Empid')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee_exit.uid', '=', $headid)
            ->where('tEmployee_exit.Empid', '=', $empid)
            ->where(DB::raw("COALESCE(tEmployee_exit.final,0)"), '!=', 99)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'Data is either non existing or cancelled, please check and try again!'], 400);
        }

        $entry_data = EmploymentHistory::where('Empid', '=', $empid)
            ->orderBy('uid', 'asc')
            ->first();

        $head->entry_salary = $entry_data->Salary;
        $head->entry_position = $entry_data->Positn;

        $head->lengthofservice = $this->getLengthOfService(date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))), date('Y-m-d', strtotime($head->separation)));

        if (empty($head)) {
            return response()->json(['message' => "Exit Interview does not exist."], 400);
        }

        $pdf = Pdf::loadView('ExitInterview.AnswerSheet.print_ei_answers', ['head' => $head, 'questions' => $this->getInterviewQuestions($head->language)])->setPaper('legal', 'portrait');
        return $pdf->stream('exit_interview_' . $empid . ".pdf"); // ->stream

    }

    public function printBlank(Request $request)
    {
        set_time_limit(0);

        $language = $request->headid;
        $empid = $request->empid;

        $head = EmployeeInformation::select(
            DB::raw('RTRIM(tEmployee.Wname) as Wname'),
            'zxbsamt.bsamt',
            'tEmployee.Sex',
            'tEmployee.Fname',
            'tEmployee.Lname',
            DB::raw("CONCAT(LEFT(tEmployee.Mname, 1), '.') AS Mname"),
            'tEmployee.levelid',
            'tEmployee.separatedate',
            'tEmployee.Department',
            'tEmployee.Positn',
            'tEmployee.Division',
            'tEmployee.dHired',
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Supervisor) as Supervisor'),
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tLBT_Users.Manager) as Manager'),
            'lbBranch.Company',
        )
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
            ->leftJoin('zxbsamt', 'zxbsamt.empid', '=', 'tEmployee.EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $empid)
            ->first();

        if (!empty($head)) {

            $entry_data = EmploymentHistory::where('Empid', '=', $empid)
                ->orderBy('uid', 'asc')
                ->first();

            $head->language = trim($language);
            $head->entry_salary = $entry_data->Salary;
            $head->entry_position = $entry_data->Positn;

            $head->lengthofservice = $this->getLengthOfService(date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))), date('Y-m-d', strtotime($head->separation)));
        } else {
            $head = (object) [
                'Wname' => '',
                'bsamt' => '',
                'Sex' => '',
                'Fname' => '',
                'Lname' => '',
                'Mname' => '',
                'levelid' => 0,
                'separatedate' => '',
                'Department' => '',
                'Positn' => '',
                'Division' => '',
                'dHired' => '',
                'Supervisor' => '',
                'Manager' => '',
                'Company' => 'EGMPC',
                'entry_salary' => '',
                'entry_position' => '',
                'lengthofservice' => '',
                'language' => $language,
                'email' => '',
                'contact_number' => '',
            ];
        }

        $pdf = Pdf::loadView('ExitInterview.AnswerSheet.print_ei_blank', ['head' => $head, 'questions' => $this->getInterviewQuestions($head->language)])->setPaper('legal', 'portrait');
        return $pdf->stream('exit_interview_blank' . ($empid ? ('_' . $empid) : '') . ".pdf"); // ->stream
    }

    public function setInterview(Request $request, string $headid)
    {
        try {
            ExitInterview::where('uid', '=', $headid)
                ->where('Empid', '=', $request->Empid)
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
            ExitInterview::where('uid', '=', $headid)
                ->where('Empid', '=', $empid)
                ->where('final', '!=', 99)
                ->update(['interview_status' => 3] + ['final' => 1] + ['finaldate' => date('Y-m-d h:i:s')]);

            return response()->json(['message' => 'Interview was tagged as done.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getSummaryReportOfReasons(Request $request)
    {
        $start_date = $request->start_date;
        $end_date = $request->end_date;

        $data = ExitInterview::selectRaw(
            "sum(case when check1 = '1' then 1 else 0 end) as health_reason,
            sum(case when check2 = '1' then 1 else 0 end) as another_job,
            sum(case when check3 = '1' then 1 else 0 end) as retirement,
            sum(case when check4 = '1' then 1 else 0 end) as lack_of_promotion,
            sum(case when check5 = '1' then 1 else 0 end) as further_studies,
            sum(case when check6 = '1' then 1 else 0 end) as transpo_diff,
            sum(case when check7 = '1' then 1 else 0 end) as pay_issue,
            sum(case when check8 = '1' then 1 else 0 end) as others,
            STUFF((
                    SELECT
                        CONCAT(CASE WHEN check8 = '1' THEN question1 ELSE '' END, ', ')
                    FROM
                        tEmployee_exit
                    WHERE
                        separation between '" . $start_date . "' and '" . $end_date . "' and check8 = '1'
                    FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'), 1, 2, '') AS concatenated_answers"
        )
            ->whereBetween('separation', [$start_date, $end_date])
            ->where('tEmployee_exit.final', '!=', 99)
            ->first();

        $data->start_date = $start_date;
        $data->end_date = $end_date;

        $pdf = Pdf::loadView('ExitInterview.print_summary_report', ['data' => $data])->setPaper('letter', 'portrait');
        return $pdf->stream('exit_interview_summary_report_' . $start_date . '_' . $end_date . ".pdf"); // ->stream
    }

    private function getInterviewQuestions(string $language): array
    {
        return app(ExitInterviewQuestionService::class)->questionsFor(strtoupper(strtolower($language)));
    }
}
