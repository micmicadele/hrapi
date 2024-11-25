<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\QuestionnaireBody;
use App\Models\Libraries\QuestionnaireHead;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class QuestionnaireLibraryCtrl extends Controller
{
    //
    protected $rules = [
        'name' => ['required'],
        'report_type' => ['required'],

    ];

    protected $messages = [
        'name.required' => 'Please indicate name of questionnaire!',
        'report_type.required' => 'Please indicate report type!',

    ];

    public function index()
    {
        $data = QuestionnaireHead::orderBy('name', 'asc')
            ->get();

        return response()->json($data);
    }

    public function show($id)
    {
        $data = QuestionnaireHead::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found, please try again!'], 400);
        }

        $body = QuestionnaireBody::where('head_uid', '=', $data->head_uid)
            ->orderBy('order', 'asc')
            ->get();

        return response()->json(['head' => $data, 'body' => $body]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->head, null);

        if ($is_existing) {
            return response()->json(['message' => 'Questionnaire has already been profiled.'], 400);
        }

        try {
            $head = QuestionnaireHead::create($request->head);

            if (!empty($head)) {
                foreach ($request->body as $val) {
                    QuestionnaireBody::create([
                        'head_uid' => $head->head_uid,
                    ] +
                        $val);
                }
            } else {
                return response()->json(['message' => 'Something went wrong, please try again!'], 400);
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
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->head, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Questionnaire has already been profiled.'], 400);
        }

        try {
            $head = QuestionnaireHead::updaeOrCreate(['head_uid' => $id], $request->head);

            if (!empty($head)) {

                //remove body then add new
                QuestionnaireBody::where('head_uid', '=', $head->head_uid)
                    ->delete();

                foreach ($request->body as $val) {
                    QuestionnaireBody::create([
                        'head_uid' => $head->head_uid,
                    ] +
                        $val);
                }
            } else {
                return response()->json(['message' => 'Something went wrong, please try again!'], 400);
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
            ->where('name', '=', $data->name)
            ->where('report_type', '=', $data->report_type)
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
