<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\QuestionnaireBody;
use App\Models\Libraries\TrainingDirectory;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\Tasks\TrainingAndEval;
use App\Models\Tasks\TrainingAndEvalAnswers;
use App\Models\Tasks\TrainingAndEvalBody;
use App\Models\Tasks\TrainingBond;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Arr;

class TrainingAndEvaluation extends Controller
{
    protected $rules = [
        'head' => [
            'event_name' => ['required', 'string'],
            'event_date_time' => ['required'],
            'event_date_time_end' => ['required'],
            'type_of_event' => ['required', 'numeric'],
            'location' => ['required', 'string'],
            'questionnaire_id' => ['required'],
            'Trainor' => ['required'],
        ],
        'body' => [
            'answer' => ['required', 'string', 'max:255'],
        ]
    ];

    protected $messages = [
        'event_name.required' => 'Please indicate event name!',
        'event_date_time.required' => 'Please indicate date and time of event!',
        'event_date_time_end.required' => 'Please indicate date and time of event!',
        'type_of_event.required' => 'Please indicate event type!',
        'location.required' => 'Please indicate event location!',
        'Trainor.required' => 'Please indicate trainor!',
        'questionnaire_id.required' => 'Please indicate which questionnaire to use!',
        //
        'answer.required' => 'Please complete the form!',
        'event_id.required' => 'This feedback form does not exist!',
        'empid.required' => 'You are not authorized to do this!',
        'min' => 'Please complete the feedback form, kindly check your scores/comments.',
        'max' => 'Please enter a valid score/comment on the feedback form, kindly check your scores/comments.'
    ];

    public function index($year)
    {
        $data = TrainingAndEval::orderBy('event_id', 'desc')
            ->whereYear('event_date_time', $year)
            ->get();

        if (count($data) > 0) {
            foreach ($data as $value) {
                $attendees = TrainingAndEvalBody::select(
                    'lbBranch.BrCode',
                    'lbBranch.BrLoc',
                    DB::raw('COUNT(table_training_and_eval_body.event_id) as total_attendees'),
                )
                    ->leftJoin('lbBranch', 'lbBranch.BrCode', '=', 'table_training_and_eval_body.BrCode')
                    ->where('table_training_and_eval_body.event_id', $value['event_id'])
                    ->orderBy('lbBranch.BrLoc')
                    ->groupBy('lbBranch.BrCode', 'lbBranch.BrLoc')
                    ->get();

                $value['attending_branches'] = $attendees;
            }
        }

        return response()->json($data);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules['head'], $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'event_name' => $request->event_name,
            'event_date_time' => $request->event_date_time,
            'location' => $request->location,
        ];

        if (empty($request?->event_id)) {
            $is_existing = $this->checkForDuplicate($data);

            if ($is_existing) {
                return response()->json(['message' => 'This event has already been set.'], 400);
            }
        }

        try {
            $trainor = TrainingDirectory::find($request->Trainor);

            if (empty($trainor)) {
                return response()->json(['message' => 'Speaker/Host is not registered in our directory.'], 400);
            }

            $branches_arr = '';

            if ($request->selected_attendees == 0 && empty($request->Branch)) {

                return response()->json(['message' => 'Please indicate branch/attendees!'], 400);
            }

            $request['speaker'] = $trainor->trainor_name;
            $request['speaker_designation'] = $trainor->specialization;

            $head = TrainingAndEval::create(
                $request->except(['Trainor', 'Branches'])
            );

            if (!empty($head)) {

                $event_date = date('Y-m-d', strtotime($request->event_date_time));

                if (!empty($request->Branch)) {
                    foreach ($request->Branch as $branch) {

                        $attendees = EmployeeInformation::select('EmpID')
                            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
                            ->where('EmpID', '<', 4000)
                            ->where('eRem', 'Active')
                            ->where(function ($query) use ($event_date) {
                                $query->where('tEmployee.separatedate', '=', null)
                                    ->orWhereDate('tEmployee.separatedate', '>', $event_date);
                            })
                            ->where('lbBranch.BrCode', $branch)
                            ->get();

                        if (count($attendees) > 0) {
                            $this->addAttendeesFromBranchSelection($attendees, $request, $head, $branch, $trainor);
                        }
                        //end
                    }
                } else {
                    //get attendees
                    foreach ($request->selected_attendees as $emps) {

                        $attendee = EmployeeInformation::select('EmpID', 'BrCode')
                            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
                            ->where('EmpID', '=', $emps['EmpID'])
                            ->where('eRem', 'Active')
                            ->where(function ($query) use ($event_date) {
                                $query->where('tEmployee.separatedate', '=', null)
                                    ->orWhereDate('tEmployee.separatedate', '>', $event_date);
                            })
                            ->first();

                        if (!empty($attendee)) {
                            $this->addAttendeesFromEESelection($emps, $request, $head, $attendee->BrCode, $trainor);
                        }
                        //end
                    }
                }
            }

            return response()->json(['message' => 'Training/Event has been profiled.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function addAttendeesFromEESelection($attendee, $request, $head, $branch, $trainor)
    {
        $req = [
            'event_id' => $head->event_id,
            'empid' => $attendee['EmpID'],
            'BrCode' => $branch,
        ];

        TrainingAndEvalBody::create($req);

        $bond_details = (array) [
            'EmpID' => $attendee['EmpID'],
            'SemDateFrom' => $request->event_date_time,
            'SemDateTo' => $request->event_date_time_end,
            'Subject' => $head->event_name,
            'SemTitle' => $head->event_name,
            'Address' =>  $request->location,
            'Trainingcenter' => $request->type_of_event == 1 ? 'Via Zoom' : 'Face to Face',
            'Remarks' => $request->bond_details['Remarks'],
            'Speaker' => $trainor->trainor_name,
            'StartBond' => $request->bond_details['StartBond'],
            'EndBond' => $request->bond_details['EndBond'],
            'Reportdate' =>  $request->bond_details['Reportdate'],
            'Amount' => $request->bond_details['Amount'],
            'copy' => $request->bond_details['copy'],
        ];

        if ($request->with_bond != true || ($request->with_bond == true && $attendee['exclude_bond'])) {
            $bond_details['StartBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
            $bond_details['EndBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
        }

        $this->addBond($bond_details);
    }

    public function addAttendeesFromBranchSelection($attendees, $request, $head, $branch, $trainor)
    {
        foreach ($attendees as $ee) {
            $req = [
                'event_id' => $head->event_id,
                'empid' => $ee->EmpID,
                'BrCode' => $branch,
            ];

            TrainingAndEvalBody::create($req);

            $bond_details = (array) [
                'EmpID' => $ee->EmpID,
                'SemDateFrom' => $request->event_date_time,
                'SemDateTo' => $request->event_date_time_end,
                'Subject' => $head->event_name,
                'SemTitle' => $head->event_name,
                'Address' =>  $request->location,
                'Trainingcenter' => $request->type_of_event == 1 ? 'Via Zoom' : 'Face to Face',
                'Remarks' => $request->bond_details['Remarks'],
                'Speaker' => $trainor->trainor_name,
                'StartBond' => $request->bond_details['StartBond'],
                'EndBond' => $request->bond_details['EndBond'],
                'Reportdate' =>  $request->bond_details['Reportdate'],
                'Amount' => $request->bond_details['Amount'],
                'copy' => $request->bond_details['copy'],
            ];

            if ($request->with_bond != true || ($request->with_bond == true && $ee->exclude_bond)) {
                $bond_details['StartBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
                $bond_details['EndBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
            }

            $this->addBond($bond_details);
        }
    }

    public function determineUIDSemAttend()
    {
        $id = TrainingBond::max(DB::raw('CAST(uid as int)'));

        return floatval($id) + 1;
    }

    public function addBond($req)
    {
        TrainingBond::create(
            $req
        );
    }

    public function checkForDuplicate(object $data)
    {
        $is_existing = TrainingAndEval::where('event_name', '=', $data->event_name)
            ->where('event_date_time', '=', $data->event_date_time)
            ->where('location', '=', $data->location)
            ->where('status', '=', 0)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    public function show(string $event_id, string $empid)
    {
        $data = TrainingAndEval::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tEmployee.Division', 'table_training_and_eval_head.event_name', 'table_training_and_eval_head.event_date_time', 'table_training_and_eval_head.location', 'table_training_and_eval_head.questionnaire_id', 'table_training_and_eval_head.speaker', 'table_training_and_eval_head.speaker_designation', 'table_training_and_eval_head.location', 'tEmployee.positn as position', 'table_training_and_eval_body.*')
            ->join('table_training_and_eval_body', 'table_training_and_eval_body.event_id', '=', 'table_training_and_eval_head.event_id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'table_training_and_eval_body.empid')
            ->where('table_training_and_eval_head.event_id', '=', $event_id)
            ->where('table_training_and_eval_body.empid', '=', $empid)
            ->first();

        if (empty($data)) {
            return response(['message' => 'Training not found!'], 400);
        }

        if ($data->status == 1) {
            return response(['message' => 'Training is already posted!'], 400);
        }

        $body = QuestionnaireBody::select(
            'tbl_questionnaire_body.question',
            'tbl_questionnaire_body.type',
            'tbl_questionnaire_body.options',
            'tbl_questionnaire_body.order',
            'tbl_questionnaire_body.category',
            'tbl_questionnaire_body.categoryReference',
            DB::raw('tbl_questionnaire_body.id as question_body_id'),
            DB::raw("'' as answer"),
            DB::raw("'" . $data->id . "' as training_body_id"),
            DB::raw("tbl_questionnaire_body.head_uid as question_head_id")
        )
            ->where('tbl_questionnaire_body.head_uid', '=', $data->questionnaire_id)
            ->orderBy('order', 'asc')
            ->get()
            ->toArray();

        $all = $body;

        $new_body = [];

        $new_body  = array_map(function ($item) {
            $item['qType'] = $item['category'];
            return $item;
        }, array_filter($body, function ($item) {
            return $item['category'] == 1 || $item['category'] == 2;
        }));

        foreach ($new_body  as &$main) {
            foreach ($all as $sub) {
                if ($sub['category'] == 3 && $sub['categoryReference'] == $main['question_body_id']) {
                    if (!isset($main['sub_questions'])) {
                        $main['sub_questions'] = [];
                    }
                    $main['sub_questions'][] = $sub;
                }
            }
            unset($main); // Unset reference to avoid side effects
        }

        foreach ($new_body as &$value) {
            //
            if ($value['qType'] == 2) {
                foreach ($value['sub_questions'] as &$sub_question) {
                    $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                        ->where('table_training_and_eval_evaluation.question_body_id', '=', $sub_question['question_body_id'])
                        ->where('table_training_and_eval_evaluation.question_head_id', '=', $sub_question['question_head_id'])
                        ->where('table_training_and_eval_evaluation.training_body_id', '=', $data->id)
                        ->first();

                    $sub_question['answer'] = $answer->answer ?? '';
                }
                continue;
            }

            $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                ->where('table_training_and_eval_evaluation.question_body_id', '=', $value['question_body_id'])
                ->where('table_training_and_eval_evaluation.question_head_id', '=', $value['question_head_id'])
                ->where('table_training_and_eval_evaluation.training_body_id', '=', $data->id)
                ->first();

            $value['answer'] = $answer->answer ?? '';
        }

        $data->question = $new_body;

        return response()->json($data, 200);
    }

    public function getEvent(string $event_id)
    {
        $data = TrainingAndEval::select('*')
            ->where('event_id', '=', $event_id)
            ->first();

        return response()->json($data, 200);
    }

    public function update(Request $request, string $event_id)
    {
        $head = TrainingAndEval::find($event_id);

        if (empty($head)) {
            return response()->json(['message' => 'Failed to remove training, no data was found. Please try again!'], 400);
        }

        foreach ($request->question as $value) {

            if ($value['qType'] == 2) {
                foreach ($value['sub_questions'] as $sub_question) {
                    $validator = Validator::make($sub_question, $this->rules['body'], $this->messages);

                    if ($validator->fails()) {
                        return response()->json(['message' => $validator->errors()->first()], 400);
                    }
                }
                continue;
            }

            $validator = Validator::make($value, $this->rules['body'], $this->messages);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }
        }

        try {

            foreach ($request->question as $value) {
                //answers

                $training_answers = TrainingAndEvalAnswers::where('training_body_id', $value['training_body_id'])
                    ->where('question_head_id', $value['question_head_id'])
                    ->where('question_body_id', $value['question_body_id']);

                if ($value['qType'] == 2) {

                    foreach ($value['sub_questions'] as $sub_question) {

                        $check = (clone $training_answers)->first();

                        if (empty($check)) {
                            TrainingAndEvalAnswers::create(
                                [
                                    'question_head_id' => $sub_question['question_head_id'],
                                    'question_body_id' => $sub_question['question_body_id'],
                                    'training_body_id' => $sub_question['training_body_id'],
                                    'answer' =>  $sub_question['answer']
                                ]
                            );
                        } else {
                            (clone $training_answers)->update([
                                'answer' =>  $sub_question['answer']
                            ]);
                        }
                    }
                    continue;
                }

                $check = (clone $training_answers)->first();

                if (empty($check)) {
                    TrainingAndEvalAnswers::create(
                        [
                            'question_head_id' => $value['question_head_id'],
                            'question_body_id' => $value['question_body_id'],
                            'training_body_id' => $value['training_body_id'],
                            'answer' =>  $value['answer']
                        ]
                    );
                } else {
                    (clone $training_answers)->update([
                        'answer' =>  $value['answer']
                    ]);
                }
            }

            //tag status
            $tag = TrainingAndEvalBody::find($request->id);
            $tag->update(['status' => 1, 'comments' => $request->comments]);

            $assessment_head = TrainingAndEval::find($event_id);
            if (!empty($assessment_head)) {
                $check_if_posted = TrainingAndEvalBody::where('event_id', '=', $event_id)
                    ->where('status', '=', 0)
                    ->get();

                if (count($check_if_posted) == 0) {
                    $assessment_head->update(['status' => 1]);

                    $hr_personnel = PersonToNotify::where('feature', '=', 6)->first();

                    Notification::create([
                        'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                        'transaction_id' => $event_id,
                        'transaction_type' => '9',
                        'remarks' => 'Training and Evaluation forms has been posted!',
                        'status' => 0,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['message' => 'Feedback scores has been successfully saved'], 200);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getBranches(string $event_id)
    {
        $branches = TrainingAndEvalBody::select('lbBranch.BrCode', 'lbBranch.BrLoc')
            ->leftJoin('lbBranch', 'lbBranch.BrCode', 'table_training_and_eval_body.BrCode')
            ->where('table_training_and_eval_body.event_id', $event_id)
            ->distinct('table_training_and_eval_body.BrCode')
            ->orderBy('lbBranch.BrLoc')
            ->get();

        return response()->json($branches);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function showEvaluators(string $event_id, string $br_code)
    {
        $data = TrainingAndEvalBody::select(
            'tEmployee.wname',
            'tEmployee.positn as position',
            'tEmployee.division',
            'table_training_and_eval_body.status',
            'table_training_and_eval_body.id'
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'table_training_and_eval_body.empid')
            ->where('event_id', $event_id)
            ->where('BrCode', $br_code)
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function printIndividualResult(string $id)
    {
        $data = TrainingAndEval::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tEmployee.Division', 'table_training_and_eval_head.event_name', 'table_training_and_eval_head.event_date_time', 'table_training_and_eval_head.event_date_time_end', 'table_training_and_eval_head.location', 'table_training_and_eval_head.questionnaire_id', 'table_training_and_eval_head.speaker', 'table_training_and_eval_head.speaker_designation', 'table_training_and_eval_head.location', 'tEmployee.positn as position', 'table_training_and_eval_body.*')
            ->join('table_training_and_eval_body', 'table_training_and_eval_body.event_id', '=', 'table_training_and_eval_head.event_id')
            ->join('tEmployee', 'tEmployee.empid', '=', 'table_training_and_eval_body.empid')
            ->where('table_training_and_eval_body.id', '=', $id)
            ->where('table_training_and_eval_body.status', '=', 1)
            ->first();

        if (empty($data)) {
            return response(['message' => 'Training not found!'], 400);
        }

        $body = QuestionnaireBody::select(
            'tbl_questionnaire_body.question',
            'tbl_questionnaire_body.type',
            'tbl_questionnaire_body.options',
            'tbl_questionnaire_body.order',
            'tbl_questionnaire_body.category',
            'tbl_questionnaire_body.categoryReference',
            DB::raw('tbl_questionnaire_body.id as question_body_id'),
            DB::raw("'' as answer"),
            DB::raw("'" . $data->id . "' as training_body_id"),
            DB::raw("tbl_questionnaire_body.head_uid as question_head_id")
        )
            ->where('tbl_questionnaire_body.head_uid', '=', $data->questionnaire_id)
            ->orderBy('order', 'asc')
            ->get()
            ->toArray();

        $all = $body;

        $new_body = [];

        $new_body  = array_map(function ($item) {
            $item['qType'] = $item['category'];
            return $item;
        }, array_filter($body, function ($item) {
            return $item['category'] === 1 || $item['category'] === 2;
        }));

        foreach ($new_body  as &$main) {
            foreach ($all as $sub) {
                if ($sub['category'] == 3 && $sub['categoryReference'] == $main['question_body_id']) {
                    if (!isset($main['sub_questions'])) {
                        $main['sub_questions'] = [];
                    }
                    $main['sub_questions'][] = $sub;
                }
            }
            unset($main); // Unset reference to avoid side effects
        }

        foreach ($new_body as &$value) {
            //
            if ($value['qType'] == 2) {
                foreach ($value['sub_questions'] as &$sub_question) {
                    $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                        ->where('table_training_and_eval_evaluation.question_body_id', '=', $sub_question['question_body_id'])
                        ->where('table_training_and_eval_evaluation.question_head_id', '=', $sub_question['question_head_id'])
                        ->where('table_training_and_eval_evaluation.training_body_id', '=', $data->id)
                        ->first();

                    $sub_question['answer'] = $answer->answer ?? '';
                }
                continue;
            }

            $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                ->where('table_training_and_eval_evaluation.question_body_id', '=', $value['question_body_id'])
                ->where('table_training_and_eval_evaluation.question_head_id', '=', $value['question_head_id'])
                ->where('table_training_and_eval_evaluation.training_body_id', '=', $data->id)
                ->first();

            $value['answer'] = $answer->answer ?? '';
        }

        $pdf = Pdf::loadView('Training.print_training_indiv', ['head' => $data, 'body' => $new_body])->setPaper('legal', 'portrait');
        return $pdf->stream('training_feedback_results_with_eventid_' . $id . '_' . $data->Wname . ".pdf"); // ->download
    }

    public function printAllResult(string $event_id)
    {
        $data = TrainingAndEval::find($event_id);

        if (empty($data)) {
            return response()->json(['message' => 'No Data.'], 400);
        }

        $all_attendees = TrainingAndEvalBody::select('table_training_and_eval_body.id', 'table_training_and_eval_body.comments', DB::raw("CONCAT(RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1),'. ', RTRIM(tEmployee.Lname)) as Wname"), DB::raw('RTRIM(tEmployee.Positn) as position'), DB::raw('RTRIM(tEmployee.Division) as Division'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'table_training_and_eval_body.empid')
            ->where('table_training_and_eval_body.event_id', '=', $data->event_id)
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        $results = [];

        foreach ($all_attendees as &$attendee) {
            $data_to_insert = [
                'Name' => $attendee->Wname,
                'Division' => $attendee->Division,
                'Position' => $attendee->position,
                'additionalComments' => $attendee->comments ?? '',
            ];

            $questions = QuestionnaireBody::select(
                'tbl_questionnaire_body.question',
                'tbl_questionnaire_body.type',
                'tbl_questionnaire_body.options',
                'tbl_questionnaire_body.order',
                'tbl_questionnaire_body.category',
                'tbl_questionnaire_body.categoryReference',
                DB::raw('tbl_questionnaire_body.id as question_body_id'),
                DB::raw("'' as answer"),
                DB::raw("'" . $attendee->id . "' as training_body_id"),
                DB::raw("tbl_questionnaire_body.head_uid as question_head_id")
            )
                ->where('tbl_questionnaire_body.head_uid', '=', $data->questionnaire_id)
                ->orderBy('order', 'asc')
                ->get()
                ->toArray();

            $all = $questions;

            $new_body = [];

            $new_body  = array_map(function ($item) {
                $item['qType'] = $item['category'];
                return $item;
            }, array_filter($questions, function ($item) {
                return $item['category'] === 1 || $item['category'] === 2;
            }));

            foreach ($new_body  as &$main) {
                foreach ($all as $sub) {
                    if ($sub['category'] == 3 && $sub['categoryReference'] == $main['question_body_id']) {
                        if (!isset($main['sub_questions'])) {
                            $main['sub_questions'] = [];
                        }
                        $main['sub_questions'][] = $sub;
                    }
                }
                unset($main); // Unset reference to avoid side effects
            }

            foreach ($new_body as &$value) {
                //
                if ($value['qType'] == 2) {
                    foreach ($value['sub_questions'] as &$sub_question) {
                        $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                            ->where('table_training_and_eval_evaluation.question_body_id', '=', $sub_question['question_body_id'])
                            ->where('table_training_and_eval_evaluation.question_head_id', '=', $sub_question['question_head_id'])
                            ->where('table_training_and_eval_evaluation.training_body_id', '=', $value['training_body_id'])
                            ->first();

                        $data_to_insert[$value['question'] . ' - ' . $sub_question['question']] = $answer->answer ?? '';
                    }
                    continue;
                }

                $answer = TrainingAndEvalAnswers::select('table_training_and_eval_evaluation.answer')
                    ->where('table_training_and_eval_evaluation.question_body_id', '=', $value['question_body_id'])
                    ->where('table_training_and_eval_evaluation.question_head_id', '=', $value['question_head_id'])
                    ->where('table_training_and_eval_evaluation.training_body_id', '=', $value['training_body_id'])
                    ->first();

                $data_to_insert[$value['question']] = $answer->answer ?? '';
            }

            $results[] = $data_to_insert;
        }

        return response()->json(['head' => $data, 'body' => $results]);
        // $pdf = Pdf::loadView('Training.print_training_overall', ['head' => $data])->setPaper('legal', 'portrait');
        // return $pdf->stream('training_feedback_results_overall_with_eventid_' . $event_id . '.pdf'); // ->download
    }

    public function postAssessment(string $event_id)
    {
        $assessment = TrainingAndEval::find($event_id);

        try {
            if (!empty($assessment)) {
                $check_if_posted = TrainingAndEvalBody::selectRaw(
                    'table_training_and_eval_body.id,
                    RTRIM(tEmployee.Wname) as Wname,
                    table_training_and_eval_body.event_id'
                )
                    ->leftJoin('tEmployee', 'table_training_and_eval_body.empid', '=', 'tEmployee.EmpID')
                    ->where('table_training_and_eval_body.event_id', '=', $event_id)
                    ->where('table_training_and_eval_body.status', '=', 0)
                    ->orderBy('tEmployee.Wname', 'asc')
                    ->get();

                if (count($check_if_posted) > 0) {
                    return response()->json(['message' => 'Feedback forms are not yet posted.', 'affected' => $check_if_posted], 400);
                } else {
                    $assessment->update(['status' => 1]);
                    TrainingAndEvalBody::where('event_id', '=', $event_id)
                        ->update(['status' => 1]);
                }
            }
            return response()->json(['message' => 'Feedback scores has been successfully posted'], 200);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function overrideAssessmentPosting(string $event_id)
    {
        try {
            $assessment = TrainingAndEval::find($event_id);
            if (!empty($assessment)) {
                $assessment->update(['status' => 1]);
                TrainingAndEvalBody::where('event_id', '=', $event_id)
                    ->update(['status' => 1]);
                return response()->json(['message' => 'The selected assessments for this training has been successfully posted'], 200);
            } else {
                return response()->json(['message' => 'The event/training does not exist, please try again!'], 400);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function removeAttendee(string $attendee_id)
    {
        $details = TrainingAndEvalBody::select('table_training_and_eval_head.*', 'table_training_and_eval_body.empid', 'table_training_and_eval_body.id')
            ->leftJoin('table_training_and_eval_head', 'table_training_and_eval_body.event_id', '=', 'table_training_and_eval_head.event_id')
            ->where('table_training_and_eval_body.id', '=', $attendee_id)
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'Failed to remove attendee, no data was found. Please try again!'], 400);
        }

        try {
            TrainingBond::where('EmpID', '=', $details->empid)
                ->where('SemDateFrom', '=', $details->event_date_time)
                ->where('SemTitle', '=', $details->event_name)
                ->delete();

            $body = TrainingAndEvalBody::find($details->id);

            if ($body) {

                $check_if_posted = TrainingAndEvalBody::select(
                    'table_training_and_eval_body.id'
                )
                    ->where('table_training_and_eval_body.event_id', '=', $details->event_id)
                    ->where('table_training_and_eval_body.id', '!=', $body->id)
                    ->where('table_training_and_eval_body.status', '=', 0)
                    ->get();

                if (count($check_if_posted) == 0) {

                    $head = TrainingAndEval::find($details->event_id);
                    $head->update(['status' => 1]);
                }

                $body->delete();
            }

            return response()->json(['message' => 'Employee has been successfully removed'], 200);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function deleteTraining($event_id)
    {
        $head = TrainingAndEval::find($event_id);

        if (empty($head)) {
            return response()->json(['message' => 'Failed to remove training, no data was found. Please try again!'], 400);
        }

        try {
            $head->delete();
            return response()->json(['message' => 'Training has been successfully removed'], 200);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function addAttendee(Request $request)
    {
        $head = TrainingAndEval::find($request->event_id);

        if (empty($head)) {
            return response()->json(['message' => 'Failed to add new attendees, training does not exist. Please try again!'], 400);
        }

        try {
            $event_date = date('Y-m-d', strtotime($head->event_date_time));

            foreach ($request->selected_attendees as $value) {
                $attendee = EmployeeInformation::select('EmpID', 'BrCode')
                    ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
                    ->where('EmpID', '=', $value['EmpID'])
                    ->where('eRem', 'Active')
                    ->where(function ($query) use ($event_date) {
                        $query->where('tEmployee.separatedate', '=', null)
                            ->orWhereDate('tEmployee.separatedate', '>', $event_date);
                    })
                    ->first();

                if (empty($attendee)) {
                    continue;
                }

                $body = TrainingAndEvalBody::select('id')
                    ->where('empid', '=', $value['EmpID'])
                    ->where('event_id', '=', $request->event_id)
                    ->first();

                if (!empty($body)) {
                    continue;
                }

                TrainingAndEvalBody::create([
                    'event_id' => $head->event_id,
                    'empid' => $attendee->EmpID,
                    'BrCode' => $attendee->BrCode,
                ]);

                $bond_data = TrainingBond::where('SemDateFrom', '=', $head->event_date_time)
                    ->where('SemTitle', '=', $head->event_name)
                    ->first();

                if (empty($bond_data)) {
                    $bond_data = (object) [
                        'Remarks' => null,
                        'StartBond' => date('Y-m-d', strtotime($head->event_date_time)),
                        'EndBond' => date('Y-m-d', strtotime($head->event_date_time)),
                        'Reportdate' => date('Y-m-d'),
                        'Amount' => 0,
                        'copy' => '201 File/',
                    ];
                }

                $bond_details = (array) [
                    'EmpID' => $attendee['EmpID'],
                    'SemDateFrom' => $head->event_date_time,
                    'SemDateTo' => $head->event_date_time_end,
                    'Subject' => $head->event_name,
                    'SemTitle' => $head->event_name,
                    'Address' =>  $head->location,
                    'Trainingcenter' => $head->type_of_event == 1 ? 'Via Zoom' : 'Face to Face',
                    'Remarks' => $bond_data->Remarks,
                    'Speaker' => $head->speaker,
                    'StartBond' => $bond_data->StartBond,
                    'EndBond' => $bond_data->EndBond,
                    'Reportdate' =>  $bond_data->Reportdate,
                    'Amount' => $bond_data->Amount,
                    'copy' => $bond_data->copy,
                ];

                if ($head->with_bond != 1 || ($head->with_bond == 1 && $value['exclude_bond'])) {
                    $bond_details['StartBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
                    $bond_details['EndBond'] = date('Y-m-d', strtotime($bond_details['SemDateFrom']));
                }

                $this->addBond($bond_details);
            }

            if ($head->status == 1) {
                $count = TrainingAndEvalBody::where('event_id', '=', $head->event_id)
                    ->where('status', '=', '0')
                    ->count();

                if ($count > 0) {
                    $head->update(['status' => 0]);
                }
            }

            return response()->json(['message' => 'Training has been updated!'], 200);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
