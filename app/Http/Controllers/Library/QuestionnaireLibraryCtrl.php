<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\QuestionnaireBody;
use App\Models\Libraries\QuestionnaireHead;
use App\Models\Tasks\Event\EventHead;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class QuestionnaireLibraryCtrl extends Controller
{
    //
    protected $rules = [
        'head' => [
            'name' => ['required'],
            'report_type' => ['required']
        ],
        'body' => [
            'question' => ['required'],

        ],
    ];

    protected $messages = [
        'name.required' => 'Please indicate name of questionnaire!',
        'report_type.required' => 'Please indicate report type!',
        'question.required' => 'Please complete question details!',

    ];

    public function index()
    {
        $data = QuestionnaireHead::orderBy('name', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getActiveQuestionnaires()
    {
        $data = QuestionnaireHead::where('status', '=', 0)
            ->orderBy('name', 'asc')
            ->get();

        return response()->json($data);
    }

    public function show($id)
    {
        $data = QuestionnaireHead::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found, please try again!'], 400);
        }

        $body = QuestionnaireBody::selectRaw("*, cast(0 as bit) as is_removable")
            ->where('head_uid', '=', $data->head_uid)
            ->orderBy('order', 'asc')
            ->get();

        $event_exists = EventHead::where('questionnaire_id', '=', $data->head_uid)
            ->first();

        if (!empty($event_exists)) {
            return response()->json(['head' => $data, 'body' => $body, 'message' => 'Questionnaire is already being used in an event, unable to edit.'], 400);
        }

        return response()->json(['head' => $data, 'body' => $body]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make((array) $request->head, $this->rules['head'], $this->messages);

        //head
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        //body
        foreach ($request->body as $val) {
            $body_validation = Validator::make($val, $this->rules['body'], $this->messages);

            if ($body_validation->fails()) {
                return response()->json(['message' => $body_validation->errors()->first()], 400);
            }
        }

        $is_existing = $this->checkIfDuplicate($request->head, null);

        if ($is_existing) {
            return response()->json(['message' => 'Questionnaire has already been profiled.'], 400);
        }

        try {
            $head = QuestionnaireHead::create($request->head);

            if (empty($head)) {
                return response()->json(['message' => 'Something went wrong, please try again!'], 400);
            }

            foreach ($request->body as $val) {
                $questionBody = QuestionnaireBody::create([
                    'head_uid' => $head->head_uid,
                    'category' => $val['qType'],
                ] +
                    $val);

                if ($val['qType'] == 2 && count($val['sub_questions']) > 0) {
                    foreach ($val['sub_questions'] as $sub_question) {
                        QuestionnaireBody::create([
                            'head_uid' => $head->head_uid,
                            'category' => 3,
                            'categoryReference' => $questionBody->id,
                        ] + $sub_question);
                    }
                }
            }

            DB::commit();
            return response()->json(['message' => 'Questionnaire has been successfuly profiled!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make((array) $request->head, $this->rules['head'], $this->messages);

        //head
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        //body
        foreach ($request->body as $val) {
            $body_validation = Validator::make($val, $this->rules['body'], $this->messages);

            if ($body_validation->fails()) {
                return response()->json(['message' => $body_validation->errors()->first()], 400);
            }
        }

        $is_existing = $this->checkIfDuplicate($request->head, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Questionnaire has already been profiled.'], 400);
        }

        $event_exists = EventHead::where('questionnaire_id', '=', $id)
            ->first();

        if (!empty($event_exists)) {
            return response()->json(['message' => 'Questionnaire is already being used in an event, unable to edit.'], 400);
        }

        try {
            $head = QuestionnaireHead::updateOrCreate(['head_uid' => $id], $request->head);

            if (empty($head)) {
                return response()->json(['message' => 'Something went wrong, please try again!'], 400);
            }

            // remove all before re inserting
            QuestionnaireBody::where('head_uid', '=', $head->head_uid)
                ->delete();

            foreach ($request->body as $val) {
                $questionBody = QuestionnaireBody::create([
                    'head_uid' => $head->head_uid,
                    'category' => $val['qType'],
                ] +
                    $val);

                if ($val['qType'] == 2 && count($val['sub_questions']) > 0) {
                    foreach ($val['sub_questions'] as $sub_question) {
                        QuestionnaireBody::create([
                            'head_uid' => $head->head_uid,
                            'category' => 3,
                            'categoryReference' => $questionBody->id,
                        ] + $sub_question);
                    }
                }
            }

            DB::commit();
            return response()->json(['message' => 'Questionnaire has been successfuly updated!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function changeStatus($id)
    {
        $msg = (array) [
            '0' => 'Active',
            '1' => 'Inactive',
        ];

        $data = QuestionnaireHead::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found, please try again!'], 400);
        }

        $status = $data->status == 1 ? 0 : 1;

        try {
            $data->update(['status' => $status]);

            return response()->json(['message' => 'Questionnaire was tagged as ' . $msg[$status]]);
        } catch (QueryException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate($data, $id)
    {
        $state = false;

        $head = QuestionnaireHead::select('head_uid')
            ->where('name', '=', $data['name'])
            ->where('report_type', '=', $data['report_type'])
            ->where('head_uid', '!=', $id)
            ->first();

        if (!empty($head)) {
            $state = true;
        }

        return $state;
    }

    public function getDistinctTypes()
    {
        $data = QuestionnaireHead::select('report_type')
            ->distinct('report_type')
            ->orderBy('report_type', 'asc')
            ->get();

        return response()->json($data);
    }
}
